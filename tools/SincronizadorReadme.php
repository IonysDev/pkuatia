<?php

/**
 * Copia en el README los ejemplos de las recetas de docs/recetas (Fase E, E7; decisión Q-E5 = A: las recetas son la
 * fuente única de los ejemplos del README). La usan tools/sincronizar-readme.php, que escribe o comprueba, y
 * tests/Unit/Documentacion/ReadmeDocTest.php, que exige que el README esté sincronizado.
 *
 * En el README, el bloque de código que sigue a la línea
 *
 *     <!-- receta: docs/recetas/NN-nombre.php -->
 *
 * es el código de esa receta (la línea siguiente tiene que abrir un bloque ```php):
 *
 * - si la receta no marca fragmentos, toda su región de producción, entre "// receta:inicio" y "// receta:fin";
 * - si marca uno o más fragmentos entre "// readme:inicio" y "// readme:fin" (siempre dentro de la región), solo esos
 *   fragmentos, en orden. Una línea "// …" ocupa el lugar del código que se omite: entre dos fragmentos y, si la región
 *   tiene código antes del primero o después del último, también al principio o al final. Lleva la sangría del
 *   fragmento que sigue o, al final, la de la primera línea omitida. Antes van los `use` de la región que los
 *   fragmentos nombran, para que el ejemplo diga de dónde sale cada clase.
 *
 * Los fragmentos sirven para mostrar solo lo que cambia respecto de la factura al contado (la receta 01, que el README
 * muestra completa). Las marcas "// readme:…" son comentarios: la receta corre igual y su región sigue siendo una sola
 * (el contrato de las recetas de E6, que controla tests/Unit/Recetas/RecetasTest.php).
 *
 * Fuera del autoload, como los generadores de catálogos: se carga con require_once.
 */
final class SincronizadorReadme
{
    /** Marca del README: la ruta de la receta, relativa a la raíz del repositorio. */
    public const MARCA = '/^<!-- receta: (docs\/recetas\/[0-9]{2}-[a-z0-9-]+\.php) -->$/';

    public const INICIO_REGION = '// receta:inicio';
    public const FIN_REGION = '// receta:fin';
    public const INICIO_FRAGMENTO = '// readme:inicio';
    public const FIN_FRAGMENTO = '// readme:fin';
    public const ELISION = '// …';

    /**
     * El código que va en el README para una receta, con LF y sin salto de línea final.
     *
     * @param string $raiz   Raíz del repositorio.
     * @param string $receta Ruta de la receta relativa a la raíz (docs/recetas/NN-nombre.php).
     *
     * @throws RuntimeException si la receta no existe o sus marcas están mal formadas.
     */
    public static function codigo(string $raiz, string $receta): string
    {
        $region = self::region($raiz, $receta);
        $fragmentos = self::fragmentos($region, $receta);
        if ($fragmentos === []) {
            return implode("\n", self::sinBordesVacios($region));
        }

        $usados = [];
        foreach ($fragmentos as $fragmento) {
            $usados += self::identificadores(implode("\n", $fragmento));
        }
        $usos = [];
        foreach ($region as $linea) {
            $alias = self::aliasDeUse($linea);
            if ($alias !== null && isset($usados[$alias])) {
                $usos[] = $linea;
            }
        }

        // ¿Queda código fuera de los fragmentos antes del primero o después del último? (Sin contar `use` ni líneas
        // vacías.) Entonces el ejemplo empieza o termina con "// …", como entre dos fragmentos.
        $codigoAntes = false;
        $omitidaDespues = null;
        $dentro = false;
        $vistos = false;
        foreach ($region as $linea) {
            $marca = trim($linea);
            if ($marca === self::INICIO_FRAGMENTO || $marca === self::FIN_FRAGMENTO) {
                $dentro = $marca === self::INICIO_FRAGMENTO;
                if ($dentro) {
                    $vistos = true;
                    $omitidaDespues = null;
                }
                continue;
            }
            if ($dentro || $marca === '' || self::aliasDeUse($linea) !== null) {
                continue;
            }
            if (!$vistos) {
                $codigoAntes = true;
            } elseif ($omitidaDespues === null) {
                $omitidaDespues = $linea;
            }
        }

        $lineas = [];
        foreach ($fragmentos as $i => $fragmento) {
            if ($i > 0 || $codigoAntes) {
                $lineas[] = self::sangria($fragmento[0]) . self::ELISION;
            }
            array_push($lineas, ...$fragmento);
        }
        if ($omitidaDespues !== null) {
            $lineas[] = self::sangria($omitidaDespues) . self::ELISION;
        }
        return ($usos === [] ? '' : implode("\n", $usos) . "\n\n") . implode("\n", $lineas);
    }

