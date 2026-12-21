<?php

namespace IonysDev\Pkuatia\Validacion;

use DateTime;
use DateTimeZone;
use DOMDocument;
use DOMElement;
use IonysDev\Pkuatia\Core\Constants;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\GGroupGesEve;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\RGesEve;
use IonysDev\Pkuatia\Validacion\Reglas\Eventos\ConjuntoDeReglasDeEvento;
use IonysDev\Pkuatia\Validacion\Reglas\Eventos\ReglasDeActualizacionDeTransporte;
use IonysDev\Pkuatia\Validacion\Reglas\Eventos\ReglasDeCancelacion;
use IonysDev\Pkuatia\Validacion\Reglas\Eventos\ReglasDeConformidad;
use IonysDev\Pkuatia\Validacion\Reglas\Eventos\ReglasDeDesconocimiento;
use IonysDev\Pkuatia\Validacion\Reglas\Eventos\ReglasDeDisconformidad;
use IonysDev\Pkuatia\Validacion\Reglas\Eventos\ReglasDeInutilizacion;
use IonysDev\Pkuatia\Validacion\Reglas\Eventos\ReglasDeNotificacion;
use SimpleXMLElement;
use Throwable;

/**
 * Validador de reglas offline de los eventos (Fase E, E4; evaluación §11.2 punto 3, decisión Q-E3 = A). Aplica las
 * validaciones del MT §11.6 que se pueden comprobar sin red sobre cada evento del sobre: 63 de las 88 vigentes, con el
 * código con el que el SIFEN lo rechazaría, el campo del MT, el elemento, la ruta y el método de PKuatia que lo informa.
 * Las otras 25 dependen de datos del SIFEN (existencia del CDC, eventos previos, timbrados, RUC en Marangatu, hora de
 * aprobación) y se informan como ReglaNoVerificable en ResultadoValidacion::getNoVerificables(), sin invalidar.
 * Clasificación y motivos: src/Resources/codigos/README.md; códigos: codigosVerificables() y codigosNoVerificables().
 *
 * No firma, no serializa (nunca llama a toDOMElement()), no toca la red y no modifica el evento. No valida el XSD: para
 * eso está Sifen::ValidarEventoXSD() sobre el sobre firmado. La nominación (rGeVeNom) y los eventos de la DNIT (GEA) no
 * tienen reglas en el MT §11.6. Con Config::$validarEventosAntesDeEnviar, Sifen::RegistrarEvento() y sus atajos lo
 * aplican antes de firmar. Nuevo en 0.3.2.
 */
final class ValidadorEvento
{
    /** @var array<string, class-string<ConjuntoDeReglasDeEvento>> propiedad de GGroupTiEvt => reglas, en el orden del MT */
    private const CONJUNTOS = [
      'rGeVeCan' => ReglasDeCancelacion::class,
      'rGeVeInu' => ReglasDeInutilizacion::class,
      'rGeVeNotRec' => ReglasDeNotificacion::class,
      'rGeVeConf' => ReglasDeConformidad::class,
      'rGeVeDisconf' => ReglasDeDisconformidad::class,
      'rGeVeDescon' => ReglasDeDesconocimiento::class,
      'rGeVeTr' => ReglasDeActualizacionDeTransporte::class,
    ];

    /**
     * @param GGroupGesEve|RGesEve|string $evento Sobre de eventos, un evento suelto o su XML (gGroupGesEve, uno o más
     *                                            rGesEve, o un sobre SOAP que los contenga; firmado o no). El XML se lee
     *                                            con los FromSimpleXMLElement() de las clases de eventos (Fase B); si no
     *                                            se puede leer, el resultado trae un error 0160 en vez de lanzar.
     * @param DateTime|null               $ahora  Momento de referencia para los plazos (4103, 4253); por defecto, ahora
     *                                            en la zona del SIFEN (America/Asuncion).
     */
    public static function validar(GGroupGesEve|RGesEve|string $evento, ?DateTime $ahora = null): ResultadoValidacion
    {
        $ahora ??= new DateTime('now', new DateTimeZone(Constants::SIFEN_TIMEZONE));
        $resultado = new ResultadoValidacion();
        foreach (self::eventos($evento, $resultado) as $ruta => $rGesEve) {
            self::revisar($rGesEve, $ruta, $resultado, $ahora);
        }
        return $resultado;
    }

    /**
     * Códigos que el validador comprueba (63), en el orden del MT.
     *
     * @return list<string>
     */
    public static function codigosVerificables(): array
    {
        $res = [];
        foreach (self::CONJUNTOS as $conjunto) {
            array_push($res, ...$conjunto::VERIFICABLES);
        }
        return $res;
    }

