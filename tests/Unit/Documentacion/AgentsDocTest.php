<?php

namespace IonysDev\Pkuatia\Tests\Unit\Documentacion;

use IonysDev\Pkuatia\Cli\Aplicacion;
use IonysDev\Pkuatia\Core\Config;
use IonysDev\Pkuatia\Core\DocumentosElectronicos\Factura;
use IonysDev\Pkuatia\Tests\Support\DocumentoMarkdown;
use IonysDev\Pkuatia\Tests\Support\VerificadorNombresPhp;
use IonysDev\Pkuatia\Validacion\CatalogoCampos;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * La guía para agentes no nombra nada que no exista y los archivos que la acompañan siguen en su lugar (Fase E, E8;
 * EVALUACION §11.2, punto 1; Q-E2 = A: AGENTS.md viaja en el paquete, CLAUDE.md y la regla de Cursor no):
 *
 * - cada bloque PHP de AGENTS.md compila y nombra clases, métodos, propiedades y constantes que existen
 *   (VerificadorNombresPhp, como el README en E7);
 * - el código en línea y los bloques de consola nombran rutas, clases, métodos, constantes, casos de enum, opciones de
 *   Config, parámetros, campos del MT, elementos del XML, scripts de Composer y comandos de pkuatia que existen, y los
 *   enlaces relativos llevan a archivos y anclas que existen;
 * - la tabla de enums lista casos que existen y, si no los lista todos, dice cuántos faltan;
 * - la tabla de excepciones a la regla de nombres es CatalogoCampos::excepcionesDeNombres(), fila por fila;
 * - lo que la guía dice que PKuatia no tiene (fromArray(), fromJson()) sigue sin existir;
 * - CLAUDE.md es solo @AGENTS.md, y la regla de Cursor tiene alwaysApply: true y remite a AGENTS.md;
 * - AGENTS.md viaja en el paquete y CLAUDE.md y .cursor/ no, según git check-attr export-ignore (lo que lee
 *   git archive), y ninguno de los tres queda en .gitignore. Sin git, esos dos tests se omiten con un mensaje.
 */
final class AgentsDocTest extends TestCase
{
    private const RAIZ = __DIR__ . '/../../..';

    /** Lo que los bloques usan sin definirlo: la configuración, la hora de Asunción y la factura del primer bloque. */
    private const CONTEXTO = ['$factura' => Factura::class, '$ahora' => \DateTime::class, '$config' => Config::class];

    /** Comandos de Composer que no son scripts del proyecto. */
    private const COMANDOS_COMPOSER = ['install', 'require', 'update', 'validate', 'audit', 'dump-autoload'];

    /** Métodos que la guía dice que PKuatia no tiene ("Lo que PKuatia no hace"): tienen que seguir sin existir. */
    private const AUSENTES = ['fromArray', 'fromJson'];

    /** Lo que viaja en el paquete, además de cada vendor/ionysdev/pkuatia/… que nombra la guía. */
    private const EN_EL_PAQUETE = ['AGENTS.md', 'README.md', 'bin/pkuatia', 'src/Resources/codigos'];

    /** Lo que se queda en el repositorio; la guía dice que las recetas, tests/ y tools/ no viajan. */
    private const FUERA_DEL_PAQUETE = ['CLAUDE.md', '.cursor/rules/pkuatia.mdc', 'docs/recetas', 'tests', 'tools'];

    /** Los archivos para agentes se versionan: ninguno puede quedar en .gitignore. */
    private const VERSIONADOS = ['AGENTS.md', 'CLAUDE.md', '.cursor/rules/pkuatia.mdc'];

    /** Una ruta del repositorio en el código en línea: bajo una carpeta conocida, un archivo de la raíz o un punto-archivo. */
    private const RUTA = '/^(?:(?:src|bin|docs|tests|test|tools|\.github|\.cursor)(?:\/[\w.-]*)*|[\w-]+\.(?:md|mdc|json|neon|dist|php)|\.[\w-][\w.-]*)$/';

    private static ?DocumentoMarkdown $documento = null;

    /** @var array<string, list<class-string>>|null */
    private static ?array $clases = null;

