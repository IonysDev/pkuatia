<?php

namespace IonysDev\Pkuatia\Tests\Unit\Documentacion;

use IonysDev\Pkuatia\Cli\Aplicacion;
use IonysDev\Pkuatia\Core\Config;
use IonysDev\Pkuatia\Core\DocumentosElectronicos\Factura;
use IonysDev\Pkuatia\Tests\Support\DocumentoMarkdown;
use IonysDev\Pkuatia\Tests\Support\VerificadorNombresPhp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * El README no se desactualiza (Fase E, E7; Q-E5 = A: las recetas de docs/recetas son la fuente única de sus
 * ejemplos):
 *
 * - cada bloque marcado con <!-- receta: docs/recetas/NN-nombre.php --> es igual a la región o los fragmentos de su
 *   receta (los copia tools/sincronizar-readme.php) y enlaza la receta completa;
 * - cada bloque PHP compila, y existen las clases, los métodos, las propiedades, las constantes y las funciones que
 *   nombra (VerificadorNombresPhp; un bloque marcado se controla con la región completa de su receta);
 * - el JSON de configuración se puede leer y sus claves son propiedades de Config; los comandos de consola nombran
 *   comandos de pkuatia, scripts de Composer y archivos que existen;
 * - el código en línea del texto nombra métodos, constantes y opciones de Config que existen;
 * - los enlaces relativos llevan a archivos que existen y las anclas, a encabezados que existen.
 */
final class ReadmeDocTest extends TestCase
{
    private const RAIZ = __DIR__ . '/../../..';

    /** Lo que los ejemplos escritos a mano usan sin definirlo: lo define el primer documento o la configuración. */
    private const CONTEXTO = ['$factura' => Factura::class, '$ahora' => \DateTime::class, '$config' => Config::class];

    /** Comandos de Composer que no son scripts del proyecto. */
    private const COMANDOS_COMPOSER = ['install', 'require', 'update', 'validate', 'audit', 'dump-autoload'];

    private static ?DocumentoMarkdown $documento = null;

    public function testCadaBloqueMarcadoEsIgualASuReceta(): void
    {
        $resultado = \SincronizadorReadme::sincronizar(self::raiz(), self::contenido());
        self::assertNotSame([], $resultado['bloques'], 'El README no tiene bloques marcados con <!-- receta: … -->.');
        $distintos = [];
        foreach ($resultado['bloques'] as $bloque) {
            if ($bloque['actual'] !== $bloque['esperado']) {
                $distintos[] = "README.md:{$bloque['linea']}: {$bloque['receta']}";
            }
        }
        self::assertSame([], $distintos, 'Bloques distintos de su receta: correr php tools/sincronizar-readme.php.');
    }

    /** Independiente de cómo arma el bloque SincronizadorReadme: cada línea de código sale de la región de la receta. */
    public function testCadaLineaDeUnBloqueMarcadoEstaEnSuReceta(): void
    {
        $ajenas = [];
        foreach (self::documento()->bloques() as $bloque) {
            if ($bloque['receta'] === null) {
                continue;
            }
            $region = array_flip(\SincronizadorReadme::region(self::raiz(), $bloque['receta']));
            $lineas = explode("\n", $bloque['codigo']);
            self::assertNotSame([''], $lineas, "README.md:{$bloque['linea']}: el bloque de {$bloque['receta']} está vacío.");
            foreach ($lineas as $k => $linea) {
                if (trim($linea) !== '' && trim($linea) !== \SincronizadorReadme::ELISION && !isset($region[$linea])) {
                    $ajenas[] = 'README.md:' . ($bloque['linea'] + $k + 1) . ": $linea";
                }
            }
        }
        self::assertSame([], $ajenas, 'Líneas de bloques marcados que no están en la región de su receta.');
    }

    /** @return array<string, array{string, int, string|null}> El código, la línea de la apertura y la receta. */
    public static function bloquesPhp(): array
    {
        $casos = [];
        foreach (self::documento()->bloques() as $bloque) {
            if ($bloque['lenguaje'] === 'php') {
                $nombre = 'README.md:' . $bloque['linea'] . ($bloque['receta'] !== null ? ' ' . basename($bloque['receta']) : '');
                $casos[$nombre] = [$bloque['codigo'], $bloque['linea'], $bloque['receta']];
            }
        }
        return $casos;
    }

