<?php

namespace IonysDev\Pkuatia\Cli\Comandos;

use IonysDev\Pkuatia\Cli\Aplicacion;
use IonysDev\Pkuatia\Cli\Argumentos;
use IonysDev\Pkuatia\Cli\Comando;
use IonysDev\Pkuatia\Cli\DocumentoXml;
use IonysDev\Pkuatia\Cli\Formato;
use IonysDev\Pkuatia\Cli\Respuestas;
use IonysDev\Pkuatia\Cli\Salida;
use IonysDev\Pkuatia\Cli\XmlMalFormado;
use IonysDev\Pkuatia\Core\Fields\DE\AA\RDE;
use IonysDev\Pkuatia\Validacion\ErrorValidacion;
use IonysDev\Pkuatia\Validacion\OrigenError;
use IonysDev\Pkuatia\Validacion\ResultadoValidacion;
use IonysDev\Pkuatia\Validacion\ValidadorDE;
use IonysDev\Pkuatia\Validacion\ValidadorEvento;
use IonysDev\Pkuatia\Validacion\ValidadorXsd;
use Throwable;

/**
 * pkuatia validar <xml>: un rDE contra el XSD de producción (siRecepDE_v150.xsd) y las reglas del DE (ValidadorDE, MT
 * §12.4); un sobre de eventos contra siRecepEvento_v150.xsd y las reglas de eventos (ValidadorEvento, MT §11.6); una
 * respuesta del SIFEN, sus rechazos. Cada error con el código del SIFEN, el campo del MT, el elemento, el método de
 * PKuatia y la sugerencia; las advertencias y las reglas no verificables sin red van aparte y no cambian el código de
 * salida. Nuevo en 0.3.2 (Fase E, E5).
 *
 * @internal Ver Comando.
 */
final class Validar implements Comando
{
    private const CONTROLES = [
      'xsd-de' => 'XSD de producción (siRecepDE_v150.xsd)',
      'reglas-de' => 'reglas del DE (MT §12.4)',
      'xsd-evento' => 'XSD de producción (siRecepEvento_v150.xsd)',
      'reglas-evento' => 'reglas de eventos (MT §11.6)',
      'xml' => 'XML bien formado',
      'respuesta' => 'resultado informado por el SIFEN',
    ];

    public function nombre(): string
    {
        return 'validar';
    }

    public function uso(): string
    {
        return 'validar <xml> [--ahora=<fecha>] [--json]';
    }

    public function resumen(): string
    {
        return 'Valida un rDE o un sobre de eventos (XSD de producción y reglas del MT) o lista los rechazos de una respuesta del SIFEN.';
    }

    public function descripcion(): string
    {
        return <<<'TXT'
            Detecta qué es el XML (también dentro del sobre SOAP de rEnviDe o rEnviEventoDe) y lo valida sin red:
              - rDE: XSD de producción (siRecepDE_v150.xsd) y reglas del DE (MT §12.4).
              - Sobre de eventos (gGroupGesEve o un rGesEve): XSD de producción (siRecepEvento_v150.xsd) y las reglas de
                eventos que se pueden comprobar sin red (MT §11.6); las que dependen de datos del SIFEN se listan aparte.
              - Respuesta del SIFEN (rRetEnviDe, rRetEnviEventoDe, consultas): los resultados rechazados.
            Cada error trae el código del SIFEN, el campo del MT, el elemento, el método de PKuatia y la sugerencia. Las
            advertencias (aprobado con observación) y las reglas no verificables sin red no cambian el código de salida.
            No verifica la firma: para eso, pkuatia verificar-firma.

            Opciones:
              --ahora=<fecha>  Momento de referencia de las reglas de plazos (emisión, firma, 45 días de los eventos), en
                               la zona del SIFEN si no trae otra: p. ej. --ahora=2026-01-15T10:10:00. Por defecto, ahora.
              --json           Salida en JSON: tipo, controles, valido, errores, advertencias y noVerificables.

            Código de salida: 0 sin errores, 1 con errores (o rechazado por el SIFEN), 2 uso incorrecto o archivo ilegible.

            Ejemplos:
              pkuatia validar factura-firmada.xml
              pkuatia validar cancelacion.xml --ahora=2026-01-16T09:00:00 --json
              pkuatia validar respuesta-envio.xml
            TXT;
    }

    public function opciones(): array
    {
        return ['ahora'];
    }

