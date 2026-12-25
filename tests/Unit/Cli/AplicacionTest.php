<?php

namespace IonysDev\Pkuatia\Tests\Unit\Cli;

use IonysDev\Pkuatia\Cli\Aplicacion;
use IonysDev\Pkuatia\Core\Constants;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * pkuatia version, pkuatia ayuda y el manejo general de argumentos de Aplicacion (Fase E, E5): alias, opciones comunes,
 * códigos de salida y errores de uso en texto y en JSON.
 */
final class AplicacionTest extends CliTestCase
{
    private const COMANDOS = ['validar', 'verificar-firma', 'inspeccionar', 'campo', 'codigo', 'version', 'ayuda'];

    public function testCodigosDeSalida(): void
    {
        self::assertSame([0, 1, 2], [Aplicacion::SIN_ERRORES, Aplicacion::CON_ERRORES, Aplicacion::USO_INCORRECTO]);
    }

    public function testVersion(): void
    {
        $esperado = 'PKuatia ' . Constants::PKUATIA_VERSION . ' (PHP ' . PHP_VERSION . ")\n";
        foreach ([['version'], ['--version']] as $argumentos) {
            $r = self::ejecutar($argumentos);
            self::assertSame([0, $esperado, ''], [$r['codigo'], $r['salida'], $r['errores']]);
        }
        $json = self::json(self::ejecutar(['version', '--json'])['salida']);
        self::assertSame(['comando' => 'version', 'version' => Constants::PKUATIA_VERSION, 'php' => PHP_VERSION], $json);
        self::assertSame($json, self::json(self::ejecutar(['--json', '--version'])['salida']));
    }

    public function testAyudaGeneral(): void
    {
        foreach ([['ayuda'], ['-h'], ['--help'], ['--ayuda']] as $argumentos) {
            $r = self::ejecutar($argumentos);
            self::assertSame(0, $r['codigo']);
            self::assertSalidaEsperada('ayuda.txt', str_replace(Constants::PKUATIA_VERSION, '{version}', $r['salida']));
        }
        $json = self::json(self::ejecutar(['ayuda', '--json'])['salida']);
        self::assertSame(self::COMANDOS, array_column($json['comandos'], 'nombre'));
        self::assertSame([0, 1, 2], array_column($json['codigosDeSalida'], 'codigo'));
    }

    /** @return array<string, array{string}> */
    public static function comandos(): array
    {
        return array_combine(self::COMANDOS, array_map(static fn (string $c): array => [$c], self::COMANDOS));
    }

    #[DataProvider('comandos')]
    public function testAyudaDeCadaComando(string $comando): void
    {
        $r = self::ejecutar(['ayuda', $comando]);
        self::assertSame(0, $r['codigo']);
        self::assertStringStartsWith("Uso: pkuatia $comando", $r['salida']);
        self::assertStringContainsString('Código de salida:', $r['salida']);
        foreach (['--ayuda', '-h', '--help'] as $opcion) {
            self::assertSame($r, self::ejecutar([$comando, $opcion]), "pkuatia $comando $opcion");
        }
        $json = self::json(self::ejecutar([$comando, '--ayuda', '--json'])['salida']);
        self::assertSame($comando, $json['tema']);
        self::assertContains('json', $json['opciones']);
    }

    public function testLaAyudaDeValidarDocumentaLasOpciones(): void
    {
        $salida = self::ejecutar(['validar', '--ayuda'])['salida'];
        self::assertStringContainsString('--ahora=<fecha>', $salida);
        self::assertStringContainsString('--json', $salida);
        self::assertStringContainsString('0 sin errores, 1 con errores', $salida);
    }

    /** @return array<string, array{list<string>, string}> argumentos, mensaje */
    public static function usosIncorrectos(): array
    {
        return [
          'sin argumentos' => [[], 'Falta el comando: pkuatia <comando> [argumentos]. Los comandos se listan con pkuatia ayuda.'],
          'comando inexistente' => [['firmar', 'x.xml'], 'El comando "firmar" no existe. Comandos: validar, verificar-firma, inspeccionar, campo, codigo, version, ayuda.'],
          'ayuda de un comando inexistente' => [['ayuda', 'firmar'], 'El comando "firmar" no existe. Comandos: validar, verificar-firma, inspeccionar, campo, codigo, version, ayuda.'],
          'ayuda con dos temas' => [['ayuda', 'campo', 'codigo'], 'El comando ayuda recibe a lo sumo un comando.'],
          'opción corta inexistente' => [['codigo', '-x', '1221'], 'La opción -x no existe.'],
          'opción larga inexistente' => [['codigo', '1221', '--formato=json'], 'La opción --formato no existe para el comando codigo.'],
          'bandera con valor' => [['version', '--ayuda=si'], 'La opción --ayuda no lleva valor.'],
          'version con argumentos' => [['version', 'larga'], 'El comando version no recibe argumentos.'],
        ];
    }

    /** @param list<string> $argumentos */
    #[DataProvider('usosIncorrectos')]
    public function testUsoIncorrecto(array $argumentos, string $mensaje): void
    {
        $r = self::ejecutar($argumentos);
        self::assertSame(2, $r['codigo']);
        self::assertSame('', $r['salida']);
        self::assertSame("pkuatia: $mensaje\n", $r['errores']);
    }

    public function testErrorDeUsoEnJson(): void
    {
        $r = self::ejecutar(['firmar', '--json']);
        self::assertSame(2, $r['codigo']);
        self::assertSame("pkuatia: El comando \"firmar\" no existe. Comandos: validar, verificar-firma, inspeccionar, campo, codigo, version, ayuda.\n", $r['errores']);
        self::assertSame(
            ['error' => ['mensaje' => 'El comando "firmar" no existe. Comandos: validar, verificar-firma, inspeccionar, campo, codigo, version, ayuda.', 'codigoDeSalida' => 2]],
            self::json($r['salida']),
        );
    }

    public function testDobleGuionTerminaLasOpciones(): void
    {
        // Después de "--", "-zz" es un argumento (aquí, un texto que buscar en el catálogo de campos) y no una opción.
        $r = self::ejecutar(['campo', '--', '-zz']);
        self::assertSame(2, $r['codigo']);
        self::assertSame("pkuatia: No se encontró ningún campo para \"-zz\" (se buscó por texto).\n", $r['errores']);
    }
}
