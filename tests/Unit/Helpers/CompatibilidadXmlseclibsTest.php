<?php

namespace IonysDev\Pkuatia\Tests\Unit\Helpers;

use DateTime;
use IonysDev\Pkuatia\Core\Config;
use IonysDev\Pkuatia\Core\Exceptions\FirmaException;
use IonysDev\Pkuatia\Helpers\CompatibilidadXmlseclibs;
use IonysDev\Pkuatia\Helpers\SignHelper;
use IonysDev\Pkuatia\Sifen;
use IonysDev\Pkuatia\Tests\Support\EventoFactory;
use IonysDev\Pkuatia\Tests\Support\MinimalRdeFactory;
use IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory;
use IonysDev\Pkuatia\Tests\Support\TestCertFactory;
use IonysDev\Pkuatia\Validacion\OrigenError;
use PHPUnit\Framework\TestCase;

/**
 * xmlseclibs 5 con PHP 8.3.0 a 8.3.12: firmar o verificar una firma hace caer el proceso (segmentation fault).
 *
 * Fuentes: xmlseclibs 5.0.3 llama a DOMElement::getAttributeNames() en countNamespaceDeclarations(), desde
 * assertSignedInfoWithinLimits(), que usan sign() y canonicalizeSignedInfo() (src/XMLSecurityDSig.php, líneas 751 y
 * 812); su composer.json pide PHP >= 8.3. PHP 8.3.13 corrigió esa función: "Fixed bug GH-16149 (Null pointer
 * dereference in DOMElement->getAttributeNames())" (NEWS de php-src, 24/10/2024). Reproducido el 27/12/2026 con PHP
 * 8.3.12 en Windows: segmentation fault al firmar; con 8.4.27 y 8.5.12 la firma sale idéntica a la de xmlseclibs 4.0.2.
 *
 * Sin la guarda, SignHelper llega a xmlseclibs y el proceso cae sin excepción ni mensaje; con ella, la firma lanza
 * FirmaException y la verificación devuelve un ResultadoFirma no válido que explica el problema.
 */
final class CompatibilidadXmlseclibsTest extends TestCase
{
    protected function tearDown(): void
    {
        CompatibilidadXmlseclibs::simular(null, null);
    }

    public function testPhp8312ConXmlseclibs5EsIncompatible(): void
    {
        $problema = CompatibilidadXmlseclibs::problema(80312, '5.0.3');

        $this->assertNotNull($problema);
        $this->assertStringContainsString('xmlseclibs 5.0.3', $problema);
        $this->assertStringContainsString('8.3.13', $problema);
        $this->assertStringContainsString('GH-16149', $problema);
        $this->assertStringContainsString('4.0.2', $problema);
    }

    public function testPhp830ConXmlseclibs500EsIncompatible(): void
    {
        $this->assertNotNull(CompatibilidadXmlseclibs::problema(80300, '5.0.0'));
    }

    /**
     * @return array<string, array{int, ?string}>
     */
    public static function combinacionesCompatibles(): array
    {
        return [
          'PHP 8.3.13 con 5.0.3' => [80313, '5.0.3'],
          'PHP 8.4 con 5.0.3' => [80427, '5.0.3'],
          'PHP 8.3.12 con 4.0.2' => [80312, '4.0.2'],
          'PHP 8.2 con 4.0.2' => [80230, '4.0.2'],
          'PHP 8.1 con 4.0.2' => [80134, '4.0.2'],
          'PHP 8.3.12 sin versión conocida' => [80312, null],
          'PHP 8.3.12 con una rama de desarrollo' => [80312, 'dev-master'],
        ];
    }

    /**
     * @dataProvider combinacionesCompatibles
     */
    public function testCombinacionesCompatibles(int $php, ?string $xmlseclibs): void
    {
        $this->assertNull(CompatibilidadXmlseclibs::problema($php, $xmlseclibs));
    }

    public function testFirmarConLaCombinacionIncompatibleLanzaFirmaExceptionSinLlegarAXmlseclibs(): void
    {
        $cert = TestCertFactory::createSelfSignedPem();
        try {
            SignHelper::Init($cert['pemPath'], $cert['passphrase'], Config::CERT_FORMAT_PEM);
            CompatibilidadXmlseclibs::simular(80312, '5.0.3');

            try {
                SignHelper::SignRDE(MinimalRdeFactory::createRde(1), new DateTime('2026-01-15T10:00:00'));
                $this->fail('SignRDE() tenía que lanzar FirmaException');
            } catch (FirmaException $e) {
                $this->assertStringContainsString('GH-16149', $e->getMessage());
            }

            $this->expectException(FirmaException::class);
            $this->expectExceptionMessage('8.3.13');
            SignHelper::SignEvents(EventoFactory::sobreDe(EventoFactory::cancelacion()), null);
        } finally {
            ($cert['cleanup'])();
        }
    }

    public function testVerificarConLaCombinacionIncompatibleDevuelveUnResultadoNoValidoQueLoExplica(): void
    {
        // Un rDE firmado de las capturas: la guarda corta antes de xmlseclibs, así que no hace falta firmar acá (y el
        // test anda también en el entorno incompatible, donde firmar lanzaría la excepción).
        $capturas = glob(RespuestasSifenFactory::DIR . '/*/*-firmada-anonimizada.xml');
        $this->assertNotEmpty($capturas);
        $xml = file_get_contents($capturas[0]);
        CompatibilidadXmlseclibs::simular(80312, '5.0.3');

        $resultado = Sifen::VerificarFirma($xml);

        $this->assertFalse($resultado->esValida());
        $this->assertSame([], $resultado->getFirmas());
        $this->assertCount(1, $resultado->getErrores());
        $error = $resultado->getErrores()[0];
        $this->assertSame(OrigenError::Firma, $error->origen);
        $this->assertNull($error->codigoSifen, 'No es un rechazo del SIFEN: es el entorno que no puede verificar.');
        $this->assertStringContainsString('GH-16149', $error->mensaje);
        $this->assertSame('rDE', $resultado->getTipoDocumento());
    }

    public function testSimularNullVuelveAlEntornoReal(): void
    {
        CompatibilidadXmlseclibs::simular(80312, '5.0.3');
        CompatibilidadXmlseclibs::simular(null, null);

        $this->assertSame(
            CompatibilidadXmlseclibs::problema(PHP_VERSION_ID, CompatibilidadXmlseclibs::versionXmlseclibs()),
            CompatibilidadXmlseclibs::problema(),
        );
    }
}
