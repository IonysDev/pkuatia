# 📄 PKuatia

[![CI](https://github.com/ionysdev/pkuatia/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/ionysdev/pkuatia/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)
[![PHP Version](https://img.shields.io/badge/PHP-%3E%3D8.1-blue.svg)](https://www.php.net/)

**PKuatia** es una biblioteca PHP para interactuar con el **Sistema Integrado de Facturación Electrónica Nacional (SIFEN)** de Paraguay, implementando la especificación técnica del sistema **EKuatia**.

Esta biblioteca permite generar, firmar, enviar y consultar Documentos Tributarios Electrónicos (DTE) según el Manual Técnico Versión 150 del SIFEN.

## 📋 Tabla de contenidos

- [Características](#-características)
- [Instalación](#-instalación)
- [Configuración](#-configuración)
- [Primer documento: factura al contado](#-primer-documento-factura-al-contado)
- [Otros tipos de documento](#-otros-tipos-de-documento)
- [Eventos](#-eventos)
- [Lote](#-lote)
- [Consultas](#-consultas)
- [Validar, verificar y leer errores](#-validar-verificar-y-leer-errores)
- [Línea de comandos](#-línea-de-comandos)
- [Para agentes de IA](#-para-agentes-de-ia)
- [Producción](#-producción)
- [Pruebas](#-pruebas)
- [Tipos de documentos soportados](#-tipos-de-documentos-soportados)
- [Estructura del proyecto](#-estructura-del-proyecto)
- [Contribución](#-contribución)
- [Licencia](#-licencia)
- [Autores](#-autores)
- [Enlaces útiles](#-enlaces-útiles)

## ✨ Características

- 🔐 **Firma digital de documentos** usando certificados PEM, P12 o PFX
- 📤 **Envío de documentos electrónicos** individuales o en lotes (hasta 50 documentos)
- 🔍 **Consultas al SIFEN**:
  - Consulta de RUC (Registro Único del Contribuyente)
  - Consulta de documentos electrónicos por CDC
  - Consulta de lotes de documentos
- 🎫 **Gestión de eventos**:
  - Cancelación de documentos electrónicos
  - Inutilización de números de documentos
  - Actualización de los datos del transporte de una Nota de Remisión
  - Nominación de facturas emitidas como innominadas
  - Eventos del receptor: conformidad, disconformidad, desconocimiento y notificación de recepción
- ✅ **Validación sin red** antes de enviar: reglas del Manual Técnico para documentos y eventos, XSD de producción del
  SIFEN y verificación de firmas
- 📚 **Catálogos del SIFEN** dentro de la librería: cada código de respuesta con su regla, el campo del MT y el método de
  PKuatia que lo carga
- 💻 **Herramienta de línea de comandos** `pkuatia`, con salida JSON para scripts y agentes de IA
- 🧾 **Recetas ejecutables** por caso de uso, de donde salen los ejemplos de este README
- 📱 **Generación automática de códigos QR** para validación de documentos
- 🏗️ **Arquitectura orientada a objetos** con clases tipadas
- 🔄 **Soporte para ambientes** de desarrollo y producción
- 📊 **Mapeos de datos** predefinidos (países, departamentos, monedas, unidades de medida)

### API principal

| Área | Métodos principales |
|------|---------------------|
| Consultas | `ConsultarRUC`, `ConsultarDE`, `ConsultaLote`, `EsperarResultadoLote`, `ConsultarArchivoRUC` |
| Emisión | `FirmarDE`, `EnviarDE`, `EnviarLoteDE` |
| Eventos emisor | `CancelarDE`, `InutilizarNumeros`, `ActualizarDatosTransporte` (NR) |
| Eventos (varios por sobre) | `RegistrarEvento` (hasta 15 eventos firmados por transmisión) |
| Eventos receptor | `ConformarDE`, `DisconformarDE`, `DesconocerDE`, `NotificarRecepcionDE`, `NominarFE` |
| Builders | `Factura`, `NotaDeCredito`, `NotaDeDebito`, `NotaDeRemision`, `Autofactura` |
| Diagnóstico | `GetLastRequest`, `GetLastResponse` (el XML de la última solicitud y de la última respuesta) |
| Validación sin red | `validarReglas` (builders) y `ValidadorDE::validar`, `ValidarEvento`, `ValidarXSD`, `ValidarEventoXSD`, `VerificarFirma` |
| Lectura de respuestas | `esAprobado`, `getCodigo`, `getMensaje`, `getMotivos`, `getInfoValidacion`; `CatalogoValidaciones::describir` |
| Catálogos | `CatalogoValidaciones` (códigos y reglas), `CatalogoCampos` (campos del MT, clases y setters) |
| Línea de comandos | `vendor/bin/pkuatia` (`validar`, `verificar-firma`, `inspeccionar`, `campo`, `codigo`): ver [Línea de comandos](#-línea-de-comandos) |
| Ciclo de vida | `Init`, `Shutdown` |

## 🚀 Instalación

### Requisitos

- PHP >= 8.1
- Extensiones PHP: `soap`, `dom`, `openssl`, `zip`, `bcmath`
- Composer
- Certificado digital emitido por algún ente prestador de servicios de confianza habilitado por el Ministerio de
  Industria y Comercio del Paraguay, con su clave privada. La biblioteca firma localmente: el certificado y la clave
  tienen que estar disponibles en el servidor.
- Credenciales de acceso al SIFEN (ID CSC y CSC)

### Con Composer

```bash
composer require ionysdev/pkuatia
```

Para actualizar, con `-W`, que también actualiza las dependencias de la librería. Va en mayúscula: `-w` no toca las
que tu proyecto pide en su propio `composer.json`. Si alguna queda más vieja de lo que exige la versión nueva, Composer
deja PKuatia donde estaba, sin dar un error:

```bash
composer update ionysdev/pkuatia -W
```

### Desde el repositorio

```bash
git clone https://github.com/ionysdev/pkuatia.git
cd pkuatia
composer install
```

### Dependencias

- **robrichards/xmlseclibs** (^4.0.2 || ^5.0.3): para la firma digital XML. Composer elige la versión según tu PHP:
  ver [xmlseclibs según la versión de PHP](#xmlseclibs-según-la-versión-de-php)
- **phpseclib/phpseclib** (^3.0.60): la criptografía que usa xmlseclibs; el mínimo deja afuera las versiones
  alcanzadas por los avisos de seguridad del 21/12/2026
- **krowinski/bcmath-extended** (^7.0): para operaciones matemáticas de precisión extendida

#### xmlseclibs según la versión de PHP

| PHP | xmlseclibs | Qué hacer |
|---|---|---|
| 8.3.13 o posterior | 5.0.3 | Nada |
| 8.1 y 8.2 | 4.0.2 | Ignorar el aviso `PKSA-8t27-w1tz-x58n` para poder instalar |
| 8.3.0 a 8.3.12 | 5.0.3, que no puede firmar | Actualizar PHP; si no se puede, fijar la 4.0.2 e ignorar el aviso |

El 26/12/2026 se publicó el aviso de seguridad `PKSA-8t27-w1tz-x58n` (severidad alta) para xmlseclibs 4.0.0 a 5.0.2: un
XML con una clave RSA desmesurada en la firma (en `RSAKeyValue` o en el certificado) consume la CPU mientras se
verifica. La 5.0.3 lo corrige, pero pide PHP 8.3, y la 4.x no tiene arreglo. En PKuatia alcanza solo a la verificación
de firmas de XML recibidos de terceros (`Sifen::VerificarFirma()` y `pkuatia verificar-firma`): para firmar, la
librería usa tu propia clave. Si verificás XML que no generaste vos, hacelo con PHP 8.3.13 o posterior.

Composer 2.9 o posterior no instala la 4.0.2 mientras el aviso esté activo, y un `composer update` que la incluya falla.
En PHP 8.1 y 8.2 hay que ignorarlo en el `composer.json` de tu proyecto. Con Composer 2.9, el mismo contenido va en
`config.audit.ignore`:

```json
{
    "config": {
        "policy": {
            "advisories": {
                "ignore-id": {
                    "PKSA-8t27-w1tz-x58n": "xmlseclibs 5.0.3, que lo corrige, pide PHP 8.3"
                }
            }
        }
    }
}
```

PHP 8.3.0 a 8.3.12 tienen un error en `DOMElement->getAttributeNames()` (GH-16149, corregido en PHP 8.3.13), que
xmlseclibs 5 usa al firmar y al verificar: el proceso termina con un *segmentation fault*, sin mensaje. PKuatia lo
detecta antes: la firma lanza `FirmaException` y `Sifen::VerificarFirma()` devuelve un resultado no válido que lo
explica. La solución es actualizar PHP. Si no se puede, ignorá el aviso como en PHP 8.1 y fijá la 4.0.2:

```bash
composer require robrichards/xmlseclibs:4.0.2
```

## 🔧 Configuración

Antes de utilizar la biblioteca, es necesario configurar los parámetros de conexión y autenticación:

```php
use IonysDev\Pkuatia\Core\Config;
use IonysDev\Pkuatia\Sifen;

$config = new Config();

// Ambiente (dev o prod)
$config->env = Config::ENV_DEV; // o Config::ENV_PROD para producción

// Formato del certificado (pem, p12 o pfx)
$config->certificateFormat = "pem"; // o "p12" / "pfx"
$config->privateKeyPassphrase = "tu_contraseña";

// PEM en un solo archivo (certificado + clave privada):
$config->privateKeyFilePath = "/ruta/a/tu/certificado.pem";

// PEM en dos archivos separados:
// $config->certificateFilePath = "/ruta/a/tu/certificado.crt";
// $config->privateKeyFilePath = "/ruta/a/tu/clave_privada.key";

// P12/PFX (certificado y clave en un solo archivo):
// $config->certificateFormat = "pfx";
// $config->privateKeyFilePath = "/ruta/a/tu/certificado.pfx";

// Credenciales del SIFEN
$config->idCsc = "0001"; // ID CSC proporcionado por el SIFEN
$config->csc = "ABCD0000000000000000000000000000"; // CSC de 32 caracteres (este es el de pruebas: en producción Init() exige el real)

// Ruta para almacenar el archivo de control del dId (opcional)
$config->dIdFilePath = "PKuatiaDId.dat.json";

// Opcionales
// $config->wsdlCacheEnabled = true;        // caché del WSDL en disco: recomendada (ver Producción)
// $config->validarXsdAntesDeEnviar = true; // EnviarDE, EnviarLoteDE y RegistrarEvento validan contra el XSD antes de tocar la red (0.3.0)
// $config->validarEventosAntesDeEnviar = true; // RegistrarEvento y sus atajos aplican las reglas de eventos sin red antes de firmar (0.3.2)
// $config->soapTrace = false;              // no guardar la última solicitud/respuesta (GetLastRequest/GetLastResponse devuelven null)
// $config->soapConnectionTimeout = 10;     // segundos para establecer la conexión (0.2.1)
// $config->soapReadTimeout = 60;           // segundos para recibir la respuesta una vez conectado (0.3.1)

// Inicializar Sifen
Sifen::Init($config);

// Al terminar (opcional): borra los temporales del PKCS#12, descarta el cliente SOAP y olvida la clave privada
Sifen::Shutdown();
```

- **Ambiente de pruebas:** usá `Config::ENV_DEV` para desarrollo y pruebas. Los documentos generados en este ambiente
  llevan el texto "DE generado en ambiente de prueba - sin valor comercial ni fiscal" como nombre del emisor: la
  biblioteca lo ajusta sola.
- **Credenciales del SIFEN:** el ID CSC y el CSC los entrega la DNIT durante el proceso de habilitación. El CSC de
  fábrica (`ABCD0000…`) es el del ambiente de pruebas.

### Configuración desde un archivo JSON

También podés cargar la configuración desde un archivo JSON:

```php
use IonysDev\Pkuatia\Core\Config;
use IonysDev\Pkuatia\Sifen;

$config = Config::ParseJsonFile("config.json");
Sifen::Init($config);
```

Ejemplo de `config.json`:

```json
{
    "env": "dev",
    "certificateFormat": "pem",
    "privateKeyFilePath": "/ruta/a/certificado.pem",
    "privateKeyPassphrase": "contraseña",
    "idCsc": "0001",
    "csc": "ABCD0000000000000000000000000000",
    "dIdFilePath": "PKuatiaDId.dat.json",
    "wsdlCacheEnabled": true,
    "soapTrace": true,
    "soapConnectionTimeout": 10,
    "soapReadTimeout": 60,
    "validarXsdAntesDeEnviar": false,
    "validarEventosAntesDeEnviar": false
}
```

## 🧾 Primer documento: factura al contado

El flujo de cualquier documento es el mismo: armarlo con su builder, agregar los ítems, calcular los totales,
convertirlo a `RDE`, firmarlo con `FirmarDE()` y enviarlo con `EnviarDE()`. Este ejemplo es una factura electrónica al
contado, con un ítem gravado al 10 %, a otro contribuyente (B2B), con `Sifen::Init()` ya hecho (ver
[Configuración](#-configuración)).

Los ejemplos usan **datos ficticios** (emisor con RUC `80000000-5`, receptor `80012345-0`, timbrado `12345678`):
reemplazalos por tu timbrado habilitado, tu certificado y tu CSC antes de enviar al SIFEN.

<!-- receta: docs/recetas/01-fe-contado.php -->
```php
use IonysDev\Pkuatia\Core\Constants\CamCondOpe;
use IonysDev\Pkuatia\Core\Constants\CamFEIndPres;
use IonysDev\Pkuatia\Core\Constants\CamIVAAfecIVA;
use IonysDev\Pkuatia\Core\Constants\CamIVATasaIVA;
use IonysDev\Pkuatia\Core\Constants\EmisRecTipCont;
use IonysDev\Pkuatia\Core\Constants\OpeComTipTrans;
use IonysDev\Pkuatia\Core\Constants\PaConEIniTiPago;
use IonysDev\Pkuatia\Core\Constants\RecTiOpe;
use IonysDev\Pkuatia\Core\DocumentosElectronicos\Factura;
use IonysDev\Pkuatia\Sifen;

$ahora = new \DateTime('now', new \DateTimeZone('America/Asuncion'));

$factura = new Factura(CamCondOpe::Contado);
$factura->setTimbrado(numTimb: 12345678, fechaInicio: new \DateTime('2024-01-01'), numEst: 1, numExp: 1, numDoc: 1);
$factura->setFechaEmision($ahora);
$factura->setEmisor(
    rucEmisor: '80000000',
    dv: 5,
    tipoContribuyente: EmisRecTipCont::PersonaJuridica,
    tipoRegimen: null,
    nombreEmisor: 'Empresa Emisora de Ejemplo SA',
    nombreFantasia: null,
    callePrincipal: 'Av. Principal',
    casaNro: '100',
    calleSecundaria: null,
    complementoDir: null,
    codDep: 1,
    codDistrito: null,
    codCiud: 1,
    telefono: '021000000',
    email: 'emisor@example.com',
    nombreSucursal: null
);
$factura->addEmisorActividadEconomica(47190, 'Comercio al por menor');
$factura->setReceptor(
    nombre: 'Cliente Receptor SA',
    esContribuyente: true,
    tipoOperacion: RecTiOpe::B2B,
    codPais: 'PRY',
    tipoContribuyente: EmisRecTipCont::PersonaJuridica,
    ruc: '80012345',
    dv: 0,
    tipoIdentificacion: null,
    nroIdentificacion: null,
    nombreFantasia: null,
    callePrincipal: null,
    numeroCasa: null,
    codigoDepartamento: null,
    codigoDistrito: null,
    codigoCiudad: null,
    telefono: null,
    celular: null,
    email: null,
    codigoDeCliente: null
);
$factura->setTipoDeTransaccion(OpeComTipTrans::VentaMercaderia);
$factura->setIndicadorPresencia(CamFEIndPres::Presencial);
$factura->addItem(
    codigo: 'PROD001',
    descripcion: 'Producto de ejemplo',
    codUnidadMedida: 77, // UNI
    cantidad: '1',
    precisionMoneda: 0,
    precioUnit: '100000',
    totalBruto: null,
    afectIVA: CamIVAAfecIVA::Gravado,
    proporcionGravadaIVA: '100',
    tasaDeIVA: CamIVATasaIVA::IVA10
);
$factura->calcTotSub(0); // totales (gTotSub): la precisión de la moneda, 0 para PYG
$factura->addPago(PaConEIniTiPago::Efectivo, '100000', 'PYG');

$xmlFirmado = Sifen::FirmarDE($factura->facturaToRDE(), $ahora);
$respuesta = Sifen::EnviarDE($xmlFirmado);

// Guardá el CDC ($respuesta->getCdc()) y el protocolo ($respuesta->getProtocolo()) junto con el XML firmado.
echo $respuesta->getCodigo() . ' ' . $respuesta->getEstado()?->value . "\n";
```

- `setTimbrado()`, `setEmisor()` y `setReceptor()` cargan los datos generales; los argumentos con nombre evitan
  confundir el orden. Los montos van como texto con punto decimal (`'100000'`): se calculan con BCMath.
- `addItem()` se repite por ítem. `codUnidadMedida: 77` es la unidad (UNI) y `precisionMoneda`, los decimales de la
  moneda (0 para guaraníes).
- `calcTotSub()` calcula los totales (`gTotSub`) y va después del último `addItem()`. Sin él, `facturaToRDE()` lanza
  `CampoInvalidoException` con el campo del MT (F001) y el remedio.
- `FirmarDE()` recibe la fecha de firma: la hora de Asunción (ver [Zona horaria y fecha de
  firma](#zona-horaria-y-fecha-de-firma)).
- `EnviarDE()` devuelve la respuesta del SIFEN ya interpretada: `getCodigo()` (`0260`, aprobado; la familia 026x es la
  de aprobación), `getEstado()`, `esAprobado()`, `getCdc()`, `getProtocolo()` y, si el SIFEN lo rechaza,
  `getMotivos()` (ver [Leer una respuesta](#leer-una-respuesta)). Los rechazos no son excepciones.

Receta completa, que corre sin red: [docs/recetas/01-fe-contado.php](docs/recetas/01-fe-contado.php). Todas las
recetas, con lo que imprime cada una: [docs/recetas/README.md](docs/recetas/README.md).

## 📑 Otros tipos de documento

Cada ejemplo muestra solo lo que cambia respecto de la [factura al contado](#-primer-documento-factura-al-contado):
`// …` reemplaza lo que queda igual (el timbrado, la fecha de emisión, el emisor y, según el caso, el receptor y los
ítems) y `$ahora` es la fecha de emisión, como allí. Debajo de cada uno está la receta completa, que corre sin red.

### Factura a crédito en cuotas

`CamCondOpe::Credito` y `setOperacionCreditoEnCuotas()`: las cuotas suman el total de la operación y, sin entrega
inicial, no hace falta `addPago()`. El receptor de este ejemplo es un consumidor final sin RUC (B2C), identificado con
su cédula.

<!-- receta: docs/recetas/02-fe-credito-cuotas.php -->
```php
use IonysDev\Pkuatia\Core\Constants\CamCondOpe;
use IonysDev\Pkuatia\Core\Constants\RecTiOpe;
use IonysDev\Pkuatia\Core\Constants\TipIDRec;
use IonysDev\Pkuatia\Core\DocumentosElectronicos\Factura;
use IonysDev\Pkuatia\Sifen;

// …
$factura = new Factura(CamCondOpe::Credito);
// …
$factura->setReceptor(
    nombre: 'Juan Perez',
    esContribuyente: false,
    tipoOperacion: RecTiOpe::B2C,
    codPais: 'PRY',
    tipoContribuyente: null,
    ruc: null,
    dv: null,
    tipoIdentificacion: TipIDRec::CedulaParaguaya,
    nroIdentificacion: '1234567',
    nombreFantasia: null,
    callePrincipal: null,
    numeroCasa: null,
    codigoDepartamento: null,
    codigoDistrito: null,
    codigoCiudad: null,
    telefono: null,
    celular: null,
    email: null,
    codigoDeCliente: null
);
// …
$factura->calcTotSub(0);

// Las cuotas suman el total de la operación (150 000); sin entrega inicial no hace falta informar un pago (E605a).
$factura->setOperacionCreditoEnCuotas(
    montoCuotas: ['75000', '75000'],
    vencimientos: [(clone $ahora)->modify('+30 days'), (clone $ahora)->modify('+60 days')]
);

$respuesta = Sifen::EnviarDE(Sifen::FirmarDE($factura->facturaToRDE(), $ahora));
// …
```

Receta completa: [docs/recetas/02-fe-credito-cuotas.php](docs/recetas/02-fe-credito-cuotas.php).

### Factura en moneda extranjera

La moneda y el tipo de cambio van en el documento (`setMoneda()`, `setCondicionTipoDeCambio()`, `setTipoDeCambio()`);
los ítems y los totales, con los decimales de la moneda (2 para el dólar), y el pago, en la misma moneda y con el mismo
tipo de cambio. Hay 15 monedas que el SIFEN no acepta (ver [Lo que el SIFEN rechaza aunque el XSD lo
admita](#lo-que-el-sifen-rechaza-aunque-el-xsd-lo-admita)).

<!-- receta: docs/recetas/03-fe-moneda-extranjera.php -->
```php
use IonysDev\Pkuatia\Core\Constants\CamIVAAfecIVA;
use IonysDev\Pkuatia\Core\Constants\CamIVATasaIVA;
use IonysDev\Pkuatia\Core\Constants\OpeComCondTipCam;
use IonysDev\Pkuatia\Core\Constants\PaConEIniTiPago;
use IonysDev\Pkuatia\Sifen;

// …
// Moneda de la operación y tipo de cambio global (un solo tipo de cambio para todo el documento).
$factura->setMoneda('USD');
$factura->setCondicionTipoDeCambio(OpeComCondTipCam::Global);
$factura->setTipoDeCambio('7300');

$factura->addItem(
    codigo: 'EXP001',
    descripcion: 'Producto en moneda extranjera',
    codUnidadMedida: 77, // UNI
    cantidad: '2',
    precisionMoneda: 2, // el USD se informa con dos decimales
    precioUnit: '165.55',
    totalBruto: null,
    afectIVA: CamIVAAfecIVA::Gravado,
    proporcionGravadaIVA: '100',
    tasaDeIVA: CamIVATasaIVA::IVA10
);
$factura->calcTotSub(2);

// El pago va en la moneda de la operación, con el mismo tipo de cambio; el total sale de los totales calculados.
$total = $factura->gTotSub->getDTotGralOpe();
$factura->addPago(PaConEIniTiPago::Efectivo, $total, 'USD', '7300');

$respuesta = Sifen::EnviarDE(Sifen::FirmarDE($factura->facturaToRDE(), $ahora));
// …
```

Receta completa: [docs/recetas/03-fe-moneda-extranjera.php](docs/recetas/03-fe-moneda-extranjera.php).

### Factura con ítems exentos, al 5 % y al 10 %, y descuento

Cada ítem lleva su afectación, la proporción gravada y la tasa; el descuento por unidad va en
`descuentoUnitarioParticular` y el IVA se calcula sobre el precio con descuento. `calcTotSub()` arma los subtotales por
tasa con el redondeo del SIFEN, y los totales se leen de `$factura->gTotSub`. `getDTotIVA()` devuelve el IVA con 8
decimales (`11090.90909091` en este ejemplo): si lo mostrás, redondealo.

<!-- receta: docs/recetas/04-fe-iva-mixto-descuento.php -->
```php
use IonysDev\Pkuatia\Core\Constants\CamFEIndPres;
use IonysDev\Pkuatia\Core\Constants\CamIVAAfecIVA;
use IonysDev\Pkuatia\Core\Constants\CamIVATasaIVA;
use IonysDev\Pkuatia\Core\Constants\OpeComTipTrans;
use IonysDev\Pkuatia\Core\Constants\PaConEIniTiPago;

// …
$factura->setTipoDeTransaccion(OpeComTipTrans::MixtoMercaderiaServicios);
$factura->setIndicadorPresencia(CamFEIndPres::Presencial);

// Exento: afectación Exento, proporción gravada 0 y tasa 0.
$factura->addItem(
    codigo: 'SRV001',
    descripcion: 'Servicio exento',
    codUnidadMedida: 77, // UNI
    cantidad: '1',
    precisionMoneda: 0,
    precioUnit: '50000',
    totalBruto: null,
    afectIVA: CamIVAAfecIVA::Exento,
    proporcionGravadaIVA: '0',
    tasaDeIVA: CamIVATasaIVA::ExentoExonerado
);
// Gravado al 5 %.
$factura->addItem(
    codigo: 'PROD005',
    descripcion: 'Producto gravado 5%',
    codUnidadMedida: 77,
    cantidad: '2',
    precisionMoneda: 0,
    precioUnit: '21000',
    totalBruto: null,
    afectIVA: CamIVAAfecIVA::Gravado,
    proporcionGravadaIVA: '100',
    tasaDeIVA: CamIVATasaIVA::IVA5
);
// Gravado al 10 % con un descuento particular de 10 000 por unidad: el IVA se calcula sobre el precio con descuento.
$factura->addItem(
    codigo: 'PROD010',
    descripcion: 'Producto gravado 10% con descuento',
    codUnidadMedida: 77,
    cantidad: '1',
    precisionMoneda: 0,
    precioUnit: '110000',
    totalBruto: null,
    afectIVA: CamIVAAfecIVA::Gravado,
    proporcionGravadaIVA: '100',
    tasaDeIVA: CamIVATasaIVA::IVA10,
    descuentoUnitarioParticular: '10000'
);
$factura->calcTotSub(0); // calcula subtotales por tasa, descuentos e IVA con el redondeo del SIFEN

$total = $factura->gTotSub->getDTotGralOpe(); // 50 000 + 42 000 + 100 000
$factura->addPago(PaConEIniTiPago::Efectivo, $total, 'PYG');
// …
```

Receta completa: [docs/recetas/04-fe-iva-mixto-descuento.php](docs/recetas/04-fe-iva-mixto-descuento.php).

### Nota de crédito

`NotaDeCredito` recibe el motivo de emisión (`MotEmi`) y lleva al menos un documento asociado: el CDC del documento que
corrige, con `addDocumentoElectronicoAsociado()` (para un documento impreso, `addDocumentoImpresoAsociado()`). No lleva
condición de la operación, tipo de transacción ni pagos, y se convierte con `notaDeCreditoToRDE()`.

<!-- receta: docs/recetas/05-nota-de-credito.php -->
```php
use IonysDev\Pkuatia\Core\Constants\MotEmi;
use IonysDev\Pkuatia\Core\DocumentosElectronicos\NotaDeCredito;
use IonysDev\Pkuatia\Sifen;

// …
$cdcFactura = '01800000005001001000000122026011517391544290'; // CDC de la factura aprobada que se corrige

$nota = new NotaDeCredito(MotEmi::Devolucion);
// …
$nota->calcTotSub(0);
$nota->addDocumentoElectronicoAsociado($cdcFactura); // la NC y la ND llevan al menos un documento asociado

$respuesta = Sifen::EnviarDE(Sifen::FirmarDE($nota->notaDeCreditoToRDE(), $ahora));
// …
```

Receta completa: [docs/recetas/05-nota-de-credito.php](docs/recetas/05-nota-de-credito.php).

### Nota de débito

Igual que la nota de crédito, con `NotaDeDebito` y `notaDeDebitoToRDE()`.

<!-- receta: docs/recetas/06-nota-de-debito.php -->
```php
use IonysDev\Pkuatia\Core\Constants\MotEmi;
use IonysDev\Pkuatia\Core\DocumentosElectronicos\NotaDeDebito;
use IonysDev\Pkuatia\Sifen;

// …
$cdcFactura = '01800000005001001000000122026011517391544290'; // CDC de la factura aprobada que se ajusta

$nota = new NotaDeDebito(MotEmi::AjusteDePrecio);
// …
$nota->calcTotSub(0);
$nota->addDocumentoElectronicoAsociado($cdcFactura);

$respuesta = Sifen::EnviarDE(Sifen::FirmarDE($nota->notaDeDebitoToRDE(), $ahora));
// …
```

Receta completa: [docs/recetas/06-nota-de-debito.php](docs/recetas/06-nota-de-debito.php).

### Nota de remisión

`NotaDeRemision` recibe en el constructor el motivo y el responsable de la emisión y los datos del transporte (tipo,
modalidad, responsable del flete y fecha de inicio del traslado). La dirección del receptor es obligatoria (D213). Los
ítems no llevan precio ni IVA, y no hay totales ni pagos: no se llama a `calcTotSub()`.

<!-- receta: docs/recetas/07-nota-de-remision.php -->
```php
use IonysDev\Pkuatia\Core\Constants\GTranspModTrans;
use IonysDev\Pkuatia\Core\Constants\GTranspRespFlete;
use IonysDev\Pkuatia\Core\Constants\GTranspTipTrans;
use IonysDev\Pkuatia\Core\Constants\MotEmiNR;
use IonysDev\Pkuatia\Core\Constants\RespEmiNR;
use IonysDev\Pkuatia\Core\DocumentosElectronicos\NotaDeRemision;
use IonysDev\Pkuatia\Sifen;

// …
$inicioTraslado = (clone $ahora)->modify('+1 day');
$finTraslado = (clone $ahora)->modify('+2 days');
$cdcFactura = '01800000005001001000000122026011517391544290'; // factura de la venta que origina el traslado

$remision = new NotaDeRemision(
    motivoEmision: MotEmiNR::TrasladoPorVentas,
    responsableEmision: RespEmiNR::EmisorFactura,
    tipoTransporte: GTranspTipTrans::Propio,
    modalidadTransporte: GTranspModTrans::Terrestre,
    responsableFlete: GTranspRespFlete::EmisorFactura,
    fechaInicioTraslado: $inicioTraslado
);
// …
$remision->setInfoDeInteresFiscal('Mercaderias sin cadena de frio ni carga peligrosa');
$remision->setKilometrosRecorrido(25);
$remision->setTransporteFechasTraslado($inicioTraslado, $finTraslado);
$remision->setTransporteLocalSalida(
    direccion: 'Av. Principal',
    numeroCasa: 100,
    codigoDepartamento: 1,
    codigoCiudad: 1,
    codigoDistrito: 1
);
$remision->addTransporteLocalEntrega(
    direccion: 'Calle Entrega',
    numeroCasa: 123,
    codigoDepartamento: 1,
    codigoCiudad: 1,
    codigoDistrito: 1
);
$remision->addTransporteVehiculo(
    tipoVehiculo: 'Camion',
    marca: 'Mercedes',
    tipoIdentificacion: 1, // 1: número de identificación del vehículo (chasis); 2: matrícula
    numeroIdentificacion: 'CHASIS00012345',
    numeroMatricula: null
);
$remision->setTransporteTransportista(
    esContribuyente: false,
    nombre: 'Transportista Juan',
    numeroDocumentoChofer: '4123456',
    nombreChofer: 'Chofer Pedro Gomez',
    tipoDocumentoIdentidad: 1, // cédula paraguaya
    numeroDocumentoIdentidad: '4123456',
    nacionalidad: 'PRY',
    domicilioFiscal: 'Domicilio fiscal del transportista 123',
    direccionChofer: 'Direccion del chofer 456'
);
$remision->addItem(codigo: 'PROD001', descripcion: 'Producto a trasladar', codUnidadMedida: 77, cantidad: '10');
$remision->addDocumentoElectronicoAsociado($cdcFactura);

$respuesta = Sifen::EnviarDE(Sifen::FirmarDE($remision->notaDeRemisionToRDE(), $ahora));
// …
```

Receta completa: [docs/recetas/07-nota-de-remision.php](docs/recetas/07-nota-de-remision.php).

### Autofactura

En la `Autofactura` el receptor es el propio emisor y la operación es B2C; se informan el vendedor, el lugar de la
transacción y, si el vendedor no es contribuyente, su constancia de no ser contribuyente. Los ítems no llevan IVA.

<!-- receta: docs/recetas/08-autofactura.php -->
```php
use IonysDev\Pkuatia\Core\Constants\CamAENatVen;
use IonysDev\Pkuatia\Core\Constants\CamAETipIDVen;
use IonysDev\Pkuatia\Core\Constants\CamCondOpe;
use IonysDev\Pkuatia\Core\Constants\EmisRecTipCont;
use IonysDev\Pkuatia\Core\Constants\OpeComTipTrans;
use IonysDev\Pkuatia\Core\Constants\PaConEIniTiPago;
use IonysDev\Pkuatia\Core\Constants\RecTiOpe;
use IonysDev\Pkuatia\Core\DocumentosElectronicos\Autofactura;
use IonysDev\Pkuatia\Sifen;

// …
$autofactura = new Autofactura(CamCondOpe::Contado);
// …
// En la autofactura el receptor es el propio emisor (D206e) y la operación es B2C (D202a).
$autofactura->setReceptor(
    nombre: 'Empresa Emisora de Ejemplo SA',
    esContribuyente: true,
    tipoOperacion: RecTiOpe::B2C,
    codPais: 'PRY',
    tipoContribuyente: EmisRecTipCont::PersonaJuridica,
    ruc: '80000000',
    dv: 5,
    tipoIdentificacion: null,
    nroIdentificacion: null,
    nombreFantasia: null,
    callePrincipal: null,
    numeroCasa: null,
    codigoDepartamento: null,
    codigoDistrito: null,
    codigoCiudad: null,
    telefono: null,
    celular: null,
    email: null,
    codigoDeCliente: null
);
$autofactura->setTipoDeTransaccion(OpeComTipTrans::CompraProductos);
$autofactura->setDatosVendedor(
    iNatVen: CamAENatVen::NoContribuyente,
    iTipIDVen: CamAETipIDVen::CedulaParaguaya,
    dNumIDVen: '1234567',
    dNomVen: 'Vendedor Prueba',
    dDirVen: 'Calle Vendedor',
    dNumCasVen: 100,
    cDepVen: 1,
    cDisVen: 1,
    cCiuVen: 1
);
$autofactura->setLugarTransaccion(dDirProv: 'Lugar de la transaccion', cDepProv: 1, cDisProv: 1, cCiuProv: 1);
// En la autofactura los ítems no llevan IVA: afectación, proporción y tasa van en null.
$autofactura->addItem(
    codigo: 'COMP001',
    descripcion: 'Compra a no contribuyente',
    codUnidadMedida: 77, // UNI
    cantidad: '5',
    precisionMoneda: 0,
    precioUnit: '20000',
    totalBruto: null,
    afectIVA: null,
    proporcionGravadaIVA: null,
    tasaDeIVA: null
);
$autofactura->calcTotSub(0);
$autofactura->addPago(PaConEIniTiPago::Efectivo, $autofactura->gTotSub->getDTotGralOpe(), 'PYG');
// Número (11 dígitos) y código de control (8 caracteres) de la constancia de no ser contribuyente del vendedor.
$autofactura->addConstanciaDeNoSerContribuyente(12345678901, 'A1B2C3D4');

$respuesta = Sifen::EnviarDE(Sifen::FirmarDE($autofactura->autofacturaToRDE(), $ahora));
// …
```

Receta completa: [docs/recetas/08-autofactura.php](docs/recetas/08-autofactura.php).

## 🎫 Eventos

Cada evento tiene su método en el facade, que arma el sobre, lo firma y lo envía. Todos devuelven un `RRetEnviEventoDe`
con un resultado por evento (`getResultados()`); `0600` es el evento registrado. Como en los documentos, los rechazos
llegan en la respuesta, no como excepciones.

- La fecha de firma es la hora actual de Asunción. Todos los métodos aceptan un último parámetro opcional
  `?DateTime $fechaFirma` para fijarla.
- Los eventos del receptor (notificación de recepción, conformidad, disconformidad y desconocimiento) se firman con el
  certificado del receptor: con el del emisor, el SIFEN responde 0143.
- Con `$config->validarEventosAntesDeEnviar = true;` se validan sin red antes de firmarlos (ver [Validar un
  evento](#validar-un-evento)).
- Todos son válidos contra el XSD de producción. En `sifen-test`, la cancelación está homologada (0600) y los eventos
  del receptor llegaron a procesarse, con el 0143 esperado al firmarlos con el certificado del emisor. La
  inutilización, la nominación y la actualización del transporte todavía no se probaron contra el SIFEN.

### Cancelación

Solo podés cancelar un CDC que el SIFEN haya **aprobado**. El motivo lleva entre 5 y 500 caracteres.

> En `sifen-test`, esperá **al menos 3 minutos** entre la aprobación del DE y la cancelación. El reloj del servicio de
> recepción del ambiente de pruebas va adelantado, y una cancelación inmediata se rechaza con 4009 ("plazo de solicitud
> de cancelación extemporáneo"). En producción no está verificado.

<!-- receta: docs/recetas/10-cancelacion.php -->
```php
use IonysDev\Pkuatia\Sifen;

$cdc = '01800000005001001000000122026011517391544290'; // CDC del documento aprobado (44 dígitos)

// El motivo lleva entre 5 y 500 caracteres; la fecha de firma es la hora actual de Asunción.
$respuesta = Sifen::CancelarDE($cdc, 'Anulación por error en los datos del comprobante');

$evento = $respuesta->getResultados()[0]; // un resultado por evento del sobre
echo $evento->getCodigo() . ' ' . $evento->getEstado()?->value . "\n";
```

Receta completa: [docs/recetas/10-cancelacion.php](docs/recetas/10-cancelacion.php).

### Inutilización de números

Para un rango de números de un tipo de documento que no se van a emitir.

<!-- receta: docs/recetas/11-inutilizacion.php -->
```php
use IonysDev\Pkuatia\Core\Constants\TimbTiDE;
use IonysDev\Pkuatia\Sifen;

// Facturas 0000050 a 0000060 del establecimiento 001, punto de expedición 001, timbrado 12345678.
$respuesta = Sifen::InutilizarNumeros(
    timbrado: 12345678,
    nroEstablecimiento: 1,
    nroPuntoEmision: 1,
    nroDocumentoInicial: 50,
    nroDocumentoFinal: 60,
    tipoDE: TimbTiDE::Factura,
    motivo: 'Numeración salteada por error del sistema de facturación'
);

$evento = $respuesta->getResultados()[0];
echo $evento->getCodigo() . ' ' . $evento->getEstado()?->value . "\n";
```

Receta completa: [docs/recetas/11-inutilizacion.php](docs/recetas/11-inutilizacion.php).

### Notificación de recepción

El receptor contribuyente se identifica con su RUC y su DV; uno no contribuyente, con el tipo y el número de su
documento.

<!-- receta: docs/recetas/12-notificacion-recepcion.php -->
```php
use IonysDev\Pkuatia\Sifen;
use IonysDev\Pkuatia\Utils\RucUtils;

$asuncion = new \DateTimeZone('America/Asuncion');
$cdc = '01800000005001001000000122026011517391544290'; // CDC del documento recibido

$respuesta = Sifen::NotificarRecepcionDE(
    cdc: $cdc,
    fechaEmision: new \DateTime('2026-01-15 10:00:00', $asuncion), // la del documento recibido
    fechaRecepcion: new \DateTime('2026-01-15 18:00:00', $asuncion),
    nombreReceptor: 'Empresa Receptora S.A.',
    totalGs: 150000, // total del documento en guaraníes
    rucReceptor: '80012345', // receptor contribuyente: RUC y DV; sin RUC, tipo y número de documento
    dvReceptor: RucUtils::CalcDV('80012345')
);

$evento = $respuesta->getResultados()[0];
echo $evento->getCodigo() . ' ' . $evento->getEstado()?->value . "\n";
```

Receta completa: [docs/recetas/12-notificacion-recepcion.php](docs/recetas/12-notificacion-recepcion.php).

### Conformidad

<!-- receta: docs/recetas/13-conformidad.php -->
```php
use IonysDev\Pkuatia\Sifen;

$cdc = '01800000005001001000000122026011517391544290'; // CDC del documento recibido

// 1: conformidad total; 2: parcial, que además exige la fecha estimada de recepción.
$respuesta = Sifen::ConformarDE($cdc, 1);

$evento = $respuesta->getResultados()[0];
echo $evento->getCodigo() . ' ' . $evento->getEstado()?->value . "\n";
```

Receta completa: [docs/recetas/13-conformidad.php](docs/recetas/13-conformidad.php).

### Disconformidad

<!-- receta: docs/recetas/14-disconformidad.php -->
```php
use IonysDev\Pkuatia\Sifen;

$cdc = '01800000005001001000000122026011517391544290'; // CDC del documento recibido

$respuesta = Sifen::DisconformarDE($cdc, 'Mercadería recibida con daños');

$evento = $respuesta->getResultados()[0];
echo $evento->getCodigo() . ' ' . $evento->getEstado()?->value . "\n";
```

Receta completa: [docs/recetas/14-disconformidad.php](docs/recetas/14-disconformidad.php).

### Desconocimiento

<!-- receta: docs/recetas/15-desconocimiento.php -->
```php
use IonysDev\Pkuatia\Core\Constants\TipIDRec;
use IonysDev\Pkuatia\Sifen;

$asuncion = new \DateTimeZone('America/Asuncion');
$cdc = '01800000005001001000000122026011517391544290'; // CDC del documento desconocido

$respuesta = Sifen::DesconocerDE(
    cdc: $cdc,
    fechaEmision: new \DateTime('2026-01-15 10:00:00', $asuncion),
    fechaRecepcion: new \DateTime('2026-01-15 18:00:00', $asuncion),
    nombreReceptor: 'Juan Perez',
    motivo: 'No reconozco esta operación comercial',
    tipoDocumentoIdentidad: TipIDRec::CedulaParaguaya, // receptor no contribuyente: tipo y número de documento
    nroDocumentoIdentidad: '1234567'
);

$evento = $respuesta->getResultados()[0];
echo $evento->getCodigo() . ' ' . $evento->getEstado()?->value . "\n";
```

Receta completa: [docs/recetas/15-desconocimiento.php](docs/recetas/15-desconocimiento.php).

### Nominación de una factura innominada

El evento se arma con `RGEveNom` (los datos del receptor que faltaban) y se envía con `NominarFE()`.

<!-- receta: docs/recetas/16-nominacion.php -->
```php
use IonysDev\Pkuatia\Core\Constants\RecNat;
use IonysDev\Pkuatia\Core\Constants\RecTiOpe;
use IonysDev\Pkuatia\Core\Constants\TipIDRec;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\RGEveNom;
use IonysDev\Pkuatia\Sifen;

$nominacion = new RGEveNom();
$nominacion->setId('01800000005001001000000122026011517391544290'); // CDC de la factura innominada
$nominacion->setMotEve('Nominación de factura innominada');
$nominacion->setINatRec(RecNat::NoContribuyente);
$nominacion->setITiOpe(RecTiOpe::B2C);
$nominacion->setCPaisRec('PRY');
$nominacion->setITipIDRec(TipIDRec::CedulaParaguaya);
$nominacion->setDNumIDRec('1234567');
$nominacion->setDNomRec('Juan Perez');

$respuesta = Sifen::NominarFE($nominacion);

$evento = $respuesta->getResultados()[0];
echo $evento->getCodigo() . ' ' . $evento->getEstado()?->value . "\n";
```

Receta completa: [docs/recetas/16-nominacion.php](docs/recetas/16-nominacion.php).

### Actualización de los datos del transporte

Para una nota de remisión: `RGeVeTr` con el motivo (`setDMotEv()`) y los datos que ese motivo exige.

<!-- receta: docs/recetas/17-actualizacion-transporte.php -->
```php
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\RGeVeTr;
use IonysDev\Pkuatia\Sifen;

// Motivos (dMotEv): 1 cambio del local de entrega, 2 cambio del chofer, 3 cambio del transportista, 4 cambio del vehículo.
$transporte = new RGeVeTr();
$transporte->setId('01800000005001001000000122026011517391544290'); // CDC de la nota de remisión
$transporte->setDMotEv(2);
$transporte->setDNomChof('Chofer Nuevo Lopez');
$transporte->setDNumIDChof('7654321');

$respuesta = Sifen::ActualizarDatosTransporte($transporte);

$evento = $respuesta->getResultados()[0];
echo $evento->getCodigo() . ' ' . $evento->getEstado()?->value . "\n";
```

Receta completa: [docs/recetas/17-actualizacion-transporte.php](docs/recetas/17-actualizacion-transporte.php).

### Varios eventos en un sobre

`RegistrarEvento()` envía hasta 15 eventos en un sobre (`GGroupGesEve`); cada uno se firma por separado y tiene su
resultado, identificado por el `Id` de su `rEve`. La receta responde con una captura real en la que el SIFEN rechazó
las cinco conformidades con 0143, porque se firmaron con el certificado del emisor: muestra cómo leer cada resultado,
también cuando el sobre entero se rechaza.

<!-- receta: docs/recetas/18-varios-eventos.php -->
```php
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\GGroupGesEve;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\GGroupTiEvt;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\REve;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\RGesEve;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GER\RGeVeConf;
use IonysDev\Pkuatia\Sifen;

$ahora = new \DateTime('now', new \DateTimeZone('America/Asuncion'));

// CDC de los documentos recibidos que se conforman.
$cdcs = [
    '01800000005001001000001322026011517391544299',
    '01800000005001001000001422026011517391544299',
    '01800000005001001000001522026011517391544299',
    '01800000005001001000001622026011517391544299',
    '01800000005001001000001722026011517391544299',
];

$eventos = [];
foreach ($cdcs as $indice => $cdc) {
    $conformidad = new RGeVeConf();
    $conformidad->setId($cdc);
    $conformidad->setITipConf(1); // conformidad total

    $tipo = new GGroupTiEvt();
    $tipo->setRGeVeConf($conformidad);

    $evento = new REve();
    $evento->setId($indice + 1); // único dentro del sobre: es la referencia de la firma y el id de su resultado
    $evento->setDFecFirma($ahora);
    $evento->setDVerFor(150);
    $evento->setGGroupTiEvt($tipo);

    $rGesEve = new RGesEve();
    $rGesEve->setREve($evento);
    $eventos[] = $rGesEve;
}

$sobre = new GGroupGesEve();
$sobre->setRGesEve($eventos); // hasta 15 eventos por sobre; cada uno se firma por separado

$respuesta = Sifen::RegistrarEvento($sobre);

// Un resultado por evento, identificado por el Id de su rEve (también getResultadoDelEvento($id)).
$aprobados = 0;
$rechazados = [];
foreach ($respuesta->getResultados() as $resultado) {
    if ($resultado->esAprobado()) {
        $aprobados++;
    } else {
        $rechazados[] = $resultado->getIdEvento() . ':' . $resultado->getCodigo(); // detalle: getMensaje()
    }
}
echo "$aprobados de " . count($eventos) . ' aprobados; rechazados: ' . implode(', ', $rechazados) . "\n";
```

Receta completa: [docs/recetas/18-varios-eventos.php](docs/recetas/18-varios-eventos.php).

## 📦 Lote

`EnviarLoteDE()` envía hasta 50 rDE firmados con `FirmarDE()`, todos del mismo tipo de documento y del mismo RUC emisor
y sin CDC repetidos. Lo valida antes de enviar, porque el SIFEN rechaza esos lotes o bloquea temporalmente al RUC. Si
el lote se encola (`0300`), su resultado se consulta con `EsperarResultadoLote()`.

<!-- receta: docs/recetas/09-lote.php -->
```php
use IonysDev\Pkuatia\Sifen;

// …
// Hasta 50 rDE firmados, del mismo tipo de documento y del mismo RUC emisor, sin CDC repetidos.
$facturaFirmada = function (int $numero, string $precio) use ($ahora): string {
    // …
    return Sifen::FirmarDE($factura->facturaToRDE(), $ahora);
};

$recepcion = Sifen::EnviarLoteDE([$facturaFirmada(5, '100000'), $facturaFirmada(6, '250000')]);
if (!$recepcion->fueEncolado()) { // 0300
    throw new \RuntimeException("Lote no recibido: {$recepcion->getCodigo()} {$recepcion->getMensaje()}");
}
$nroLote = $recepcion->getNumeroLote(); // guardarlo como texto: tiene 17 dígitos o más

// Primera consulta a los 10 minutos y después cada 10, mientras el lote siga en procesamiento (0361).
$segundosEsperados = 0;
$resultado = Sifen::EsperarResultadoLote(
    $nroLote,
    esperar: function (int $segundos) use (&$segundosEsperados): void {
        $segundosEsperados += $segundos;
    }
);

$documentos = $resultado->getDocumentos();
$aprobados = count(array_filter($documentos, fn ($documento) => $documento->esAprobado()));
echo "{$recepcion->getCodigo()} lote encolado; {$resultado->getCodigo()} a los $segundosEsperados s: "
    . "$aprobados de " . count($documentos) . " aprobados\n";
```

- `$facturaFirmada()` arma y firma una factura como la del [primer documento](#-primer-documento-factura-al-contado).
- `EsperarResultadoLote()` nunca consulta antes de los 10 minutos que pide la DNIT y después consulta cada 10 minutos
  mientras el lote siga en procesamiento (0361). Espera con `sleep()`, así que bloquea el proceso: para no bloquearlo,
  pasale en `esperar` una función propia, por ejemplo una que reprograme la consulta en una cola. En la receta,
  `esperar` solo suma los segundos; en producción se omite o se reemplaza. `onIntento` recibe cada respuesta.
- `ConsultaLote($nroLote)` hace una sola consulta, sin esperar.

Receta completa: [docs/recetas/09-lote.php](docs/recetas/09-lote.php).

## 🔍 Consultas

### Consultar un RUC

El RUC va sin el dígito verificador (5 a 8 dígitos).

<!-- receta: docs/recetas/19-consulta-ruc.php -->
```php
use IonysDev\Pkuatia\Sifen;

$respuesta = Sifen::ConsultarRUC('80000000'); // sin el dígito verificador

if ($respuesta->fueEncontrado()) { // 0502
    $facturador = $respuesta->esFacturadorElectronico() ? 'sí' : 'no';
    echo "{$respuesta->getCodigo()} {$respuesta->getRazonSocial()}, {$respuesta->getEstadoRuc()?->descripcion()}, "
        . "facturador electrónico: $facturador\n";
} else { // por ejemplo, 0500 "RUC inexistente"
    echo "{$respuesta->getCodigo()} {$respuesta->getMensaje()}\n";
}
```

Receta completa: [docs/recetas/19-consulta-ruc.php](docs/recetas/19-consulta-ruc.php).

### Consultar un documento por su CDC

`ConsultarDE()` devuelve el DE aprobado ya convertido a objetos, su protocolo de autorización y los eventos que tenga
registrados.

<!-- receta: docs/recetas/20-consulta-de.php -->
```php
use IonysDev\Pkuatia\Sifen;

$respuesta = Sifen::ConsultarDE('01800000005001001000011322026100915495718099');

if ($respuesta->fueEncontrado()) { // 0422
    // El DE aprobado llega deserializado; el XML tal como lo guarda el SIFEN, en $respuesta->getRDEXml().
    $de = $respuesta->getRContDe()->getRDE()->getDE();
    $timbrado = $de->getGTimb();
    $numero = $timbrado->getDEst() . '-' . $timbrado->getDPunExp() . '-' . $timbrado->getDNumDoc();
    $receptor = $de->getGDatGralOpe()->getGDatRec()->getDNomRec();
    $total = $de->getGTotSub()->getDTotGralOpe();
    echo "{$respuesta->getCodigo()} {$timbrado->getDDesTiDE()} $numero a $receptor por $total\n";
} else { // 0420: no existe en el SIFEN o fue rechazado
    echo "{$respuesta->getCodigo()} {$respuesta->getMensaje()}\n";
}
```

Receta completa: [docs/recetas/20-consulta-de.php](docs/recetas/20-consulta-de.php). Los eventos registrados sobre el
documento y la respuesta tal como llegó:

```php
use IonysDev\Pkuatia\Sifen;

$respuesta = Sifen::ConsultarDE('01800000005001001000011322026100915495718099');
$contenido = $respuesta->getRContDe(); // null si no se encontró (0420)
if ($contenido !== null) {
    echo 'Protocolo ' . $contenido->getDProtAut() . "\n";

    // Cancelación, conformidad y demás eventos registrados sobre el DE, con la respuesta del SIFEN a cada uno
    foreach ($contenido->getRContEvs() as $evento) {
        echo $evento->getRResEnviEventoDe()->getGResProcEVe()[0]->getDEstRes() . "\n";
    }
}

// La respuesta tal como llegó, para guardarla o auditarla, también cuando el parseo falla
$xmlCrudo = Sifen::GetLastResponse();
```

### Leer y volver a escribir un rDE firmado

Un `rDE` firmado y guardado como XML se puede leer y volver a escribir sin perder la firma:

```php
use IonysDev\Pkuatia\Core\Fields\DE\AA\RDE;

$rde = RDE::FromSimpleXMLElement(simplexml_load_string($xmlFirmado));
$xml = $rde->toXMLString(); // el mismo rDE, con Signature y gCamFuFD; la firma sigue verificando
// Los objetos de la firma ($rde->getSignature(), SignedInfo, Reference, KeyInfo…) sirven para inspeccionarla; su
// toDOMElement() produce una firma estructuralmente equivalente pero que NO verifica, porque no conserva los espacios
// del SignedInfo original, que forman parte de lo firmado. La reemisión que verifica es la de arriba (0.3.1).
```

## ✅ Validar, verificar y leer errores

Desde 0.3.0 la biblioteca puede decir, **antes de tocar la red**, qué rechazaría el SIFEN, verificar la firma de un
XML recibido y explicar cada código de respuesta. Nada de esto cambia el comportamiento de `EnviarDE`: todo es
opcional.

### Validar antes de enviar

En tres pasos, lo que el SIFEN va a controlar: las reglas del Manual Técnico sobre el documento armado (`$factura` es
la del [primer documento](#-primer-documento-factura-al-contado)), el XML firmado contra el XSD de producción y las
reglas de un evento antes de registrarlo (acá, una cancelación con el último dígito del CDC mal tipeado, que da 4001).
Ninguno necesita `Init()` ni red:

<!-- receta: docs/recetas/21-validar-antes-de-enviar.php -->
```php
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\GGroupTiEvt;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\REve;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\RGesEve;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\RGeVeCan;
use IonysDev\Pkuatia\Sifen;

// …
// 1. Reglas del Manual Técnico verificables sin red, sobre el documento armado.
$reglas = $factura->validarReglas();
foreach ($reglas->getErrores() as $error) {
    echo "$error\n"; // código del SIFEN, campo del MT, valor y sugerencia
}

// 2. Esquema: el XML firmado contra el XSD de producción.
$xmlFirmado = Sifen::FirmarDE($factura->facturaToRDE(), $ahora);
$xsd = Sifen::ValidarXSD($xmlFirmado);
foreach ($xsd->getErrores() as $error) {
    echo "$error\n";
}

// 3. Reglas de un evento antes de registrarlo: una cancelación con el último dígito del CDC mal tipeado.
$cancelacion = new RGeVeCan();
$cancelacion->setId('01800000005001001000000122026011517391544291');
$cancelacion->setMotEve('Anulación por error en los datos del comprobante');
$tipo = new GGroupTiEvt();
$tipo->setRGeVeCan($cancelacion);
$evento = new REve();
$evento->setId(1);
$evento->setDFecFirma($ahora);
$evento->setDVerFor(150);
$evento->setGGroupTiEvt($tipo);
$rGesEve = new RGesEve();
$rGesEve->setREve($evento);

$reglasEvento = Sifen::ValidarEvento($rGesEve);
$codigos = array_map(fn ($error) => "{$error->codigoSifen} en {$error->campoMT}", $reglasEvento->getErrores());
// …
```

Receta completa: [docs/recetas/21-validar-antes-de-enviar.php](docs/recetas/21-validar-antes-de-enviar.php).

Para que `EnviarDE`, `EnviarLoteDE` y `RegistrarEvento` validen solos y lancen `DocumentoInvalidoException` en vez de
enviar un XML que el SIFEN va a rechazar: `$config->validarXsdAntesDeEnviar = true;` y, para las reglas de los
eventos, `$config->validarEventosAntesDeEnviar = true;` (las dos, por defecto, `false`).

### Qué trae cada error

`validarReglas()` acepta cualquier documento en construcción (`Factura`, `NotaDeCredito`, `NotaDeDebito`,
`NotaDeRemision`, `Autofactura`); `ValidadorDE::validar()`, un `DE` o `RDE` ya armado o leído de un XML. Ninguno
serializa ni firma:

```php
use IonysDev\Pkuatia\Validacion\OrigenError;
use IonysDev\Pkuatia\Validacion\ValidadorDE;

$resultado = $factura->validarReglas(); // o ValidadorDE::validar($rde) para un DE o RDE ya armado
if (!$resultado->esValido()) {
    foreach ($resultado->getErrores() as $error) {
        // "1309 [D207 dDVRec] Dígito Verificador del RUC del receptor incorrecto ... Ver setReceptor()."
        echo $error . "\n";
        // o por partes: $error->codigoSifen, $error->campoMT, $error->elemento, $error->ruta, $error->valor, $error->sugerencia
    }
}
foreach ($resultado->getAdvertencias() as $aviso) { // lo que el SIFEN aprobaría con observación
    echo 'Aviso: ' . $aviso->mensaje . "\n";
}
$soloReglas = $resultado->porOrigen(OrigenError::Regla); // también porCodigo('1309') y porCampo('D207')
$resultado->lanzarSiInvalido(); // DocumentoInvalidoException, con el resultado en getResultado()
```

Cada error lleva el código con el que el SIFEN rechazaría el documento (el mismo `dCodRes` que devolvería), el campo
del MT, el elemento XML, la ruta dentro del DE, el valor recibido y una sugerencia con el método de PKuatia que carga
ese campo. Las reglas de fechas (1004, 1005, 1103, 1150, 1151, 2055, 2108...) se evalúan contra el momento actual en
Asunción, o contra el `DateTime` que se pase como `$ahora`.

El validador comprueba la completitud según el XSD (lo que falta en cada grupo informado, código 0160) y las
validaciones del MT listadas al final de esta sección. No cubre lo que solo el SIFEN sabe: existencia del RUC, del
timbrado o del CDC asociado, duplicados y estado del receptor.

### Validar contra el XSD

Lo primero que hace el SIFEN es validar el XML firmado contra los **XSD de producción** (código 0160). PKuatia trae una
copia local de esos XSD:

```php
use IonysDev\Pkuatia\Sifen;

$xml = Sifen::FirmarDE($rde, new \DateTime('now', new \DateTimeZone('America/Asuncion')));
$resultado = Sifen::ValidarXSD($xml); // Sifen::ValidarEventoXSD($sobre) para un sobre de eventos; sin Init() ni red
foreach ($resultado as $error) {
    echo "línea {$error->linea}: {$error->mensaje} ({$error->campoMT}) {$error->sugerencia}\n";
}
```

### Validar un evento

Desde 0.3.2 los eventos (cancelación, inutilización, notificación, conformidad, disconformidad, desconocimiento y
actualización del transporte) también se validan sin red contra las reglas del MT §11.6, sobre el objeto o sobre el
XML:

```php
use IonysDev\Pkuatia\Sifen;

$resultado = Sifen::ValidarEvento($sobre); // GGroupGesEve, un RGesEve o el XML; sin Init() ni red
foreach ($resultado->getErrores() as $error) {
    // "[REGLA 4001 GEC002 Id] CDC inválido (en gGroupGesEve.rGesEve[1].rEve.gGroupTiEvt.rGeVeCan). Sugerencia: ..."
    echo $error . "\n";
}
foreach ($resultado->getNoVerificables() as $regla) { // lo que solo el SIFEN puede comprobar
    echo "{$regla->codigo}: {$regla->motivo}\n";
}
```

Comprueba 63 de las 88 validaciones vigentes. Las otras 25 dependen de datos del SIFEN (que el CDC esté aprobado,
los eventos ya registrados, el registro de timbrados, el RUC del transportista, la hora de aprobación): no son errores
ni cambian `esValido()`, y se listan en `getNoVerificables()` con el motivo (la tabla está en
[src/Resources/codigos/README.md](src/Resources/codigos/README.md)). Con `$config->validarEventosAntesDeEnviar = true;`
(por defecto `false`), `RegistrarEvento` y sus atajos validan el sobre antes de firmarlo y lanzan
`DocumentoInvalidoException` si hay errores.

### Verificar una firma

```php
use IonysDev\Pkuatia\Sifen;

$verificacion = Sifen::VerificarFirma($xmlRecibido); // un rDE o un sobre de eventos; sin Init() ni red
if ($verificacion->esValida()) {
    $firma = $verificacion->getFirmas()[0];
    echo $firma->certificado?->sujeto . ' (RUC ' . $firma->certificado?->ruc . '), firmado el ' . $firma->fechaFirma?->format('c') . "\n";
} else {
    foreach ($verificacion->getErrores() as $error) {
        echo $error . "\n"; // 0140 estándar, 0141 digest o firma, 0120 certificado, 0121/2450 vigencia
    }
}
```

Se verifica el digest, el valor de la firma contra el certificado incluido, los algoritmos del estándar y la vigencia
del certificado en la fecha de firma. No se verifica la cadena de certificación ni la revocación.

### Leer una respuesta

Las siete respuestas del facade implementan `RespuestaSifen`: `getCodigo()` (`"0260"`), `getMensaje()`,
`esExitosa()`, `getCodigoResultado()` (enum `CodigoResultadoWS`), `getInfoValidacion()` y `toArray()`. Cada una
agrega lo suyo (`esAprobado()`, `getProtocolo()`, `getMotivos()`, `fueEncolado()`, `getRechazados()`...):

```php
use IonysDev\Pkuatia\Sifen;
use IonysDev\Pkuatia\Validacion\CatalogoValidaciones;

$respuesta = Sifen::EnviarDE($xml);
if ($respuesta->esAprobado()) {
    echo 'Aprobado, protocolo ' . $respuesta->getProtocolo() . "\n";
} else {
    foreach ($respuesta->getMotivos() as $motivo) {
        $info = $motivo->getInfoValidacion(); // catálogo del MT: campo, regla y método de PKuatia que lo carga
        echo $motivo->getCodigo() . ' ' . $motivo->getMensaje() . ($info !== null ? " [{$info->id}] {$info->observacion} → {$info->metodoPkuatia}" : '') . "\n";
    }
}

// El catálogo también se consulta solo: qué significa un código y qué tocar
echo CatalogoValidaciones::describir('1321'); // "1321 (D208c): Receptor innominado ..."; como objeto: ->observacion (la regla) y ->metodoPkuatia
```

### Leer un rechazo: del código al método

Con el DV del receptor mal (1 en lugar de 0), el SIFEN rechaza la factura con 1309. El catálogo de validaciones lleva
del código al campo del MT (D207) y el de campos, de ese campo a la clase y el setter que lo cargan:

<!-- receta: docs/recetas/22-leer-rechazo.php -->
```php
use IonysDev\Pkuatia\Sifen;
use IonysDev\Pkuatia\Validacion\CatalogoCampos;

// …
$respuesta = Sifen::EnviarDE(Sifen::FirmarDE($factura->facturaToRDE(), $ahora));

if ($respuesta->esRechazado()) {
    foreach ($respuesta->getMotivos() as $motivo) {
        // Del código al campo del MT y al método del builder: CatalogoValidaciones::describir($motivo->getCodigo()).
        $validacion = $motivo->getInfoValidacion();
        $linea = "{$motivo->getCodigo()} {$respuesta->getEstado()?->value}: {$validacion?->id}";
        // Del campo del MT a la clase y el setter que lo cargan (catálogo de campos).
        $campo = $validacion?->id !== null ? CatalogoCampos::porId($validacion->id) : null;
        if ($campo !== null) {
            $clase = (new \ReflectionClass($campo->getClase()))->getShortName();
            $linea .= " {$campo->getElemento()}, se corrige con {$validacion->metodoPkuatia} ($clase::{$campo->getSetter()})";
        }
        echo "$linea\n"; // el texto del SIFEN, en $motivo->getMensaje()
    }
}
```

Imprime `1309 Rechazado: D207 dDVRec, se corrige con setReceptor() (GDatRec::setDDVRec)`. Receta completa:
[docs/recetas/22-leer-rechazo.php](docs/recetas/22-leer-rechazo.php).

### Errores: qué excepción capturar

Los rechazos del SIFEN **no son excepciones**: llegan en el objeto de respuesta. Las excepciones son para lo que
impide enviar o leer. Cada clase extiende la que se lanzaba en ese lugar hasta 0.2.1, así que un `catch` existente
sigue funcionando, y todas implementan `PkuatiaExceptionInterface`.

| Excepción | Extiende | Cuándo |
|-----------|----------|--------|
| `ConfiguracionException` | `PkuatiaException` (`\Exception`) | `Config` incompleta, archivos que no existen, CSC de prueba en producción, temporales |
| `CertificadoException` | `ConfiguracionException` | certificado o clave ilegibles o con passphrase incorrecta; `getMotivo()` |
| `FirmaException` | `PkuatiaException` | firmar sin `Init()` o después de `Shutdown()` |
| `RespuestaException` | `PkuatiaException` | respuesta del SIFEN que no se pudo interpretar; `getRespuestaCruda()`, `getCampoFaltante()` |
| `ValidacionException` | `\InvalidArgumentException` | datos inválidos en setters, builders y validaciones previas al envío |
| `CampoInvalidoException` | `ValidacionException` | lo mismo, con el campo del MT y el código del SIFEN (p. ej. 1321) |
| `DocumentoInvalidoException` | `ValidacionException` | `lanzarSiInvalido()`, `validarXsdAntesDeEnviar` y `validarEventosAntesDeEnviar`; `getResultado()` |
| `TransporteException` | `\SoapFault` | falla de comunicación; `getTipo()` (`TipoFallaTransporte`) y `getOperacion()` |
| `SifenNoDisponibleException` | `TransporteException` | saturación o bloqueo temporal del SIFEN: reintentar más tarde |

```php
use IonysDev\Pkuatia\Core\Exceptions\PkuatiaExceptionInterface;
use IonysDev\Pkuatia\Core\Exceptions\SifenNoDisponibleException;
use IonysDev\Pkuatia\Core\Exceptions\TransporteException;
use IonysDev\Pkuatia\Sifen;

try {
    $respuesta = Sifen::EnviarDE($xml);
} catch (SifenNoDisponibleException $e) {
    // esperar y reintentar: el SIFEN no respondió (WSDL o cuerpo vacío)
} catch (TransporteException $e) {
    echo $e->getTipo()->value . ' en ' . $e->getOperacion() . ': ' . $e->getMessage();
} catch (PkuatiaExceptionInterface $e) {
    echo get_class($e) . ': ' . $e->getMessage(); // configuración, certificado, validación o respuesta ilegible
}
```

### Validaciones del MT que cubre el validador

Completitud según el XSD (0160) y estas 234 validaciones del MT §12.4 (1921 es de la NT-013). Lo que falta depende
de datos que solo el SIFEN tiene (existencia y estado de RUC, timbrados y CDC, duplicados, sumas contra la factura
asociada).

```text
1000 1003 1004 1005 1051 1100 1103 1110 1150 1151 1156 1200 1201 1202 1203 1205 1206 1207 1208 1209 1210 1211
1253 1254 1255 1257 1260 1300 1301 1302 1303 1304 1305 1309 1310 1311 1313 1314 1315 1316 1317 1318 1319 1320
1321 1323 1324 1325 1326 1327 1328 1329 1330 1350 1351 1352 1400 1401 1402 1450 1451 1452 1500 1501 1502 1503
1550 1551 1552 1553 1554 1555 1556 1557 1600 1601 1602 1650 1651 1700 1701 1702 1703 1704 1705 1706 1751 1800
1801 1802 1804 1806 1807 1808 1850 1851 1852 1853 1854 1855 1856 1857 1858 1859 1861 1900 1901 1902 1903 1904
1905 1906 1907 1908 1909 1910 1911 1912 1913 1921 2050 2051 2052 2053 2054 2055 2100 2101 2102 2103 2104 2107
2108 2109 2110 2150 2151 2153 2200 2201 2203 2250 2251 2252 2253 2254 2255 2300 2301 2302 2305 2306 2307 2308
2311 2350 2351 2352 2353 2354 2355 2356 2357 2358 2359 2362 2363 2364 2365 2366 2367 2368 2369 2370 2371 2372
2373 2374 2375 2376 2377 2382 2385 2386 2390 2400 2401 2402 2405 2406 2407 2408 2409 2410 2411 2413 2415 2416
2418 2419 2420 2421 2422 2423 2424 2425 2426 2427 2429 2430 2431 2432 2433 2434 2435 2436 2503 2550 2551 2552
2553 2555 2556 2557 2558 2559 2561 2600 2601 2602 2603 2604 2605 2606
```

Para los eventos (`ValidarEvento`), estas 63 de las 88 validaciones del MT §11.6:

```text
4000 4001 4067 4068 4102 4103 4104 4105 4106 4107 4108 4109 4110 4111 4112 4151 4154 4201 4252 4253 4254 4255
4256 4257 4258 4259 4260 4261 4262 4300 4301 4302 4303 4304 4305 4306 4307 4308 4309 4310 4311 4312 4313 4314
4317 4318 4319 4320 4321 4322 4323 4324 4325 4326 4327 4328 4329 4330 4331 4332 4333 4334 4335
```

## 💻 Línea de comandos

Desde 0.3.2 la librería trae la herramienta `pkuatia`, para validar, inspeccionar y consultar los catálogos sin
escribir código. Se instala con Composer junto con la librería (`vendor/bin/pkuatia`); en una copia del repositorio,
`php bin/pkuatia`. No lee la configuración, el certificado ni la red: los XSD de producción se cargan de las copias
locales.

| Comando | Qué hace |
|---------|----------|
| `pkuatia validar <xml> [--ahora=<fecha>]` | Valida un rDE o un sobre de eventos contra el XSD de producción y las reglas del MT; en una respuesta del SIFEN, lista los rechazos. Cada error trae el código del SIFEN, el campo del MT, el elemento, el método de PKuatia y una sugerencia. |
| `pkuatia verificar-firma <xml>` | Verifica la firma de un rDE o de cada evento de un sobre: digest, firma, algoritmos y certificado. |
| `pkuatia inspeccionar <xml>` | Muestra los campos presentes con su ID del MT y su valor, o lo que dice una respuesta del SIFEN. |
| `pkuatia campo <E701\|dCodInt\|texto>` | Busca un campo del MT: XSD, clase, setter, longitud, ocurrencia y validaciones (`--padre` elige el grupo). |
| `pkuatia codigo <1221>` | Explica un código de respuesta del SIFEN: mensaje, regla del MT, campo y método de PKuatia. |
| `pkuatia version`, `pkuatia ayuda [comando]` | Versión y ayuda (también `pkuatia <comando> --ayuda`). |

Todos los comandos aceptan `--json` (salida para scripts y agentes) y los que leen un XML aceptan `-` en lugar del
archivo para leer la entrada estándar. Códigos de salida: `0` sin errores, `1` errores de validación, rechazo del
SIFEN o firma inválida, `2` uso incorrecto, archivo ilegible o nada encontrado.

```bash
vendor/bin/pkuatia validar factura-firmada.xml
vendor/bin/pkuatia codigo 1221
vendor/bin/pkuatia validar - --json < respuesta-del-sifen.xml
```

## 🤖 Para agentes de IA

PKuatia trae lo que un agente de IA (o una persona) necesita para emitir, validar y corregir documentos sin adivinar:

- **Guía para agentes** ([AGENTS.md](AGENTS.md)): el flujo de un documento, las reglas que el SIFEN no perdona, cómo
  corregir un rechazo, la regla de nombres con sus excepciones y, para quien trabaja en el repositorio, los comandos,
  las minas y el orden de autoridad de las fuentes. Viaja en el paquete (`vendor/ionysdev/pkuatia/AGENTS.md`); Claude
  Code la lee por `CLAUDE.md` y Cursor por `.cursor/rules/pkuatia.mdc`, que solo están en el repositorio.
- **Recetas** ([docs/recetas/](docs/recetas/README.md)): un script ejecutable por caso de uso, con el cuerpo igual al
  de producción. Son la fuente de los ejemplos de este README y el CI las corre en cada cambio.
- **Catálogos** (`src/Resources/codigos/`, viajan en el paquete): cada código de respuesta del SIFEN con su regla, el
  campo del MT y el método de PKuatia que lo carga, y cada campo del MT con su elemento, su clase, su setter, su
  longitud y su ocurrencia. Se consultan con `CatalogoValidaciones` y `CatalogoCampos`.
- **Línea de comandos con `--json`**: `pkuatia validar`, `pkuatia codigo` y `pkuatia campo` dan lo mismo que los
  catálogos y los validadores, en un formato que se puede leer sin PHP (ver [Línea de comandos](#-línea-de-comandos)).
- **ekuat-ia** ([github.com/abiliomp/ekuat-ia](https://github.com/abiliomp/ekuat-ia)): una base de conocimiento del
  SIFEN en Markdown, pensada para agentes de IA, con el MT v150 y las Notas Técnicas pasados a texto, copias de los XSD
  de producción, los códigos de respuesta y de validación, y respuestas reales de `sifen-test`, anonimizadas. De ahí
  salen los catálogos de PKuatia, y con ella se comparan sus XSD y sus capturas. Es la tercera fuente, después del XSD
  de producción y del MT con sus Notas Técnicas: si difiere de esos dos, mandan ellos (ver el
  [orden de autoridad](AGENTS.md#fuentes-orden-de-autoridad)). Es un repositorio aparte y no viaja en el paquete.

Del código de un rechazo al setter que lo corrige, y del nombre de un elemento del XML a su método:

```php
use IonysDev\Pkuatia\Validacion\CatalogoCampos;
use IonysDev\Pkuatia\Validacion\CatalogoValidaciones;

$validacion = CatalogoValidaciones::describir('1309'); // el código del rechazo: campo del MT, regla y método de PKuatia
echo $validacion?->id . ': ' . $validacion?->mensaje . ' → ' . $validacion?->metodoPkuatia . "\n";

$campo = CatalogoCampos::porId('D207'); // el campo del MT: elemento, clase y setter
echo $campo?->getElemento() . ' se informa con ' . $campo?->getClase() . '::' . $campo?->getSetter() . "\n";

foreach (CatalogoCampos::buscar('dígito verificador receptor') as $encontrado) { // sin distinguir mayúsculas ni acentos
    echo $encontrado->getCampoMT() . ' ' . $encontrado->getElemento() . "\n";
}

// La regla de nombres: el elemento dXxx se informa con setDXxx() y se lee con getDXxx(). Las excepciones, con su motivo:
foreach (CatalogoCampos::excepcionesDeNombres() as $excepcion) {
    echo $excepcion->getElemento() . ': ' . $excepcion->getExcepcion() . "\n";
}
```

Un ciclo que funciona: armar el documento con su builder, `validarReglas()`, firmar, `ValidarXSD()` y enviar; si el
SIFEN rechaza, `pkuatia codigo <código>` (o `CatalogoValidaciones::describir()`) dice qué campo y qué método tocar. El
SIFEN no guarda el DE rechazado (una consulta por su CDC da 0420): si la corrección no cambia el CDC, se reenvía con el
mismo CDC, las veces que haga falta; si lo cambia, el número se inutiliza y se emite un DE nuevo, con un CDC nuevo. Ante
un timeout, consultá el CDC con `ConsultarDE()` antes de reenviar: 0422 es que ya está aprobado. El reenvío con el mismo
CDC sale de la documentación; falta confirmarlo en `sifen-test`. El detalle, en
[AGENTS.md](AGENTS.md#autocorregir-un-rechazo).

## 🏭 Producción

### Caché de WSDL

El SIFEN limita la tasa de solicitudes. Descargar el WSDL en cada operación puede provocar
bloqueos temporales. Se recomienda activar la caché de WSDL en disco:

```php
$config->wsdlCacheEnabled = true; // usa WSDL_CACHE_DISK
```

En **Windows**, además, conviene asegurar un directorio de caché válido antes de iniciar Sifen,
porque el valor por defecto (`/tmp`) no existe:

```php
ini_set('soap.wsdl_cache_dir', sys_get_temp_dir());
```

### Tasa de solicitudes (rate limiting)

El ambiente de pruebas (`sifen-test`) es especialmente sensible a la saturación: ante un exceso
de solicitudes deja de responder por varios minutos. Buenas prácticas:

- Mantener `wsdlCacheEnabled = true`.
- Espaciar los reintentos (no reintentar en bucle inmediato).
- Para la consulta de resultado de lote (`ConsultaLote`), seguir la guía de la DNIT: **empezar a
  consultar 10 minutos después** de recibir el código 0300 y repetir **a intervalos no menores a
  10 minutos** mientras la respuesta sea 0361 (lote en procesamiento). Consultar antes dispara el
  bloqueo por saturación. Fuente: "Mejores prácticas para el envío de DE" de la DNIT, §3.
  `EsperarResultadoLote()` ya lo hace (ver [Lote](#-lote)).

### Zona horaria y fecha de firma

El SIFEN compara las fechas del documento y de la firma con la hora de Asunción: una firma con
fecha **posterior** a la hora del SIFEN se rechaza (validación 1004) y la transmisión tardía
respecto de la fecha de firma se aprueba con observación (1005). Recomendaciones:

- Sincronizar el reloj del servidor por NTP (MT §7.11).
- Generar `dFeEmiDE` y la fecha de firma con `new \DateTime('now', new \DateTimeZone('America/Asuncion'))`,
  sobre todo en servidores configurados en UTC. La librería **respeta tal cual** las fechas que recibe
  (`setFechaEmision`, `FirmarDE`), sin convertirlas.
- Las fechas que la librería genera por su cuenta (la `dFecFirma` de los eventos registrados con
  `CancelarDE`, `ConformarDE`, etc., y el "hoy" de las validaciones internas) se calculan en
  `Constants::SIFEN_TIMEZONE` (`America/Asuncion`), cualquiera sea la zona horaria por defecto de PHP.
  Todos los wrappers de eventos aceptan un último parámetro opcional `?DateTime $fechaFirma` para fijarla.

### Certificados `.p12` / `.pfx` con cifrado heredado (OpenSSL 3)

Los certificados emitidos por las CA de Paraguay suelen venir en un PKCS#12 cifrado con
algoritmos heredados (RC2-40 / 3DES) que **OpenSSL 3 —incluido en PHP 8— deshabilita por
omisión**. Si al inicializar obtenés un error del tipo
`digital envelope routines::unsupported`, tenés tres opciones:

1. **Habilitar el proveedor `legacy` de OpenSSL** antes de iniciar PHP, mediante las variables
   de entorno `OPENSSL_CONF` (apuntando a un `openssl.cnf` que active los proveedores `default`
   y `legacy`) y `OPENSSL_MODULES` (apuntando al directorio que contiene `legacy.dll` /
   `legacy.so`). No alcanza con `putenv()` en tiempo de ejecución: el proveedor se inicializa
   en el primer uso de OpenSSL.
2. **Reexportar el certificado** a un PKCS#12 con cifrado moderno:
   ```bash
   openssl pkcs12 -in viejo.p12 -legacy -nodes -out tmp.pem
   openssl pkcs12 -export -in tmp.pem -out nuevo.p12
   # luego eliminar tmp.pem, que queda sin cifrar
   ```
3. **Convertir el `.p12` a PEM** y usar `certificateFormat = "pem"`.

La librería detecta este caso y arroja una excepción con estas mismas instrucciones.

### Secretos, archivos temporales y CSC

- Con un certificado `.p12`/`.pfx`, `Init()` extrae el certificado y la clave a una carpeta propia de nombre
  impredecible dentro de la carpeta temporal del sistema; la clave queda **cifrada** con la misma passphrase y los
  archivos se borran en `Sifen::Shutdown()`, en el siguiente `Init()` y al terminar el script.
- `var_dump($config)` y `print_r($config)` muestran la passphrase y el CSC como `[redactado]`. No registres `Config`
  en logs igual: las propiedades siguen teniendo el valor real.
- `SignHelper::$xmlKey` y `SignHelper::$xmlSigner` siguen existiendo por compatibilidad, pero están obsoletas: la
  firma usa una copia privada de la clave y se retiran en la 1.0.
- El CSC de fábrica (`ABCD0000…`) es el del ambiente de pruebas. Con `env = prod` y ese CSC, `Init()` lanza
  `ConfiguracionException`: en producción el SIFEN rechaza cada DE con 2501.

### Lo que el SIFEN rechaza aunque el XSD lo admita

- **Monedas con nombre largo:** 15 monedas del catálogo ISO 4217 (ANG, BMD, FKP, KYD, MXV, SBD, TMT, TTD, UYI, XCD,
  XBA, XBB, XBC, XTS y XXX) tienen un nombre de más de 20 caracteres, el máximo que admite el XSD para la descripción de
  la moneda. La librería la recorta a 20, pero el SIFEN rechaza esa descripción con el código 1206 (verificado en
  `sifen-test` con ANG el 11/10/2026). No hay una descripción conocida que el SIFEN acepte para estas monedas: por
  ahora no se pueden usar en un DE.
- **Información adicional del emisor (`dInfAdic`, J003):** aunque el XSD la admite, el SIFEN rechaza el DE con 2503
  si va informada (verificado en `sifen-test` el 13/10/2026). No pasar el tercer parámetro de `FirmarDE()`; el
  validador de reglas lo marca como error.
- **Cilindrada del vehículo nuevo (`dCilin`, E786):** el XSD de producción declara el patrón `/d` y el SIFEN lo aplica
  tal cual, así que rechaza cualquier valor numérico con 0160 (verificado el 13/10/2026). No usar `setDCilin()`; el
  validador de reglas y `ValidarXSD()` lo señalan.

## 🧪 Pruebas

Verificaciones offline (no requieren certificado ni conexión al SIFEN):

```bash
composer install
composer test               # PHPUnit (tests/Unit/), con las recetas y los ejemplos de este README
composer phpstan            # análisis estático (nivel 3 + reglas de obsolescencia, con baseline justificada)
composer cs-check           # estilo (php-cs-fixer, sin cambios semánticos); composer cs-fix lo corrige
php tools/sincronizar-readme.php --comprobar   # los ejemplos del README coinciden con las recetas
php test/SmokeTest.php      # smoke test rápido, manual (desde 0.3.1 ya no corre en el CI: PHPUnit cubre lo mismo)
XDEBUG_MODE=coverage vendor/bin/phpunit --coverage-clover build/clover.xml && php tools/cobertura-minima.php build/clover.xml 75
```

El CI (GitHub Actions) corre lint, estilo, PHPUnit, PHPStan y `composer validate`/`audit` en PHP 8.1, 8.2, 8.3 y 8.4,
más 8.5 como experimental; la cobertura se mide en el job de 8.3 contra un umbral mínimo.

- Los tests de `tests/Unit/Conformidad/` construyen documentos y eventos con los builders, los firman con un
  certificado autofirmado y los validan contra los **XSD de producción del SIFEN** incluidos en `src/Resources/xsd/`
  (sin red). Es la referencia más fiel disponible sin homologar.
- `tests/Unit/Recetas/` corre cada receta de `docs/recetas/` sin red y comprueba lo que imprime.
- `tests/Unit/Documentacion/ReadmeDocTest.php` comprueba este README: que cada ejemplo marcado sea igual a su receta
  (`php tools/sincronizar-readme.php` los copia), que cada bloque PHP compile, que existan las clases, los métodos y
  las constantes que nombra y que los enlaces lleven a archivos y secciones que existen.
- Los tests de sincronía con [ekuat-ia](https://github.com/abiliomp/ekuat-ia) (XSD, catálogos, capturas y comentarios
  contra el MT) buscan su clon en `docs/sifen-ai` y, sin él, omiten esa parte, también en el CI: cuáles son y cómo
  correrlos, en [CONTRIBUTING.md](CONTRIBUTING.md#tests-que-dependen-de-docssifen-ai).
- En `test/` hay scripts de consulta que requieren certificado y red: `ConsultaRUC.php`, `ConsultaDE.php` y
  `ConsultaLote.php`.

Detalle del flujo de contribución, estilo y convención de commits: [CONTRIBUTING.md](CONTRIBUTING.md).

## 📄 Tipos de documentos soportados

La biblioteca soporta los siguientes tipos de Documentos Tributarios Electrónicos, que son los que
el XSD de producción del SIFEN acepta actualmente (`iTiDE`):

| Código | Tipo de Documento | Builder | Estado |
|--------|-------------------|---------|--------|
| 1 | Factura Electrónica | `Factura` | ✅ Soportado (homologado contra SIFEN) |
| 4 | Autofactura Electrónica | `Autofactura` | ✅ Soportado (homologado en `sifen-test`) |
| 5 | Nota de Crédito Electrónica | `NotaDeCredito` | ✅ Soportado (válido contra el XSD de producción; homologación en `sifen-test` pendiente) |
| 6 | Nota de Débito Electrónica | `NotaDeDebito` | ✅ Soportado (válido contra el XSD de producción; homologación en `sifen-test` pendiente) |
| 7 | Nota de Remisión Electrónica | `NotaDeRemision` | ✅ Soportado (homologado en `sifen-test`) |
| 9 | Boleta de venta electrónica | — | 🗺️ En el roadmap |
| 10 | Boleta RESIMPLE | — | 🗺️ En el roadmap |

> **Nota sobre los tipos 2, 3 y 8** (Factura de Exportación, Factura de Importación y Comprobante
> de Retención): figuran en el Manual Técnico, pero el **XSD de producción del SIFEN los rechaza**
> (no están habilitados por la DNIT), por lo que ninguna librería del ecosistema puede emitirlos
> actualmente. La enumeración `TimbTiDE` los conserva para poder identificarlos al deserializar.

Podés usar la enumeración `TimbTiDE` para referenciar estos tipos:

```php
use IonysDev\Pkuatia\Core\Constants\TimbTiDE;

TimbTiDE::Factura->value; // 1
TimbTiDE::NotaDeCredito->value; // 5
```

## 📁 Estructura del proyecto

```
pkuatia/
├── src/                      # Código de la librería (PSR-4)
│   ├── Resources/codigos/    # Catálogos del SIFEN: validaciones, respuestas, elementos y campos
│   └── Resources/xsd/        # XSD de producción del SIFEN (validación sin red)
├── bin/pkuatia               # Herramienta de línea de comandos (lógica en src/Cli)
├── docs/recetas/             # Recetas ejecutables: la fuente de los ejemplos de este README
├── docs/PUBLICAR.md          # Guía Packagist (mantenedores)
├── tools/                    # Generadores de catálogos, sincronización del README, anonimizador y cobertura
├── tests/Unit/               # Suite PHPUnit (offline, sin certificado)
├── test/                     # Smoke test y scripts de consulta de ejemplo
├── .github/workflows/        # CI (PHP 8.1–8.4, 8.5 experimental)
├── AGENTS.md                 # Guía para agentes de IA (viaja en el paquete)
├── CLAUDE.md                 # Importa AGENTS.md para Claude Code
├── .cursor/rules/pkuatia.mdc # Regla de Cursor que remite a AGENTS.md
├── phpunit.xml.dist
├── phpstan.neon.dist
└── composer.json
```

El paquete de Composer lleva `src/`, `bin/`, el README, `AGENTS.md`, el CHANGELOG, la licencia y `composer.json`;
`docs/`, `tools/`, las pruebas, `CLAUDE.md` y `.cursor/` se quedan en el repositorio.

## 🤝 Contribución

Las contribuciones son bienvenidas. Leé [CONTRIBUTING.md](CONTRIBUTING.md) antes de abrir un PR.

Mantenedores: publicación en Packagist → [docs/PUBLICAR.md](docs/PUBLICAR.md).

## 📝 Licencia

Este proyecto está licenciado bajo la Licencia MIT - ver el archivo [LICENSE](LICENSE) para más detalles.

## 👥 Autores

- **Abilio Mancuello Petters** - [abiliomp@ionys.com.py](mailto:abiliomp@ionys.com.py)
- **Gabriel Gauto** - [ggauto@ionys.com.py](mailto:ggauto@ionys.com.py)

---

## 🔗 Enlaces útiles

- [Documentos técnicos para desarrollo del software](https://www.dnit.gov.py/web/e-kuatia/documentacion-tecnica)
- [Portal del Contribuyente DNIT - Marangatu](https://marangatu.set.gov.py/)
- [Documentación del SIFEN](https://www.dnit.gov.py/web/e-kuatia)
- [ekuat-ia: documentación del SIFEN para agentes de IA](https://github.com/abiliomp/ekuat-ia)

---

**Desarrollado especialmente para la comunidad de desarrolladores paraguayos**
