<?php

namespace IonysDev\Pkuatia\Core;

use IonysDev\Pkuatia\Core\Constants\MotivoCertificado;
use IonysDev\Pkuatia\Core\Exceptions\CertificadoException;
use IonysDev\Pkuatia\Core\Exceptions\ConfiguracionException;
use IonysDev\Pkuatia\Helpers\PemHelper;

/**
 * Clase que contiene los parámetros de la instancia del SIFEN utilizada.
 */
class Config
{
    public const ENV_DEV = "dev";
    public const ENV_PROD = "prod";

    /** CSC del ambiente de pruebas, el valor de fábrica de $csc. En producción el SIFEN lo rechaza con 2501 (J002a). */
    public const CSC_DE_PRUEBA = 'ABCD0000000000000000000000000000';

    public const CERT_FORMAT_PEM = "pem";
    public const CERT_FORMAT_PKCS12 = "pkcs12";

    public string $env = self::ENV_DEV; // Solo se aceptan valores "dev" para entorno en desarrollo y "prod" para entorno en producción.

    // Parámetros de Firma Digital
    public string $certificateFormat;    // Valores de entrada: "pem", "p12" o "pfx". Se normaliza internamente a "pem" o "pkcs12".
    public ?string $certificateFilePath = null; // Ruta del certificado PEM. Opcional si cert y clave están en privateKeyFilePath.
    public string $privateKeyFilePath;         // Ruta de la clave privada, o del archivo PEM/P12/PFX combinado.
    public string $privateKeyPassphrase; // Contraseña de la clave privada.

    // Parámetros de autenticación ante el SIFEN
    public string $idCsc = '0001'; // Identificador de la CSC entregado por el SIFEN.
    public string $csc   = 'ABCD0000000000000000000000000000';   // Código de seguridad de 32 dígitos alfanúmericos entregado por el SIFEN.

    // Lugar donde se almacena el archivo JSON que contiene el registro del último valor del dId utilizado.
    public string $dIdFilePath = "PKuatiaDId.dat.json";

    // Habilita la caché en disco de los WSDL del SIFEN (WSDL_CACHE_DISK de la extensión SOAP).
    // Recomendado en producción: el SIFEN limita la tasa de solicitudes y descargar el WSDL en cada
    // operación puede provocar bloqueos temporales. Por defecto deshabilitado (comportamiento histórico).
    public bool $wsdlCacheEnabled = false;

    // Tiempo máximo, en segundos, para establecer la conexión con el SIFEN (opción connection_timeout de
    // SoapClient). Null: el valor por defecto de PHP (default_socket_timeout). Nuevo en 0.2.1 (PK-31).
    public ?int $soapConnectionTimeout = null;

    // Tiempo máximo, en segundos, para recibir la respuesta del SIFEN una vez conectado (tiempo de lectura). La
    // extensión SOAP lo toma de default_socket_timeout, así que se fija ese ini solo durante cada llamada y se
    // restaura después. Null: no se toca (rige default_socket_timeout, 60 s por defecto). Nuevo en 0.3.1 (Fase D, D-B5).
    public ?int $soapReadTimeout = null;

    // Cabecera User-Agent de las solicitudes SOAP. Null: la de PHP. Nuevo en 0.2.1 (PK-31).
    public ?string $soapUserAgent = null;

    // Guarda la última solicitud y respuesta SOAP (opción trace de SoapClient) para Sifen::GetLastRequest() y
    // GetLastResponse(). Con false no se guardan y esos métodos devuelven null. Nuevo en 0.3.0 (Fase C, C12).
    public bool $soapTrace = true;

    // Con true, EnviarDE(), EnviarLoteDE() y RegistrarEvento() validan el XML contra los XSD de producción antes de
    // tocar la red y lanzan DocumentoInvalidoException si no cumple. Por defecto false: nada cambia. Nuevo en 0.3.0 (C7).
    public bool $validarXsdAntesDeEnviar = false;