    /**
     * Las líneas de la región de producción de una receta (entre las marcas, sin incluirlas), con LF.
     *
     * @return list<string>
     * @throws RuntimeException si la receta no existe o no tiene exactamente una región.
     */
    public static function region(string $raiz, string $receta): array
    {
        $archivo = $raiz . '/' . $receta;
        $contenido = is_file($archivo) ? file_get_contents($archivo) : false;
        if ($contenido === false) {
            throw new RuntimeException("No existe la receta $receta.");
        }
        $lineas = explode("\n", str_replace("\r\n", "\n", $contenido));
        $inicio = array_keys(array_map('trim', $lineas), self::INICIO_REGION, true);
        $fin = array_keys(array_map('trim', $lineas), self::FIN_REGION, true);
        if (count($inicio) !== 1 || count($fin) !== 1 || $inicio[0] > $fin[0]) {
            throw new RuntimeException("$receta: tiene que tener una sola región entre \"" . self::INICIO_REGION . '" y "' . self::FIN_REGION . '".');
        }
        foreach ($lineas as $n => $linea) {
            $marca = trim($linea);
            if (($n < $inicio[0] || $n > $fin[0]) && ($marca === self::INICIO_FRAGMENTO || $marca === self::FIN_FRAGMENTO)) {
                throw new RuntimeException("$receta:" . ($n + 1) . ": la marca \"$marca\" está fuera de la región de producción.");
            }
        }
        return array_slice($lineas, $inicio[0] + 1, $fin[0] - $inicio[0] - 1);
    }

    /**
     * Los fragmentos marcados dentro de la región, cada uno sin líneas vacías al principio ni al final.
     *
     * @param list<string> $region
     *
     * @return list<list<string>>
     * @throws RuntimeException si las marcas no alternan, un fragmento queda abierto o vacío, o incluye un `use`.
     */
    public static function fragmentos(array $region, string $receta = 'la receta'): array
    {
        $fragmentos = [];
        $actual = null;
        foreach ($region as $linea) {
            $marca = trim($linea);
            if ($marca === self::INICIO_FRAGMENTO || $marca === self::FIN_FRAGMENTO) {
                if (($marca === self::INICIO_FRAGMENTO) !== ($actual === null)) {
                    throw new RuntimeException("$receta: las marcas \"" . self::INICIO_FRAGMENTO . '" y "' . self::FIN_FRAGMENTO . '" tienen que alternar, empezando por la de inicio.');
                }
                if ($marca === self::FIN_FRAGMENTO) {
                    $fragmento = self::sinBordesVacios($actual);
                    if ($fragmento === []) {
                        throw new RuntimeException("$receta: hay un fragmento vacío.");
                    }
                    $fragmentos[] = $fragmento;
                }
                $actual = $marca === self::INICIO_FRAGMENTO ? [] : null;
                continue;
            }
            if ($actual !== null) {
                if (self::aliasDeUse($linea) !== null) {
                    throw new RuntimeException("$receta: un fragmento no lleva `use`; el README agrega los que el fragmento nombra.");
                }
                $actual[] = $linea;
            }
        }
        if ($actual !== null) {
            throw new RuntimeException("$receta: el último fragmento no se cierra con \"" . self::FIN_FRAGMENTO . '".');
        }
        return $fragmentos;
    }

