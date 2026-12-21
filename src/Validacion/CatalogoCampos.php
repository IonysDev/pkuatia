<?php

namespace IonysDev\Pkuatia\Validacion;

/**
 * Catálogo de campos: qué clase, propiedad, setter y getter de src/Core/Fields representan cada elemento del DE y del
 * sobre de eventos, con su ID del Manual Técnico. Nuevo en 0.3.2 (Fase E, paso E3; evaluación §11.2 punto 2).
 *
 * Los datos viven en src/Resources/codigos/campos.php, generado por tools/generar-catalogo-campos.php desde la reflexión
 * sobre src/Core/Fields cruzada con elementos-de.php y elementos-evento.php (por padre y nombre de elemento) y
 * campos-metodos.php. Cada consulta devuelve InfoCampo. Longitud y ocurrencia siguen el criterio conservador XSD↔MT
 * (ver InfoCampo); la ocurrencia del XSD está aparte, en InfoCampo::getOcurrenciaXsd().
 *
 * Ambigüedades: un ID del MT identifica un solo campo, pero un mismo nombre de elemento aparece en el DE y en los
 * eventos (dNumTim es C004 en gTimb y GEI002 en rGeVeInu), en varios eventos ("Id", "mOtEve") o en varios grupos del DE
 * (dCodInt es E701 en gCamItem y EA797 en gGrupPolSeg). porElemento() sin $padre devuelve null en esos casos, nunca el
 * campo de otro contexto; ocurrenciasElemento() los lista todos.
 *
 * Uso típico: `CatalogoCampos::porId('E701')?->getSetter()` → "setDCodInt".
 */
final class CatalogoCampos
{
    private const ARCHIVO = __DIR__ . '/../Resources/codigos/campos.php';

    /** @var list<InfoCampo>|null */
    private static ?array $campos = null;

    /** @var array<string, int>|null ID del MT => posición en $campos (-1 si el ID se repite) */
    private static ?array $porId = null;

    /** @var list<string>|null Texto normalizado de cada campo para buscar(), en el orden de $campos */
    private static ?array $textos = null;

    /**
     * El campo con ese ID del MT (p. ej. "E701", "GEC002", "EA797"). Si el ID no está y termina en una letra minúscula
     * (variante de una validación, p. ej. "E701a"), prueba con el ID base. Null si ninguna propiedad lo representa: el ID
     * no existe, es la raíz de un documento (GDE000) o un elemento que PKuatia no modela como propiedad (GDE008, la firma
     * de cada evento, que agrega SignHelper::SignEvents()).
     */
    public static function porId(string $idMT): ?InfoCampo
    {
        self::cargar();
        $id = trim($idMT);
        $posicion = self::$porId[$id] ?? self::$porId[(string) preg_replace('/[a-z]$/', '', $id)] ?? null;
        return $posicion !== null && $posicion >= 0 ? self::$campos[$posicion] : null;
    }

    /**
     * El campo de un elemento (o atributo) del XML. $padre lo ubica y puede ser el elemento que lo contiene ("gCamItem",
     * "rGeVeCan"), el tipo complejo del XSD ("tgCamItem", "trGeVeCan") o la clase que lo representa ("GCamItem" o el
     * nombre completo); se compara sin distinguir mayúsculas. Sin $padre devuelve el campo solo si el nombre es único;
     * si el nombre se repite (en el DE y en los eventos, o en varios grupos) devuelve null: ver ocurrenciasElemento().
     * El nombre del elemento se busca exacto y, si no aparece, sin distinguir mayúsculas.
     */
    public static function porElemento(string $elemento, ?string $padre = null): ?InfoCampo
    {
        $ocurrencias = self::ocurrenciasElemento($elemento, $padre);
        return count($ocurrencias) === 1 ? $ocurrencias[0] : null;
    }

    /**
     * Todos los campos de un elemento, en el orden del catálogo (DE primero, luego eventos; dentro de cada documento, por
     * línea del XSD); con $padre, solo los de ese padre (elemento, tipo o clase, como en porElemento()).
     *
     * @return list<InfoCampo>
     */
    public static function ocurrenciasElemento(string $elemento, ?string $padre = null): array
    {
        self::cargar();
        $nombre = trim($elemento);
        $exactos = array_values(array_filter(self::$campos, static fn (InfoCampo $c): bool => $c->getElemento() === $nombre));
        if ($exactos === []) {
            $exactos = array_values(array_filter(self::$campos, static fn (InfoCampo $c): bool => strcasecmp($c->getElemento(), $nombre) === 0));
        }
        if ($padre === null) {
            return $exactos;
        }
        $padre = ltrim(trim($padre), '\\');
        return array_values(array_filter($exactos, static function (InfoCampo $c) use ($padre): bool {
            $clase = $c->getClase();
            $corta = substr($clase, (int) strrpos($clase, '\\') + 1);
            foreach ([$c->getElementoPadre(), (string) $c->getPadre(), $clase, $corta] as $candidato) {
                if (strcasecmp($candidato, $padre) === 0) {
                    return true;
                }
            }
            return false;
        }));
    }