    // Con true, RegistrarEvento() y sus atajos (CancelarDE(), InutilizarNumeros(), ConformarDE()…) aplican las reglas de
    // eventos verificables sin red (Sifen::ValidarEvento()) antes de firmar y lanzan DocumentoInvalidoException si hay
    // errores. Por defecto false: nada cambia. Nuevo en 0.3.2 (Fase E, E4).
    public bool $validarEventosAntesDeEnviar = false;

    /**
     * Normaliza el formato de certificado a un valor interno soportado.
     * Acepta "pem", "p12" y "pfx" (P12 y PFX son PKCS#12). Es idempotente: admite también los
     * valores internos ya normalizados ("pem", "pkcs12"), de modo que normalizar dos veces no falle.
     *
     * @throws CertificadoException Con motivo NoSoportado (desde 0.3.0; antes \Exception, de la que hereda).
     */
    public static function normalizeCertificateFormat(string $format): string
    {
        $format = strtolower($format);
        if ($format === self::CERT_FORMAT_PEM) {
            return self::CERT_FORMAT_PEM;
        }
        if (in_array($format, ['p12', 'pfx', self::CERT_FORMAT_PKCS12], true)) {
            return self::CERT_FORMAT_PKCS12;
        }
        throw CertificadoException::porMotivo(
            MotivoCertificado::NoSoportado,
            "[Config] Formato de certificado no soportado: $format. Valores aceptados: pem, p12, pfx."
        );
    }

    public function isPem(): bool
    {
        return self::normalizeCertificateFormat($this->certificateFormat) === self::CERT_FORMAT_PEM;
    }

    public function isPkcs12(): bool
    {
        return self::normalizeCertificateFormat($this->certificateFormat) === self::CERT_FORMAT_PKCS12;
    }

    /**
     * Certificado y clave en un solo archivo (PEM combinado o PKCS#12).
     */
    public function usesCombinedCertificateFile(): bool
    {
        if ($this->isPkcs12()) {
            return true;
        }

        return PemHelper::usesCombinedFile(
            $this->certificateFilePath,
            $this->privateKeyFilePath
        );
    }

    public static function ParseObject($config): Config
    {
        $res = new Config();

        if (is_null($config)) {
            throw new ConfiguracionException("Objeto de configuración no puede ser nulo.");
        }

        if (isset($config->env)) {
            $res->env = $config->env;
        }

        if (isset($config->certificateFormat)) {
            $res->setCertificateFormat($config->certificateFormat);
        }

        if (isset($config->certificateFilePath)) {
            $res->certificateFilePath = $config->certificateFilePath;
        }

        if (!isset($config->privateKeyFilePath)) {
            throw new ConfiguracionException("Ruta del archivo de la clave privada debe ser especificada.");
        }
        $res->privateKeyFilePath = $config->privateKeyFilePath;

        if (!isset($config->privateKeyPassphrase)) {
            throw new ConfiguracionException("Contraseña de la clave privada debe ser especificada.");
        }
        $res->privateKeyPassphrase = $config->privateKeyPassphrase;

        if (isset($config->idCsc)) {
            $res->idCsc = $config->idCsc;
        }

        if (isset($config->csc)) {
            $res->csc = $config->csc;
        }

        if (isset($config->dIdFilePath)) {
            $res->dIdFilePath = $config->dIdFilePath;
        }

        if (isset($config->wsdlCacheEnabled)) {
            $res->wsdlCacheEnabled = filter_var($config->wsdlCacheEnabled, FILTER_VALIDATE_BOOLEAN); // "false" y "0" son falso (QA de la Fase C)
        }

        if (isset($config->soapConnectionTimeout)) {
            $res->soapConnectionTimeout = intval($config->soapConnectionTimeout);
        }
        if (isset($config->soapReadTimeout)) {
            $res->soapReadTimeout = intval($config->soapReadTimeout);
        }

        if (isset($config->soapUserAgent)) {
            $res->soapUserAgent = strval($config->soapUserAgent);
        }
        if (isset($config->soapTrace)) {
            $res->soapTrace = filter_var($config->soapTrace, FILTER_VALIDATE_BOOLEAN);
        }
        if (isset($config->validarXsdAntesDeEnviar)) {
            $res->validarXsdAntesDeEnviar = filter_var($config->validarXsdAntesDeEnviar, FILTER_VALIDATE_BOOLEAN);
        }
        if (isset($config->validarEventosAntesDeEnviar)) {
            $res->validarEventosAntesDeEnviar = filter_var($config->validarEventosAntesDeEnviar, FILTER_VALIDATE_BOOLEAN);
        }

        return $res;
    }

