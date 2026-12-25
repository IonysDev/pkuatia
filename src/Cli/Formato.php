<?php

namespace IonysDev\Pkuatia\Cli;

use BackedEnum;
use DateTimeInterface;
use IonysDev\Pkuatia\Validacion\CatalogoCampos;
use IonysDev\Pkuatia\Validacion\CatalogoValidaciones;
use IonysDev\Pkuatia\Validacion\ErrorValidacion;
use IonysDev\Pkuatia\Validacion\InfoCampo;
use IonysDev\Pkuatia\Validacion\InfoValidacion;
use IonysDev\Pkuatia\Validacion\ReglaNoVerificable;
use UnitEnum;

/**
 * Conversión de los resultados de la librería (ErrorValidacion, ReglaNoVerificable, InfoValidacion, InfoCampo) a las
 * filas que imprimen los comandos, con las mismas claves en el texto y en --json, y las piezas de texto comunes.
 * Nuevo en 0.3.2 (Fase E, E5).
 *
 * @internal Ver Comando.
 */
final class Formato
{
    /**
     * Erratas de ID del MT §11.6.6 (desconocimiento): el MT les pone GEN007a, GEN008a y GED10a, pero validan GED007,
     * GED008 y GED010 (confirmado en el PDF en E4; el validador de eventos informa el campo real).
     */
    public const CAMPO_CORREGIDO = ['4256' => 'GED007', '4258' => 'GED008', '4262' => 'GED010'];

    /**
     * Un error o una advertencia, con el método de PKuatia que informa el campo.
     *
     * @return array<string, mixed>
     */
    public static function error(ErrorValidacion $e): array
    {
        return [
          'origen' => $e->origen->value,
          'codigo' => $e->codigoSifen,
          'campoMT' => $e->campoMT,
          'elemento' => $e->elemento,
          'ruta' => $e->ruta,
          'linea' => $e->linea,
          'mensaje' => $e->mensaje,
          'metodo' => self::metodo($e->campoMT),
          'sugerencia' => $e->sugerencia,
          'valor' => self::valor($e->valor),
        ];
    }

    /** @return array<string, mixed> */
    public static function noVerificable(ReglaNoVerificable $r): array
    {
        return ['codigo' => $r->codigo, 'campoMT' => $r->campoMT, 'mensaje' => $r->mensaje, 'motivo' => $r->motivo, 'ruta' => $r->ruta];
    }

    /**
     * Una validación del catálogo (CatalogoValidaciones::describir()), con el campo del MT al que se refiere y el método
     * de PKuatia que lo informa.
     *
     * @return array<string, mixed>
     */
    public static function validacion(InfoValidacion $info): array
    {
        $campoMT = self::campoDeValidacion($info);
        return [
          'codigo' => $info->codigo,
          'id' => $info->id,
          'mensaje' => $info->mensaje,
          'estado' => $info->estado,
          'grupo' => $info->grupo,
          'regla' => $info->observacion !== '' ? $info->observacion : null,
          'vigente' => $info->vigente,
          'origen' => $info->origen,
          'fuente' => $info->fuente,
          'campoMT' => $campoMT,
          'elemento' => $campoMT !== null ? CatalogoCampos::porId($campoMT)?->getElemento() : null,
          'metodo' => $info->metodoPkuatia ?? self::metodo($campoMT),
        ];
    }

    /**
     * Un campo del catálogo de campos, con sus validaciones.
     *
     * @return array<string, mixed>
     */
    public static function campo(InfoCampo $c): array
    {
        $validaciones = [];
        foreach ($c->getCampoMT() !== null ? CatalogoValidaciones::porCampo($c->getCampoMT()) : [] as $v) {
            $validaciones[] = ['codigo' => $v->codigo, 'id' => $v->id, 'estado' => $v->estado, 'vigente' => $v->vigente, 'mensaje' => $v->mensaje];
        }
        return [
          'campoMT' => $c->getCampoMT(),
          'elemento' => $c->getElemento(),
          'elementoPadre' => $c->getElementoPadre(),
          'tipoPadre' => $c->getPadre(),
          'documento' => $c->getDocumento(),
          'xsd' => $c->cita(),
          'descripcion' => $c->getDescripcion(),
          'clase' => $c->getClase(),
          'propiedad' => $c->getPropiedad(),
          'tipo' => $c->getTipo(),
          'setter' => $c->getSetter(),
          'getter' => $c->getGetter(),
          'agregador' => $c->getAgregador(),
          'enum' => $c->getEnum(),
          'metodoBuilder' => $c->getMetodoBuilder(),
          'longitud' => $c->getLongitud(),
          'ocurrencia' => $c->getOcurrencia(),
          'ocurrenciaXsd' => $c->getOcurrenciaXsd(),
          'excepcionDeNombres' => $c->getExcepcion(),
          'validaciones' => $validaciones,
        ];
    }

    /**
     * Campo del MT al que se refiere una validación: el ID sin la letra de la variante (D208c → D208), con las erratas de
     * CAMPO_CORREGIDO; null para los códigos de los web services, cuyo ID (AE01, BC01…) no es un campo.
     */
    public static function campoDeValidacion(InfoValidacion $info): ?string
    {
        if ($info->origen === 'ws' || $info->id === null) {
            return null;
        }
        return self::CAMPO_CORREGIDO[$info->codigo] ?? (string) preg_replace('/[a-z]+$/', '', $info->id);
    }

