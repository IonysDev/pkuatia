<?php

namespace IonysDev\Pkuatia\Tests\Support;

use PhpToken;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionProperty;
use ReflectionType;
use ReflectionUnionType;

/**
 * Controla, sin ejecutarlo, que existan los nombres que usa un ejemplo de código PHP de la documentación (Fase E, E7:
 * README; E8 lo reusa para AGENTS.md):
 *
 * - las clases de cada `use`, `new`, `catch`, `instanceof`, tipo de parámetro o de retorno y `Clase::`;
 * - los métodos estáticos (`Clase::metodo(`), las constantes y los casos de enum (`Clase::NOMBRE`) y las propiedades
 *   estáticas (`Clase::$nombre`);
 * - los métodos (`->metodo(`) y las propiedades (`->nombre`) de un objeto de tipo conocido. El tipo se infiere de `new`,
 *   de `clone`, de los tipos de retorno y de propiedad (con su `@return`/`@var` list<X>, X[] o array<k, X> para `[0]` y
 *   `foreach`), de `catch` y de los casos de enum. Una variable asignada con tipos distintos queda sin tipo;
 * - si el tipo no se puede inferir (un parámetro de una función flecha, una variable que el ejemplo no define), que el
 *   nombre sea el de un método o una propiedad pública de alguna clase de src/ o de las que el ejemplo nombra: un método
 *   inventado se detecta igual;
 * - las funciones.
 *
 * Distingue mayúsculas y minúsculas en las clases, los métodos, las constantes y las propiedades: el autoload de Linux
 * no encuentra una clase mal escrita aunque en Windows sí.
 */
final class VerificadorNombresPhp
{
    private const NO_CLASES = ['int', 'float', 'string', 'bool', 'array', 'callable', 'iterable', 'object', 'mixed', 'void', 'never', 'null', 'false', 'true', 'self', 'static', 'parent'];

    private const NOMBRES = [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED];

    private const FLECHAS = [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR];

    /** @var array<string, array{metodos: array<string, true>, propiedades: array<string, true>}> Por carpeta src/. */
    private static array $nombresDeSrc = [];

    /** @var array<string, array{espacio: string, usos: array<string, string>}> Por archivo de clase. */
    private static array $contextoDeArchivo = [];

    /** @var list<PhpToken> Los tokens del ejemplo, sin espacios ni comentarios. */
    private array $t = [];

    /** @var array<int, int> Índice de cada paréntesis, corchete o llave => el de su pareja. */
    private array $pareja = [];

    /** @var array<string, string> Alias de cada `use` => clase. */
    private array $usos = [];

    /** @var array<string, string|null> Variable => tipo inferido (null: desconocido o ambiguo). */
    private array $variables = [];

    /** @var array<string, true> */
    private array $metodosNombrados = [];

    /** @var array<string, true> */
    private array $propiedadesNombradas = [];

    /** @var list<string> */
    private array $problemas = [];

    /**
     * @param array<string, string> $contexto
     */
    private function __construct(
        private readonly string $dirSrc,
        private readonly string $espacioSrc,
        private readonly array $contexto,
    ) {
    }

    /**
     * Los nombres del ejemplo que no existen.
     *
     * @param string                $codigo     El código, sin "<?php".
     * @param string                $dirSrc     La carpeta src/ de la librería: sus métodos y propiedades públicos son los
     *                                          que se admiten sobre un objeto de tipo desconocido.
     * @param string                $espacioSrc El espacio de nombres PSR-4 de esa carpeta.
     * @param array<string, string> $contexto   El tipo de las variables que el ejemplo usa sin definirlas, por ejemplo
     *                                          ['$factura' => Factura::class].
     *
     * @return list<string> Un problema por línea ("línea 3: …"); vacío si todo existe.
     */
    public static function problemas(string $codigo, string $dirSrc, string $espacioSrc = 'IonysDev\\Pkuatia\\', array $contexto = []): array
    {
        $verificador = new self($dirSrc, $espacioSrc, $contexto);
        $verificador->analizar($codigo);
        return array_values(array_unique($verificador->problemas));
    }

