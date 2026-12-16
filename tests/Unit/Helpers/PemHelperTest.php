<?php

namespace IonysDev\Pkuatia\Tests\Unit\Helpers;

use IonysDev\Pkuatia\Core\Exceptions\CertificadoException;
use IonysDev\Pkuatia\Helpers\PemHelper;
use IonysDev\Pkuatia\Tests\Support\TestCertFactory;
use PHPUnit\Framework\TestCase;

final class PemHelperTest extends TestCase
{
    private $cleanup;

    protected function tearDown(): void
    {
        if ($this->cleanup) {
            ($this->cleanup)();
        }
    }

    public function testCombinedFileDetectionAndCertificateExtraction(): void
    {
        $cert = TestCertFactory::createSelfSignedPem();
        $this->cleanup = $cert['cleanup'];
        $pemContent = file_get_contents($cert['pemPath']);

        $this->assertTrue(PemHelper::usesCombinedFile(null, $cert['pemPath']));
        $this->assertTrue(PemHelper::usesCombinedFile($cert['pemPath'], $cert['pemPath']));
        $this->assertTrue(PemHelper::pemContainsCertificate($pemContent));
        $this->assertTrue(PemHelper::pemContainsPrivateKey($pemContent));

        $extracted = PemHelper::extractCertificatePem($pemContent);
        $this->assertStringContainsString('BEGIN CERTIFICATE', $extracted);
        $this->assertStringNotContainsString('BEGIN PRIVATE KEY', $extracted);
    }

    /**
     * Desde xmlseclibs 4.0 la clave se carga con phpseclib, que en un PEM combinado toma el certificado: SignHelper le
     * pasa solo el bloque de la clave (0.3.1).
     */
    public function testExtraeSoloLaClavePrivadaDeUnPemCombinadoYCifrado(): void
    {
        $cert = TestCertFactory::createSelfSignedPem('clave-de-prueba');
        $this->cleanup = $cert['cleanup'];
        $pemContent = (string) file_get_contents($cert['pemPath']);

        $clave = PemHelper::extractPrivateKeyPem($pemContent);

        $this->assertMatchesRegularExpression('/^-----BEGIN (ENCRYPTED |RSA )?PRIVATE KEY-----/', $clave);
        $this->assertMatchesRegularExpression('/-----END (ENCRYPTED |RSA )?PRIVATE KEY-----$/', $clave);
        $this->assertStringNotContainsString('CERTIFICATE', $clave);
        $this->assertNotFalse(openssl_pkey_get_private($clave, 'clave-de-prueba'), 'el bloque extraído es la clave completa');
    }

    public function testExtraeUnaClavePkcs1SinCifrarAunqueVengaAntesQueElCertificado(): void
    {
        $pem = "-----BEGIN RSA PRIVATE KEY-----\nAAAA\n-----END RSA PRIVATE KEY-----\n"
          . "-----BEGIN CERTIFICATE-----\nBBBB\n-----END CERTIFICATE-----\n";

        $this->assertSame("-----BEGIN RSA PRIVATE KEY-----\nAAAA\n-----END RSA PRIVATE KEY-----", PemHelper::extractPrivateKeyPem($pem));
    }

    public function testSinClavePrivadaLanzaCertificadoException(): void
    {
        $this->expectException(CertificadoException::class);

        PemHelper::extractPrivateKeyPem("-----BEGIN CERTIFICATE-----\nBBBB\n-----END CERTIFICATE-----\n");
    }
}
