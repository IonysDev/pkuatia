<?php

namespace IonysDev\Pkuatia\Helpers;

use IonysDev\Pkuatia\Core\Constants\MotivoCertificado;
use IonysDev\Pkuatia\Core\Exceptions\CertificadoException;

/**
 * Utilidades para archivos PEM (certificado y/o clave privada).
 */
class PemHelper
{
    /**
     * Indica si certificado y clave provienen del mismo archivo (o no se especificó certificado aparte).
     */
    public static function usesCombinedFile(?string $certificateFilePath, string $privateKeyFilePath): bool
    {
        if ($certificateFilePath === null || $certificateFilePath === '') {
            return true;
        }

        $certPath = realpath($certificateFilePath);
        $keyPath = realpath($privateKeyFilePath);

        return $certPath !== false && $keyPath !== false && $certPath === $keyPath;
    }

    /**
     * Extrae uno o más bloques de certificado X.509 de un contenido PEM.
     *
     * @throws CertificadoException Desde 0.3.0; antes \Exception, de la que hereda.
     */
    public static function extractCertificatePem(string $pemContent): string
    {
        if (!preg_match_all('/-----BEGIN CERTIFICATE-----.*?-----END CERTIFICATE-----/s', $pemContent, $matches)) {
            throw CertificadoException::porMotivo(MotivoCertificado::PemInvalido, "[PemHelper] No se encontró un certificado PEM en el archivo.");
        }

        return implode("\n", $matches[0]);
    }

    /**
     * Extrae el bloque de la clave privada (PKCS#1, PKCS#8, EC o PKCS#8 cifrado) de un contenido PEM, que puede traer
     * además uno o más certificados.
     *
     * Desde xmlseclibs 4.0 la clave se carga con phpseclib, que en un PEM combinado toma el certificado (una clave
     * pública) en vez de la clave privada; OpenSSL, que usaba xmlseclibs 3.x, buscaba la clave privada por su cuenta.
     * Nuevo en 0.3.1.
     *
     * @throws CertificadoException Si el contenido no tiene una clave privada.
     */
    public static function extractPrivateKeyPem(string $pemContent): string
    {
        if (!preg_match('/-----BEGIN ((?:RSA |EC |ENCRYPTED )?PRIVATE KEY)-----.*?-----END \1-----/s', $pemContent, $match)) {
            throw CertificadoException::porMotivo(MotivoCertificado::PemInvalido, "[PemHelper] No se encontró una clave privada PEM en el archivo.");
        }

        return $match[0];
    }

    public static function pemContainsPrivateKey(string $pemContent): bool
    {
        return (bool) preg_match('/-----BEGIN (?:RSA |EC |ENCRYPTED )?PRIVATE KEY-----/s', $pemContent);
    }

    public static function pemContainsCertificate(string $pemContent): bool
    {
        return (bool) preg_match('/-----BEGIN CERTIFICATE-----/s', $pemContent);
    }

    /**
     * @throws CertificadoException Desde 0.3.0; antes \Exception, de la que hereda.
     */
    public static function validateCombinedPemFile(string $filePath): void
    {
        $pemContent = file_get_contents($filePath);
        if ($pemContent === false) {
            throw CertificadoException::porMotivo(MotivoCertificado::NoEncontrado, "[PemHelper] No se pudo leer el archivo PEM: $filePath");
        }
        if (!self::pemContainsCertificate($pemContent)) {
            throw CertificadoException::porMotivo(MotivoCertificado::PemInvalido, "[PemHelper] El archivo PEM no contiene un certificado: $filePath");
        }
        if (!self::pemContainsPrivateKey($pemContent)) {
            throw CertificadoException::porMotivo(MotivoCertificado::PemInvalido, "[PemHelper] El archivo PEM no contiene una clave privada: $filePath");
        }
    }
}