    /** @var array<string, true>|null */
    private static ?array $metodos = null;

    /** @var array<string, true>|null */
    private static ?array $parametros = null;

    /** @var array<string, true>|null */
    private static ?array $elementos = null;

    /** @return array<string, array{string, int}> El código y la línea de la apertura. */
    public static function bloquesPhp(): array
    {
        $casos = [];
        foreach (self::documento()->bloques() as $bloque) {
            if ($bloque['lenguaje'] === 'php') {
                $casos['AGENTS.md:' . $bloque['linea']] = [$bloque['codigo'], $bloque['linea']];
            }
        }
        return $casos;
    }

    public function testLaGuiaTieneBloquesPhpYCodigoEnLinea(): void
    {
        self::assertNotSame([], self::bloquesPhp(), 'AGENTS.md no tiene bloques PHP.');
        self::assertNotSame([], self::documento()->codigoEnLinea(), 'AGENTS.md no tiene código en línea.');
    }

    #[DataProvider('bloquesPhp')]
    public function testElBloquePhpCompila(string $codigo, int $linea): void
    {
        $archivo = (string) tempnam(sys_get_temp_dir(), 'pkuatia_agents_');
        try {
            file_put_contents($archivo, "<?php\n$codigo\n");
            $resultado = self::ejecutar([PHP_BINARY, '-d', 'display_errors=1', '-d', 'error_reporting=-1', '-l', $archivo]);
        } finally {
            @unlink($archivo);
        }
        self::assertNotNull($resultado, 'No se pudo ejecutar php -l.');
        [$codigoSalida, $salida, $errores] = $resultado;
        $salida = str_replace($archivo, "AGENTS.md:$linea", $salida . $errores);
        self::assertSame(0, $codigoSalida, "El bloque de AGENTS.md:$linea no compila:\n$salida");
        self::assertDoesNotMatchRegularExpression('/\b(Warning|Deprecated|Notice)\b/', $salida, "El bloque de AGENTS.md:$linea compila con avisos:\n$salida");
    }

    #[DataProvider('bloquesPhp')]
    public function testLosNombresDelBloquePhpExisten(string $codigo, int $linea): void
    {
        $problemas = VerificadorNombresPhp::problemas($codigo, self::raiz() . '/src', 'IonysDev\\Pkuatia\\', self::CONTEXTO);
        self::assertSame([], $problemas, "Nombres que no existen en el bloque de AGENTS.md:$linea (líneas del bloque).");
    }

    /** Rutas, clases, métodos, constantes, opciones, parámetros, campos del MT, elementos, scripts y comandos de pkuatia. */
    public function testElCodigoEnLineaYLosComandosNombranLoQueExiste(): void
    {
        self::assertSame([], self::problemasDeNombres(self::contenido(), 'AGENTS.md'));
    }

    public function testLaTablaDeEnumsListaCasosQueExisten(): void
    {
        [$problemas, $filas] = self::problemasDeEnums(self::contenido(), 'AGENTS.md');
        self::assertNotSame([], $filas, 'AGENTS.md no tiene la tabla de enums.');
        self::assertSame([], $problemas);
    }

    public function testLaTablaDeExcepcionesDeNombresEsLaDelCatalogo(): void
    {
        $esperadas = [];
        foreach (CatalogoCampos::excepcionesDeNombres() as $campo) {
            $esperadas[] = self::filaDeExcepcion(
                (string) $campo->getCampoMT(),
                $campo->getElemento(),
                (new \ReflectionClass((string) $campo->getClase()))->getShortName(),
                (string) $campo->getPropiedad(),
                $campo->getSetter(),
                $campo->getGetter(),
            );
        }
        self::assertNotSame([], $esperadas, 'El catálogo no tiene excepciones a la regla de nombres.');
        self::assertSame($esperadas, self::filasDeExcepciones(self::contenido()), 'La tabla de excepciones de AGENTS.md no es CatalogoCampos::excepcionesDeNombres(), en el mismo orden.');
    }

    public function testLosEnlacesRelativosYSusAnclasExisten(): void
    {
        self::assertSame([], self::problemasDeEnlaces(self::contenido(), 'AGENTS.md'));
    }

