<?php

namespace IonysDev\Pkuatia\Cli;

use DOMDocument;
use DOMElement;
use IonysDev\Pkuatia\Core\Responses\RResEnviConsArchivoRUC;
use IonysDev\Pkuatia\Core\Responses\RResEnviConsDe;
use IonysDev\Pkuatia\Core\Responses\RResEnviConsLoteDe;
use IonysDev\Pkuatia\Core\Responses\RResEnviConsRUC;
use IonysDev\Pkuatia\Core\Responses\RResEnviLoteDe;
use IonysDev\Pkuatia\Core\Responses\RRetEnviDe;
use IonysDev\Pkuatia\Core\Responses\RRetEnviEventoDe;

/**
 * El XML que recibe un comando, leído y clasificado: un rDE, un sobre de eventos (gGroupGesEve o un rGesEve suelto) o la
 * respuesta de un web service del SIFEN. Reconoce el documento como raíz o dentro de otro XML: el sobre SOAP de rEnviDe
 * (rDE), el de rEnviEventoDe (gGroupGesEve) o el de una respuesta capturada con SoapClient::__getLastResponse().
 * Siempre con LIBXML_NONET: nunca resuelve nada por red. Nuevo en 0.3.2 (Fase E, E5).
 *
 * @internal Ver Comando.
 */
final class DocumentoXml
{
    public const RDE = 'rDE';
    public const EVENTOS = 'eventos';
    public const RESPUESTA = 'respuesta';

    /** Espacio de nombres de los XSD del SIFEN. */
    public const NS_SIFEN = 'http://ekuatia.set.gov.py/sifen/xsd';
    /** Espacio de nombres de la firma XML (Signature). */
    public const NS_FIRMA = 'http://www.w3.org/2000/09/xmldsig#';

    /**
     * Elemento de respuesta de cada web service (MT §12, capturas de tests/Resources/sifen/respuestas-ws) => clase de
     * respuesta de PKuatia y operación.
     *
     * @var array<string, array{0: class-string, 1: string}>
     */
    public const RESPUESTAS = [
      'rRetEnviDe' => [RRetEnviDe::class, 'recepción de un DE'],
      'rResEnviLoteDe' => [RResEnviLoteDe::class, 'recepción de un lote'],
      'rResEnviConsLoteDe' => [RResEnviConsLoteDe::class, 'consulta de un lote'],
      'rEnviConsDeResponse' => [RResEnviConsDe::class, 'consulta de un DE'],
      'rResEnviConsRUC' => [RResEnviConsRUC::class, 'consulta de un RUC'],
      'rRetEnviEventoDe' => [RRetEnviEventoDe::class, 'recepción de eventos'],
      'rResEnviConsArchivoRUC' => [RResEnviConsArchivoRUC::class, 'consulta del archivo de RUC'],
    ];

    private function __construct(
        public readonly string $tipo,
        public readonly DOMElement $elemento,
        public readonly string $xml,
    ) {
    }

    /**
     * Contenido del archivo, o de la entrada si la ruta es "-".
     *
     * @param resource $entrada
     *
     * @throws ErrorDeUso Si el archivo no existe, es una carpeta, no se puede leer o está vacío.
     */
    public static function leer(string $ruta, $entrada): string
    {
        if ($ruta === '-') {
            $contenido = stream_get_contents($entrada);
            $origen = 'La entrada estándar';
            $vacio = 'vacía';
        } else {
            if (is_dir($ruta)) {
                throw new ErrorDeUso("\"$ruta\" es una carpeta, no un archivo XML.");
            }
            if (!is_file($ruta)) {
                throw new ErrorDeUso("No existe el archivo \"$ruta\".");
            }
            $contenido = @file_get_contents($ruta);
            $origen = "El archivo \"$ruta\"";
            $vacio = 'vacío';
        }
        if ($contenido === false) {
            throw new ErrorDeUso("$origen no se pudo leer.");
        }
        if (trim($contenido) === '') {
            throw new ErrorDeUso("$origen está $vacio.");
        }
        return $contenido;
    }

    /**
     * @throws XmlMalFormado Si el contenido no es XML bien formado.
     * @throws ErrorDeUso    Si no es un rDE, un sobre de eventos ni una respuesta del SIFEN, o si trae varios rDE.
     */
    public static function detectar(string $xml): self
    {
        $doc = new DOMDocument();
        $doc->preserveWhiteSpace = true;
        $previo = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $leido = $doc->loadXML($xml, LIBXML_NONET);
        $errores = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($previo);
        $raiz = $leido ? $doc->documentElement : null;
        if ($raiz === null) {
            $primero = $errores[0] ?? null;
            throw new XmlMalFormado('El XML está mal formado' . ($primero !== null ? " (línea {$primero->line}): " . trim($primero->message) : '.'));
        }

        $nombre = $raiz->localName;
        if ($nombre === 'rDE') {
            return new self(self::RDE, $raiz, $xml);
        }
        if ($nombre === 'gGroupGesEve' || $nombre === 'rGesEve') {
            return new self(self::EVENTOS, $raiz, $xml);
        }
        if (isset(self::RESPUESTAS[$nombre])) {
            return new self(self::RESPUESTA, $raiz, $xml);
        }
        if ($nombre === 'Envelope') {
            $cuerpo = self::primerHijo(self::primerHijo($raiz, 'Body'));
            if ($cuerpo !== null && isset(self::RESPUESTAS[$cuerpo->localName])) {
                return new self(self::RESPUESTA, $cuerpo, $xml);
            }
        }
        // Un rDE o un sobre dentro de otro XML (los sobres SOAP de rEnviDe y rEnviEventoDe).
        $rdes = $doc->getElementsByTagNameNS('*', 'rDE');
        $sobres = $doc->getElementsByTagNameNS('*', 'gGroupGesEve');
        if ($rdes->length > 1) {
            throw new ErrorDeUso("El XML trae {$rdes->length} rDE: pasar uno por vez.");
        }
        $rde = $rdes->item(0);
        $sobre = $sobres->item(0);
        if ($rde instanceof DOMElement && $sobre === null) {
            return self::extraido(self::RDE, $rde);
        }
        if ($sobre instanceof DOMElement && $rde === null) {
            return self::extraido(self::EVENTOS, $sobre);
        }
        throw new ErrorDeUso("El XML (raíz $nombre) no es un rDE, un sobre de eventos (gGroupGesEve) ni una respuesta del SIFEN.");
    }

