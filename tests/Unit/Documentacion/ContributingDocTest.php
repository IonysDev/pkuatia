<?php

namespace IonysDev\Pkuatia\Tests\Unit\Documentacion;

use IonysDev\Pkuatia\Tests\Support\DocumentoMarkdown;
use PhpToken;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * CONTRIBUTING.md documenta los tests que dependen del clon de ekuat-ia en docs/sifen-ai (Fase E, E9; Q-E6 = D: solo
 * enlaces, sin submódulo ni paso nuevo en el CI; deuda D-A7). Hasta E9 decía "Tres tests" cuando eran cuatro clases:
 *
 * - la tabla de la sección "Tests que dependen de `docs/sifen-ai`" nombra exactamente las clases de tests/ que llaman a
 *   markTestSkipped() con un mensaje sobre docs/sifen-ai (se buscan con PhpToken, sin el clon) y, en la fila de cada
 *   una, los tests que omite, o "toda la clase" si se omite en setUp();
 * - las herramientas y las rutas del repositorio que nombra la sección existen, y la fila de CatalogosSincroniaTest
 *   lista los catálogos que genera tools/generar-catalogos.php;
 * - esos catálogos citan un único commit de ekuat-ia (`// ekuat-ia @ <commit>`), el que la sección y docs/PUBLICAR.md
 *   llaman "el commit que citan los catálogos";
 * - los enlaces relativos de CONTRIBUTING.md y docs/PUBLICAR.md llevan a archivos y anclas que existen (PUBLICAR.md
 *   remite a la sección por su ancla).
 *
 * No necesita docs/sifen-ai: corre igual en el CI.
 */
final class ContributingDocTest extends TestCase
{
    private const RAIZ = __DIR__ . '/../../..';

    /** El título de la sección, sin los numerales. */
    private const SECCION = 'Tests que dependen de `docs/sifen-ai`';

    /** Lo que tiene que decir el mensaje de markTestSkipped() para contar como un test que necesita el clon. */
    private const CLON = 'docs/sifen-ai';

    /** Lo que dice la fila de una clase que se omite entera (markTestSkipped() en setUp()). */
    private const TODA_LA_CLASE = 'toda la clase';

    public function testLaSeccionNombraExactamenteLasClasesQueSeOmitenSinElClon(): void
    {
        $omitidas = self::omitidasSinElClon();
        self::assertNotSame([], $omitidas, 'No se encontró ningún test que se omita sin docs/sifen-ai: revisar el detector.');
        $documentadas = array_keys(self::filasDeLaSeccion());
        sort($documentadas);
        self::assertSame(array_keys($omitidas), $documentadas, 'La tabla de "' . self::SECCION . '" en CONTRIBUTING.md no nombra '
          . 'exactamente las clases de tests/ que llaman a markTestSkipped() con un mensaje sobre docs/sifen-ai.');
    }

    public function testCadaFilaNombraLosTestsQueSeOmiten(): void
    {
        $filas = self::filasDeLaSeccion();
        $faltan = [];
        foreach (self::omitidasSinElClon() as $clase => $metodos) {
            $fila = $filas[$clase] ?? '';
            if (in_array('setUp', $metodos, true)) {
                if (stripos($fila, self::TODA_LA_CLASE) === false) {
                    $faltan[] = "$clase: se omite en setUp(), la fila tiene que decir \"" . self::TODA_LA_CLASE . '"';
                }
                continue;
            }
            foreach ($metodos as $metodo) {
                if (!str_contains($fila, "`$metodo`")) {
                    $faltan[] = "$clase: la fila no nombra `$metodo`";
                }
            }
        }
        self::assertSame([], $faltan);
    }

