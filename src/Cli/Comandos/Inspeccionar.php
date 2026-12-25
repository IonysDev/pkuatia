<?php

namespace IonysDev\Pkuatia\Cli\Comandos;

use DOMElement;
use IonysDev\Pkuatia\Cli\Aplicacion;
use IonysDev\Pkuatia\Cli\Argumentos;
use IonysDev\Pkuatia\Cli\Comando;
use IonysDev\Pkuatia\Cli\DocumentoXml;
use IonysDev\Pkuatia\Cli\ErrorDeUso;
use IonysDev\Pkuatia\Cli\Formato;
use IonysDev\Pkuatia\Cli\Respuestas;
use IonysDev\Pkuatia\Cli\Salida;
use IonysDev\Pkuatia\Cli\XmlMalFormado;
use IonysDev\Pkuatia\Validacion\CatalogoCampos;
use IonysDev\Pkuatia\Validacion\CatalogoValidaciones;
use IonysDev\Pkuatia\Validacion\InfoCampo;
use IonysDev\Pkuatia\Validacion\InfoElemento;

/**
 * pkuatia inspeccionar <xml>: los campos presentes en un rDE o en un sobre de eventos, cada uno con su ID del MT
 * (catálogo de campos de E3) y su valor; para una respuesta del SIFEN, lo que PKuatia lee de ella (toArray()) y la
 * descripción de cada código según el catálogo de validaciones. Nuevo en 0.3.2 (Fase E, E5).
 *
 * @internal Ver Comando.
 */
final class Inspeccionar implements Comando
{
    public function nombre(): string
    {
        return 'inspeccionar';
    }

    public function uso(): string
    {
        return 'inspeccionar <xml> [--json]';
    }

    public function resumen(): string
    {
        return 'Muestra los campos de un rDE o de un sobre de eventos con su ID del MT, o lo que dice una respuesta del SIFEN.';
    }

    public function descripcion(): string
    {
        return <<<'TXT'
            Recorre el XML y muestra:
              - rDE o sobre de eventos: cada elemento y atributo presente, con su ID del MT (p. ej. dNumTim (C004)) y su
                valor, como un árbol; la firma (Signature) se resume en una línea.
              - Respuesta del SIFEN: lo que PKuatia lee de ella (código, mensaje, estado, CDC, motivos…) y la descripción
                de cada código según el catálogo de validaciones (regla, campo del MT y método de PKuatia).
            No valida: para eso, pkuatia validar.

            Opciones:
              --json  Salida en JSON: campos (ruta, elemento, campoMT, valor y método de PKuatia) o, para una respuesta,
                      respuesta y codigos.

            Código de salida: 0 si se pudo leer, 2 uso incorrecto, archivo ilegible o XML mal formado.

            Ejemplos:
              pkuatia inspeccionar factura-firmada.xml
              pkuatia inspeccionar respuesta-envio.xml --json
            TXT;
    }

    public function opciones(): array
    {
        return [];
    }