    private function analizar(string $codigo): void
    {
        foreach (PhpToken::tokenize("<?php\n" . $codigo) as $token) {
            if (!$token->isIgnorable()) {
                $this->t[] = $token;
            }
        }
        $this->emparejar();
        $total = count($this->t);
        for ($i = 0; $i < $total; $i++) {
            $token = $this->t[$i];
            if ($token->is(T_USE) && $this->es($i + 1, self::NOMBRES)) {
                $i = $this->leerUso($i);
            } elseif ($token->is(T_NEW) && $this->es($i + 1, self::NOMBRES)) {
                $this->claseNombrada($i + 1);
            } elseif ($token->is(T_INSTANCEOF) && $this->es($i + 1, self::NOMBRES)) {
                $this->claseNombrada($i + 1);
            } elseif ($token->is(T_DOUBLE_COLON)) {
                $this->miembroEstatico($i);
            } elseif ($token->is(self::FLECHAS) && $this->es($i + 1, T_STRING)) {
                $this->miembro($i);
            } elseif ($token->is(T_CATCH)) {
                $this->leerCatch($i);
            } elseif ($token->is([T_FUNCTION, T_FN])) {
                $this->leerFirma($i);
            } elseif ($token->is(T_FOREACH)) {
                $this->leerForeach($i);
            } elseif ($token->is(T_VARIABLE) && $this->texto($i + 1) === '=' && !$this->es($i - 1, [T_DOUBLE_COLON, ...self::FLECHAS])) {
                $fin = $this->finDeExpresion($i + 2);
                $this->registrar($token->text, $this->tipoExpresion($i + 2, $fin - 1));
            } elseif ($token->is(self::NOMBRES) && $this->texto($i + 1) === '(' && !$this->es($i - 1, [T_DOUBLE_COLON, T_NEW, T_FUNCTION, T_FN, ...self::FLECHAS])) {
                $funcion = ltrim($token->text, '\\');
                if (!function_exists($funcion)) {
                    $this->problema($i, "no existe la función $funcion()");
                }
            }
        }
    }

    /** `use Clase [as Alias][, …];`: registra cada alias y controla la clase. Devuelve el índice del ";". */
    private function leerUso(int $i): int
    {
        $k = $i + 1;
        while ($this->es($k, self::NOMBRES)) {
            $clase = ltrim($this->t[$k]->text, '\\');
            $partes = explode('\\', $clase);
            $alias = end($partes);
            $k++;
            if ($this->es($k, T_AS) && $this->es($k + 1, T_STRING)) {
                $alias = $this->t[$k + 1]->text;
                $k += 2;
            }
            $this->usos[$alias] = $clase;
            $this->controlarClase($clase, $i);
            if ($this->texto($k) !== ',') {
                break;
            }
            $k++;
        }
        return $k;
    }

    /** `Clase::metodo(`, `Clase::NOMBRE`, `Clase::$propiedad` o `Clase::class`. */
    private function miembroEstatico(int $i): void
    {
        if (!$this->es($i - 1, self::NOMBRES) || in_array(strtolower($this->t[$i - 1]->text), ['self', 'static', 'parent'], true)) {
            return;
        }
        $clase = $this->claseNombrada($i - 1);
        if ($clase === null || !isset($this->t[$i + 1])) {
            return;
        }
        $nombre = $this->t[$i + 1];
        $reflexion = new ReflectionClass($clase);
        if ($nombre->is(T_CLASS)) {
            return;
        }
        if ($nombre->is(T_VARIABLE)) {
            $propiedad = substr($nombre->text, 1);
            if (!$reflexion->hasProperty($propiedad) || !$reflexion->getProperty($propiedad)->isStatic()) {
                $this->problema($i, "no existe la propiedad estática $clase::{$nombre->text}");
            }
            return;
        }
        if (!$nombre->is(T_STRING)) {
            return;
        }
        if ($this->texto($i + 2) === '(') {
            $this->controlarMetodo($reflexion, $nombre->text, $i, true);
        } elseif (!defined("$clase::{$nombre->text}")) {
            $this->problema($i, "no existe la constante ni el caso $clase::{$nombre->text}");
        }
    }