    public function testLoQueLaGuiaDiceQueNoExisteSigueSinExistir(): void
    {
        $enLinea = array_column(self::documento()->codigoEnLinea(), 'codigo');
        foreach (self::AUSENTES as $nombre) {
            self::assertContains("$nombre()", $enLinea, "AGENTS.md ya no nombra $nombre(): sacalo de AUSENTES.");
            self::assertArrayNotHasKey(strtolower($nombre), self::metodosDeSrc(), "$nombre() existe en src/: corregí \"Lo que PKuatia no hace\" en AGENTS.md.");
        }
    }

    public function testClaudeMdSoloImportaAgentsMd(): void
    {
        $contenido = (string) file_get_contents(self::raiz() . '/CLAUDE.md');
        $normalizado = rtrim((string) preg_replace('/\R/', "\n", $contenido), "\n");
        self::assertSame('@AGENTS.md', $normalizado, 'CLAUDE.md tiene que ser solo @AGENTS.md: las reglas van en AGENTS.md.');
    }

    public function testLaReglaDeCursorSeAplicaSiempreYRemiteAAgentsMd(): void
    {
        $contenido = str_replace("\r\n", "\n", (string) file_get_contents(self::raiz() . '/.cursor/rules/pkuatia.mdc'));
        self::assertSame(1, preg_match('/\A---\n(.*?)\n---\n(.*)\z/s', $contenido, $partes), 'pkuatia.mdc no empieza con el frontmatter entre ---.');
        self::assertMatchesRegularExpression('/^alwaysApply:\s*true\s*$/m', $partes[1], 'La regla de Cursor tiene que tener alwaysApply: true.');
        self::assertStringContainsString('AGENTS.md', $partes[2], 'La regla de Cursor tiene que remitir a AGENTS.md.');
    }

    public function testAgentsMdViajaEnElPaqueteYClaudeMdYCursorNo(): void
    {
        self::exigirGit();
        $nombradas = [];
        foreach (self::documento()->codigoEnLinea() as $codigo) {
            if (preg_match('/^vendor\/ionysdev\/pkuatia\/(.+)$/', $codigo['codigo'], $m)) {
                $nombradas[] = $m[1];
            }
        }
        $dentro = array_values(array_unique([...self::EN_EL_PAQUETE, ...$nombradas]));
        $excluidas = self::excluidasDelPaquete([...$dentro, ...self::FUERA_DEL_PAQUETE]);
        foreach ($dentro as $ruta) {
            self::assertNotContains($ruta, $excluidas, "$ruta tiene que viajar en el paquete: sacale el export-ignore en .gitattributes.");
        }
        foreach (self::FUERA_DEL_PAQUETE as $ruta) {
            self::assertContains($ruta, $excluidas, "$ruta no tiene que viajar en el paquete: falta export-ignore en .gitattributes.");
        }
    }

    public function testLosArchivosParaAgentesSeVersionan(): void
    {
        self::exigirGit();
        $resultado = self::ejecutar(['git', '-C', self::raiz(), 'check-ignore', '--no-index', '--', ...self::VERSIONADOS]);
        self::assertNotNull($resultado);
        // check-ignore sale con 1 si ninguna ruta está ignorada y con 0 si alguna lo está (la lista en la salida).
        self::assertSame(1, $resultado[0], "Archivos para agentes ignorados por .gitignore:\n{$resultado[1]}{$resultado[2]}");
    }