    public function testLasHerramientasYLasRutasQueNombraLaSeccionExisten(): void
    {
        $seccion = self::seccion();
        $problemas = [];
        preg_match_all('/\bphp\s+(tools\/[\w\/.-]+\.php)/', $seccion, $herramientas);
        self::assertNotSame([], $herramientas[1], 'La sección no nombra las herramientas que corrigen las fallas.');
        foreach (array_unique($herramientas[1]) as $ruta) {
            if (!is_file(self::raiz() . '/' . $ruta)) {
                $problemas[] = "no existe $ruta";
            }
        }
        foreach ((new DocumentoMarkdown($seccion))->codigoEnLinea() as $codigo) {
            if (preg_match('/^(?:src|tests|tools|bin)\/[\w\/.-]*$/', $codigo['codigo']) && !file_exists(self::raiz() . '/' . $codigo['codigo'])) {
                $problemas[] = "no existe {$codigo['codigo']}";
            }
        }
        self::assertSame([], $problemas);

        preg_match_all('/`([\w-]+)`/', self::filasDeLaSeccion()['CatalogosSincroniaTest'] ?? '', $codigos);
        $listados = array_values(array_unique(array_filter($codigos[1], fn (string $c): bool => is_file(self::raiz() . "/src/Resources/codigos/$c.php"))));
        sort($listados);
        self::assertSame(array_keys(self::commitsDeLosCatalogos()), $listados, 'La fila de CatalogosSincroniaTest no lista exactamente los catálogos que '
          . 'genera tools/generar-catalogos.php.');
    }

    public function testLosCatalogosCitanUnSoloCommitDeEkuatIa(): void
    {
        $commits = self::commitsDeLosCatalogos();
        self::assertNotSame([], $commits, 'Ningún catálogo de src/Resources/codigos dice "Generado por tools/generar-catalogos.php".');
        $sinCommit = array_keys(array_filter($commits, fn (?string $c): bool => $c === null));
        self::assertSame([], $sinCommit, 'Catálogos generados sin "// ekuat-ia @ <commit>" en la cabecera.');
        self::assertCount(1, array_unique($commits), 'Los catálogos citan commits distintos de ekuat-ia: regenerarlos juntos con '
          . 'php tools/generar-catalogos.php. ' . json_encode($commits));
    }

