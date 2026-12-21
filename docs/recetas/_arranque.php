<?php

/**
 * Arranque común de las recetas (Fase E, E6). No es parte de ninguna receta ni se copia a un proyecto: prepara un
 * entorno sin red para que el cuerpo de cada receta, el que va entre "// receta:inicio" y "// receta:fin", corra igual
 * que en producción.
 *
 * - Arma un certificado autofirmado en sys_get_temp_dir() con TestCertFactory: en el repositorio no hay certificados.
 * - Inicializa el facade en ambiente dev con el CSC de prueba (Config::CSC_DE_PRUEBA) y un archivo de dId temporal.
 * - Registra en Sifen::SetSoapClientFactory() un cliente SOAP de prueba que responde con capturas anonimizadas del
 *   SIFEN (tests/Resources/sifen/respuestas-ws, ver RespuestasSifenFactory), una por operación y en el orden que
 *   declara la receta. Falla si la receta invoca una operación no prevista o deja una prevista sin invocar, y si lo que
 *   enviaría no valida contra el XSD de producción, no tiene una firma válida o rompe una regla verificable sin red
 *   que la respuesta capturada no informe.
 *
 * Ninguna receta toca la red ni usa datos reales: los datos son los ficticios de tests/Support.
 */

namespace IonysDev\Pkuatia\Recetas;

require_once __DIR__ . '/../../vendor/autoload.php';

use DOMDocument;
use DOMElement;
use IonysDev\Pkuatia\Core\Config;
use IonysDev\Pkuatia\Core\Constants;
use IonysDev\Pkuatia\Core\Fields\DE\AA\RDE;
use IonysDev\Pkuatia\Core\Requests\REnviConsDe;
use IonysDev\Pkuatia\Core\Requests\REnviConsLoteDe;
use IonysDev\Pkuatia\Core\Requests\REnviConsRUC;
use IonysDev\Pkuatia\Core\Requests\REnviDe;
use IonysDev\Pkuatia\Core\Requests\REnviEventoDe;
use IonysDev\Pkuatia\Core\Requests\REnvioLote;
use IonysDev\Pkuatia\Sifen;
use IonysDev\Pkuatia\Tests\Support\CapturaSoapClient;
use IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory;
use IonysDev\Pkuatia\Tests\Support\TestCertFactory;
use IonysDev\Pkuatia\Validacion\ValidadorDE;
use IonysDev\Pkuatia\Validacion\ValidadorEvento;
use IonysDev\Pkuatia\Validacion\ValidadorXsd;
use IonysDev\Pkuatia\Validacion\VerificadorFirma;
use RuntimeException;
use SoapClient;
use ZipArchive;

final class Arranque
{
    /** Ruta de cada operación del SIFEN (en minúsculas, como las resuelve ext/soap). */
    public const RUTA_POR_OPERACION = [
        'renvide' => Constants::SIFEN_PATH_RECIBE,
        'renviolote' => Constants::SIFEN_PATH_RECIBE_LOTE,
        'renviconslotede' => Constants::SIFEN_PATH_CONSULTA_LOTE,
        'renviconsde' => Constants::SIFEN_PATH_CONSULTA,
        'renviconsruc' => Constants::SIFEN_PATH_CONSULTA_RUC,
        'renvieventode' => Constants::SIFEN_PATH_EVENTO,
    ];

    /** @var list<array{operacion: string, captura: string}> Operaciones previstas que todavía no se invocaron. */
    private static array $pendientes = [];

    /** @var list<string> Fallas del cliente de prueba (también se informan al terminar, aunque la receta las atrape). */
    private static array $fallas = [];

    private static bool $iniciado = false;

    /**
     * Prepara el entorno de una receta.
     *
     * @param array<string, string> $operaciones Operación del SIFEN (rEnviDe, rEnvioLote, rEnviConsLoteDe, rEnviConsDe,
     *                                           rEnviConsRUC, rEnviEventoDe) => captura de RespuestasSifenFactory con
     *                                           la que responde, en el orden en que la receta las invoca.
     */
    public static function iniciar(array $operaciones = []): void
    {
        if (self::$iniciado) {
            throw new RuntimeException('Arranque::iniciar() se llama una sola vez por receta.');
        }
        self::$iniciado = true;
        foreach ($operaciones as $operacion => $captura) {
            if (!isset(self::RUTA_POR_OPERACION[strtolower($operacion)])) {
                throw new RuntimeException("Arranque: operación desconocida $operacion.");
            }
            RespuestasSifenFactory::ruta($captura); // falla si la captura no existe
            self::$pendientes[] = ['operacion' => $operacion, 'captura' => $captura];
        }

        $certificado = TestCertFactory::createSelfSignedPem();
        $archivoDId = tempnam(sys_get_temp_dir(), 'pkuatia_receta_');
        if ($archivoDId === false) {
            throw new RuntimeException('Arranque: no se pudo crear el archivo de dId temporal.');
        }

        register_shutdown_function(static function () use ($certificado, $archivoDId): void {
            Sifen::Shutdown();
            ($certificado['cleanup'])();
            // TestCertFactory crea el .pem al lado de un archivo vacío de tempnam() que su limpieza no borra.
            $base = substr($certificado['pemPath'], 0, -strlen('.pem'));
            if (is_file($base) && filesize($base) === 0) {
                @unlink($base);
            }
            @unlink($archivoDId);

            foreach (self::$pendientes as $pendiente) {
                self::$fallas[] = "la receta no invocó la operación prevista {$pendiente['operacion']}.";
            }
            if (self::$fallas !== []) {
                fwrite(STDERR, 'Arranque: ' . implode(PHP_EOL . 'Arranque: ', self::$fallas) . PHP_EOL);
                exit(1);
            }
        });

        $config = new Config();
        $config->env = Config::ENV_DEV;
        $config->certificateFormat = Config::CERT_FORMAT_PEM;
        $config->privateKeyFilePath = $certificado['pemPath'];
        $config->privateKeyPassphrase = $certificado['passphrase'];
        $config->idCsc = '0001';
        $config->csc = Config::CSC_DE_PRUEBA;
        $config->dIdFilePath = $archivoDId;
        $config->wsdlCacheEnabled = false;
        Sifen::Init($config);

        Sifen::SetSoapClientFactory(static fn (string $wsdl): SoapClient => new SifenDePrueba($wsdl));
    }

