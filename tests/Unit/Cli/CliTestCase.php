<?php

namespace IonysDev\Pkuatia\Tests\Unit\Cli;

use IonysDev\Pkuatia\Cli\Aplicacion;
use IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory;
use PHPUnit\Framework\TestCase;

/**
 * Base de las pruebas de la herramienta de línea de comandos (Fase E, E5): ejecuta Aplicacion en proceso, con la entrada,
 * la salida y los errores en memoria, y compara con las salidas esperadas de tests/Resources/cli. Para regenerarlas
 * después de un cambio deliberado: PKUATIA_CLI_REGENERAR=1 vendor/bin/phpunit tests/Unit/Cli (y revisar el diff).
 */
abstract class CliTestCase extends TestCase
{
    /** Momento de referencia de la FE de DocumentoFactory (emitida el 15/01/2026 10:00, firmada a las 10:05). */
    protected const AHORA_FE = '2026-01-15T10:10:00';
    /** Momento de referencia de los eventos de EventoFactory (firmados el 16/01/2026 09:00). */
    protected const AHORA_EVENTO = '2026-01-16T09:05:00';

    private const ESPERADAS = __DIR__ . '/../../Resources/cli';

    /**
     * @param list<string> $argumentos
     *
     * @return array{codigo: int, salida: string, errores: string}
     */
    protected static function ejecutar(array $argumentos, string $entrada = ''): array
    {
        $flujos = [];
        foreach (['entrada', 'salida', 'errores'] as $nombre) {
            $flujo = fopen('php://memory', 'w+b');
            self::assertIsResource($flujo);
            $flujos[$nombre] = $flujo;
        }
        fwrite($flujos['entrada'], $entrada);
        rewind($flujos['entrada']);
        $codigo = (new Aplicacion())->ejecutar($argumentos, $flujos['entrada'], $flujos['salida'], $flujos['errores']);
        $res = ['codigo' => $codigo];
        foreach (['salida', 'errores'] as $nombre) {
            rewind($flujos[$nombre]);
            $res[$nombre] = (string) stream_get_contents($flujos[$nombre]);
        }
        foreach ($flujos as $flujo) {
            fclose($flujo);
        }
        // La salida usa LF aunque los fuentes tengan CRLF (copia de trabajo de Windows): los heredocs de la ayuda lo arrastraban.
        self::assertStringNotContainsString("\r", $res['salida'] . $res['errores'], 'La salida tiene CR.');
        return $res;
    }

    /**
     * La salida --json de un comando, decodificada; falla si no es JSON.
     *
     * @return array<string, mixed>
     */
    protected static function json(string $salida): array
    {
        self::assertStringEndsWith("}\n", $salida);
        $datos = json_decode($salida, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($datos);
        return $datos;
    }

    /** Compara con tests/Resources/cli/$nombre, sin distinguir los finales de línea del archivo (CRLF en Windows). */
    protected static function assertSalidaEsperada(string $nombre, string $salida): void
    {
        $ruta = self::ESPERADAS . '/' . $nombre;
        if (getenv('PKUATIA_CLI_REGENERAR') === '1') {
            file_put_contents($ruta, $salida);
        }
        self::assertFileExists($ruta);
        self::assertSame(str_replace("\r\n", "\n", (string) file_get_contents($ruta)), $salida, "La salida no coincide con tests/Resources/cli/$nombre.");
    }

    /** Una captura de tests/Resources/sifen/respuestas-ws (RespuestasSifenFactory), byte a byte. */
    protected static function captura(string $captura): string
    {
        return RespuestasSifenFactory::crudo($captura);
    }
}