    /** `->metodo(` o `->propiedad` (también con `?->`). */
    private function miembro(int $i): void
    {
        $nombre = $this->t[$i + 1]->text;
        [$tipo] = $this->tipoHasta($i - 1);
        $esMetodo = $this->texto($i + 2) === '(';
        if ($tipo !== null && !str_ends_with($tipo, '[]')) {
            $reflexion = new ReflectionClass($tipo);
            if ($esMetodo) {
                $this->controlarMetodo($reflexion, $nombre, $i, false);
            } elseif (!$this->tienePropiedad($reflexion, $nombre)) {
                $this->problema($i, "no existe la propiedad pública $tipo::\$$nombre");
            }
            return;
        }
        $conocidos = $this->nombresDeSrc();
        if ($esMetodo && !isset($conocidos['metodos'][$nombre]) && !isset($this->metodosNombrados[$nombre])) {
            $this->problema($i, "ninguna clase de src/ ni de las que nombra el ejemplo tiene un método público $nombre()");
        } elseif (!$esMetodo && !isset($conocidos['propiedades'][$nombre]) && !isset($this->propiedadesNombradas[$nombre])) {
            $this->problema($i, "ninguna clase de src/ ni de las que nombra el ejemplo tiene una propiedad pública \$$nombre");
        }
    }

    /** `catch (A | B $e)`: controla las clases y, si es una sola, le da su tipo a la variable. */
    private function leerCatch(int $i): void
    {
        $cierre = $this->texto($i + 1) === '(' ? ($this->pareja[$i + 1] ?? null) : null;
        if ($cierre === null) {
            return;
        }
        $clases = [];
        for ($k = $i + 2; $k < $cierre; $k++) {
            if ($this->es($k, self::NOMBRES)) {
                $clases[] = $this->claseNombrada($k);
            } elseif ($this->es($k, T_VARIABLE)) {
                $this->registrar($this->t[$k]->text, count($clases) === 1 ? $clases[0] : null);
            }
        }
    }

    /** `function (Tipo $x) use (…): Tipo` o `fn (Tipo $x): Tipo =>`: controla las clases de los tipos. */
    private function leerFirma(int $i): void
    {
        $k = $i + 1;
        while (isset($this->t[$k]) && $this->texto($k) !== '(') {
            $k++;
        }
        $cierre = $this->pareja[$k] ?? null;
        if ($cierre === null) {
            return;
        }
        for ($p = $k + 1; $p < $cierre; $p++) {
            if ($this->es($p, self::NOMBRES) && ($this->es($p + 1, [T_VARIABLE, T_ELLIPSIS]) || in_array($this->texto($p + 1), ['|', '&'], true) || $this->es($p + 1, [T_AMPERSAND_FOLLOWED_BY_VAR_OR_VARARG]))) {
                $this->tipoDeFirma($p);
            }
        }
        $k = $cierre + 1;
        if ($this->es($k, T_USE) && $this->texto($k + 1) === '(') {
            $k = ($this->pareja[$k + 1] ?? $k) + 1;
        }
        if ($this->texto($k) === ':') {
            for ($k++; isset($this->t[$k]) && ($this->es($k, self::NOMBRES) || in_array($this->texto($k), ['?', '|'], true)); $k++) {
                if ($this->es($k, self::NOMBRES)) {
                    $this->tipoDeFirma($k);
                }
            }
        }
    }

    private function tipoDeFirma(int $k): void
    {
        if (!in_array(strtolower(ltrim($this->t[$k]->text, '\\')), self::NO_CLASES, true)) {
            $this->claseNombrada($k);
        }
    }

    /** `foreach (expresión as [$clave =>] $valor)`: si la expresión es una lista de X, $valor es X. */
    private function leerForeach(int $i): void
    {
        $cierre = $this->texto($i + 1) === '(' ? ($this->pareja[$i + 1] ?? null) : null;
        if ($cierre === null) {
            return;
        }
        $as = null;
        for ($k = $i + 2; $k < $cierre; $k++) {
            if (isset($this->pareja[$k]) && $this->pareja[$k] > $k) {
                $k = $this->pareja[$k];
            } elseif ($this->es($k, T_AS)) {
                $as = $k;
                break;
            }
        }
        if ($as === null) {
            return;
        }
        $tipo = $this->tipoExpresion($i + 2, $as - 1);
        $elemento = $tipo !== null && str_ends_with($tipo, '[]') ? substr($tipo, 0, -2) : null;
        $valor = null;
        for ($k = $as + 1; $k < $cierre; $k++) {
            if ($this->es($k, T_VARIABLE)) {
                $valor = $k;
            }
        }
        if ($valor !== null) {
            $this->registrar($this->t[$valor]->text, $elemento);
        }
    }

