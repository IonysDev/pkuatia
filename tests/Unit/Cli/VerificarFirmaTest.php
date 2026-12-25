<?php

namespace IonysDev\Pkuatia\Tests\Unit\Cli;

use DateTime;
use DateTimeZone;
use IonysDev\Pkuatia\Sifen;
use IonysDev\Pkuatia\Tests\Support\DocumentoFactory;
use IonysDev\Pkuatia\Tests\Support\EventoFactory;
use IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory as R;
use IonysDev\Pkuatia\Tests\Support\SifenTestEnvironment;

/**
 * pkuatia verificar-firma (Fase E, E5): firma válida, certificado no vigente al firmar, contenido alterado, documento sin
 * firma, rDE dentro del sobre SOAP (la extracción no debe invalidar la firma) y respuestas, que no llevan firma. El
 * certificado de prueba (TestCertFactory) vale desde el momento en que corre la prueba: las fechas se normalizan.
 */
final class VerificarFirmaTest extends CliTestCase
{
    /** @var callable|null */
    private static $limpiar = null;
    /** FE firmada ahora: el certificado está vigente al firmar. */
    private static string $feVigente = '';
    /** FE firmada el 15/01/2026, antes de que empiece a valer el certificado de prueba. */
    private static string $feVieja = '';
    private static string $evento = '';