    public function testLosEnlacesRelativosYSusAnclasExisten(): void
    {
        $rotos = [];
        foreach (['CONTRIBUTING.md', 'docs/PUBLICAR.md'] as $archivo) {
            $documento = DocumentoMarkdown::desdeArchivo(self::raiz() . "/$archivo");
            foreach ($documento->enlaces() as $enlace) {
                $destino = $enlace['destino'];
                if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $destino)) {
                    continue; // externo
                }
                [$ruta, $ancla] = array_pad(explode('#', $destino, 2), 2, null);
                $ruta = rawurldecode(explode('?', (string) $ruta, 2)[0]);
                $destinoArchivo = $ruta === '' ? self::raiz() . "/$archivo" : self::raiz() . '/' . dirname($archivo) . "/$ruta";
                if (!file_exists($destinoArchivo)) {
                    $rotos[] = "$archivo:{$enlace['linea']}: $destino: no existe el archivo";
                    continue;
                }
                if ($ancla === null || !str_ends_with($destinoArchivo, '.md')) {
                    continue;
                }
                $anclas = $ruta === '' ? $documento->anclas() : DocumentoMarkdown::desdeArchivo($destinoArchivo)->anclas();
                if (!isset($anclas[rawurldecode($ancla)])) {
                    $rotos[] = "$archivo:{$enlace['linea']}: $destino: no existe el ancla";
                }
            }
        }
        self::assertSame([], $rotos);
    }

    /** El detector no es vacío: encuentra los omitidos por el clon y nada más. */
    public function testElDetectorEncuentraLosOmitidosPorElClonYNadaMas(): void
    {
        $codigo = <<<'PHP'
            <?php
            namespace Ejemplo;

            final class EnteraTest extends TestCase
            {
                protected function setUp(): void
                {
                    if (!is_dir(self::DOCS)) {
                        $this->markTestSkipped('docs/sifen-ai no está disponible en este entorno.');
                    }
                }

                public function testUno(): void
                {
                }
            }

            final class ParcialTest extends TestCase
            {
                public function testAntes(): void
                {
                    $f = function (): string { return "{$this->x}" . 'markTestSkipped("docs/sifen-ai")'; };
                    $this->markTestSkipped('Sin git: no se puede leer .gitattributes.');
                }

                public function testConElClon(): void
                {
                    $g = fn () => self::class;
                    if (!is_dir(self::ORIGEN)) {
                        self::markTestSkipped("docs/sifen-ai/06-ejemplos no está");
                    }
                }

                public function testIncompleto(): void
                {
                    $this->markTestIncomplete('Cuando ekuat-ia las tenga, actualizar docs/sifen-ai.');
                }
            }
            PHP;
        self::assertSame(['EnteraTest' => ['setUp'], 'ParcialTest' => ['testConElClon']], self::omitidasEnElCodigo($codigo));
    }

    /**
     * Las clases de tests/ con algún markTestSkipped() cuyo mensaje nombra docs/sifen-ai, y en qué métodos.
     *
     * @return array<string, list<string>> Nombre corto de la clase => métodos, ordenado por clase.
     */
    private static function omitidasSinElClon(): array
    {
        $omitidas = [];
        $iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(self::raiz() . '/tests', RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($iterador as $archivo) {
            if ($archivo->getExtension() !== 'php') {
                continue;
            }
            foreach (self::omitidasEnElCodigo((string) file_get_contents($archivo->getPathname())) as $clase => $metodos) {
                self::assertArrayNotHasKey($clase, $omitidas, "Dos clases de tests/ se llaman $clase.");
                $omitidas[$clase] = $metodos;
            }
        }
        ksort($omitidas);
        return $omitidas;
    }

    /**
     * Las llamadas a markTestSkipped() (->, :: o ?->) cuyo mensaje, armado con las cadenas literales del argumento, nombra
     * docs/sifen-ai, agrupadas por clase y método. Una cadena que solo contiene el texto no cuenta.
     *
     * @return array<string, list<string>>
     */
    private static function omitidasEnElCodigo(string $codigo): array
    {
        $tokens = array_values(array_filter(PhpToken::tokenize($codigo), fn (PhpToken $t): bool => !$t->is([T_WHITESPACE, T_COMMENT, T_DOC_COMMENT])));
        $resultado = [];
        $clase = null;
        $metodo = null;
        $profundidadDelMetodo = null;
        $metodoPendiente = null;
        $profundidad = 0;
        $total = count($tokens);
        for ($i = 0; $i < $total; $i++) {
            $token = $tokens[$i];
            $anterior = $tokens[$i - 1] ?? null;
            if ($token->is(T_CLASS) && !($anterior !== null && $anterior->is(T_DOUBLE_COLON)) && ($tokens[$i + 1] ?? null)?->is(T_STRING)) {
                $clase = $tokens[$i + 1]->text;
            } elseif ($token->is(T_FUNCTION) && ($tokens[$i + 1] ?? null)?->is(T_STRING)) {
                $metodoPendiente = $tokens[$i + 1]->text;
            } elseif ($token->text === ';' && $metodoPendiente !== null && $metodo === null) {
                $metodoPendiente = null; // método abstracto o de una interfaz: sin cuerpo
            } elseif ($token->text === '{' || $token->is([T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES])) {
                $profundidad++;
                if ($metodoPendiente !== null && $token->text === '{') {
                    [$metodo, $profundidadDelMetodo, $metodoPendiente] = [$metodoPendiente, $profundidad, null];
                }
            } elseif ($token->text === '}') {
                if ($metodo !== null && $profundidad === $profundidadDelMetodo) {
                    [$metodo, $profundidadDelMetodo] = [null, null];
                }
                $profundidad--;
            } elseif ($token->is(T_STRING) && strcasecmp($token->text, 'markTestSkipped') === 0
                && $anterior !== null && $anterior->is([T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON])
                && ($tokens[$i + 1] ?? null)?->text === '(') {
                $mensaje = '';
                $parentesis = 0;
                for ($k = $i + 1; $k < $total; $k++) {
                    $parentesis += match ($tokens[$k]->text) {
                        '(' => 1,
                        ')' => -1,
                        default => 0,
                    };
                    if ($tokens[$k]->is([T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE])) {
                        $mensaje .= $tokens[$k]->text;
                    }
                    if ($parentesis === 0) {
                        break;
                    }
                }
                if (str_contains($mensaje, self::CLON) && $clase !== null && $metodo !== null && !in_array($metodo, $resultado[$clase] ?? [], true)) {
                    $resultado[$clase][] = $metodo;
                }
            }
        }
        ksort($resultado);
        return $resultado;
    }

    /**
     * El texto de la sección, desde su título hasta el próximo título de nivel 1 a 3 fuera de un bloque de código (los
     * subtítulos de nivel 4, como "En qué commit de ekuat-ia", quedan adentro).
     */
    private static function seccion(): string
    {
        $lineas = explode("\n", str_replace("\r\n", "\n", (string) file_get_contents(self::raiz() . '/CONTRIBUTING.md')));
        $inicio = null;
        $fin = count($lineas);
        $enBloque = false;
        foreach ($lineas as $n => $linea) {
            if (preg_match('/^ {0,3}(`{3,}|~{3,})/', $linea)) {
                $enBloque = !$enBloque;
                continue;
            }
            if ($enBloque) {
                continue;
            }
            if ($inicio === null && preg_match('/^#{2,6}\s+' . preg_quote(self::SECCION, '/') . '\s*$/u', $linea)) {
                $inicio = $n;
            } elseif ($inicio !== null && preg_match('/^#{1,3}\s/', $linea)) {
                $fin = $n;
                break;
            }
        }
        self::assertNotNull($inicio, 'CONTRIBUTING.md no tiene la sección "' . self::SECCION . '" (docs/PUBLICAR.md, AGENTS.md y el README la enlazan).');
        return implode("\n", array_slice($lineas, $inicio, $fin - $inicio));
    }

    /** @return array<string, string> Las filas de la tabla de la sección cuya primera celda es una clase de test: clase => fila. */
    private static function filasDeLaSeccion(): array
    {
        $filas = [];
        foreach (explode("\n", self::seccion()) as $linea) {
            if (preg_match('/^\|\s*`([A-Z]\w*Test)`\s*\|/', $linea, $m)) {
                self::assertArrayNotHasKey($m[1], $filas, "La tabla de la sección repite la fila de {$m[1]}.");
                $filas[$m[1]] = $linea;
            }
        }
        return $filas;
    }

    /**
     * Los catálogos que escribe tools/generar-catalogos.php (lo dicen en su cabecera) y el commit de ekuat-ia que cita
     * cada uno, o null si no cita ninguno.
     *
     * @return array<string, string|null> Nombre del catálogo, sin .php => commit; en el orden del directorio.
     */
    private static function commitsDeLosCatalogos(): array
    {
        $commits = [];
        $archivos = glob(self::raiz() . '/src/Resources/codigos/*.php') ?: [];
        sort($archivos);
        foreach ($archivos as $archivo) {
            $cabecera = implode("\n", array_slice(preg_split('/\R/', (string) file_get_contents($archivo)) ?: [], 0, 10));
            if (!str_contains($cabecera, 'Generado por tools/generar-catalogos.php')) {
                continue;
            }
            $commits[basename($archivo, '.php')] = preg_match('/^\/\/ ekuat-ia @ ([0-9a-f]{7,40})$/m', $cabecera, $m) ? $m[1] : null;
        }
        return $commits;
    }

    private static function raiz(): string
    {
        return (string) realpath(self::RAIZ);
    }
}