    /**
     * Método de PKuatia que informa un campo del MT: el del builder si lo hay (campos-metodos.php, p. ej.
     * "addObligacionAfectada()") y, si no, Clase::setter() del catálogo de campos (o el agregador o el getter cuando el
     * valor se deriva al serializar). Null si el campo no se conoce.
     */
    public static function metodo(?string $campoMT): ?string
    {
        if ($campoMT === null) {
            return null;
        }
        $builder = CatalogoValidaciones::metodoPkuatia($campoMT);
        if ($builder !== null) {
            return $builder;
        }
        $campo = CatalogoCampos::porId($campoMT);
        if ($campo === null) {
            return null;
        }
        $metodo = $campo->getSetter() ?? $campo->getAgregador() ?? $campo->getGetter();
        return $metodo !== null ? self::claseCorta($campo->getClase()) . '::' . $metodo . '()' : null;
    }

    /** Valor apto para JSON: escalares tal cual, fechas en formato del SIFEN, enums por su valor, objetos por su clase. */
    public static function valor(mixed $valor): mixed
    {
        return match (true) {
            $valor === null, is_scalar($valor) => $valor,
            $valor instanceof DateTimeInterface => $valor->format('Y-m-d\TH:i:s'),
            $valor instanceof BackedEnum => $valor->value,
            $valor instanceof UnitEnum => $valor->name,
            is_array($valor) => array_map([self::class, 'valor'], $valor),
            is_object($valor) => get_class($valor),
            default => gettype($valor),
        };
    }

    public static function claseCorta(string $clase): string
    {
        $posicion = strrpos($clase, '\\');
        return $posicion === false ? $clase : substr($clase, $posicion + 1);
    }

    /** $texto seguido de espacios hasta $ancho caracteres (no bytes: "Método:" mide 7), con al menos un espacio. */
    public static function rellenar(string $texto, int $ancho): string
    {
        $largo = (int) preg_match_all('/./su', $texto);
        return $texto . str_repeat(' ', max(1, $ancho - $largo));
    }

    /** "1 error", "2 errores": $plural se usa con cualquier cantidad distinta de 1. */
    public static function cantidad(int $n, string $singular, string $plural): string
    {
        return $n . ' ' . ($n === 1 ? $singular : $plural);
    }

    /** Valor de una fila para el texto: "sí"/"no", "—" para null, listas separadas por comas. */
    public static function texto(mixed $valor): string
    {
        return match (true) {
            $valor === null => '—',
            $valor === true => 'sí',
            $valor === false => 'no',
            is_array($valor) => implode(', ', array_map([self::class, 'texto'], $valor)),
            default => str_replace(["\r\n", "\n", "\r"], ' ', (string) $valor),
        };
    }

    /** Nombre corto de un algoritmo de firma: el fragmento de la URI (rsa-sha256) o su último tramo (xml-exc-c14n). */
    public static function algoritmo(string $uri): string
    {
        $fragmento = (string) parse_url($uri, PHP_URL_FRAGMENT);
        if ($fragmento !== '') {
            return $fragmento;
        }
        $ruta = rtrim((string) parse_url($uri, PHP_URL_PATH), '/');
        return $ruta !== '' ? basename($ruta) : $uri;
    }

    /**
     * Las secciones de errores, advertencias y reglas no verificables de validar y verificar-firma, en texto.
     *
     * @param list<array<string, mixed>> $errores
     * @param list<array<string, mixed>> $advertencias
     * @param list<array<string, mixed>> $noVerificables
     */
    public static function secciones(array $errores, array $advertencias = [], array $noVerificables = []): string
    {
        $texto = '';
        foreach (['Errores' => $errores, 'Advertencias' => $advertencias] as $titulo => $filas) {
            if ($filas === []) {
                continue;
            }
            $texto .= "\n$titulo (" . count($filas) . "):\n";
            foreach ($filas as $i => $fila) {
                $texto .= self::fila($i + 1, $fila);
            }
        }
        if ($noVerificables !== []) {
            $texto .= "\nNo verificables sin red (" . count($noVerificables) . "), no cambian el resultado:\n";
            foreach ($noVerificables as $fila) {
                $texto .= '  - ' . implode(' · ', array_filter([$fila['codigo'], $fila['campoMT']], static fn ($v): bool => $v !== null)) . ': ' . $fila['mensaje'] . "\n";
                $texto .= '    Motivo: ' . $fila['motivo'] . "\n";
                if ($fila['ruta'] !== null) {
                    $texto .= '    Ruta: ' . $fila['ruta'] . "\n";
                }
            }
        }
        return $texto;
    }

    /** @param array<string, mixed> $fila Una fila de error() (o con sus mismas claves). */
    private static function fila(int $numero, array $fila): string
    {
        $cabecera = implode(' · ', array_filter([$fila['codigo'], $fila['campoMT'], $fila['elemento']], static fn ($v): bool => $v !== null && $v !== ''));
        $texto = "  $numero. " . ($cabecera !== '' ? $cabecera . ' ' : '') . '(' . $fila['origen'] . ")\n";
        $texto .= '     ' . self::texto($fila['mensaje']) . "\n";
        foreach (['ruta' => 'Ruta', 'linea' => 'Línea', 'valor' => 'Valor', 'metodo' => 'Método', 'sugerencia' => 'Sugerencia'] as $clave => $etiqueta) {
            if (($fila[$clave] ?? null) !== null) {
                $texto .= "     $etiqueta: " . self::texto($fila[$clave]) . "\n";
            }
        }
        return $texto;
    }
}