    /** Los controles no son vacíos: detectan lo que no existe y aceptan lo que sí. */
    public function testLosControlesDetectanLoQueNoExiste(): void
    {
        $malo = implode("\n", [
            '`docs/no-existe.md`',
            '`Sifen::EnviarDEE()`',
            '`metodoQueNoExiste()`',
            '`ClaseQueNoExiste`',
            '`pkuatia comando-que-no-existe`',
            '`composer script-que-no-existe`',
            '`$config->opcionQueNoExiste`',
            '`vendor/bin/no-existe`',
            '`Z999`',
            '`parametroQueNoExiste: 77`',
            '`CamCondOpe::NoExiste`',
            '`vendor/ionysdev/pkuatia/NO-EXISTE.md`',
            '`IonysDev\Pkuatia\NoExiste`',
            '`dElementoQueNoExiste`',
            '| `CamCondOpe` | `Contado` |',
            '| `CamCondOpe` | `Contado`, `Otro` y 1 más |',
            '[enlace](docs/no-existe.md) y [ancla](#no-existe)',
            '```bash',
            'composer test && composer no-existe',
            'vendor/bin/pkuatia no-existe',
            'php tools/no-existe.php',
            '```',
        ]);
        $lineas = fn (array $problemas): array => array_map(fn (string $p): int => (int) explode(':', $p, 3)[1], $problemas);
        $nombres = self::problemasDeNombres($malo, 'malo.md');
        self::assertSame([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 19, 20, 21], $lineas($nombres), implode("\n", $nombres));
        $enums = self::problemasDeEnums($malo, 'malo.md')[0];
        self::assertSame([15, 16, 16], $lineas($enums), implode("\n", $enums));
        $enlaces = self::problemasDeEnlaces($malo, 'malo.md');
        self::assertSame([17, 17], $lineas($enlaces), implode("\n", $enlaces));

        $bueno = implode("\n", [
            '# Título',
            '`src/Sifen.php` `Sifen::EnviarDE()` `setGOpeDE()` `Factura` `pkuatia codigo` `composer test`',
            '`$config->wsdlCacheEnabled = true` `vendor/bin/pkuatia campo D207` `D207` `codUnidadMedida: 77`',
            '`CamIVATasaIVA::IVA10` `vendor/ionysdev/pkuatia/README.md` `RobRichards\XMLSecLibs\XMLSecurityDSig`',
            '`dCilin` `rProtDe` `xDE`',
            '| `CamCondOpe` | `Contado`, `Credito` |',
            '| `CamCondOpe` | `Contado` y 1 más |',
            '[enlace](README.md#-instalación) y [ancla](#título)',
            '```bash',
            'composer cs-check; vendor/bin/pkuatia validar factura.xml',
            '```',
        ]);
        self::assertSame([], self::problemasDeNombres($bueno, 'bueno.md'));
        self::assertSame([], self::problemasDeEnums($bueno, 'bueno.md')[0]);
        self::assertSame([], self::problemasDeEnlaces($bueno, 'bueno.md'));
    }

    /**
     * Los problemas del código en línea y de los bloques de consola de un documento.
     *
     * @return list<string> "archivo:línea: …", en el orden del documento (primero el texto, después los bloques).
     */
    private static function problemasDeNombres(string $contenido, string $archivo): array
    {
        $documento = new DocumentoMarkdown($contenido);
        $filasDeEnums = self::problemasDeEnums($contenido, $archivo)[1];
        $problemas = [];
        foreach ($documento->codigoEnLinea() as $codigo) {
            if (isset($filasDeEnums[$codigo['linea']])) {
                continue; // sus casos los controla problemasDeEnums()
            }
            $problema = self::problemaDelCodigo(trim($codigo['codigo']));
            if ($problema !== null) {
                $problemas[] = "$archivo:{$codigo['linea']}: `{$codigo['codigo']}`: $problema";
            }
        }
        foreach ($documento->bloques() as $bloque) {
            if (!in_array($bloque['lenguaje'], ['bash', 'sh', 'shell', 'console'], true)) {
                continue;
            }
            foreach (explode("\n", $bloque['codigo']) as $k => $linea) {
                foreach (self::problemasDeLaConsola($linea) as $problema) {
                    $problemas[] = "$archivo:" . ($bloque['linea'] + $k + 1) . ": $problema";
                }
            }
        }
        return $problemas;
    }

