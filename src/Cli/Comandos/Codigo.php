<?php

namespace IonysDev\Pkuatia\Cli\Comandos;

use IonysDev\Pkuatia\Cli\Aplicacion;
use IonysDev\Pkuatia\Cli\Argumentos;
use IonysDev\Pkuatia\Cli\Comando;
use IonysDev\Pkuatia\Cli\ErrorDeUso;
use IonysDev\Pkuatia\Cli\Formato;
use IonysDev\Pkuatia\Cli\Salida;
use IonysDev\Pkuatia\Validacion\CatalogoValidaciones;
use IonysDev\Pkuatia\Validacion\InfoValidacion;
use IonysDev\Pkuatia\Validacion\ValidadorEvento;

/**
 * pkuatia codigo <código>: un código de respuesta del SIFEN en el catálogo de validaciones (CatalogoValidaciones): el
 * mensaje, la regla del MT, el campo al que se refiere, el método de PKuatia que lo informa y, para los eventos, si
 * pkuatia validar lo comprueba sin red. Nuevo en 0.3.2 (Fase E, E5).
 *
 * @internal Ver Comando.
 */
final class Codigo implements Comando
{
    private const ESTADOS = ['R' => 'rechazo', 'A' => 'aprobado', 'AO' => 'aprobado con observación'];
    private const CATALOGOS = ['de' => 'validaciones del DE (MT §12.4)', 'evento' => 'validaciones de eventos (MT §11.6)', 'ws' => 'códigos de los web services (MT §11)'];

    public function nombre(): string
    {
        return 'codigo';
    }

    public function uso(): string
    {
        return 'codigo <código> [--json]';
    }

    public function resumen(): string
    {
        return 'Explica un código de respuesta del SIFEN: mensaje, regla del MT, campo y método de PKuatia.';
    }

    public function descripcion(): string
    {
        return <<<'TXT'
            Busca un código de respuesta del SIFEN (los dRes y dCodRes de las respuestas, p. ej. 1221, 0160 o 4301) en el
            catálogo de validaciones del DE, de los eventos y de los web services, y muestra:
              - el mensaje y si es un rechazo, una aprobación o una aprobación con observación;
              - la regla del MT que lo dispara y el grupo;
              - el campo del MT, su elemento y el método de PKuatia que lo informa;
              - para los eventos, si pkuatia validar lo comprueba sin red o por qué no.
            Algunos códigos tienen más de una entrada en el catálogo (p. ej. 0143): se muestran todas.

            Opciones:
              --json  Salida en JSON: codigo y entradas.

            Código de salida: 0 si el código está en el catálogo, 2 si no está o uso incorrecto.

            Ejemplos:
              pkuatia codigo 1221
              pkuatia codigo 0160 --json
            TXT;
    }

    public function opciones(): array
    {
        return [];
    }

    public function ejecutar(Argumentos $argumentos, $entrada): Salida
    {
        $posicionales = $argumentos->posicionales();
        if (count($posicionales) !== 1) {
            throw new ErrorDeUso($posicionales === [] ? 'Falta el código: pkuatia ' . $this->uso() : 'El comando codigo recibe un solo código.');
        }
        $consulta = trim($posicionales[0]);
        if (preg_match('/^\d{1,4}$/', $consulta) !== 1) {
            throw new ErrorDeUso("El código \"$consulta\" no es válido: son números de hasta cuatro dígitos (p. ej. 1221 o 0160).");
        }
        $entradas = CatalogoValidaciones::describirTodos($consulta);
        if ($entradas === []) {
            throw new ErrorDeUso("El código $consulta no está en el catálogo de validaciones (DE, eventos y web services).");
        }

        $filas = array_map([self::class, 'entrada'], $entradas);
        $codigo = $filas[0]['codigo'];
        $datos = ['comando' => $this->nombre(), 'codigo' => $codigo, 'entradas' => $filas];
        $texto = count($filas) > 1 ? "Código $codigo: " . count($filas) . " entradas en el catálogo\n" : '';
        foreach ($filas as $i => $fila) {
            $texto .= ($i > 0 || count($filas) > 1 ? "\n" : '') . self::texto($fila);
        }
        return new Salida(Aplicacion::SIN_ERRORES, $datos, $texto);
    }

    /** "rechazo", "aprobado", "aprobado con observación" o "sin estado" (los códigos de los web services sin estado). */
    public static function estado(string $estado): string
    {
        return self::ESTADOS[$estado] ?? ($estado === '' ? 'sin estado' : $estado);
    }

    /** @return array<string, mixed> */
    private static function entrada(InfoValidacion $info): array
    {
        $fila = Formato::validacion($info);
        $fila['verificableSinRed'] = null;
        $fila['motivoNoVerificable'] = null;
        if ($info->origen === 'evento') {
            $motivo = ValidadorEvento::motivoNoVerificable($info->codigo);
            if ($motivo !== null) {
                $fila['verificableSinRed'] = false;
                $fila['motivoNoVerificable'] = $motivo;
            } elseif (in_array($info->codigo, ValidadorEvento::codigosVerificables(), true)) {
                $fila['verificableSinRed'] = true;
            }
        }
        $fila['nota'] = isset(Formato::CAMPO_CORREGIDO[$info->codigo])
            ? 'El MT le pone el ID ' . $info->id . ' (errata del MT §11.6.6); el campo que controla es ' . Formato::CAMPO_CORREGIDO[$info->codigo] . '.'
            : null;
        return $fila;
    }

    /** @param array<string, mixed> $f Una fila de entrada(). */
    private static function texto(array $f): string
    {
        $texto = 'Código ' . $f['codigo'] . ($f['id'] !== null ? ' · ' . $f['id'] : '') . ' — ' . self::estado($f['estado']) . "\n";
        $sinRed = match ($f['verificableSinRed']) {
            true => 'lo comprueba pkuatia validar',
            false => 'no se puede comprobar: ' . $f['motivoNoVerificable'],
            default => null,
        };
        $filas = [
          'Mensaje' => $f['mensaje'],
          'Regla' => $f['regla'],
          'Grupo' => $f['grupo'] !== '' ? $f['grupo'] : null,
          'Campo' => $f['campoMT'] !== null ? $f['campoMT'] . ($f['elemento'] !== null ? ' (' . $f['elemento'] . ')' : '') : null,
          'Método' => $f['metodo'],
          'Sin red' => $sinRed,
          'Nota' => $f['nota'],
          'Catálogo' => (self::CATALOGOS[$f['origen']] ?? $f['origen']) . ($f['fuente'] !== '' ? '; fuente: ' . $f['fuente'] : ''),
          'Vigente' => $f['vigente'],
        ];
        foreach ($filas as $etiqueta => $valor) {
            if ($valor !== null) {
                $texto .= '  ' . Formato::rellenar($etiqueta . ':', 10) . Formato::texto($valor) . "\n";
            }
        }
        return $texto;
    }
}