    public function ejecutar(Argumentos $argumentos, $entrada): Salida
    {
        $archivo = $argumentos->archivo($this->nombre());
        $ahora = $argumentos->ahora();
        $xml = DocumentoXml::leer($archivo, $entrada);
        $errores = [];
        $advertencias = [];
        $noVerificables = [];
        try {
            $documento = DocumentoXml::detectar($xml);
        } catch (XmlMalFormado) {
            // ValidadorXsd informa el XML mal formado como lo rechazaría el SIFEN: 0160 con la línea.
            self::agregar(ValidadorXsd::validarRde($xml), $errores, $advertencias, $noVerificables);
            return $this->salida($archivo, null, 'XML mal formado', ['xml'], $errores, $advertencias, $noVerificables);
        }

        if ($documento->tipo === DocumentoXml::RDE) {
            $controles = ['xsd-de', 'reglas-de'];
            self::agregar(ValidadorXsd::validarRde($documento->xml), $errores, $advertencias, $noVerificables);
            try {
                $rde = RDE::FromDOMElement($documento->elemento);
                self::agregar(ValidadorDE::validar($rde, $ahora), $errores, $advertencias, $noVerificables);
            } catch (Throwable $e) {
                $errores[] = self::sinReglas('el DE', $e);
            }
        } elseif ($documento->tipo === DocumentoXml::EVENTOS) {
            $controles = ['xsd-evento', 'reglas-evento'];
            self::agregar(ValidadorXsd::validarEvento($documento->sobreDeEventos()), $errores, $advertencias, $noVerificables);
            try {
                self::agregar(ValidadorEvento::validar($documento->xml, $ahora), $errores, $advertencias, $noVerificables);
            } catch (Throwable $e) {
                $errores[] = self::sinReglas('los eventos', $e);
            }
        } else {
            $controles = ['respuesta'];
            $problemas = Respuestas::problemas(Respuestas::leer($documento));
            $errores = $problemas['errores'];
            $advertencias = $problemas['advertencias'];
        }
        return $this->salida($archivo, $documento->tipo, $documento->descripcion(), $controles, $errores, $advertencias, $noVerificables);
    }

    /**
     * @param list<array<string, mixed>> $errores
     * @param list<array<string, mixed>> $advertencias
     * @param list<array<string, mixed>> $noVerificables
     */
    private static function agregar(ResultadoValidacion $resultado, array &$errores, array &$advertencias, array &$noVerificables): void
    {
        foreach ($resultado->getErrores() as $error) {
            $errores[] = Formato::error($error);
        }
        foreach ($resultado->getAdvertencias() as $advertencia) {
            $advertencias[] = Formato::error($advertencia);
        }
        foreach ($resultado->getNoVerificables() as $regla) {
            $noVerificables[] = Formato::noVerificable($regla);
        }
    }

    /** @return array<string, mixed> */
    private static function sinReglas(string $que, Throwable $e): array
    {
        return Formato::error(new ErrorValidacion(
            OrigenError::Regla,
            "No se pudieron aplicar las reglas: PKuatia no pudo leer $que (" . $e->getMessage() . ').',
            sugerencia: 'Corregir primero los errores del XSD.',
        ));
    }

    /**
     * @param list<string>               $controles
     * @param list<array<string, mixed>> $errores
     * @param list<array<string, mixed>> $advertencias
     * @param list<array<string, mixed>> $noVerificables
     */
    private function salida(string $archivo, ?string $tipo, string $detalle, array $controles, array $errores, array $advertencias, array $noVerificables): Salida
    {
        $valido = $errores === [];
        $datos = [
          'comando' => $this->nombre(),
          'archivo' => $archivo,
          'tipo' => $tipo,
          'documento' => $detalle,
          'controles' => $controles,
          'valido' => $valido,
          'errores' => $errores,
          'advertencias' => $advertencias,
          'noVerificables' => $noVerificables,
        ];
        $texto = 'Archivo: ' . ($archivo === '-' ? '(entrada estándar)' : $archivo) . "\n"
          . "Documento: $detalle\n"
          . 'Controles: ' . implode(' · ', array_map(static fn (string $c): string => self::CONTROLES[$c], $controles)) . "\n"
          . Formato::secciones($errores, $advertencias, $noVerificables)
          . "\nResultado: " . ($tipo === DocumentoXml::RESPUESTA ? ($valido ? 'sin rechazos' : 'rechazado') : ($valido ? 'válido' : 'inválido')) . ' ('
          . ($valido ? 'sin errores' : Formato::cantidad(count($errores), 'error', 'errores'))
          . ($advertencias !== [] ? ', ' . Formato::cantidad(count($advertencias), 'advertencia', 'advertencias') : '') . ").\n";
        return new Salida($valido ? Aplicacion::SIN_ERRORES : Aplicacion::CON_ERRORES, $datos, $texto);
    }
}