    /**
     * El tipo de la expresión que termina en el token $j y el índice del token donde empieza. Solo sigue cadenas de
     * variables, `new`, `clone`, llamadas, propiedades, `[índice]`, paréntesis y casos de enum; en cualquier otro caso,
     * tipo null y la expresión empieza en $j.
     *
     * @return array{0: string|null, 1: int}
     */
    private function tipoHasta(int $j): array
    {
        if (!isset($this->t[$j])) {
            return [null, $j];
        }
        $token = $this->t[$j];
        if ($token->is(T_VARIABLE)) {
            if ($this->es($j - 1, T_DOUBLE_COLON)) {
                return [null, $j];
            }
            $tipo = array_key_exists($token->text, $this->variables) ? $this->variables[$token->text] : ($this->contexto[$token->text] ?? null);
            return [$tipo, $this->es($j - 1, T_CLONE) ? $j - 1 : $j];
        }
        if ($token->text === ')') {
            return $this->tipoHastaParentesis($j);
        }
        if ($token->text === ']') {
            $apertura = $this->pareja[$j] ?? null;
            if ($apertura === null || !($this->es($apertura - 1, [T_VARIABLE, T_STRING]) || in_array($this->texto($apertura - 1), [')', ']'], true))) {
                return [null, $apertura ?? $j]; // un arreglo literal
            }
            [$tipo, $inicio] = $this->tipoHasta($apertura - 1);
            return [$tipo !== null && str_ends_with($tipo, '[]') ? substr($tipo, 0, -2) : null, $inicio];
        }
        if ($token->is(T_STRING) && $this->es($j - 1, self::FLECHAS)) {
            [$receptor, $inicio] = $this->tipoHasta($j - 2);
            return [$receptor === null || str_ends_with($receptor, '[]') ? null : $this->tipoDePropiedad($receptor, $token->text), $inicio];
        }
        if ($token->is(T_STRING) && $this->es($j - 1, T_DOUBLE_COLON) && $this->es($j - 2, self::NOMBRES)) {
            $clase = $this->resolver($this->t[$j - 2]);
            $esCaso = $clase !== null && $this->existeClase($clase) && enum_exists($clase) && (new \ReflectionEnum($clase))->hasCase($token->text);
            return [$esCaso ? $clase : null, $j - 2];
        }
        return [null, $j];
    }

    /** @return array{0: string|null, 1: int} */
    private function tipoHastaParentesis(int $j): array
    {
        $apertura = $this->pareja[$j] ?? null;
        if ($apertura === null) {
            return [null, $j];
        }
        $antes = $apertura - 1;
        if ($this->es($antes, self::NOMBRES)) {
            $nombre = $this->t[$antes]->text;
            if ($this->es($antes - 1, self::FLECHAS)) {
                [$receptor, $inicio] = $this->tipoHasta($antes - 2);
                return [$receptor === null || str_ends_with($receptor, '[]') ? null : $this->tipoDeRetorno($receptor, $nombre), $inicio];
            }
            if ($this->es($antes - 1, T_DOUBLE_COLON) && $this->es($antes - 2, self::NOMBRES)) {
                $clase = $this->resolver($this->t[$antes - 2]);
                return [$clase === null || !$this->existeClase($clase) ? null : $this->tipoDeRetorno($clase, $nombre), $antes - 2];
            }
            if ($this->es($antes - 1, T_NEW)) {
                $clase = $this->resolver($this->t[$antes]);
                return [$clase !== null && $this->existeClase($clase) ? $clase : null, $antes - 1];
            }
            return [null, $antes]; // una función
        }
        if ($this->es($antes, T_VARIABLE) || in_array($this->texto($antes), [')', ']'], true)) {
            [, $inicio] = $this->tipoHasta($antes);
            return [null, $inicio]; // se llama a algo que devuelve un callable
        }
        [$tipo, $inicio] = $this->tipoHasta($j - 1); // paréntesis de agrupación
        return [$inicio === $apertura + 1 ? $tipo : null, $apertura];
    }

    /** El tipo de la expresión entre los tokens $desde y $hasta (incluidos), si es una sola cadena. */
    private function tipoExpresion(int $desde, int $hasta): ?string
    {
        if ($hasta < $desde) {
            return null;
        }
        [$tipo, $inicio] = $this->tipoHasta($hasta);
        return $inicio === $desde ? $tipo : null;
    }

