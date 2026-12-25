<?php

namespace IonysDev\Pkuatia\Tests\Unit\Cli;

use IonysDev\Pkuatia\Tests\Support\DocumentoFactory;
use IonysDev\Pkuatia\Tests\Support\EventoFactory;
use IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory as R;
use IonysDev\Pkuatia\Tests\Support\SifenTestEnvironment;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * pkuatia validar (Fase E, E5): rDE (XSD + reglas del DE), sobre de eventos (XSD + reglas de eventos, con las no
 * verificables aparte), respuestas del SIFEN (rechazos como errores) y errores de uso. Los XML firmados salen de
 * DocumentoFactory y EventoFactory; las respuestas, de las capturas de tests/Resources/sifen.
 */
final class ValidarTest extends CliTestCase
{
    /** @var callable|null */
    private static $limpiar = null;
    private static string $fe = '';
    private static string $evento = '';

    public static function setUpBeforeClass(): void
    {
        $entorno = SifenTestEnvironment::init();
        self::$limpiar = $entorno['cleanup'];
        self::$fe = DocumentoFactory::firmar(DocumentoFactory::rde(DocumentoFactory::facturaContado()));
        self::$evento = EventoFactory::firmar(EventoFactory::sobreDe(EventoFactory::cancelacion()));
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$limpiar !== null) {
            (self::$limpiar)();
            self::$limpiar = null;
        }
    }

    public function testFacturaValida(): void
    {
        $r = self::ejecutar(['validar', '-', '--ahora=' . self::AHORA_FE], self::$fe);
        self::assertSame(0, $r['codigo']);
        self::assertSame('', $r['errores']);
        self::assertSalidaEsperada('validar-fe-valida.txt', $r['salida']);

        $json = self::json(self::ejecutar(['validar', '-', '--ahora', self::AHORA_FE, '--json'], self::$fe)['salida']);
        self::assertSame('validar', $json['comando']);
        self::assertSame('-', $json['archivo']);
        self::assertSame('rDE', $json['tipo']);
        self::assertSame(['xsd-de', 'reglas-de'], $json['controles']);
        self::assertTrue($json['valido']);
        self::assertSame([], $json['errores']);
        self::assertSame([], $json['advertencias']);
        self::assertSame([], $json['noVerificables']);
    }

    public function testFacturaConErroresDeReglaTraeCodigoCampoMetodoYSugerencia(): void
    {
        $xml = str_replace('<dDVEmi>5</dDVEmi>', '<dDVEmi>9</dDVEmi>', self::$fe);
        self::assertNotSame(self::$fe, $xml);

        $r = self::ejecutar(['validar', '-', '--ahora=' . self::AHORA_FE], $xml);
        self::assertSame(1, $r['codigo']);
        self::assertSalidaEsperada('validar-fe-dv.txt', $r['salida']);

        $r = self::ejecutar(['validar', '-', '--ahora=' . self::AHORA_FE, '--json'], $xml);
        self::assertSame(1, $r['codigo']);
        self::assertSalidaEsperada('validar-fe-dv.json', $r['salida']);
        $json = self::json($r['salida']);
        self::assertFalse($json['valido']);
        self::assertSame(['1000', '1253'], array_column($json['errores'], 'codigo'));
        $dv = $json['errores'][1];
        self::assertSame(['regla', 'D102', 'dDVEmi', 'DE.gDatGralOpe.gEmis', 9], [$dv['origen'], $dv['campoMT'], $dv['elemento'], $dv['ruta'], $dv['valor']]);
        self::assertSame('setEmisor() / setEmisorRUC()', $dv['metodo']);
        self::assertStringContainsString('El dígito verificador calculado es 5', $dv['sugerencia']);
    }

    public function testFacturaConErrorDeXsd(): void
    {
        $xml = (string) preg_replace('#<dNumTim>\d+</dNumTim>#', '<dNumTim>12</dNumTim>', self::$fe, 1);
        $r = self::ejecutar(['validar', '-', '--ahora=' . self::AHORA_FE, '--json'], $xml);
        self::assertSame(1, $r['codigo']);
        $json = self::json($r['salida']);
        self::assertCount(1, $json['errores']);
        $error = $json['errores'][0];
        // El mensaje es el de libxml, que cambia entre versiones: se comparan las claves que pone PKuatia.
        self::assertSame(['xsd', '0160', 'C004', 'dNumTim', 1], [$error['origen'], $error['codigo'], $error['campoMT'], $error['elemento'], $error['linea']]);
        self::assertSame('setTimbrado() / setNumeroDeTimbrado()', $error['metodo']);
        self::assertStringContainsString("Errores (1):\n  1. 0160 · C004 · dNumTim (xsd)\n", self::ejecutar(['validar', '-', '--ahora=' . self::AHORA_FE], $xml)['salida']);
    }

    public function testSinAhoraLasReglasSeMidenContraElMomentoActual(): void
    {
        // La FE de DocumentoFactory se emite el 15/01/2026: hoy ya supera los 30 días de retraso (1150, D002).
        $json = self::json(self::ejecutar(['validar', '-', '--json'], self::$fe)['salida']);
        self::assertContains('1150', array_column($json['errores'], 'codigo'));
    }

    public function testXmlMalFormadoEs0160(): void
    {
        $r = self::ejecutar(['validar', '-', '--json'], '<rDE><dVerFor>150');
        self::assertSame(1, $r['codigo']);
        $json = self::json($r['salida']);
        self::assertNull($json['tipo']);
        self::assertSame('XML mal formado', $json['documento']);
        self::assertSame(['xml'], $json['controles']);
        self::assertSame('0160', $json['errores'][0]['codigo']);
        self::assertSame(1, $json['errores'][0]['linea']);
    }

    public function testEventoValidoConReglasNoVerificablesAparte(): void
    {
        $r = self::ejecutar(['validar', '-', '--ahora=' . self::AHORA_EVENTO], self::$evento);
        self::assertSame(0, $r['codigo']);
        self::assertSalidaEsperada('validar-evento.txt', $r['salida']);

        $json = self::json(self::ejecutar(['validar', '-', '--ahora=' . self::AHORA_EVENTO, '--json'], self::$evento)['salida']);
        self::assertSame('eventos', $json['tipo']);
        self::assertSame(['xsd-evento', 'reglas-evento'], $json['controles']);
        self::assertTrue($json['valido']);
        self::assertSame(['4002', '4003', '4009'], array_column($json['noVerificables'], 'codigo'));
        self::assertSame('GEC002', $json['noVerificables'][0]['campoMT']);
    }

    public function testEventoConErrorDeRegla(): void
    {
        // PKuatia no serializa el evento sin cDepEnt: se le quita al XML ya firmado (validar no verifica la firma).
        $firmado = EventoFactory::firmar(EventoFactory::sobreDe(EventoFactory::transporteCambioLocalEntrega()));
        $xml = (string) preg_replace('#<cDepEnt>\d+</cDepEnt>(<dDesDepEnt>[^<]*</dDesDepEnt>)?#', '', $firmado, 1, $cambios);
        self::assertSame(1, $cambios);

        $r = self::ejecutar(['validar', '-', '--ahora=' . self::AHORA_EVENTO, '--json'], $xml);
        self::assertSame(1, $r['codigo']);
        $json = self::json($r['salida']);
        $error = $json['errores'][array_search('4301', array_column($json['errores'], 'codigo'), true)];
        self::assertSame(['regla', 'GET004', 'RGeVeTr::setCDepEnt()'], [$error['origen'], $error['campoMT'], $error['metodo']]);
    }

    public function testEventoSueltoSeValidaDentroDeUnSobre(): void
    {
        $doc = new \DOMDocument();
        $doc->loadXML(self::$evento);
        $rGesEve = $doc->getElementsByTagName('rGesEve')->item(0);
        self::assertNotNull($rGesEve);
        $suelto = (string) $doc->saveXML($rGesEve);

        $json = self::json(self::ejecutar(['validar', '-', '--ahora=' . self::AHORA_EVENTO, '--json'], $suelto)['salida']);
        self::assertSame('eventos', $json['tipo']);
        self::assertSame('evento suelto (1 evento: rGeVeCan)', $json['documento']);
        self::assertTrue($json['valido'], json_encode($json['errores'], JSON_UNESCAPED_UNICODE) ?: '');
    }

    public function testRdeDentroDelSobreSoapDeRecepcion(): void
    {
        $json = self::json(self::ejecutar(['validar', '-', '--json'], self::captura('2026-10-09/03-rEnviDe-request.xml'))['salida']);
        self::assertSame('rDE', $json['tipo']);
        self::assertStringStartsWith('rDE (Factura electrónica, CDC 0180', $json['documento']);
        self::assertSame(['xsd-de', 'reglas-de'], $json['controles']);
    }

    /** @return array<string, array{string, int, list<string>}> captura, código de salida, códigos de los errores */
    public static function respuestas(): array
    {
        return [
          '0260 aprobado' => [R::ENVIO_DE_0260, 0, []],
          '2562 rechazo' => [R::ENVIO_AF_2562, 1, ['2562']],
          '0160 rechazo' => [R::ENVIO_DE_0160, 1, ['0160']],
          '4009 evento rechazado' => [R::EVENTO_4009, 1, ['4009']],
          '0143 cinco eventos' => [R::EVENTOS_RECEPTOR_0143, 1, ['0143', '0143', '0143', '0143', '0143']],
          '0362 lote concluido' => [R::CONSULTA_LOTE_0362, 0, []],
          '0502 RUC encontrado' => [R::RUC_0502, 0, []],
        ];
    }

    /** @param list<string> $codigos */
    #[DataProvider('respuestas')]
    public function testRespuestaDelSifen(string $captura, int $salida, array $codigos): void
    {
        $r = self::ejecutar(['validar', '-', '--json'], self::captura($captura));
        self::assertSame($salida, $r['codigo']);
        $json = self::json($r['salida']);
        self::assertSame('respuesta', $json['tipo']);
        self::assertSame(['respuesta'], $json['controles']);
        self::assertSame($codigos, array_column($json['errores'], 'codigo'));
        self::assertSame($salida === 0, $json['valido']);
    }

    public function testRespuestaRechazadaEnTexto(): void
    {
        $r = self::ejecutar(['validar', '-'], self::captura(R::ENVIO_AF_2562));
        self::assertSame(1, $r['codigo']);
        self::assertSalidaEsperada('validar-respuesta-2562.txt', $r['salida']);
    }

    public function testArchivoEnUnaCarpetaConEspacios(): void
    {
        $carpeta = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pkuatia cli ' . uniqid();
        mkdir($carpeta);
        $archivo = $carpeta . DIRECTORY_SEPARATOR . 'factura firmada.xml';
        file_put_contents($archivo, self::$fe);
        try {
            $r = self::ejecutar(['validar', $archivo, '--ahora=' . self::AHORA_FE]);
        } finally {
            unlink($archivo);
            rmdir($carpeta);
        }
        self::assertSame(0, $r['codigo']);
        self::assertStringStartsWith("Archivo: $archivo\nDocumento: rDE (Factura electrónica, CDC ", $r['salida']);
    }

    /** @return array<string, array{list<string>, string, string}> argumentos, entrada, mensaje */
    public static function usosIncorrectos(): array
    {
        return [
          'sin archivo' => [['validar'], '', 'Falta el archivo XML: pkuatia validar <xml> (o "-" para leer la entrada estándar).'],
          'dos archivos' => [['validar', 'a.xml', 'b.xml'], '', 'El comando validar recibe un solo archivo y se pasaron 2.'],
          'no existe' => [['validar', 'no-existe.xml'], '', 'No existe el archivo "no-existe.xml".'],
          'carpeta' => [['validar', __DIR__], '', '"' . __DIR__ . '" es una carpeta, no un archivo XML.'],
          'entrada vacía' => [['validar', '-'], '', 'La entrada estándar está vacía.'],
          'fecha inválida' => [['validar', '-', '--ahora=2026-02-30'], '<rDE/>', 'La fecha de --ahora no es válida: "2026-02-30" (formato AAAA-MM-DDTHH:MM:SS, p. ej. 2026-01-15T10:10:00).'],
          'fecha sin valor' => [['validar', '-', '--ahora'], '<rDE/>', 'Falta el valor de la opción --ahora.'],
          'opción de otro comando' => [['validar', '-', '--padre=gTimb'], '<rDE/>', 'La opción --padre no existe para el comando validar.'],
          'tipo desconocido' => [['validar', '-'], '<factura/>', 'El XML (raíz factura) no es un rDE, un sobre de eventos (gGroupGesEve) ni una respuesta del SIFEN.'],
        ];
    }

    /** @param list<string> $argumentos */
    #[DataProvider('usosIncorrectos')]
    public function testUsoIncorrectoSaleConDos(array $argumentos, string $entrada, string $mensaje): void
    {
        $r = self::ejecutar($argumentos, $entrada);
        self::assertSame(2, $r['codigo']);
        self::assertSame('', $r['salida']);
        self::assertSame("pkuatia: $mensaje\n", $r['errores']);

        $r = self::ejecutar([...$argumentos, '--json'], $entrada);
        self::assertSame(2, $r['codigo']);
        self::assertSame(['error' => ['mensaje' => $mensaje, 'codigoDeSalida' => 2]], self::json($r['salida']));
    }
}