    #[DataProvider('bloquesPhp')]
    public function testElBloquePhpCompila(string $codigo, int $linea): void
    {
        $archivo = (string) tempnam(sys_get_temp_dir(), 'pkuatia_readme_');
        try {
            file_put_contents($archivo, "<?php\n$codigo\n");
            [$codigoSalida, $salida] = self::ejecutar([PHP_BINARY, '-d', 'display_errors=1', '-d', 'error_reporting=-1', '-l', $archivo]);
        } finally {
            @unlink($archivo);
        }
        $salida = str_replace($archivo, "README.md:$linea", $salida);
        self::assertSame(0, $codigoSalida, "El bloque de README.md:$linea no compila:\n$salida");
        self::assertDoesNotMatchRegularExpression('/\b(Warning|Deprecated|Notice)\b/', $salida, "El bloque de README.md:$linea compila con avisos:\n$salida");
    }

    #[DataProvider('bloquesPhp')]
    public function testLosNombresDelBloquePhpExisten(string $codigo, int $linea, ?string $receta): void
    {
        // Un bloque copiado de una receta se controla con su región completa, que define lo que los fragmentos usan.
        $fuente = $receta === null ? $codigo : implode("\n", \SincronizadorReadme::region(self::raiz(), $receta));
        $problemas = VerificadorNombresPhp::problemas($fuente, self::raiz() . '/src', 'IonysDev\\Pkuatia\\', $receta === null ? self::CONTEXTO : []);
        $donde = $receta === null ? "el bloque de README.md:$linea (líneas del bloque)" : "la región de $receta, que muestra README.md:$linea (líneas de la región)";
        self::assertSame([], $problemas, "Nombres que no existen en $donde.");
    }

    public function testElJsonDeConfiguracionSeLeeYSusClavesSonDeConfig(): void
    {
        $bloques = array_values(array_filter(self::documento()->bloques(), fn (array $b) => $b['lenguaje'] === 'json'));
        self::assertNotSame([], $bloques);
        foreach ($bloques as $bloque) {
            $datos = json_decode($bloque['codigo'], true);
            self::assertIsArray($datos, "README.md:{$bloque['linea']}: el JSON no se puede leer: " . json_last_error_msg());
            if (array_keys($datos) === ['config']) {
                // Un fragmento del composer.json del integrador (0.3.3, xmlseclibs en PHP 8.1 y 8.2): solo tiene que leerse.
                continue;
            }
            foreach (array_keys($datos) as $clave) {
                self::assertTrue(property_exists(Config::class, (string) $clave), "README.md:{$bloque['linea']}: Config no tiene la opción $clave.");
            }
        }
    }

    public function testLosComandosDeConsolaExisten(): void
    {
        $scripts = array_keys((array) (json_decode((string) file_get_contents(self::raiz() . '/composer.json'), true)['scripts'] ?? []));
        $problemas = [];
        foreach (self::documento()->bloques() as $bloque) {
            if ($bloque['lenguaje'] !== 'bash') {
                continue;
            }
            foreach (explode("\n", $bloque['codigo']) as $k => $linea) {
                $donde = 'README.md:' . ($bloque['linea'] + $k + 1);
                if (preg_match('/(?:^|\s)(?:vendor\/bin\/|php bin\/)?pkuatia\s+([a-z][a-z-]*)/', $linea, $m) && !self::esComandoDelCli($m[1])) {
                    $problemas[] = "$donde: pkuatia no tiene el comando {$m[1]}";
                }
                if (preg_match('/^composer\s+([a-z][\w:-]*)/', $linea, $m) && !in_array($m[1], [...$scripts, ...self::COMANDOS_COMPOSER], true)) {
                    $problemas[] = "$donde: composer.json no tiene el script {$m[1]}";
                }
                if (preg_match_all('/\bphp\s+((?:bin|docs|test|tests|tools)\/[\w\/.-]+)/', $linea, $m)) {
                    foreach ($m[1] as $ruta) {
                        if (!is_file(self::raiz() . '/' . $ruta)) {
                            $problemas[] = "$donde: no existe $ruta";
                        }
                    }
                }
            }
        }
        self::assertSame([], $problemas);
    }