    public function ejecutar(Argumentos $argumentos, $entrada): Salida
    {
        $archivo = $argumentos->archivo($this->nombre());
        $xml = DocumentoXml::leer($archivo, $entrada);
        try {
            $documento = DocumentoXml::detectar($xml);
        } catch (XmlMalFormado $e) {
            throw new ErrorDeUso($e->getMessage(), 0, $e);
        }
        $cabecera = 'Archivo: ' . ($archivo === '-' ? '(entrada estándar)' : $archivo) . "\n"
          . 'Documento: ' . $documento->descripcion() . "\n";
        $datos = ['comando' => $this->nombre(), 'archivo' => $archivo, 'tipo' => $documento->tipo, 'documento' => $documento->descripcion()];

        if ($documento->tipo === DocumentoXml::RESPUESTA) {
            $respuesta = Respuestas::leer($documento);
            $codigos = [];
            foreach (Respuestas::resultados($respuesta) as $fila) {
                $info = $fila['codigo'] !== null ? CatalogoValidaciones::describir($fila['codigo']) : null;
                if ($info !== null && !isset($codigos[$info->codigo])) {
                    $codigos[$info->codigo] = Formato::validacion($info);
                }
            }
            $datos['respuesta'] = $respuesta->toArray();
            $datos['codigos'] = array_values($codigos);
            $texto = $cabecera . "\n" . self::arbol($datos['respuesta'], '');
            if ($codigos !== []) {
                $texto .= "\nCódigos según el catálogo (" . count($codigos) . "):\n";
                foreach ($codigos as $c) {
                    $texto .= self::textoCodigo($c);
                }
            }
            return new Salida(Aplicacion::SIN_ERRORES, $datos, $texto);
        }

        $documentoCatalogo = $documento->tipo === DocumentoXml::RDE ? 'de' : 'evento';
        $campos = [];
        $lineas = [];
        self::recorrer($documento->elemento, null, $documento->elemento->localName, 0, $documentoCatalogo, $campos, $lineas);
        $datos['campos'] = $campos;
        $texto = $cabecera . 'Campos: ' . count($campos) . "\n\n" . implode("\n", $lineas) . "\n";
        return new Salida(Aplicacion::SIN_ERRORES, $datos, $texto);
    }

    /**
     * @param list<array<string, mixed>> $campos
     * @param list<string>               $lineas
     */
    private static function recorrer(DOMElement $elemento, ?string $padre, string $ruta, int $nivel, string $documento, array &$campos, array &$lineas): void
    {
        $nombre = $elemento->localName;
        $sangria = str_repeat('  ', $nivel);
        if ($elemento->namespaceURI === DocumentoXml::NS_FIRMA) {
            $resumen = self::resumenFirma($elemento);
            $campos[] = ['ruta' => $ruta, 'elemento' => $nombre, 'campoMT' => null, 'valor' => $resumen, 'metodo' => null];
            $lineas[] = "$sangria$nombre = $resumen";
            return;
        }

        $campoMT = self::campoMT($nombre, $padre, $documento);
        $hijos = [];
        foreach ($elemento->childNodes as $hijo) {
            if ($hijo instanceof DOMElement) {
                $hijos[] = $hijo;
            }
        }
        $valor = $hijos === [] ? trim($elemento->textContent) : null;
        $campos[] = ['ruta' => $ruta, 'elemento' => $nombre, 'campoMT' => $campoMT, 'valor' => $valor, 'metodo' => Formato::metodo($campoMT)];
        $lineas[] = $sangria . $nombre . ($campoMT !== null ? " ($campoMT)" : '') . ($valor !== null ? ' = ' . Formato::texto($valor) : '');

        foreach ($elemento->attributes ?? [] as $atributo) {
            if ($atributo->namespaceURI !== null) {
                continue;
            }
            $id = self::campoMT($atributo->name, $nombre, $documento);
            $campos[] = ['ruta' => "$ruta.@{$atributo->name}", 'elemento' => '@' . $atributo->name, 'campoMT' => $id, 'valor' => $atributo->value, 'metodo' => Formato::metodo($id)];
            $lineas[] = "$sangria  @{$atributo->name}" . ($id !== null ? " ($id)" : '') . ' = ' . Formato::texto($atributo->value);
        }

        $total = [];
        foreach ($hijos as $hijo) {
            $total[$hijo->localName] = ($total[$hijo->localName] ?? 0) + 1;
        }
        $vistos = [];
        foreach ($hijos as $hijo) {
            $n = $hijo->localName;
            $vistos[$n] = ($vistos[$n] ?? 0) + 1;
            $tramo = $n . ($total[$n] > 1 ? '[' . $vistos[$n] . ']' : '');
            self::recorrer($hijo, $nombre, "$ruta.$tramo", $nivel + 1, $documento, $campos, $lineas);
        }
    }

