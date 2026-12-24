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
     * @param list<string> $opcionesPhp Opciones del intérprete (p. ej. ['-d', 'memory_limit=128M']).
     *
     * @return array{codigo: int, salida: string, errores: string}
     */
    private static function correr(array $argumentos, string $entrada = '', array $opcionesPhp = []): array
    {
        $bin = realpath(self::BIN);
        self::assertIsString($bin);
        $tuberias = [];
        $proceso = proc_open([PHP_BINARY, ...$opcionesPhp, $bin, ...$argumentos], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $tuberias, sys_get_temp_dir());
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

    /**
     * Un certificado de otro con DER muy anidado no agota la memoria de quien verifica la firma: piso de phpseclib en
     * 3.0.60 (GHSA-p7g3-qqpm-q8jh). Con la 3.0.59 este XML de 47 KB terminaba en "Allowed memory size of 134217728
     * bytes exhausted" (código 255), que un catch no atrapa; por eso va en un proceso aparte, con el memory_limit por
     * defecto de PHP.
     */
    public function testUnCertificadoConDerAnidadoNoAgotaLaMemoria(): void
    {
        $entorno = SifenTestEnvironment::init();
        try {
            $xml = DocumentoFactory::firmar(DocumentoFactory::rde(DocumentoFactory::facturaContado()));
        } finally {
            ($entorno['cleanup'])();
        }
        $xml = (string) preg_replace('#(<(?:\w+:)?X509Certificate>)[^<]+#', '${1}' . self::certificadoAnidado(8000), $xml, 1, $cambios);
        self::assertSame(1, $cambios);

        $r = self::correr(['verificar-firma', '-'], $xml, ['-d', 'memory_limit=128M']);
        self::assertSame(1, $r['codigo'], $r['salida'] . $r['errores']);
        self::assertStringContainsString('0141', $r['salida']);
        self::assertStringNotContainsString('0120', $r['salida'], 'El certificado se tiene que poder leer: si no, phpseclib no llega a usarlo.');
    }

    /** Certificado X.509 en base64 con $niveles SEQUENCE anidadas en los parámetros del algoritmo de su clave RSA. */
    private static function certificadoAnidado(int $niveles): string
    {
        $der = static function (int $etiqueta, string ...$partes): string {
            $contenido = implode('', $partes);
            $largo = strlen($contenido);
            $bytes = ltrim(pack('N', $largo), "\0");
            return chr($etiqueta) . ($largo < 128 ? chr($largo) : chr(0x80 | strlen($bytes)) . $bytes) . $contenido;
        };
        $anidado = "\x05\x00";
        for ($i = 0; $i < $niveles; $i++) {
            $anidado = $der(0x30, $anidado);
        }
        $sha256ConRsa = $der(0x30, $der(0x06, (string) hex2bin('2a864886f70d01010b')), "\x05\x00");
        $nombre = $der(0x30, $der(0x31, $der(0x30, $der(0x06, (string) hex2bin('550403')), $der(0x0C, 'PKuatia Unit Test'))));
        $vigencia = $der(0x30, $der(0x17, '250101000000Z'), $der(0x17, '350101000000Z'));
        $clave = $der(0x30, $der(0x02, "\x00\xC1" . str_repeat("\x5A", 254) . "\x01"), $der(0x02, "\x01\x00\x01"));
        $claveConAlgoritmo = $der(0x30, $der(0x30, $der(0x06, (string) hex2bin('2a864886f70d010101')), $anidado), $der(0x03, "\x00" . $clave));
        $datos = $der(0x30, $der(0xA0, $der(0x02, "\x02")), $der(0x02, "\x01"), $sha256ConRsa, $nombre, $vigencia, $nombre, $claveConAlgoritmo);
        return base64_encode($der(0x30, $datos, $sha256ConRsa, $der(0x03, "\x00" . str_repeat("\x01", 256))));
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