    public static function ParseJsonFile(string $jsonConfigFilePath)
    {
        $config = json_decode(file_get_contents($jsonConfigFilePath));
        return self::ParseObject($config);
    }

    public static function ParseJson(string $jsonConfig)
    {
        $obj = json_decode($jsonConfig);
        return self::ParseObject($obj);
    }

    // Setters

    /**
     * Establece el valor de env
     *
     * @param String $env
     *
     * @return self
     */
    public function setEnv(string $env): self
    {
        $this->env = $env;

        return $this;
    }

    /**
     * Establece el valor de certificateFormat
     *
     * @param String $certificateFormat
     *
     * @return self
     */
    public function setCertificateFormat(string $certificateFormat): self
    {
        $this->certificateFormat = self::normalizeCertificateFormat($certificateFormat);

        return $this;
    }

    /**
     * Establece el valor de certificateFilePath
     *
     * @param String $certificateFilePath
     *
     * @return self
     */
    public function setCertificateFilePath(string $certificateFilePath): self
    {
        $this->certificateFilePath = $certificateFilePath;

        return $this;
    }

    /**
     * Establece el valor de privateKeyFilePath
     *
     * @param String $privateKeyFilePath
     *
     * @return self
     */
    public function setPrivateKeyFilePath(string $privateKeyFilePath): self
    {
        $this->privateKeyFilePath = $privateKeyFilePath;

        return $this;
    }

    /**
     * Establece el valor de privateKeyPassphrase
     *
     * @param String $privateKeyPassphrase
     *
     * @return self
     */
    public function setPrivateKeyPassphrase(string $privateKeyPassphrase): self
    {
        $this->privateKeyPassphrase = $privateKeyPassphrase;

        return $this;
    }

    /**
     * Establece el valor de idCsc
     *
     * @param String $idCsc
     *
     * @return self
     */
    public function setIdCsc(string $idCsc): self
    {
        $this->idCsc = $idCsc;

        return $this;
    }

    /**
     * Establece el valor de csc
     *
     * @param String $csc
     *
     * @return self
     */
    public function setCsc(string $csc): self
    {
        $this->csc = $csc;

        return $this;
    }

    /**
     * Establece el valor de dIdFilePath
     *
     * @param String $dIdFilePath
     *
     * @return self
     */
    public function setDIdFilePath(string $dIdFilePath): self
    {
        $this->dIdFilePath = $dIdFilePath;

        return $this;
    }

    /**
     * Habilita o deshabilita la caché en disco de los WSDL del SIFEN.
     * Recomendado en producción para evitar bloqueos por saturación del WS.
     *
     * @param bool $wsdlCacheEnabled
     *
     * @return self
     */
    public function setWsdlCacheEnabled(bool $wsdlCacheEnabled): self
    {
        $this->wsdlCacheEnabled = $wsdlCacheEnabled;

        return $this;
    }

    /**
     * Establece el tiempo máximo, en segundos, para establecer la conexión con el SIFEN (connection_timeout de
     * SoapClient). Null deja el valor por defecto de PHP. Se aplica en el siguiente Sifen::Init(). Nuevo en 0.2.1.
     *
     * @param int|null $soapConnectionTimeout
     *
     * @return self
     */
    public function setSoapConnectionTimeout(?int $soapConnectionTimeout): self
    {
        $this->soapConnectionTimeout = $soapConnectionTimeout;

        return $this;
    }

    /**
     * Establece el tiempo máximo, en segundos, para recibir la respuesta del SIFEN una vez conectado (tiempo de
     * lectura). Null deja el valor por defecto de PHP (default_socket_timeout). Se aplica en cada llamada SOAP a partir
     * del siguiente Sifen::Init(). Nuevo en 0.3.1 (Fase D, D-B5).
     *
     * @param int|null $soapReadTimeout
     *
     * @return self
     */
    public function setSoapReadTimeout(?int $soapReadTimeout): self
    {
        $this->soapReadTimeout = $soapReadTimeout;

        return $this;
    }