    /** Qué no existe de lo que nombra un fragmento de código en línea; null si existe o si no es algo que se controle. */
    private static function problemaDelCodigo(string $codigo): ?string
    {
        if (preg_match('/^vendor\/ionysdev\/pkuatia\/(.+)$/', $codigo, $m)) {
            return file_exists(self::raiz() . '/' . $m[1]) ? null : "no existe {$m[1]} en el repositorio";
        }
        if (preg_match('/^vendor\/bin\/([\w-]+)(?:\s+([a-z][a-z-]*))?/', $codigo, $m)) {
            if (!in_array("bin/{$m[1]}", self::binarios(), true)) {
                return "composer.json no declara bin/{$m[1]}";
            }
            return isset($m[2]) && $m[1] === 'pkuatia' && !self::esComandoDelCli($m[2]) ? "pkuatia no tiene el comando {$m[2]}" : null;
        }
        if (preg_match('/^pkuatia\s+([a-z][a-z-]*)/', $codigo, $m)) {
            return self::esComandoDelCli($m[1]) ? null : "pkuatia no tiene el comando {$m[1]}";
        }
        if (preg_match('/^composer\s+([a-z][\w:-]*)/', $codigo, $m)) {
            return self::esComandoDeComposer($m[1]) ? null : "composer.json no tiene el script {$m[1]}";
        }
        if (preg_match('/^php\s+(\S+)$/', $codigo, $m)) {
            return is_file(self::raiz() . '/' . $m[1]) ? null : "no existe {$m[1]}";
        }
        if (preg_match(self::RUTA, $codigo)) {
            return file_exists(self::raiz() . '/' . $codigo) ? null : 'no existe en el repositorio';
        }
        if (preg_match('/^\\\\?([A-Z]\w*)::(\$?\w+)(\(\))?$/', $codigo, $m)) {
            return self::problemaDelMiembro($m[1], $m[2], ($m[3] ?? '') !== '');
        }
        if (preg_match('/^\$config->(\w+)/', $codigo, $m)) {
            return property_exists(Config::class, $m[1]) ? null : "Config no tiene la opción {$m[1]}";
        }
        if (preg_match('/^(?:->|::)?(\w+)\(\)$/', $codigo, $m)) {
            if (in_array($m[1], self::AUSENTES, true)) {
                return null; // los controla testLoQueLaGuiaDiceQueNoExisteSigueSinExistir()
            }
            // PHP no distingue mayúsculas en los nombres de método: setGOpeDE() llama a setGOpeDe().
            return isset(self::metodosDeSrc()[strtolower($m[1])]) || function_exists($m[1]) ? null : 'ninguna clase de src/ tiene ese método público y no es una función';
        }
        if (preg_match('/^\\\\?[A-Z]\w*(?:\\\\\w+)+$/', $codigo)) {
            return self::existeElTipo(ltrim($codigo, '\\')) ? null : 'no existe esa clase';
        }
        if (preg_match('/^[A-Z]{1,6}\d{3}$/', $codigo)) {
            return CatalogoCampos::porId($codigo) !== null ? null : 'no es un campo del MT de CatalogoCampos';
        }
        if (strlen($codigo) >= 3 && preg_match('/^[A-Z][A-Za-z0-9]*[a-z][A-Za-z0-9]*$/', $codigo)) {
            return isset(self::clasesDeSrc()[$codigo]) || self::existeElTipo($codigo) ? null : 'no hay una clase con ese nombre en src/';
        }
        if (preg_match("/^([a-z]\w*): (?:\d+(?:\.\d+)?|'[^']*'|[A-Z]\w*::\w+)$/", $codigo, $m)) {
            return isset(self::parametrosDeSrc()[$m[1]]) ? null : "ningún método público de src/ tiene el parámetro {$m[1]}";
        }
        if (preg_match('/^[a-z]{1,2}[A-Z][A-Za-z0-9]*$/', $codigo)) {
            return isset(self::elementos()[$codigo]) ? null : 'no es un elemento de los XSD de producción ni una propiedad de src/';
        }
        return null;
    }