    /** El índice del token que termina la expresión que empieza en $desde (";", ",", o un cierre sin pareja adentro). */
    private function finDeExpresion(int $desde): int
    {
        for ($k = $desde; isset($this->t[$k]); $k++) {
            if (isset($this->pareja[$k]) && $this->pareja[$k] > $k) {
                $k = $this->pareja[$k];
                continue;
            }
            if (in_array($this->texto($k), [';', ',', ')', ']', '}'], true)) {
                return $k;
            }
        }
        return count($this->t);
    }

    private function registrar(string $variable, ?string $tipo): void
    {
        if (!array_key_exists($variable, $this->variables)) {
            $this->variables[$variable] = $tipo;
        } elseif ($this->variables[$variable] !== $tipo) {
            $this->variables[$variable] = null;
        }
    }

    private function tipoDeRetorno(string $clase, string $metodo): ?string
    {
        $reflexion = new ReflectionClass($clase);
        if (!$reflexion->hasMethod($metodo)) {
            return null;
        }
        $m = $reflexion->getMethod($metodo);
        $tipo = $m->getReturnType() ?? ($m->hasTentativeReturnType() ? $m->getTentativeReturnType() : null);
        return $this->tipoDeclarado($tipo, $m->getDeclaringClass(), $clase, $m->getDocComment(), 'return');
    }

    private function tipoDePropiedad(string $clase, string $propiedad): ?string
    {
        $reflexion = new ReflectionClass($clase);
        if (!$reflexion->hasProperty($propiedad)) {
            return null;
        }
        $p = $reflexion->getProperty($propiedad);
        return $this->tipoDeclarado($p->getType(), $p->getDeclaringClass(), $clase, $p->getDocComment(), 'var');
    }

    /**
     * Una clase, una lista de una clase ("Clase[]") o null, según el tipo declarado y, para un arreglo o si no hay tipo,
     * según el docblock.
     *
     * @param ReflectionClass<object> $declarante
     */
    private function tipoDeclarado(?ReflectionType $tipo, ReflectionClass $declarante, string $clase, string|false $doc, string $etiqueta): ?string
    {
        $nombres = [];
        if ($tipo instanceof ReflectionNamedType) {
            $nombres[] = $tipo->getName();
        } elseif ($tipo instanceof ReflectionUnionType) {
            foreach ($tipo->getTypes() as $parte) {
                if ($parte instanceof ReflectionNamedType) {
                    $nombres[] = $parte->getName();
                }
            }
        }
        $clases = [];
        $arreglo = $tipo === null;
        foreach ($nombres as $nombre) {
            $minusculas = strtolower($nombre);
            if ($minusculas === 'self') {
                $clases[] = $declarante->getName();
            } elseif ($minusculas === 'static') {
                $clases[] = $clase;
            } elseif ($minusculas === 'array' || $minusculas === 'iterable') {
                $arreglo = true;
            } elseif (!in_array($minusculas, self::NO_CLASES, true)) {
                $clases[] = $nombre;
            }
        }
        if (count($clases) === 1) {
            return $clases[0];
        }
        return $clases === [] && $arreglo && $doc !== false ? $this->tipoDeDocblock($doc, $etiqueta, $declarante) : null;
    }

    /** @param ReflectionClass<object> $declarante */
    private function tipoDeDocblock(string $doc, string $etiqueta, ReflectionClass $declarante): ?string
    {
        if (!preg_match('/@' . $etiqueta . '\s+(\S.*)$/m', $doc, $m)) {
            return null;
        }
        $resto = $m[1];
        $profundidad = 0;
        $largo = strlen($resto);
        for ($k = 0; $k < $largo; $k++) {
            $c = $resto[$k];
            if (str_contains('<{(', $c)) {
                $profundidad++;
            } elseif (str_contains('>})', $c)) {
                $profundidad--;
            } elseif ($profundidad === 0 && ctype_space($c)) {
                break;
            }
        }
        $partes = array_values(array_filter(
            explode('|', ltrim(substr($resto, 0, $k), '?')),
            fn (string $parte) => !in_array(strtolower($parte), ['null', 'false'], true)
        ));
        if (count($partes) !== 1) {
            return null;
        }
        if (preg_match('/^(?:list|array|iterable|non-empty-list|non-empty-array)<(?:[^,<>]+,\s*)?([\\\\\w]+)>$/', $partes[0], $e) || preg_match('/^([\\\\\w]+)\[\]$/', $partes[0], $e)) {
            $elemento = $this->resolverEnArchivo($e[1], $declarante);
            return $elemento === null ? null : $elemento . '[]';
        }
        return preg_match('/^[\\\\\w]+$/', $partes[0]) && !in_array(strtolower($partes[0]), self::NO_CLASES, true) ? $this->resolverEnArchivo($partes[0], $declarante) : null;
    }