    /**
     * Campos cuyo ID, elemento, propiedad, clase, setter, método del builder o descripción contienen todas las palabras
     * de $texto, sin distinguir mayúsculas ni acentos ("código interno", "CODIGO INTERNO" y "codigo interno" dan lo
     * mismo). En el orden del catálogo; vacío si $texto no tiene palabras.
     *
     * @return list<InfoCampo>
     */
    public static function buscar(string $texto): array
    {
        self::cargar();
        $palabras = array_values(array_filter(preg_split('/[^a-z0-9]+/', self::normalizarTexto($texto)) ?: [], static fn (string $p): bool => $p !== ''));
        if ($palabras === []) {
            return [];
        }
        $res = [];
        foreach (self::$textos as $i => $haystack) {
            foreach ($palabras as $palabra) {
                if (!str_contains($haystack, $palabra)) {
                    continue 2;
                }
            }
            $res[] = self::$campos[$i];
        }
        return $res;
    }

    /**
     * Todos los campos: DE primero (por línea de DE_v150.xsd), luego el sobre de eventos.
     *
     * @return list<InfoCampo>
     */
    public static function todos(): array
    {
        self::cargar();
        return self::$campos;
    }

    /**
     * Campos cuya propiedad, setter o getter no siguen la regla de nombres sobre el elemento (dXxx → $dXxx, setDXxx(),
     * getDXxx()); InfoCampo::getExcepcion() dice por qué (otra grafía, sin setter…).
     *
     * @return list<InfoCampo>
     */
    public static function excepcionesDeNombres(): array
    {
        self::cargar();
        return array_values(array_filter(self::$campos, static fn (InfoCampo $c): bool => !$c->sigueReglaDeNombres()));
    }

    private static function cargar(): void
    {
        if (self::$campos !== null) {
            return;
        }
        $datos = require self::ARCHIVO;
        $excepciones = [];
        foreach ($datos['excepciones'] as $x) {
            $excepciones[$x['clase'] . '::' . $x['propiedad'] . '::' . $x['elemento']] = $x['detalle'];
        }
        $campos = [];
        $porId = [];
        $textos = [];
        foreach ($datos['campos'] as $i => $e) {
            $campos[] = InfoCampo::desdeCatalogo($e, $excepciones[$e['clase'] . '::' . $e['propiedad'] . '::' . $e['elemento']] ?? null);
            if ($e['campoMT'] !== null) {
                // Un ID repetido (no pasa con los datos de hoy: lo controla CatalogoCamposTest) no devuelve ninguno.
                $porId[$e['campoMT']] = isset($porId[$e['campoMT']]) ? -1 : $i;
            }
            $corta = substr($e['clase'], (int) strrpos($e['clase'], '\\') + 1);
            $textos[] = self::normalizarTexto(implode(' ', [$e['campoMT'], $e['elemento'], $e['propiedad'], $corta, $e['setter'], $e['metodoBuilder'], $e['descripcion']]));
        }
        self::$campos = $campos;
        self::$porId = $porId;
        self::$textos = $textos;
    }

    /** Minúsculas y sin acentos, sin mbstring (la librería no lo exige). */
    private static function normalizarTexto(string $texto): string
    {
        static $mapa = [
          'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a', 'ã' => 'a', 'Á' => 'a', 'À' => 'a', 'Ä' => 'a', 'Â' => 'a', 'Ã' => 'a',
          'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e', 'É' => 'e', 'È' => 'e', 'Ë' => 'e', 'Ê' => 'e',
          'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i', 'Í' => 'i', 'Ì' => 'i', 'Ï' => 'i', 'Î' => 'i',
          'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o', 'õ' => 'o', 'Ó' => 'o', 'Ò' => 'o', 'Ö' => 'o', 'Ô' => 'o', 'Õ' => 'o',
          'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u', 'Ú' => 'u', 'Ù' => 'u', 'Ü' => 'u', 'Û' => 'u',
          'ñ' => 'n', 'Ñ' => 'n', 'ç' => 'c', 'Ç' => 'c',
        ];
        return strtolower(strtr($texto, $mapa));
    }
}
