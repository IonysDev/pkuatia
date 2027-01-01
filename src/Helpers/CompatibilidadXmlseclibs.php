<?php

namespace IonysDev\Pkuatia\Helpers;

use Composer\InstalledVersions;
use IonysDev\Pkuatia\Core\Exceptions\FirmaException;

/**
 * Detecta la combinación de PHP y xmlseclibs que hace caer el proceso al firmar o al verificar una firma, para que la
 * librería lance una excepción con un mensaje en vez de llegar a xmlseclibs. Nuevo en 0.3.3.
 *
 * xmlseclibs 5 (que pide PHP 8.3 o posterior) llama a DOMElement::getAttributeNames() al firmar (sign()) y al
 * verificar (canonicalizeSignedInfo()). En PHP 8.3.0 a 8.3.12 esa función desreferencia un puntero nulo con cualquier
 * elemento que declare un espacio de nombres, como la Signature: el proceso termina con un segmentation fault, sin
 * excepción ni mensaje. PHP 8.3.13 lo corrigió (GH-16149). xmlseclibs 4 no usa esa función.
 *
 * @internal Lo usan SignHelper y VerificadorFirma; no es parte de la API pública.
 */
final class CompatibilidadXmlseclibs
{
    /** Primera versión de PHP 8.3 con GH-16149 corregido. */
    private const PHP_CORREGIDO = 80313;

    /** @var array{0: int, 1: ?string}|null Combinación simulada por los tests (simular()); null, el entorno real. */
    private static ?array $simulada = null;

    /**
     * Explica por qué la combinación de PHP y xmlseclibs no puede firmar ni verificar, o null si puede. Sin argumentos
     * evalúa el entorno (el PHP que corre y el xmlseclibs instalado), o la combinación de simular().
     *
     * @param int|null    $phpVersionId       Como PHP_VERSION_ID (80312 es 8.3.12).
     * @param string|null $versionXmlseclibs  Versión de robrichards/xmlseclibs ('5.0.3'); null, desconocida.
     */
    public static function problema(?int $phpVersionId = null, ?string $versionXmlseclibs = null): ?string
    {
        if (func_num_args() === 0) {
            [$phpVersionId, $versionXmlseclibs] = self::$simulada ?? [PHP_VERSION_ID, self::versionXmlseclibs()];
        }
        $php = $phpVersionId ?? PHP_VERSION_ID;
        // Con una versión desconocida, o una rama de desarrollo sin número (dev-master), no se sabe si es la 5: no se frena.
        if ($php < 80300 || $php >= self::PHP_CORREGIDO || $versionXmlseclibs === null
          || !preg_match('/^v?\d+(\.\d+)*$/', $versionXmlseclibs)
          || version_compare(ltrim($versionXmlseclibs, 'v'), '5.0.0', '<')) {
            return null;
        }
        $xmlseclibs = $versionXmlseclibs;

        return sprintf(
            'xmlseclibs %s no funciona con PHP %d.%d.%d: de la 8.3.0 a la 8.3.12, DOMElement::getAttributeNames() hace caer '
            . 'el proceso al firmar o al verificar una firma (GH-16149, corregido en PHP 8.3.13). Actualizá PHP a la 8.3.13 '
            . 'o posterior, o fijá robrichards/xmlseclibs en la 4.0.2 (README, "Dependencias").',
            $xmlseclibs,
            intdiv($php, 10000),
            intdiv($php, 100) % 100,
            $php % 100,
        );
    }

    /**
     * Lanza FirmaException si la combinación de PHP y xmlseclibs no puede firmar.
     *
     * @throws FirmaException
     */
    public static function asegurarFirma(): void
    {
        $problema = self::problema();
        if ($problema !== null) {
            throw new FirmaException('[SignHelper] ' . $problema);
        }
    }

    /** Versión instalada de robrichards/xmlseclibs ('5.0.3'), o null si Composer no la conoce. */
    public static function versionXmlseclibs(): ?string
    {
        if (!class_exists(InstalledVersions::class) || !InstalledVersions::isInstalled('robrichards/xmlseclibs')) {
            return null;
        }

        return InstalledVersions::getPrettyVersion('robrichards/xmlseclibs');
    }

    /**
     * Solo para los tests: hace que problema() sin argumentos (y por lo tanto SignHelper y VerificadorFirma) evalúe
     * otra combinación. simular(null, null) vuelve al entorno real.
     *
     * @internal
     */
    public static function simular(?int $phpVersionId, ?string $versionXmlseclibs): void
    {
        self::$simulada = $phpVersionId === null ? null : [$phpVersionId, $versionXmlseclibs];
    }
}