    /**
     * Los nombres de elementos del SIFEN (dCilin, gOblAfe, rProtDe…): los que declaran los XSD de producción
     * (src/Resources/xsd) y las propiedades de las clases de src/, que cubren las respuestas y los sobres SOAP.
     *
     * @return array<string, true>
     */
    private static function elementos(): array
    {
        if (self::$elementos !== null) {
            return self::$elementos;
        }
        $elementos = [];
        foreach (glob(self::raiz() . '/src/Resources/xsd/*.xsd') ?: [] as $xsd) {
            preg_match_all('/\bname="(\w+)"/', (string) file_get_contents($xsd), $m);
            $elementos += array_fill_keys($m[1], true);
        }
        foreach (array_merge(...array_values(self::clasesDeSrc())) as $clase) {
            foreach ((new \ReflectionClass($clase))->getProperties() as $propiedad) {
                $elementos[$propiedad->getName()] = true;
            }
        }
        return self::$elementos = $elementos;
    }

    private static function problemaDelMiembro(string $clase, string $miembro, bool $esMetodo): ?string
    {
        $candidatas = self::clasesDeSrc()[$clase] ?? [];
        if (count($candidatas) !== 1) {
            return count($candidatas) === 0 ? "no hay una clase $clase en src/" : "$clase es ambiguo";
        }
        $reflexion = new \ReflectionClass($candidatas[0]);
        $existe = match (true) {
            str_starts_with($miembro, '$') => $reflexion->hasProperty(substr($miembro, 1)) && $reflexion->getProperty(substr($miembro, 1))->isStatic(),
            $esMetodo => $reflexion->hasMethod($miembro) && $reflexion->getMethod($miembro)->getName() === $miembro && $reflexion->getMethod($miembro)->isPublic(),
            default => defined("{$candidatas[0]}::$miembro"),
        };
        return $existe ? null : "no existe en {$candidatas[0]}";
    }

    /** @return list<string> Los comandos de pkuatia, los scripts de Composer y los archivos de php que no existen. */
    private static function problemasDeLaConsola(string $linea): array
    {
        $problemas = [];
        if (preg_match_all('/(?:^|[\s;(&|])(?:vendor\/bin\/|php bin\/)?pkuatia\s+([a-z][a-z-]*)/', $linea, $m)) {
            foreach ($m[1] as $comando) {
                if (!self::esComandoDelCli($comando)) {
                    $problemas[] = "pkuatia no tiene el comando $comando";
                }
            }
        }
        if (preg_match_all('/(?:^|[\s;(&|])composer\s+([a-z][\w:-]*)/', $linea, $m)) {
            foreach ($m[1] as $script) {
                if (!self::esComandoDeComposer($script)) {
                    $problemas[] = "composer.json no tiene el script $script";
                }
            }
        }
        if (preg_match_all('/(?:^|\s)php\s+((?:bin|docs|test|tests|tools)\/[\w\/.-]+)/', $linea, $m)) {
            foreach ($m[1] as $ruta) {
                if (!is_file(self::raiz() . '/' . $ruta)) {
                    $problemas[] = "no existe $ruta";
                }
            }
        }
        return $problemas;
    }

    /**
     * Las filas de una tabla cuyo primer código es un enum de src/: cada caso listado existe y, si la fila no los lista
     * todos, dice cuántos faltan ("y 8 más").
     *
     * @return array{list<string>, array<int, true>} Los problemas y las líneas (desde 1) de esas filas.
     */
    private static function problemasDeEnums(string $contenido, string $archivo): array
    {
        $problemas = [];
        $filas = [];
        foreach (explode("\n", str_replace("\r\n", "\n", $contenido)) as $n => $linea) {
            if (!preg_match('/^\|\s*`([A-Z]\w*)`[^|]*\|(.*)\|\s*$/', $linea, $m)) {
                continue;
            }
            $enums = array_values(array_filter(self::clasesDeSrc()[$m[1]] ?? [], fn (string $clase): bool => enum_exists($clase)));
            if (count($enums) !== 1) {
                continue;
            }
            $filas[$n + 1] = true;
            $donde = "$archivo:" . ($n + 1) . ": {$m[1]}";
            $casos = array_map(fn (\UnitEnum $caso): string => $caso->name, $enums[0]::cases());
            preg_match_all('/`(\w+)`/', $m[2], $listados);
            $listados = array_values(array_unique($listados[1]));
            foreach ($listados as $caso) {
                if (!in_array($caso, $casos, true)) {
                    $problemas[] = "$donde no tiene el caso $caso";
                }
            }
            $faltan = preg_match('/\by (\d+) más/u', $m[2], $mas) ? (int) $mas[1] : 0;
            if (count($listados) + $faltan !== count($casos)) {
                $problemas[] = "$donde tiene " . count($casos) . ' casos y la fila lista ' . count($listados) . ($faltan > 0 ? " y dice que faltan $faltan" : ' sin decir que faltan');
            }
        }
        return [$problemas, $filas];
    }

