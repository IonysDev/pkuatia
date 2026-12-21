<?php

namespace IonysDev\Pkuatia\Cli;

use DOMElement;
use IonysDev\Pkuatia\Core\Constants\EstadoResultado;
use IonysDev\Pkuatia\Core\Fields\Response\GResProc;
use IonysDev\Pkuatia\Core\Responses\RespuestaSifen;
use IonysDev\Pkuatia\Core\Responses\RResEnviConsLoteDe;
use IonysDev\Pkuatia\Core\Responses\RRetEnviDe;
use IonysDev\Pkuatia\Core\Responses\RRetEnviEventoDe;
use IonysDev\Pkuatia\Validacion\CatalogoCampos;
use IonysDev\Pkuatia\Validacion\CatalogoValidaciones;
use stdClass;
use Throwable;

/**
 * Lectura de una respuesta del SIFEN guardada como XML (la respuesta SOAP cruda o solo su elemento) con las clases de
 * respuesta de PKuatia, y sus resultados como filas: cada código con su estado y el ámbito al que se refiere (el DE, un
 * evento del sobre, un DE del lote). Nuevo en 0.3.2 (Fase E, E5).
 *
 * @internal Ver Comando.
 */
final class Respuestas
{
    /**
     * La respuesta como objeto de PKuatia (RRetEnviDe, RResEnviConsDe…), armada con FromSifenResponseObject() desde el
     * mismo objeto que entregaría SoapClient.
     *
     * @throws ErrorDeUso Si la clase de respuesta no la puede leer.
     */
    public static function leer(DocumentoXml $documento): RespuestaSifen
    {
        $nombre = $documento->elemento->localName;
        $clase = DocumentoXml::RESPUESTAS[$nombre][0];
        try {
            $respuesta = $clase::FromSifenResponseObject(self::objeto($documento->elemento));
        } catch (Throwable $e) {
            throw new ErrorDeUso("No se pudo leer la respuesta $nombre: " . $e->getMessage());
        }
        if (!$respuesta instanceof RespuestaSifen) {
            throw new ErrorDeUso("No se pudo leer la respuesta $nombre.");
        }
        return $respuesta;
    }

    /**
     * El elemento de respuesta como lo decodifica ext/soap sin WSDL, que es lo que reciben las clases de respuesta: un
     * stdClass con una propiedad por hijo, las hojas como texto (con las entidades ya decodificadas: xContenDE queda como
     * el XML escapado que trae) y los elementos repetidos como arreglo. Comprobado contra SoapClient en todas las
     * capturas de tests/Resources/sifen/respuestas-ws.
     */
    public static function objeto(DOMElement $elemento): stdClass
    {
        $valor = self::valor($elemento);
        return $valor instanceof stdClass ? $valor : new stdClass();
    }

    /**
     * Los resultados de la respuesta: uno por código (gResProc) del DE, de cada evento o de cada DE del lote, más el
     * del lote en la consulta de lote; en las demás operaciones, el código principal.
     *
     * @return list<array{ambito: ?string, estado: ?EstadoResultado, codigo: ?string, mensaje: ?string}>
     */
    public static function resultados(RespuestaSifen $respuesta): array
    {
        $principal = ['ambito' => null, 'estado' => null, 'codigo' => $respuesta->getCodigo(), 'mensaje' => $respuesta->getMensaje()];
        if ($respuesta instanceof RRetEnviDe) {
            $cdc = $respuesta->getCdc();
            $filas = self::motivos($respuesta->getMotivos(), $cdc !== null ? "DE $cdc" : null, $respuesta->getEstado());
            return $filas !== [] ? $filas : [$principal];
        }
        if ($respuesta instanceof RRetEnviEventoDe) {
            $filas = [];
            foreach ($respuesta->getResultados() as $evento) {
                $id = $evento->getIdEvento();
                array_push($filas, ...self::motivos($evento->getMotivos(), $id !== null ? "evento $id" : 'evento', $evento->getEstado()));
            }
            return $filas !== [] ? $filas : [$principal];
        }
        if ($respuesta instanceof RResEnviConsLoteDe) {
            $filas = [['ambito' => 'lote'] + $principal];
            foreach ($respuesta->getDocumentos() as $documento) {
                $cdc = $documento->getCdc();
                array_push($filas, ...self::motivos($documento->getMotivos(), $cdc !== null ? "DE $cdc" : 'DE', $documento->getEstado()));
            }
            return $filas;
        }
        return [$principal];
    }

    /**
     * Los resultados rechazados como errores y los aprobados con observación como advertencias, con las mismas claves que
     * Formato::error(): el código y el mensaje del SIFEN, el campo del MT y el método de PKuatia según el catálogo, y la
     * regla del MT como sugerencia. Un resultado sin estado propio (consultas, lote) es error si la operación no fue
     * exitosa.
     *
     * @return array{errores: list<array<string, mixed>>, advertencias: list<array<string, mixed>>}
     */
    public static function problemas(RespuestaSifen $respuesta): array
    {
        $res = ['errores' => [], 'advertencias' => []];
        foreach (self::resultados($respuesta) as $fila) {
            $estado = $fila['estado'] ?? ($respuesta->esExitosa() ? EstadoResultado::Aprobado : EstadoResultado::Rechazado);
            if ($estado === EstadoResultado::Aprobado) {
                continue;
            }
            $info = $fila['codigo'] !== null ? CatalogoValidaciones::describir($fila['codigo']) : null;
            $campoMT = $info !== null ? Formato::campoDeValidacion($info) : null;
            $res[$estado === EstadoResultado::Rechazado ? 'errores' : 'advertencias'][] = [
              'origen' => 'respuesta',
              'codigo' => $fila['codigo'],
              'campoMT' => $campoMT,
              'elemento' => $campoMT !== null ? CatalogoCampos::porId($campoMT)?->getElemento() : null,
              'ruta' => $fila['ambito'],
              'linea' => null,
              'mensaje' => $fila['mensaje'] ?? $info?->mensaje ?? 'Sin mensaje.',
              'metodo' => Formato::metodo($campoMT),
              'sugerencia' => $info !== null && $info->observacion !== '' ? 'Regla del MT: ' . $info->observacion : null,
              'valor' => null,
            ];
        }
        return $res;
    }

    /**
     * @param list<GResProc> $motivos
     *
     * @return list<array{ambito: ?string, estado: ?EstadoResultado, codigo: ?string, mensaje: ?string}>
     */
    private static function motivos(array $motivos, ?string $ambito, ?EstadoResultado $estado): array
    {
        $filas = [];
        foreach ($motivos as $motivo) {
            $filas[] = ['ambito' => $ambito, 'estado' => $estado, 'codigo' => $motivo->getCodigo(), 'mensaje' => $motivo->getMensaje()];
        }
        return $filas;
    }

    private static function valor(DOMElement $elemento): stdClass|string
    {
        $hijos = [];
        foreach ($elemento->childNodes as $hijo) {
            if ($hijo instanceof DOMElement) {
                $hijos[] = $hijo;
            }
        }
        if ($hijos === []) {
            return $elemento->textContent;
        }
        $objeto = new stdClass();
        foreach ($hijos as $hijo) {
            $nombre = $hijo->localName;
            $valor = self::valor($hijo);
            if (!property_exists($objeto, $nombre)) {
                $objeto->{$nombre} = $valor;
            } elseif (is_array($objeto->{$nombre})) {
                $objeto->{$nombre}[] = $valor;
            } else {
                $objeto->{$nombre} = [$objeto->{$nombre}, $valor];
            }
        }
        return $objeto;
    }
}