    /** `Clase::metodo()`, `Clase::CONSTANTE`, `metodo()`, `$config->opcion` y `pkuatia comando` en el texto. */
    public function testLosNombresDelTextoExisten(): void
    {
        $clases = self::clasesDeSrc();
        $metodos = [];
        foreach (array_merge(...array_values($clases)) as $clase) {
            foreach ((new \ReflectionClass($clase))->getMethods(\ReflectionMethod::IS_PUBLIC) as $metodo) {
                $metodos[$metodo->getName()] = true;
            }
        }
        $problemas = [];
        foreach (self::documento()->codigoEnLinea() as $codigo) {
            $texto = $codigo['codigo'];
            $donde = "README.md:{$codigo['linea']}: `$texto`";
            if (preg_match('/^\\\\?([A-Z]\w*)::(\$?\w+)(\(\))?$/', $texto, $m)) {
                $candidatas = $clases[$m[1]] ?? [];
                if (count($candidatas) !== 1) {
                    $problemas[] = count($candidatas) === 0 ? "$donde: no hay una clase {$m[1]} en src/" : "$donde: {$m[1]} es ambiguo";
                    continue;
                }
                $reflexion = new \ReflectionClass($candidatas[0]);
                $existe = match (true) {
                    str_starts_with($m[2], '$') => $reflexion->hasProperty(substr($m[2], 1)) && $reflexion->getProperty(substr($m[2], 1))->isStatic(),
                    ($m[3] ?? '') !== '' => $reflexion->hasMethod($m[2]) && $reflexion->getMethod($m[2])->getName() === $m[2],
                    default => defined("{$candidatas[0]}::{$m[2]}") || ($reflexion->hasMethod($m[2]) && $reflexion->getMethod($m[2])->getName() === $m[2]),
                };
                if (!$existe) {
                    $problemas[] = "$donde: no existe en {$candidatas[0]}";
                }
            } elseif (preg_match('/^(\w+)\(\)$/', $texto, $m)) {
                if (!isset($metodos[$m[1]]) && !function_exists($m[1])) {
                    $problemas[] = "$donde: ninguna clase de src/ tiene ese método público y no es una función";
                }
            } elseif (preg_match('/^\$config->(\w+)/', $texto, $m)) {
                if (!property_exists(Config::class, $m[1])) {
                    $problemas[] = "$donde: Config no tiene la opción {$m[1]}";
                }
            } elseif (preg_match('/^(?:vendor\/bin\/)?pkuatia ([a-z][a-z-]*)/', $texto, $m) && !self::esComandoDelCli($m[1])) {
                $problemas[] = "$donde: pkuatia no tiene el comando {$m[1]}";
            }
        }
        self::assertSame([], $problemas);
    }

    public function testLosEnlacesRelativosLlevanAArchivosQueExisten(): void
    {
        $rotos = [];
        foreach (self::documento()->enlaces() as $enlace) {
            $destino = $enlace['destino'];
            if (preg_match('/^(?:[a-z][a-z0-9+.-]*:|#)/i', $destino)) {
                continue; // externo o ancla de este archivo
            }
            $ruta = rawurldecode(explode('?', explode('#', $destino, 2)[0], 2)[0]);
            if (!file_exists(self::raiz() . '/' . $ruta)) {
                $rotos[] = "README.md:{$enlace['linea']}: $destino";
            }
        }
        self::assertSame([], $rotos, 'Enlaces a archivos que no existen.');
    }