    /**
     * Saca la próxima operación prevista. La falla queda registrada aunque la receta atrape la excepción.
     *
     * @return string Captura con la que responder.
     */
    public static function siguiente(string $wsdl, string $operacion): string
    {
        $pendiente = array_shift(self::$pendientes);
        if ($pendiente === null) {
            self::fallar("operación no prevista $operacion.");
        }
        if (strcasecmp($pendiente['operacion'], $operacion) !== 0) {
            self::fallar("se esperaba {$pendiente['operacion']} y la receta invocó $operacion.");
        }
        $esperado = Constants::SIFEN_URL_BASE_DEV . self::RUTA_POR_OPERACION[strtolower($operacion)] . '?wsdl';
        if ($wsdl !== $esperado) {
            self::fallar("$operacion se invocó con el WSDL $wsdl en lugar de $esperado.");
        }
        return $pendiente['captura'];
    }

    public static function fallar(string $mensaje): never
    {
        self::$fallas[] = $mensaje;
        throw new RuntimeException("Arranque: $mensaje");
    }
}

/**
 * Cliente SOAP de prueba: controla la solicitud de la receta y responde con la captura prevista mediante
 * CapturaSoapClient, que la decodifica con ext/soap igual que el cliente real.
 */
final class SifenDePrueba extends SoapClient
{
    private ?CapturaSoapClient $interno = null;

    public function __construct(private string $wsdl)
    {
        // Sin llamar al constructor padre: no hay WSDL que descargar.
    }

    public function __call($name, $args): mixed
    {
        $captura = Arranque::siguiente($this->wsdl, $name);
        $crudo = RespuestasSifenFactory::crudo($captura);
        self::controlarSolicitud($name, $args[0] ?? null, self::codigosDeRespuesta($crudo));
        $this->interno = new CapturaSoapClient($crudo);
        return $this->interno->__call($name, $args);
    }

    public function __getLastRequest(): ?string
    {
        return $this->interno?->__getLastRequest();
    }

    public function __getLastResponse(): ?string
    {
        return $this->interno?->__getLastResponse();
    }

    /**
     * Controla lo que enviaría la receta. Los códigos de la respuesta capturada son los únicos errores de reglas que se
     * admiten: así una receta de rechazo (por ejemplo, 1309) puede enviar el documento que lo provoca.
     *
     * @param list<string> $admitidos
     */
    private static function controlarSolicitud(string $operacion, mixed $solicitud, array $admitidos): void
    {
        switch (strtolower($operacion)) {
            case 'renvide':
                if (!$solicitud instanceof REnviDe) {
                    Arranque::fallar('rEnviDe sin REnviDe.');
                }
                self::controlarRde(self::sinEnvoltorio($solicitud->getXDE()->enc_value, 'xDE'), $admitidos);
                break;
            case 'renviolote':
                if (!$solicitud instanceof REnvioLote) {
                    Arranque::fallar('rEnvioLote sin REnvioLote.');
                }
                foreach (self::rdesDelLote($solicitud->getXDE()) as $rde) {
                    self::controlarRde($rde, $admitidos);
                }
                break;
            case 'renvieventode':
                if (!$solicitud instanceof REnviEventoDe) {
                    Arranque::fallar('rEnviEventoDe sin REnviEventoDe.');
                }
                self::controlarEventos(self::sinEnvoltorio($solicitud->getDEvReg()->enc_value, 'dEvReg'), $admitidos);
                break;
            case 'renviconsde':
                if (!$solicitud instanceof REnviConsDe || preg_match('/^\d{44}$/', $solicitud->getDCDC()) !== 1) {
                    Arranque::fallar('rEnviConsDe sin un CDC de 44 dígitos.');
                }
                break;
            case 'renviconsruc':
                if (!$solicitud instanceof REnviConsRUC || preg_match('/^\d{5,8}$/', $solicitud->getDRUCCons()) !== 1) {
                    Arranque::fallar('rEnviConsRUC sin un RUC de 5 a 8 dígitos (sin el dígito verificador).');
                }
                break;
            case 'renviconslotede':
                if (!$solicitud instanceof REnviConsLoteDe || preg_match('/^\d{1,20}$/', $solicitud->dProtConsLote) !== 1) {
                    Arranque::fallar('rEnviConsLoteDe sin un número de lote.');
                }
                break;
        }
    }