    public static function setUpBeforeClass(): void
    {
        $entorno = SifenTestEnvironment::init();
        self::$limpiar = $entorno['cleanup'];
        $rde = DocumentoFactory::rde(DocumentoFactory::facturaContado());
        self::$feVigente = Sifen::FirmarDE($rde, new DateTime('now', new DateTimeZone('America/Asuncion')));
        self::$feVieja = DocumentoFactory::firmar(DocumentoFactory::rde(DocumentoFactory::facturaContado()));
        self::$evento = EventoFactory::firmar(EventoFactory::sobreDe(EventoFactory::cancelacion()));
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$limpiar !== null) {
            (self::$limpiar)();
            self::$limpiar = null;
        }
    }

    /** Reemplaza fechas y horas (dependen del momento de la prueba) por marcadores. */
    private static function sinFechas(string $texto): string
    {
        $texto = (string) preg_replace('/\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}([+-]\d{2}:\d{2})?/', '<fecha-hora>', $texto);
        return (string) preg_replace('/\d{4}-\d{2}-\d{2}/', '<fecha>', $texto);
    }

    public function testFirmaValida(): void
    {
        $r = self::ejecutar(['verificar-firma', '-'], self::$feVigente);
        self::assertSame(0, $r['codigo']);
        self::assertSame('', $r['errores']);
        self::assertSalidaEsperada('verificar-firma-valida.txt', self::sinFechas($r['salida']));

        $json = self::json(self::ejecutar(['verificar-firma', '-', '--json'], self::$feVigente)['salida']);
        self::assertSame('rDE', $json['tipo']);
        self::assertTrue($json['valida']);
        self::assertSame([], $json['errores']);
        self::assertCount(1, $json['firmas']);
        $firma = $json['firmas'][0];
        self::assertSame(['#01800000005001001000000122026011511234567891', true, true, true, true, true], [
          $firma['referencia'], $firma['valida'], $firma['digestValido'], $firma['firmaValida'], $firma['cumpleEstandar'], $firma['certificadoVigenteAlFirmar'],
        ]);
        self::assertStringContainsString('CN=PKuatia Unit Test', $firma['certificado']['sujeto']);
        self::assertSame([
          'canonicalizacion' => 'http://www.w3.org/2001/10/xml-exc-c14n#',
          'firma' => 'http://www.w3.org/2001/04/xmldsig-more#rsa-sha256',
          'digest' => 'http://www.w3.org/2001/04/xmlenc#sha256',
          'transforms' => ['http://www.w3.org/2000/09/xmldsig#enveloped-signature', 'http://www.w3.org/2001/10/xml-exc-c14n#'],
        ], $firma['algoritmos']);
    }

    public function testCertificadoNoVigenteAlFirmar(): void
    {
        $r = self::ejecutar(['verificar-firma', '-'], self::$feVieja);
        self::assertSame(1, $r['codigo']);
        self::assertSalidaEsperada('verificar-firma-no-vigente.txt', self::sinFechas($r['salida']));

        $json = self::json(self::ejecutar(['verificar-firma', '-', '--json'], self::$feVieja)['salida']);
        self::assertFalse($json['valida']);
        self::assertSame(['2450'], array_column($json['errores'], 'codigo'));
        self::assertFalse($json['firmas'][0]['certificadoVigenteAlFirmar']);
        self::assertSame('2026-01-15T10:05:00', $json['firmas'][0]['fechaFirma']);
    }

    public function testContenidoAlteradoDespuesDeFirmar(): void
    {
        $xml = str_replace('<dNomRec>Cliente Receptor SA</dNomRec>', '<dNomRec>Otro Receptor SA</dNomRec>', self::$feVigente);
        self::assertNotSame(self::$feVigente, $xml);
        $r = self::ejecutar(['verificar-firma', '-', '--json'], $xml);
        self::assertSame(1, $r['codigo']);
        $json = self::json($r['salida']);
        self::assertFalse($json['firmas'][0]['digestValido']);
        self::assertSame('0141', $json['errores'][0]['codigo']);
    }

    public function testEventoFirmadoAntesDelCertificado(): void
    {
        $r = self::ejecutar(['verificar-firma', '-', '--json'], self::$evento);
        self::assertSame(1, $r['codigo']);
        $json = self::json($r['salida']);
        self::assertSame('eventos', $json['tipo']);
        self::assertSame('#1', $json['firmas'][0]['referencia']);
        self::assertTrue($json['firmas'][0]['digestValido']);
        self::assertSame(['0121'], array_column($json['errores'], 'codigo'));
    }

    public function testRdeDentroDeUnSobreSoapConservaLaFirma(): void
    {
        $rde = (string) preg_replace('/^<\?xml[^>]*>\s*/', '', self::$feVigente);
        $soap = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
          . '<soap:Envelope xmlns:soap="http://www.w3.org/2003/05/soap-envelope"><soap:Body>'
          . '<rEnviDe xmlns="http://ekuatia.set.gov.py/sifen/xsd"><dId>1</dId><xDE>' . $rde . '</xDE></rEnviDe>'
          . '</soap:Body></soap:Envelope>';
        $r = self::ejecutar(['verificar-firma', '-', '--json'], $soap);
        self::assertSame(0, $r['codigo'], $r['salida']);
        self::assertTrue(self::json($r['salida'])['valida']);
    }

    public function testRdeQueHeredaElEspacioDeNombresDeUnAncestro(): void
    {
        $rde = (string) preg_replace('/^<\?xml[^>]*>\s*/', '', self::$feVigente);
        $rde = str_replace(
            '<rDE xmlns="http://ekuatia.set.gov.py/sifen/xsd" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" ',
            '<rDE ',
            $rde,
        );
        $xml = '<rEnviDe xmlns="http://ekuatia.set.gov.py/sifen/xsd" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
          . '<dId>1</dId><xDE>' . $rde . '</xDE></rEnviDe>';
        self::assertStringContainsString('<xDE><rDE xsi:schemaLocation', $xml);
        $r = self::ejecutar(['verificar-firma', '-'], $xml);
        self::assertSame(0, $r['codigo'], $r['salida']);
    }

    public function testDocumentoSinFirma(): void
    {
        $xml = (string) preg_replace('#<Signature .*</Signature>#s', '', self::$feVigente, 1, $cambios);
        self::assertSame(1, $cambios);
        $r = self::ejecutar(['verificar-firma', '-', '--json'], $xml);
        self::assertSame(1, $r['codigo']);
        $json = self::json($r['salida']);
        self::assertSame([], $json['firmas']);
        self::assertSame(['0140'], array_column($json['errores'], 'codigo'));
    }

    public function testXmlMalFormado(): void
    {
        $r = self::ejecutar(['verificar-firma', '-', '--json'], '<rDE><DE>');
        self::assertSame(1, $r['codigo']);
        $json = self::json($r['salida']);
        self::assertNull($json['tipo']);
        self::assertFalse($json['valida']);
        self::assertNotSame([], $json['errores']);
    }

    public function testLasRespuestasNoLlevanFirma(): void
    {
        $r = self::ejecutar(['verificar-firma', '-'], self::captura(R::ENVIO_DE_0260));
        self::assertSame(2, $r['codigo']);
        self::assertSame(
            "pkuatia: El XML es una respuesta del SIFEN (rRetEnviDe: recepción de un DE), que no lleva firma: verificar-firma recibe un rDE o un sobre de eventos.\n",
            $r['errores'],
        );
    }
}