    /**
     * Reemplaza el contenido de cada bloque marcado por el código de su receta.
     *
     * @param string $raiz      Raíz del repositorio.
     * @param string $contenido Texto del README (con CRLF o LF: se conserva el que tenga).
     *
     * @return array{contenido: string, bloques: list<array{receta: string, linea: int, actual: string, esperado: string}>}
     *         El README sincronizado y, por bloque, la receta, la línea de la marca (desde 1) y el código actual y el
     *         esperado (con LF).
     * @throws RuntimeException si una marca no va seguida de un bloque ```php cerrado o su receta está mal formada.
     */
    public static function sincronizar(string $raiz, string $contenido): array
    {
        $eol = str_contains($contenido, "\r\n") ? "\r\n" : "\n";
        $lineas = explode("\n", str_replace("\r\n", "\n", $contenido));
        $salida = [];
        $bloques = [];
        for ($n = 0; $n < count($lineas); $n++) {
            $salida[] = $lineas[$n];
            if (!preg_match(self::MARCA, $lineas[$n], $m)) {
                continue;
            }
            if (($lineas[$n + 1] ?? null) !== '```php') {
                throw new RuntimeException('Línea ' . ($n + 1) . ": después de la marca de {$m[1]} tiene que abrirse un bloque ```php.");
            }
            $cierre = null;
            for ($k = $n + 2; $k < count($lineas); $k++) {
                if ($lineas[$k] === '```') {
                    $cierre = $k;
                    break;
                }
            }
            if ($cierre === null) {
                throw new RuntimeException('Línea ' . ($n + 2) . ": el bloque de {$m[1]} no se cierra.");
            }
            $esperado = self::codigo($raiz, $m[1]);
            $bloques[] = [
                'receta' => $m[1],
                'linea' => $n + 1,
                'actual' => implode("\n", array_slice($lineas, $n + 2, $cierre - $n - 2)),
                'esperado' => $esperado,
            ];
            $salida[] = '```php';
            array_push($salida, ...explode("\n", $esperado));
            $salida[] = '```';
            $n = $cierre;
        }
        return ['contenido' => implode($eol, $salida), 'bloques' => $bloques];
    }

    /**
     * Los nombres (clases, funciones, métodos, constantes) que aparecen en el código, fuera de comentarios y cadenas.
     *
     * @return array<string, true>
     */
    private static function identificadores(string $codigo): array
    {
        $nombres = [];
        foreach (PhpToken::tokenize("<?php\n" . $codigo) as $token) {
            if ($token->is(T_STRING)) {
                $nombres[$token->text] = true;
            } elseif ($token->is(T_NAME_QUALIFIED)) {
                $nombres[explode('\\', $token->text)[0]] = true;
            }
        }
        return $nombres;
    }

    /** El nombre corto (o el alias) que importa una línea `use Clase;`, o null si la línea no es un `use`. */
    private static function aliasDeUse(string $linea): ?string
    {
        if (!preg_match('/^use\s+([A-Za-z0-9_\\\\]+)(?:\s+as\s+([A-Za-z0-9_]+))?\s*;\s*$/', trim($linea), $m)) {
            return null;
        }
        if (isset($m[2]) && $m[2] !== '') {
            return $m[2];
        }
        $partes = explode('\\', $m[1]);
        return end($partes);
    }

    /** Los espacios con los que empieza la línea. */
    private static function sangria(string $linea): string
    {
        return substr($linea, 0, strlen($linea) - strlen(ltrim($linea, " \t")));
    }

    /**
     * @param list<string> $lineas
     *
     * @return list<string>
     */
    private static function sinBordesVacios(array $lineas): array
    {
        while ($lineas !== [] && trim($lineas[0]) === '') {
            array_shift($lineas);
        }
        while ($lineas !== [] && trim($lineas[count($lineas) - 1]) === '') {
            array_pop($lineas);
        }
        return array_values($lineas);
    }
}