    /**
     * Un nombre de clase de un docblock, resuelto con el espacio de nombres y los `use` del archivo que lo declara.
     *
     * @param ReflectionClass<object> $declarante
     */
    private function resolverEnArchivo(string $nombre, ReflectionClass $declarante): ?string
    {
        if (str_starts_with($nombre, '\\')) {
            $clase = substr($nombre, 1);
        } else {
            $contexto = self::contextoDeArchivo($declarante);
            $partes = explode('\\', $nombre, 2);
            if (isset($contexto['usos'][$partes[0]])) {
                $clase = $contexto['usos'][$partes[0]] . (isset($partes[1]) ? '\\' . $partes[1] : '');
            } else {
                $clase = ($contexto['espacio'] === '' ? '' : $contexto['espacio'] . '\\') . $nombre;
            }
        }
        return $this->existeClase($clase) ? $clase : null;
    }

    /**
     * @param ReflectionClass<object> $clase
     *
     * @return array{espacio: string, usos: array<string, string>}
     */
    private static function contextoDeArchivo(ReflectionClass $clase): array
    {
        $archivo = $clase->getFileName();
        if ($archivo === false) {
            return ['espacio' => '', 'usos' => []];
        }
        if (isset(self::$contextoDeArchivo[$archivo])) {
            return self::$contextoDeArchivo[$archivo];
        }
        $espacio = '';
        $usos = [];
        $profundidad = 0;
        $tokens = array_values(array_filter(PhpToken::tokenize((string) file_get_contents($archivo)), fn (PhpToken $t) => !$t->isIgnorable()));
        foreach ($tokens as $k => $token) {
            if ($token->text === '{' || $token->is([T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES])) {
                $profundidad++;
            } elseif ($token->text === '}') {
                $profundidad--;
            } elseif ($token->is(T_NAMESPACE) && isset($tokens[$k + 1]) && $tokens[$k + 1]->is([T_STRING, T_NAME_QUALIFIED])) {
                $espacio = $tokens[$k + 1]->text;
            } elseif ($profundidad === 0 && $token->is(T_USE) && isset($tokens[$k + 1]) && $tokens[$k + 1]->is([T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED])) {
                $usado = ltrim($tokens[$k + 1]->text, '\\');
                $partes = explode('\\', $usado);
                $alias = isset($tokens[$k + 2], $tokens[$k + 3]) && $tokens[$k + 2]->is(T_AS) ? $tokens[$k + 3]->text : end($partes);
                $usos[$alias] = $usado;
            }
        }
        return self::$contextoDeArchivo[$archivo] = ['espacio' => $espacio, 'usos' => $usos];
    }

    /**
     * @param ReflectionClass<object> $clase
     */
    private function controlarMetodo(ReflectionClass $clase, string $metodo, int $i, bool $estatico): void
    {
        $nombre = $clase->getName();
        if (!$clase->hasMethod($metodo)) {
            if (!$clase->hasMethod($estatico ? '__callStatic' : '__call')) {
                $this->problema($i, "no existe el método $nombre::$metodo()");
            }
            return;
        }
        $m = $clase->getMethod($metodo);
        if ($m->getName() !== $metodo) {
            $this->problema($i, "el método se escribe $nombre::{$m->getName()}(), no $metodo()");
        } elseif (!$m->isPublic()) {
            $this->problema($i, "el método $nombre::$metodo() no es público");
        } elseif ($estatico && !$m->isStatic()) {
            $this->problema($i, "el método $nombre::$metodo() no es estático");
        }
    }

    /** @param ReflectionClass<object> $clase */
    private function tienePropiedad(ReflectionClass $clase, string $propiedad): bool
    {
        if ($clase->isEnum() && in_array($propiedad, ['name', 'value'], true)) {
            return true;
        }
        if ($clase->hasProperty($propiedad)) {
            return $clase->getProperty($propiedad)->isPublic();
        }
        return $clase->hasMethod('__get');
    }

    /** Resuelve y controla la clase del token $k; si existe, suma sus métodos y propiedades a los conocidos. */
    private function claseNombrada(int $k): ?string
    {
        $clase = $this->resolver($this->t[$k]);
        if ($clase === null) {
            return null;
        }
        return $this->controlarClase($clase, $k) ? $clase : null;
    }