    /**
     * Establece la cabecera User-Agent de las solicitudes SOAP. Null deja la de PHP. Se aplica en el siguiente
     * Sifen::Init(). Nuevo en 0.2.1.
     *
     * @param String|null $soapUserAgent
     *
     * @return self
     */
    public function setSoapUserAgent(?string $soapUserAgent): self
    {
        $this->soapUserAgent = $soapUserAgent;

        return $this;
    }

    /**
     * Guarda (true, por defecto) o no (false) la última solicitud y respuesta SOAP para Sifen::GetLastRequest() y
     * GetLastResponse(). Se aplica en el siguiente Sifen::Init(). Nuevo en 0.3.0.
     *
     * @param bool $soapTrace
     *
     * @return self
     */
    public function setSoapTrace(bool $soapTrace): self
    {
        $this->soapTrace = $soapTrace;

        return $this;
    }

    /**
     * Activa (true) la validación contra los XSD de producción antes de enviar: EnviarDE(), EnviarLoteDE() y
     * RegistrarEvento() lanzan DocumentoInvalidoException, con el ResultadoValidacion adjunto, en vez de tocar la red.
     * Por defecto false (opt-in). Se aplica en el siguiente Sifen::Init(). Nuevo en 0.3.0.
     *
     * @param bool $validarXsdAntesDeEnviar
     *
     * @return self
     */
    public function setValidarXsdAntesDeEnviar(bool $validarXsdAntesDeEnviar): self
    {
        $this->validarXsdAntesDeEnviar = $validarXsdAntesDeEnviar;

        return $this;
    }

    /**
     * Activa (true) las reglas de eventos verificables sin red antes de enviar: RegistrarEvento() y sus atajos validan
     * el sobre con Sifen::ValidarEvento() antes de firmarlo y lanzan DocumentoInvalidoException, con el
     * ResultadoValidacion adjunto, si hay errores (las advertencias y las reglas no verificables no frenan el envío).
     * Por defecto false (opt-in). Se aplica en el siguiente Sifen::Init(). Nuevo en 0.3.2.
     *
     * @param bool $validarEventosAntesDeEnviar
     *
     * @return self
     */
    public function setValidarEventosAntesDeEnviar(bool $validarEventosAntesDeEnviar): self
    {
        $this->validarEventosAntesDeEnviar = $validarEventosAntesDeEnviar;

        return $this;
    }

    /**
     * Oculta los secretos en var_dump() y print_r(): la passphrase de la clave y el CSC se muestran como
     * '[redactado]' (PK-39, Fase C, C12). Las propiedades y los getters conservan los valores reales. Nuevo en 0.3.0.
     *
     * @return array<string, mixed>
     */
    /**
     * Indica si $csc sigue siendo el CSC del ambiente de pruebas (el valor de fábrica). Sifen::Init() se niega a
     * arrancar en producción con él (decisión Q-C6 de la Fase C). Nuevo en 0.3.0.
     */
    public function usaCscDePrueba(): bool
    {
        return $this->csc === self::CSC_DE_PRUEBA;
    }

    public function __debugInfo(): array
    {
        $vars = get_object_vars($this);
        foreach (['privateKeyPassphrase', 'csc'] as $secreto) {
            if (array_key_exists($secreto, $vars)) {
                $vars[$secreto] = '[redactado]';
            }
        }
        return $vars;
    }

    ///////////////////////////////////////////////////////////////////////
    // Getters
    ///////////////////////////////////////////////////////////////////////

    /**
     * Devuelve el valor de IdCDC
     *
     * @return String
     */
    public function getIdCsc(): string
    {
        return $this->idCsc;
    }

    /**
     * Devuelve el valor de env (entorno)
     *
     * @return String
     */
    public function getEnv(): string
    {
        return $this->env;
    }

    /**
     * Devuelve el valor del CSC (clave secreta de comunicación)
     *
     * @return String
     */
    public function getCsc(): string
    {
        return $this->csc;
    }


}