    /**
     * Códigos que aplican pero no se pueden comprobar sin red (25), en el orden del MT; motivoNoVerificable() da el porqué.
     *
     * @return list<string>
     */
    public static function codigosNoVerificables(): array
    {
        $res = [];
        foreach (self::CONJUNTOS as $conjunto) {
            foreach (array_keys($conjunto::NO_VERIFICABLES) as $codigo) {
                $res[] = (string) $codigo;
            }
        }
        return $res;
    }

    /** Por qué un código no se puede comprobar sin red, o null si no es una de las 25 no verificables. */
    public static function motivoNoVerificable(string $codigo): ?string
    {
        foreach (self::CONJUNTOS as $conjunto) {
            if (isset($conjunto::NO_VERIFICABLES[$codigo])) {
                return $conjunto::NO_VERIFICABLES[$codigo];
            }
        }
        return null;
    }

    /** @return array<string, RGesEve> ruta => evento */
    private static function eventos(GGroupGesEve|RGesEve|string $evento, ResultadoValidacion $r): array
    {
        if ($evento instanceof RGesEve) {
            return ['rGesEve' => $evento];
        }
        if ($evento instanceof GGroupGesEve) {
            $res = [];
            foreach (array_values(isset($evento->rGesEve) ? $evento->rGesEve : []) as $i => $rGesEve) {
                if ($rGesEve instanceof RGesEve) {
                    $res['gGroupGesEve.rGesEve[' . ($i + 1) . ']'] = $rGesEve;
                }
            }
            return $res;
        }
        return self::leer($evento, $r);
    }

    /** @return array<string, RGesEve> ruta => evento leído del XML */
    private static function leer(string $xml, ResultadoValidacion $r): array
    {
        $doc = new DOMDocument();
        $previo = libxml_use_internal_errors(true);
        $leido = trim($xml) !== '' && $doc->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previo);
        if (!$leido) {
            $r->agregar(new ErrorValidacion(OrigenError::Xsd, 'XML mal formado: no se pudo leer el evento.', '0160', null, null, null, null,
                'Revisar el XML; Sifen::ValidarEventoXSD() indica la línea.'));
            return [];
        }
        $elementos = [];
        $sobre = $doc->getElementsByTagNameNS('*', 'gGroupGesEve')->item(0);
        if ($sobre instanceof DOMElement) {
            foreach ($sobre->childNodes as $hijo) {
                if ($hijo instanceof DOMElement && $hijo->localName === 'rGesEve') {
                    $elementos[] = $hijo;
                }
            }
            $prefijo = 'gGroupGesEve.rGesEve';
        } else {
            foreach ($doc->getElementsByTagNameNS('*', 'rGesEve') as $hijo) {
                $elementos[] = $hijo;
            }
            $prefijo = 'rGesEve';
        }
        if ($elementos === []) {
            $r->agregar(new ErrorValidacion(OrigenError::Xsd, 'El XML no contiene un sobre de eventos (gGroupGesEve) ni eventos (rGesEve).', '0160', null, 'gGroupGesEve'));
            return [];
        }
        $res = [];
        foreach ($elementos as $i => $elemento) {
            $ruta = $sobre instanceof DOMElement || count($elementos) > 1 ? $prefijo . '[' . ($i + 1) . ']' : $prefijo;
            try {
                $nodo = simplexml_import_dom($elemento);
                if (!$nodo instanceof SimpleXMLElement) {
                    throw new \RuntimeException('simplexml_import_dom() no devolvió un elemento');
                }
                $res[$ruta] = RGesEve::FromSimpleXMLElement($nodo);
            } catch (Throwable $e) {
                $r->agregar(new ErrorValidacion(OrigenError::Xsd, 'No se pudo leer el evento: ' . $e->getMessage(), '0160', null, 'rGesEve', $ruta, null,
                    'Revisar el evento contra el XSD con Sifen::ValidarEventoXSD().'));
            }
        }
        return $res;
    }

    private static function revisar(RGesEve $rGesEve, string $ruta, ResultadoValidacion $r, DateTime $ahora): void
    {
        $rEve = isset($rGesEve->REve) ? $rGesEve->REve : null;
        $tipo = $rEve !== null && isset($rEve->gGroupTiEvt) ? $rEve->gGroupTiEvt : null;
        if ($rEve === null || $tipo === null) {
            return;
        }
        foreach (self::CONJUNTOS as $propiedad => $conjunto) {
            if (isset($tipo->{$propiedad})) {
                $conjunto::aplicar($rEve, $tipo->{$propiedad}, $r, $ahora, $ruta . '.rEve');
            }
        }
    }
}