    private function controlarClase(string $clase, int $k): bool
    {
        if (!$this->existeClase($clase)) {
            $declarada = class_exists($clase) || interface_exists($clase) || enum_exists($clase) ? (new ReflectionClass($clase))->getName() : null;
            $this->problema($k, $declarada === null ? "no existe la clase $clase" : "la clase se escribe $declarada, no $clase");
            return false;
        }
        $reflexion = new ReflectionClass($clase);
        foreach ($reflexion->getMethods(ReflectionMethod::IS_PUBLIC) as $m) {
            $this->metodosNombrados[$m->getName()] = true;
        }
        foreach ($reflexion->getProperties(ReflectionProperty::IS_PUBLIC) as $p) {
            $this->propiedadesNombradas[$p->getName()] = true;
        }
        return true;
    }

    /** La clase que nombra un token, con los `use` del ejemplo (que está en el espacio de nombres global). */
    private function resolver(PhpToken $token): ?string
    {
        if ($token->is(T_NAME_FULLY_QUALIFIED)) {
            return substr($token->text, 1);
        }
        $partes = explode('\\', $token->text, 2);
        if (in_array(strtolower($partes[0]), ['self', 'static', 'parent'], true)) {
            return null;
        }
        if (isset($this->usos[$partes[0]])) {
            return $this->usos[$partes[0]] . (isset($partes[1]) ? '\\' . $partes[1] : '');
        }
        return $token->text;
    }

    /** La clase, la interfaz o el enum existe y se escribe exactamente así. */
    private function existeClase(string $clase): bool
    {
        if (!class_exists($clase) && !interface_exists($clase) && !enum_exists($clase)) {
            return false;
        }
        return (new ReflectionClass($clase))->getName() === $clase;
    }

    /**
     * Los métodos y las propiedades públicos de las clases de src/ (sin src/Resources, que no tiene clases).
     *
     * @return array{metodos: array<string, true>, propiedades: array<string, true>}
     */
    private function nombresDeSrc(): array
    {
        if (isset(self::$nombresDeSrc[$this->dirSrc])) {
            return self::$nombresDeSrc[$this->dirSrc];
        }
        $metodos = [];
        $propiedades = [];
        $raiz = rtrim(str_replace('\\', '/', (string) realpath($this->dirSrc)), '/') . '/';
        $archivos = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($archivos as $archivo) {
            $ruta = str_replace('\\', '/', $archivo->getPathname());
            $relativa = substr($ruta, strlen($raiz));
            if (!str_ends_with($relativa, '.php') || str_starts_with($relativa, 'Resources/')) {
                continue;
            }
            $clase = $this->espacioSrc . str_replace('/', '\\', substr($relativa, 0, -4));
            if (!class_exists($clase) && !interface_exists($clase) && !enum_exists($clase) && !trait_exists($clase)) {
                continue;
            }
            $reflexion = new ReflectionClass($clase);
            foreach ($reflexion->getMethods(ReflectionMethod::IS_PUBLIC) as $m) {
                $metodos[$m->getName()] = true;
            }
            foreach ($reflexion->getProperties(ReflectionProperty::IS_PUBLIC) as $p) {
                $propiedades[$p->getName()] = true;
            }
        }
        return self::$nombresDeSrc[$this->dirSrc] = ['metodos' => $metodos, 'propiedades' => $propiedades];
    }

    private function emparejar(): void
    {
        $pila = [];
        foreach ($this->t as $k => $token) {
            if (in_array($token->text, ['(', '[', '{'], true) || $token->is([T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES])) {
                $pila[] = $k;
            } elseif (in_array($token->text, [')', ']', '}'], true) && $pila !== []) {
                $apertura = array_pop($pila);
                $this->pareja[$apertura] = $k;
                $this->pareja[$k] = $apertura;
            }
        }
    }

    /** @param int|list<int> $tipo */
    private function es(int $k, int|array $tipo): bool
    {
        return isset($this->t[$k]) && $this->t[$k]->is($tipo);
    }

    private function texto(int $k): ?string
    {
        return $this->t[$k]->text ?? null;
    }

    private function problema(int $k, string $mensaje): void
    {
        $linea = isset($this->t[$k]) ? $this->t[$k]->line - 1 : 0;
        $this->problemas[] = "línea $linea: $mensaje";
    }
}