    /** @param list<string> $admitidos */
    private static function controlarRde(string $xml, array $admitidos): void
    {
        $xsd = ValidadorXsd::validarRde($xml);
        if (!$xsd->esValido()) {
            Arranque::fallar("el rDE no valida contra el XSD de producción:\n$xsd");
        }
        $firma = VerificadorFirma::verificar($xml);
        if (!$firma->esValida()) {
            Arranque::fallar("la firma del rDE no verifica:\n$firma");
        }
        $doc = new DOMDocument();
        $doc->loadXML($xml);
        self::controlarReglas(ValidadorDE::validar(RDE::FromDOMElement($doc->documentElement))->getErrores(), $admitidos, 'el rDE');
    }

    /** @param list<string> $admitidos */
    private static function controlarEventos(string $xml, array $admitidos): void
    {
        $xsd = ValidadorXsd::validarEvento($xml);
        if (!$xsd->esValido()) {
            Arranque::fallar("el sobre de eventos no valida contra el XSD de producción:\n$xsd");
        }
        $firma = VerificadorFirma::verificar($xml);
        if (!$firma->esValida()) {
            Arranque::fallar("la firma de los eventos no verifica:\n$firma");
        }
        self::controlarReglas(ValidadorEvento::validar($xml)->getErrores(), $admitidos, 'el sobre de eventos');
    }

    /**
     * @param list<\IonysDev\Pkuatia\Validacion\ErrorValidacion> $errores
     * @param list<string> $admitidos
     */
    private static function controlarReglas(array $errores, array $admitidos, string $que): void
    {
        $sobrantes = [];
        foreach ($errores as $error) {
            if (!in_array((string) $error->codigoSifen, $admitidos, true)) {
                $sobrantes[] = (string) $error;
            }
        }
        if ($sobrantes !== []) {
            Arranque::fallar("$que rompe reglas que la respuesta capturada no informa:\n" . implode("\n", $sobrantes));
        }
    }

    private static function sinEnvoltorio(mixed $xml, string $elemento): string
    {
        $apertura = "<ns1:$elemento>";
        $cierre = "</ns1:$elemento>";
        if (!is_string($xml) || !str_starts_with($xml, $apertura) || !str_ends_with($xml, $cierre)) {
            Arranque::fallar("la solicitud no trae el envoltorio $apertura.");
        }
        return substr($xml, strlen($apertura), -strlen($cierre));
    }

    /** @return list<string> Cada rDE del ZIP del lote, serializado desde su propio documento. */
    private static function rdesDelLote(string $zip): array
    {
        $archivo = tempnam(sys_get_temp_dir(), 'pkuatia_receta_lote_');
        if ($archivo === false) {
            Arranque::fallar('no se pudo crear el archivo temporal del lote.');
        }
        try {
            file_put_contents($archivo, $zip);
            $zipArchive = new ZipArchive();
            if ($zipArchive->open($archivo) !== true) {
                Arranque::fallar('el lote no es un ZIP.');
            }
            $contenido = $zipArchive->getFromName('rLoteDE.xml');
            $zipArchive->close();
        } finally {
            @unlink($archivo);
        }
        if (!is_string($contenido)) {
            Arranque::fallar('el ZIP del lote no trae rLoteDE.xml.');
        }
        $doc = new DOMDocument();
        if (!$doc->loadXML($contenido) || $doc->documentElement->localName !== 'rLoteDE') {
            Arranque::fallar('rLoteDE.xml no es un rLoteDE bien formado.');
        }
        $rdes = [];
        foreach ($doc->documentElement->childNodes as $hijo) {
            if ($hijo instanceof DOMElement) {
                $rdes[] = (string) $doc->saveXML($hijo);
            }
        }
        if ($rdes === []) {
            Arranque::fallar('el lote no trae ningún rDE.');
        }
        return $rdes;
    }

    /** @return list<string> Códigos (dCodRes, dCodResLot) que informa la respuesta capturada. */
    private static function codigosDeRespuesta(string $crudo): array
    {
        $doc = new DOMDocument();
        $doc->loadXML($crudo);
        $codigos = [];
        foreach (['dCodRes', 'dCodResLot'] as $elemento) {
            foreach ($doc->getElementsByTagNameNS('*', $elemento) as $nodo) {
                $codigos[] = trim($nodo->textContent);
            }
        }
        return array_values(array_unique($codigos));
    }
}
