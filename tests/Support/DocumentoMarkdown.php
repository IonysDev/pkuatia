<?php

namespace IonysDev\Pkuatia\Tests\Support;

/**
 * Lectura mínima de un archivo Markdown para los doc-tests (Fase E, E7: README; E8 la reusa para AGENTS.md): los
 * bloques de código cercados, los enlaces y el código en línea fuera de esos bloques, y las anclas de los encabezados
 * tal como las calcula GitHub. No es un parser de CommonMark: cubre lo que usan los documentos del repositorio.
 */
final class DocumentoMarkdown
{
    /** Línea que marca un bloque copiado de una receta (la escribe y la lee tools/sincronizar-readme.php). */
    private const MARCA_RECETA = '/^<!-- receta: (\S+) -->$/';

    /** @var list<string> */
    private array $lineas;

    /** @var list<array{lenguaje: string, codigo: string, linea: int, receta: ?string}> */
    private array $bloques = [];

    /** @var array<int, true> Índices (desde 0) de las líneas que están dentro de un bloque de código o lo abren o cierran. */
    private array $enBloque = [];

    public function __construct(string $contenido)
    {
        $this->lineas = explode("\n", str_replace("\r\n", "\n", $contenido));
        $this->leerBloques();
    }

    public static function desdeArchivo(string $archivo): self
    {
        $contenido = file_get_contents($archivo);
        if ($contenido === false) {
            throw new \RuntimeException("No se pudo leer $archivo.");
        }
        return new self($contenido);
    }

    /**
     * Los bloques de código cercados (```), en orden.
     *
     * @return list<array{lenguaje: string, codigo: string, linea: int, receta: ?string}> El lenguaje de la apertura
     *         (vacío si no tiene), el código con LF y sin la sangría de la apertura, la línea de la apertura (desde 1) y,
     *         si la línea anterior es una marca <!-- receta: … -->, la ruta de la receta.
     */
    public function bloques(): array
    {
        return $this->bloques;
    }

    /**
     * Los destinos de los enlaces e imágenes (`[texto](destino)`) fuera de los bloques y del código en línea.
     *
     * @return list<array{destino: string, linea: int}>
     */
    public function enlaces(): array
    {
        $enlaces = [];
        foreach ($this->lineasDeTexto() as $n => $linea) {
            $sinCodigo = (string) preg_replace('/`[^`]*`/', '', $linea);
            if (preg_match_all('/\]\(\s*<?([^)\s>]+)>?(?:\s+"[^"]*")?\s*\)/u', $sinCodigo, $m)) {
                foreach ($m[1] as $destino) {
                    $enlaces[] = ['destino' => $destino, 'linea' => $n + 1];
                }
            }
        }
        return $enlaces;
    }

    /**
     * El código en línea (entre comillas invertidas simples) fuera de los bloques.
     *
     * @return list<array{codigo: string, linea: int}>
     */
    public function codigoEnLinea(): array
    {
        $codigos = [];
        foreach ($this->lineasDeTexto() as $n => $linea) {
            if (preg_match_all('/`([^`]+)`/u', $linea, $m)) {
                foreach ($m[1] as $codigo) {
                    $codigos[] = ['codigo' => $codigo, 'linea' => $n + 1];
                }
            }
        }
        return $codigos;
    }

    /**
     * Las anclas de los encabezados (#, ##, …) fuera de los bloques, con el sufijo -1, -2… de los repetidos.
     *
     * @return array<string, int> Ancla => línea del encabezado (desde 1).
     */
    public function anclas(): array
    {
        $anclas = [];
        $usadas = [];
        foreach ($this->lineasDeTexto() as $n => $linea) {
            if (!preg_match('/^ {0,3}#{1,6}\s+(.*?)(?:\s+#+)?\s*$/u', $linea, $m)) {
                continue;
            }
            $base = self::ancla($m[1]);
            $ancla = $base;
            if (isset($usadas[$base])) {
                $ancla = $base . '-' . $usadas[$base];
                $usadas[$base]++;
            } else {
                $usadas[$base] = 1;
            }
            $anclas[$ancla] = $n + 1;
        }
        return $anclas;
    }

    /**
     * El ancla que GitHub le da a un encabezado: el texto sin formato, en minúsculas, sin lo que no sea letra, número,
     * guion bajo, espacio o guion, y con los espacios cambiados por guiones (un emoji al principio deja el guion
     * inicial: "🚀 Instalación" → "-instalación").
     */
    public static function ancla(string $titulo): string
    {
        $texto = (string) preg_replace('/!?\[([^\]]*)\]\([^)]*\)/u', '$1', $titulo); // enlaces e imágenes: su texto
        $texto = str_replace(['`', '*'], '', $texto);
        $texto = mb_strtolower(trim($texto), 'UTF-8');
        $texto = (string) preg_replace('/[^\p{L}\p{M}\p{N}\p{Pc} -]/u', '', $texto);
        return str_replace(' ', '-', $texto);
    }

    /** @return array<int, string> Las líneas fuera de los bloques de código, con su índice (desde 0). */
    private function lineasDeTexto(): array
    {
        return array_diff_key($this->lineas, $this->enBloque);
    }

    private function leerBloques(): void
    {
        $total = count($this->lineas);
        for ($n = 0; $n < $total; $n++) {
            if (!preg_match('/^( {0,3})(`{3,}|~{3,})\s*([\w+-]*)\s*$/', $this->lineas[$n], $apertura)) {
                continue;
            }
            [, $sangria, $cerco, $lenguaje] = $apertura;
            $cierre = null;
            for ($k = $n + 1; $k < $total; $k++) {
                if (preg_match('/^ {0,3}' . preg_quote($cerco[0], '/') . '{' . strlen($cerco) . ',}\s*$/', $this->lineas[$k])) {
                    $cierre = $k;
                    break;
                }
            }
            $cierre ??= $total; // un bloque sin cerrar llega hasta el final, como en CommonMark
            $codigo = [];
            for ($k = $n + 1; $k < $cierre; $k++) {
                $linea = $this->lineas[$k];
                $codigo[] = str_starts_with($linea, $sangria) ? substr($linea, strlen($sangria)) : ltrim($linea, ' ');
            }
            for ($k = $n; $k <= min($cierre, $total - 1); $k++) {
                $this->enBloque[$k] = true;
            }
            $receta = $n > 0 && preg_match(self::MARCA_RECETA, $this->lineas[$n - 1], $marca) ? $marca[1] : null;
            $this->bloques[] = ['lenguaje' => $lenguaje, 'codigo' => implode("\n", $codigo), 'linea' => $n + 1, 'receta' => $receta];
            $n = $cierre;
        }
    }
}