    public function testLasAnclasDeLosEnlacesExisten(): void
    {
        $rotas = [];
        foreach (self::documento()->enlaces() as $enlace) {
            $destino = $enlace['destino'];
            if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $destino) || !str_contains($destino, '#')) {
                continue;
            }
            [$ruta, $ancla] = explode('#', $destino, 2);
            $archivo = self::raiz() . '/' . ($ruta === '' ? 'README.md' : rawurldecode($ruta));
            if (!str_ends_with($archivo, '.md') || !is_file($archivo)) {
                continue; // el archivo lo controla el test de enlaces
            }
            $anclas = $ruta === '' ? self::documento()->anclas() : DocumentoMarkdown::desdeArchivo($archivo)->anclas();
            if (!isset($anclas[rawurldecode($ancla)])) {
                $rotas[] = "README.md:{$enlace['linea']}: $destino";
            }
        }
        self::assertSame([], $rotas, 'Enlaces a anclas que no existen.');
    }

    public function testCadaRecetaMostradaEnlazaLaRecetaCompleta(): void
    {
        $destinos = array_column(self::documento()->enlaces(), 'destino');
        foreach (self::documento()->bloques() as $bloque) {
            if ($bloque['receta'] !== null) {
                self::assertContains($bloque['receta'], $destinos, "README.md:{$bloque['linea']}: falta el enlace a {$bloque['receta']}.");
            }
        }
    }

    /** El control de nombres no es vacío: detecta lo que no existe y acepta lo que sí. */
    public function testElControlDeNombresDetectaLoQueNoExiste(): void
    {
        $malo = <<<'PHP'
            use IonysDev\Pkuatia\Sifen;
            use IonysDev\Pkuatia\NoExiste;

            $respuesta = Sifen::EnviarDE('<rDE/>');
            $respuesta->getCodigoo();
            Sifen::EnviarDEE('x');
            $objeto = new ClaseQueNoExiste();
            echo Sifen::NO_EXISTE;
            funcion_que_no_existe();
            $desconocido->metodoQueNingunaClaseTiene();
            foreach ($respuesta->getMotivos() as $motivo) {
                echo $motivo->codigoo;
            }
            PHP;
        $problemas = VerificadorNombresPhp::problemas($malo, self::raiz() . '/src');
        $lineas = array_map(fn (string $p) => (int) substr($p, strlen('línea '), strpos($p, ':') - strlen('línea ')), $problemas);
        self::assertSame([2, 5, 6, 7, 8, 9, 10, 12], $lineas, implode("\n", $problemas));

        $bueno = <<<'PHP'
            use IonysDev\Pkuatia\Sifen;

            $respuesta = Sifen::EnviarDE('<rDE/>');
            foreach ($respuesta->getMotivos() as $motivo) {
                echo $motivo->getCodigo() . (new \DateTime())->format('c') . count([]);
            }
            PHP;
        self::assertSame([], VerificadorNombresPhp::problemas($bueno, self::raiz() . '/src'));
    }

    public function testLasAnclasSeCalculanComoEnGitHub(): void
    {
        self::assertSame('-instalación', DocumentoMarkdown::ancla('🚀 Instalación'));
        self::assertSame('-validar-verificar-y-leer-errores', DocumentoMarkdown::ancla('✅ Validar, verificar y leer errores'));
        self::assertSame('certificados-p12--pfx-con-cifrado-heredado-openssl-3', DocumentoMarkdown::ancla('Certificados `.p12` / `.pfx` con cifrado heredado (OpenSSL 3)'));
        $anclas = (new DocumentoMarkdown("# A\n## A\n```\n# no\n```\n### A b\n"))->anclas();
        self::assertSame(['a' => 1, 'a-1' => 2, 'a-b' => 6], $anclas);
    }

    private static function raiz(): string
    {
        require_once self::RAIZ . '/tools/SincronizadorReadme.php';
        return (string) realpath(self::RAIZ);
    }

    private static function contenido(): string
    {
        return (string) file_get_contents(self::raiz() . '/README.md');
    }

    private static function documento(): DocumentoMarkdown
    {
        return self::$documento ??= new DocumentoMarkdown(self::contenido());
    }

    private static function esComandoDelCli(string $comando): bool
    {
        $salida = fopen('php://memory', 'w+');
        $errores = fopen('php://memory', 'w+');
        return (new Aplicacion())->ejecutar(['ayuda', $comando], null, $salida, $errores) === 0;
    }

    /** @return array<string, list<class-string>> Nombre corto => clases de src/ con ese nombre. */
    private static function clasesDeSrc(): array
    {
        $raiz = str_replace('\\', '/', self::raiz()) . '/src/';
        $clases = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz, RecursiveDirectoryIterator::SKIP_DOTS)) as $archivo) {
            $relativa = substr(str_replace('\\', '/', $archivo->getPathname()), strlen($raiz));
            if (!str_ends_with($relativa, '.php') || str_starts_with($relativa, 'Resources/')) {
                continue;
            }
            $clase = 'IonysDev\\Pkuatia\\' . str_replace('/', '\\', substr($relativa, 0, -4));
            if (class_exists($clase) || interface_exists($clase) || enum_exists($clase)) {
                $clases[basename($relativa, '.php')][] = $clase;
            }
        }
        return $clases;
    }

    /**
     * @param list<string> $comando
     *
     * @return array{int, string} El código de salida y la salida estándar y de errores juntas.
     */
    private static function ejecutar(array $comando): array
    {
        $tuberias = [];
        $proceso = proc_open($comando, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $tuberias);
        self::assertIsResource($proceso);
        fclose($tuberias[0]);
        $salida = (string) stream_get_contents($tuberias[1]) . (string) stream_get_contents($tuberias[2]);
        fclose($tuberias[1]);
        fclose($tuberias[2]);
        return [proc_close($proceso), $salida];
    }
}