    /** @return list<string> Las filas de la tabla de excepciones (primera columna, un ID del MT), normalizadas. */
    private static function filasDeExcepciones(string $contenido): array
    {
        $filas = [];
        foreach (explode("\n", str_replace("\r\n", "\n", $contenido)) as $linea) {
            if (preg_match('/^\|\s*(`[A-Z]+\d{3}`\s*\|.*?)\s*\|\s*$/', $linea, $m)) {
                $filas[] = (string) preg_replace('/\s*\|\s*/', ' | ', $m[1]);
            }
        }
        return $filas;
    }

    private static function filaDeExcepcion(string $campo, string $elemento, string $clase, string $propiedad, ?string $setter, ?string $getter): string
    {
        $setter = $setter === null ? 'sin setter' : "`$setter()`";
        $getter = $getter === null ? 'sin getter' : "`$getter()`";
        return "`$campo` | `$elemento` | `$clase` | `\$$propiedad` · $setter · $getter";
    }

    /** @return list<string> Los enlaces relativos a archivos o anclas que no existen. */
    private static function problemasDeEnlaces(string $contenido, string $archivo): array
    {
        $documento = new DocumentoMarkdown($contenido);
        $problemas = [];
        foreach ($documento->enlaces() as $enlace) {
            $destino = $enlace['destino'];
            if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $destino)) {
                continue; // externo
            }
            [$ruta, $ancla] = array_pad(explode('#', $destino, 2), 2, null);
            $ruta = rawurldecode(explode('?', (string) $ruta, 2)[0]);
            if ($ruta !== '' && !file_exists(self::raiz() . '/' . $ruta)) {
                $problemas[] = "$archivo:{$enlace['linea']}: $destino: no existe el archivo";
                continue;
            }
            if ($ancla === null || ($ruta !== '' && !str_ends_with($ruta, '.md'))) {
                continue;
            }
            $anclas = $ruta === '' ? $documento->anclas() : DocumentoMarkdown::desdeArchivo(self::raiz() . '/' . $ruta)->anclas();
            if (!isset($anclas[rawurldecode($ancla)])) {
                $problemas[] = "$archivo:{$enlace['linea']}: $destino: no existe el ancla";
            }
        }
        return $problemas;
    }

    /**
     * Las rutas que git archive deja afuera: export-ignore en la ruta o en una carpeta que la contiene (git check-attr
     * sobre un archivo no hereda el atributo de su carpeta, pero git archive no entra en una carpeta excluida).
     *
     * @param list<string> $rutas
     *
     * @return list<string>
     */
    private static function excluidasDelPaquete(array $rutas): array
    {
        $prefijos = fn (string $ruta): array => array_map(
            fn (int $i): string => implode('/', array_slice(explode('/', trim($ruta, '/')), 0, $i)),
            range(1, count(explode('/', trim($ruta, '/')))),
        );
        $consultas = array_values(array_unique(array_merge(...array_map($prefijos, $rutas))));
        $resultado = self::ejecutar(['git', '-C', self::raiz(), 'check-attr', 'export-ignore', '--', ...$consultas]);
        self::assertNotNull($resultado);
        self::assertSame(0, $resultado[0], $resultado[2]);
        $marcadas = [];
        foreach (preg_split('/\R/', trim($resultado[1])) ?: [] as $linea) {
            if (preg_match('/^(.+): export-ignore: set$/', $linea, $m)) {
                $marcadas[$m[1]] = true;
            }
        }
        return array_values(array_filter($rutas, function (string $ruta) use ($prefijos, $marcadas): bool {
            foreach ($prefijos($ruta) as $prefijo) {
                if (isset($marcadas[$prefijo])) {
                    return true;
                }
            }
            return false;
        }));
    }

    private static function exigirGit(): void
    {
        $resultado = self::ejecutar(['git', '-C', self::raiz(), 'rev-parse', '--is-inside-work-tree']);
        if ($resultado === null || $resultado[0] !== 0 || trim($resultado[1]) !== 'true') {
            self::markTestSkipped('Sin git o fuera de una copia de trabajo: no se puede leer .gitattributes ni .gitignore con git.');
        }
    }

    private static function raiz(): string
    {
        return (string) realpath(self::RAIZ);
    }

    private static function contenido(): string
    {
        return (string) file_get_contents(self::raiz() . '/AGENTS.md');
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

    private static function esComandoDeComposer(string $comando): bool
    {
        return in_array($comando, [...array_keys((array) (self::composer()['scripts'] ?? [])), ...self::COMANDOS_COMPOSER], true);
    }

    /** @return list<string> Los binarios que declara composer.json ("bin"). */
    private static function binarios(): array
    {
        return array_values(array_map('strval', (array) (self::composer()['bin'] ?? [])));
    }

    /** @return array<string, mixed> */
    private static function composer(): array
    {
        return (array) json_decode((string) file_get_contents(self::raiz() . '/composer.json'), true);
    }

    private static function existeElTipo(string $nombre): bool
    {
        return class_exists($nombre) || interface_exists($nombre) || enum_exists($nombre);
    }

    /** @return array<string, list<class-string>> Nombre corto => clases de src/ con ese nombre. */
    private static function clasesDeSrc(): array
    {
        if (self::$clases !== null) {
            return self::$clases;
        }
        $raiz = str_replace('\\', '/', self::raiz()) . '/src/';
        $clases = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz, RecursiveDirectoryIterator::SKIP_DOTS)) as $archivo) {
            $relativa = substr(str_replace('\\', '/', $archivo->getPathname()), strlen($raiz));
            if (!str_ends_with($relativa, '.php') || str_starts_with($relativa, 'Resources/')) {
                continue;
            }
            $clase = 'IonysDev\\Pkuatia\\' . str_replace('/', '\\', substr($relativa, 0, -4));
            if (self::existeElTipo($clase)) {
                $clases[basename($relativa, '.php')][] = $clase;
            }
        }
        return self::$clases = $clases;
    }

    /** @return array<string, true> Los métodos públicos de las clases de src/, en minúsculas. */
    private static function metodosDeSrc(): array
    {
        if (self::$metodos === null) {
            self::leerMetodosDeSrc();
        }
        return (array) self::$metodos;
    }

    /** @return array<string, true> Los nombres de los parámetros de los métodos públicos de src/. */
    private static function parametrosDeSrc(): array
    {
        if (self::$parametros === null) {
            self::leerMetodosDeSrc();
        }
        return (array) self::$parametros;
    }

    private static function leerMetodosDeSrc(): void
    {
        self::$metodos = [];
        self::$parametros = [];
        foreach (array_merge(...array_values(self::clasesDeSrc())) as $clase) {
            foreach ((new \ReflectionClass($clase))->getMethods(\ReflectionMethod::IS_PUBLIC) as $metodo) {
                self::$metodos[strtolower($metodo->getName())] = true;
                foreach ($metodo->getParameters() as $parametro) {
                    self::$parametros[$parametro->getName()] = true;
                }
            }
        }
    }

    /**
     * @param list<string> $comando
     *
     * @return array{int, string, string}|null El código de salida, la salida estándar y la de errores; null si no se pudo
     *         lanzar el proceso.
     */
    private static function ejecutar(array $comando): ?array
    {
        $tuberias = [];
        $proceso = @proc_open($comando, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $tuberias);
        if (!is_resource($proceso)) {
            return null;
        }
        fclose($tuberias[0]);
        $salida = (string) stream_get_contents($tuberias[1]);
        $errores = (string) stream_get_contents($tuberias[2]);
        fclose($tuberias[1]);
        fclose($tuberias[2]);
        return [proc_close($proceso), $salida, $errores];
    }
}
