<?php

namespace IonysDev\Pkuatia\Tests\Unit\Cli;

use IonysDev\Pkuatia\Tests\Support\DocumentoFactory;
use IonysDev\Pkuatia\Tests\Support\EventoFactory;
use IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory as R;
use IonysDev\Pkuatia\Tests\Support\SifenTestEnvironment;

/**
 * El ejecutable bin/pkuatia (Fase E, E5) en un proceso aparte, con PHP_BINARY y desde otra carpeta: código de salida,
 * salida estándar, salida de errores y entrada estándar, en Linux y en Windows (donde la copia de trabajo de los
 * mantenedores está en una ruta con espacios). También que el archivo tenga shebang y LF, y que la herramienta no lea
 * nada por red: libxml solo carga los XSD y fuentes locales de src/.
 */
final class BinarioTest extends CliTestCase
{
    private const BIN = __DIR__ . '/../../../bin/pkuatia';
    private const SRC = __DIR__ . '/../../../src';

    /**
     * @param list<string> $argumentos
     *
     * @return array{codigo: int, salida: string, errores: string}
     */
    private static function correr(array $argumentos, string $entrada = ''): array
    {
        $bin = realpath(self::BIN);
        self::assertIsString($bin);
        $tuberias = [];
        $proceso = proc_open([PHP_BINARY, $bin, ...$argumentos], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $tuberias, sys_get_temp_dir());
        self::assertIsResource($proceso);
        fwrite($tuberias[0], $entrada);
        fclose($tuberias[0]);
        $salida = (string) stream_get_contents($tuberias[1]);
        $errores = (string) stream_get_contents($tuberias[2]);
        fclose($tuberias[1]);
        fclose($tuberias[2]);
        return ['codigo' => proc_close($proceso), 'salida' => $salida, 'errores' => $errores];
    }

    public function testEjecutableConShebangYFinesDeLineaLf(): void
    {
        $contenido = (string) file_get_contents(self::BIN);
        self::assertStringStartsWith("#!/usr/bin/env php\n<?php\n", $contenido);
        self::assertStringNotContainsString("\r", $contenido, 'bin/pkuatia debe tener LF (.gitattributes: bin/pkuatia text eol=lf).');
    }

    public function testCodigoDesdeElBinario(): void
    {
        $r = self::correr(['codigo', '1221']);
        self::assertSame(0, $r['codigo'], $r['errores']);
        self::assertSame('', $r['errores']);
        self::assertStringContainsString('addObligacionAfectada()', $r['salida']);
        self::assertSame(self::ejecutar(['codigo', '1221'])['salida'], $r['salida'], 'La salida del binario es la misma que en proceso.');
    }

    public function testJsonDesdeElBinario(): void
    {
        $r = self::correr(['campo', 'E701', '--json']);
        self::assertSame(0, $r['codigo'], $r['errores']);
        self::assertSame('E701', self::json($r['salida'])['campos'][0]['campoMT']);
    }

    public function testEntradaEstandarYSalidaConErrores(): void
    {
        $r = self::correr(['validar', '-'], '<rDE><DE>');
        self::assertSame(1, $r['codigo']);
        self::assertStringStartsWith("Archivo: (entrada estándar)\nDocumento: XML mal formado\n", $r['salida']);
        self::assertStringContainsString('1. 0160 (xsd)', $r['salida']);
    }

    public function testUsoIncorrectoSaleConDosYMensajeEnErrores(): void
    {
        $r = self::correr([]);
        self::assertSame(2, $r['codigo']);
        self::assertSame('', $r['salida']);
        self::assertSame("pkuatia: Falta el comando: pkuatia <comando> [argumentos]. Los comandos se listan con pkuatia ayuda.\n", $r['errores']);
    }

    public function testArchivoEnUnaRutaConEspacios(): void
    {
        $carpeta = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pkuatia cli ' . uniqid();
        mkdir($carpeta);
        $archivo = $carpeta . DIRECTORY_SEPARATOR . 'respuesta del SIFEN.xml';
        copy(R::ruta(R::ENVIO_AF_2562), $archivo);
        try {
            $r = self::correr(['validar', $archivo]);
        } finally {
            unlink($archivo);
            rmdir($carpeta);
        }
        self::assertSame(1, $r['codigo'], $r['errores']);
        self::assertStringStartsWith("Archivo: $archivo\n", $r['salida']);
        self::assertStringContainsString('2562 · E304 · iTipIDVen (respuesta)', $r['salida']);
    }

    public function testSoloCargaArchivosLocalesDeSrc(): void
    {
        $entorno = SifenTestEnvironment::init();
        try {
            $fe = DocumentoFactory::firmar(DocumentoFactory::rde(DocumentoFactory::facturaContado()));
            $evento = EventoFactory::firmar(EventoFactory::sobreDe(EventoFactory::cancelacion()));
        } finally {
            ($entorno['cleanup'])();
        }

        $cargas = [];
        libxml_set_external_entity_loader(static function (?string $publico, string $sistema, array $contexto) use (&$cargas): string {
            $cargas[] = $sistema;
            return $sistema;
        });
        try {
            foreach ([['validar', '-', '--ahora=' . self::AHORA_FE], ['verificar-firma', '-'], ['inspeccionar', '-']] as $argumentos) {
                foreach ([$fe, $evento] as $xml) {
                    self::assertNotSame(2, self::ejecutar($argumentos, $xml)['codigo']);
                }
            }
        } finally {
            libxml_set_external_entity_loader(null);
        }

        self::assertNotSame([], $cargas, 'validar carga los XSD de src/Resources/xsd.');
        $src = str_replace('\\', '/', (string) realpath(self::SRC));
        foreach (array_unique($cargas) as $carga) {
            self::assertDoesNotMatchRegularExpression('#^(https?|ftp)://#i', $carga, "Carga por red: $carga");
            $ruta = str_replace('\\', '/', rawurldecode((string) preg_replace('#^file:/+#i', DIRECTORY_SEPARATOR === '\\' ? '' : '/', $carga)));
            $real = realpath($ruta);
            self::assertNotFalse($real, "No es un archivo local: $carga");
            self::assertStringStartsWith($src . '/', str_replace('\\', '/', $real), "Carga fuera de src/: $carga");
        }
    }

    public function testElCodigoDeLaCliNoUsaConfiguracionCertificadoNiRed(): void
    {
        $prohibidos = ['SoapClient', 'curl_', 'fsockopen', 'stream_socket_client', 'Config', 'Sifen::', 'openssl_pkcs12_read', 'getenv('];
        $archivos = [...(glob(self::SRC . '/Cli/*.php') ?: []), ...(glob(self::SRC . '/Cli/Comandos/*.php') ?: []), self::BIN];
        self::assertGreaterThan(10, count($archivos));
        foreach ($archivos as $archivo) {
            // Solo el código: los comentarios pueden nombrar SoapClient (el conversor de respuestas se comparó con él).
            $codigo = '';
            foreach (token_get_all((string) file_get_contents($archivo)) as $token) {
                $codigo .= is_array($token) ? (in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true) ? ' ' : $token[1]) : $token;
            }
            foreach ($prohibidos as $prohibido) {
                self::assertStringNotContainsString($prohibido, $codigo, basename($archivo) . " usa $prohibido.");
            }
        }
    }
}