    /**
     * Una línea que identifica el documento: "rDE (Factura electrónica, CDC …)", "sobre de eventos (1 evento: rGeVeCan)"
     * o "respuesta del SIFEN (rRetEnviDe: recepción de un DE)".
     */
    public function descripcion(): string
    {
        if ($this->tipo === self::RDE) {
            $detalle = [];
            $tipo = $this->elemento->getElementsByTagNameNS('*', 'dDesTiDE')->item(0);
            if ($tipo !== null && trim($tipo->textContent) !== '') {
                $detalle[] = trim($tipo->textContent);
            }
            $de = self::primerHijo($this->elemento, 'DE');
            if ($de !== null && $de->getAttribute('Id') !== '') {
                $detalle[] = 'CDC ' . $de->getAttribute('Id');
            }
            return 'rDE' . ($detalle !== [] ? ' (' . implode(', ', $detalle) . ')' : '');
        }
        if ($this->tipo === self::EVENTOS) {
            $eventos = $this->eventos();
            $cantidad = count($eventos) === 1 ? '1 evento' : count($eventos) . ' eventos';
            $lista = $eventos !== [] ? ': ' . implode(', ', $eventos) : '';
            return ($this->elemento->localName === 'rGesEve' ? 'evento suelto' : 'sobre de eventos') . " ($cantidad$lista)";
        }
        return 'respuesta del SIFEN (' . $this->elemento->localName . ': ' . self::RESPUESTAS[$this->elemento->localName][1] . ')';
    }

    /**
     * El sobre de eventos para validar contra siRecepEvento_v150.xsd: el XML tal como vino o, si es un rGesEve suelto,
     * envuelto en un gGroupGesEve (el XSD solo declara la raíz del sobre).
     */
    public function sobreDeEventos(): string
    {
        if ($this->elemento->localName !== 'rGesEve') {
            return $this->xml;
        }
        $doc = new DOMDocument('1.0', 'UTF-8');
        $sobre = $doc->createElementNS(self::NS_SIFEN, 'gGroupGesEve');
        $doc->appendChild($sobre);
        $sobre->appendChild($doc->importNode($this->elemento, true));
        return (string) $doc->saveXML();
    }

    /** @return list<string> Tipo de cada evento del sobre (rGeVeCan, rGeVeTr…), en orden. */
    private function eventos(): array
    {
        $res = [];
        foreach ($this->elemento->getElementsByTagNameNS('*', 'gGroupTiEvt') as $grupo) {
            $evento = $grupo instanceof DOMElement ? self::primerHijo($grupo) : null;
            $res[] = $evento !== null ? $evento->localName : '?';
        }
        return $res;
    }

    /**
     * El elemento como documento propio, para validarlo o verificar su firma: su XML tal como está en el documento (sin
     * reserializar con importNode(), que renombra los espacios de nombres de la firma y la invalida) o, si hereda el
     * espacio de nombres de un ancestro que no declara, su forma canónica, que lo declara.
     */
    private static function extraido(string $tipo, DOMElement $elemento): self
    {
        $documento = $elemento->ownerDocument;
        foreach ([$documento?->saveXML($elemento), $elemento->C14N()] as $xml) {
            $doc = self::cargar(is_string($xml) ? $xml : '');
            $raiz = $doc?->documentElement;
            if ($raiz instanceof DOMElement && $raiz->namespaceURI === $elemento->namespaceURI) {
                return new self($tipo, $raiz, (string) $xml);
            }
        }
        throw new ErrorDeUso("No se pudo extraer {$elemento->localName} del XML.");
    }

    /** El XML cargado con LIBXML_NONET y los errores de libxml retenidos, o null si no es XML bien formado. */
    private static function cargar(string $xml): ?DOMDocument
    {
        if ($xml === '') {
            return null;
        }
        $doc = new DOMDocument();
        $doc->preserveWhiteSpace = true;
        $previo = libxml_use_internal_errors(true);
        $leido = $doc->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previo);
        return $leido ? $doc : null;
    }

    /** Primer elemento hijo (con ese nombre local, si se indica), o null. */
    public static function primerHijo(?DOMElement $padre, ?string $nombre = null): ?DOMElement
    {
        if ($padre === null) {
            return null;
        }
        foreach ($padre->childNodes as $hijo) {
            if ($hijo instanceof DOMElement && ($nombre === null || $hijo->localName === $nombre)) {
                return $hijo;
            }
        }
        return null;
    }
}