    /**
     * ID del MT de un elemento o atributo según su padre: primero el catálogo de campos (E3), filtrado por documento;
     * si no lo resuelve, el catálogo de elementos del XSD (el del DE si el ID es único, campoMTEvento() en los eventos).
     */
    private static function campoMT(string $nombre, ?string $padre, string $documento): ?string
    {
        if ($padre !== null) {
            $ids = array_unique(array_filter(array_map(
                static fn (InfoCampo $c): ?string => $c->getDocumento() === $documento ? $c->getCampoMT() : null,
                CatalogoCampos::ocurrenciasElemento($nombre, $padre),
            ), static fn (?string $id): bool => $id !== null));
            if (count($ids) === 1) {
                return array_values($ids)[0];
            }
        }
        if ($documento === 'evento') {
            return CatalogoValidaciones::campoMTEvento($nombre, $padre);
        }
        $ids = array_unique(array_filter(array_map(
            static fn (InfoElemento $e): ?string => $e->campoMT,
            CatalogoValidaciones::ocurrenciasElemento($nombre),
        ), static fn (?string $id): bool => $id !== null && $id !== ''));
        return count($ids) === 1 ? array_values($ids)[0] : null;
    }

    /** "firma XMLDSig de #<Id> (rsa-sha256), certificado CN=…". */
    private static function resumenFirma(DOMElement $firma): string
    {
        $referencia = $firma->getElementsByTagNameNS(DocumentoXml::NS_FIRMA, 'Reference')->item(0);
        $metodo = $firma->getElementsByTagNameNS(DocumentoXml::NS_FIRMA, 'SignatureMethod')->item(0);
        $partes = ['firma XMLDSig'];
        if ($referencia instanceof DOMElement) {
            $partes[0] .= ' de ' . $referencia->getAttribute('URI');
        }
        if ($metodo instanceof DOMElement) {
            $partes[0] .= ' (' . Formato::algoritmo($metodo->getAttribute('Algorithm')) . ')';
        }
        $partes[] = 'verificarla con pkuatia verificar-firma';
        return implode('; ', $partes);
    }

    /** @param array<array-key, mixed> $datos */
    private static function arbol(array $datos, string $sangria): string
    {
        $texto = '';
        foreach ($datos as $clave => $valor) {
            if (is_int($clave) && is_array($valor) && $valor !== []) {
                // Elemento de una lista con claves: "- codigo: 0260" y las demás claves alineadas debajo.
                $texto .= $sangria . '- ' . substr(self::arbol($valor, $sangria . '  '), strlen($sangria) + 2);
                continue;
            }
            $etiqueta = is_int($clave) ? '- ' : "$clave: ";
            if (is_array($valor) && $valor !== []) {
                $texto .= $sangria . rtrim($etiqueta) . "\n" . self::arbol($valor, $sangria . '  ');
            } else {
                $texto .= $sangria . $etiqueta . (is_array($valor) ? '(ninguno)' : Formato::texto($valor)) . "\n";
            }
        }
        return $texto;
    }

    /** @param array<string, mixed> $c Una fila de Formato::validacion(). */
    private static function textoCodigo(array $c): string
    {
        $texto = '  ' . $c['codigo'] . ($c['id'] !== null ? ' · ' . $c['id'] : '') . ' (' . Codigo::estado($c['estado']) . '): ' . Formato::texto($c['mensaje']) . "\n";
        if ($c['regla'] !== null) {
            $texto .= '    Regla: ' . Formato::texto($c['regla']) . "\n";
        }
        if ($c['campoMT'] !== null) {
            $texto .= '    Campo: ' . $c['campoMT'] . ($c['elemento'] !== null ? ' (' . $c['elemento'] . ')' : '') . "\n";
        }
        if ($c['metodo'] !== null) {
            $texto .= '    Método: ' . $c['metodo'] . "\n";
        }
        return $texto;
    }
}
