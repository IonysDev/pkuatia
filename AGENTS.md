# PKuatia — guía para agentes de IA

PKuatia es la librería PHP de IonysDev para el SIFEN (e-Kuatia), la facturación electrónica de Paraguay. Arma, firma,
valida y envía documentos y eventos según el Manual Técnico v150 (MT) y los XSD de producción. Esta guía tiene dos
partes: [Usar PKuatia](#1-usar-pkuatia), para el agente de quien integra la librería, y
[Trabajar en el repositorio](#2-trabajar-en-el-repositorio), para el que la corrige o la amplía.

Viaja en el paquete de Composer: en un proyecto que instala la librería está en `vendor/ionysdev/pkuatia/AGENTS.md`,
junto con el README (`vendor/ionysdev/pkuatia/README.md`), los catálogos de `src/Resources/codigos/` y la herramienta
`vendor/bin/pkuatia`. Las recetas (`docs/recetas/`), `tests/` y `tools/` no viajan: los enlaces relativos de esta guía
funcionan en el repositorio y en GitHub (https://github.com/IonysDev/pkuatia), que es donde se leen.

No inventes campos, códigos, métodos ni rutas: si un nombre no está en el XSD de producción, en el MT o en `src/`, no
existe. Partí de una receta o de una captura real del SIFEN antes de armar una estructura nueva.

## 1. Usar PKuatia

### Flujo de un documento

`Sifen::Init()` → builder → `addItem()` por ítem → `calcTotSub()` → `facturaToRDE()` (o el `*ToRDE()` del tipo) →
`Sifen::FirmarDE()` → `Sifen::EnviarDE()` → leer el resultado: `esAprobado()` (el código de aprobación es `0260`;
cuenta también el aprobado con observación) o `getMotivos()`.

```php
use IonysDev\Pkuatia\Core\Constants\CamCondOpe;
use IonysDev\Pkuatia\Core\DocumentosElectronicos\Factura;
use IonysDev\Pkuatia\Sifen;

Sifen::Init($config); // una vez por proceso; $config: ambiente, certificado y CSC (README, "Configuración")

$factura = new Factura(CamCondOpe::Contado);
// setTimbrado(), setFechaEmision(), setEmisor(), setReceptor(), setTipoDeTransaccion()…, con argumentos con nombre
// addItem() por ítem, con los montos como texto
$factura->calcTotSub(0); // después del último addItem(); 0 = los decimales de PYG
// addPago()

$xmlFirmado = Sifen::FirmarDE($factura->facturaToRDE(), $ahora); // $ahora: la hora de Asunción
$respuesta = Sifen::EnviarDE($xmlFirmado);
if ($respuesta->esAprobado()) {
    echo $respuesta->getCdc() . ' ' . $respuesta->getProtocolo() . "\n"; // guardalos con el XML firmado
} else {
    foreach ($respuesta->getMotivos() as $motivo) {
        echo $motivo->getCodigo() . ' ' . $motivo->getMensaje() . "\n"; // ver "Autocorregir un rechazo"
    }
}
```

La factura al contado completa es la receta [docs/recetas/01-fe-contado.php](docs/recetas/01-fe-contado.php). Los
demás tipos cambian el builder y la conversión:

| Documento | Builder | Conversión |
|---|---|---|
| Factura | `Factura` | `facturaToRDE()` |
| Nota de crédito | `NotaDeCredito` | `notaDeCreditoToRDE()` |
| Nota de débito | `NotaDeDebito` | `notaDeDebitoToRDE()` |
| Nota de remisión (sin totales ni pagos: no lleva `calcTotSub()`) | `NotaDeRemision` | `notaDeRemisionToRDE()` |
| Autofactura | `Autofactura` | `autofacturaToRDE()` |

- Los rechazos del SIFEN no son excepciones: llegan en la respuesta (`esRechazado()`, `getMotivos()`). Las excepciones
  (todas implementan `PkuatiaExceptionInterface`) son para lo que impide enviar o leer: configuración, certificado,
  datos inválidos en un setter (`ValidacionException`, `CampoInvalidoException`), transporte (`TransporteException`) y
  SIFEN saturado (`SifenNoDisponibleException`: reintentar más tarde).
- Eventos: un método por evento en `Sifen` (`CancelarDE()`, `InutilizarNumeros()`, `NotificarRecepcionDE()`,
  `ConformarDE()`, `DisconformarDE()`, `DesconocerDE()`, `NominarFE()`, `ActualizarDatosTransporte()`, y
  `RegistrarEvento()` para varios en un sobre). Devuelven un resultado por evento (`getResultados()`; `0600` es el
  evento registrado). Los del receptor (notificación, conformidad, disconformidad, desconocimiento) se firman con el
  certificado del receptor: con el del emisor, el SIFEN responde 0143.
- Consultas: `Sifen::ConsultarRUC()` (el RUC sin DV) y `Sifen::ConsultarDE()` (por CDC; `fueEncontrado()` es 0422).

### Reglas duras

- **Montos y cantidades como texto con punto decimal** (`'100000'`, `'165.55'`), nunca `float`: la librería calcula
  con BCMath.
- **Enums antes que enteros.** Los parámetros `int|Enum` aceptan los dos, pero el caso del enum lleva el literal exacto
  del XSD y no admite un código inexistente: `CamIVATasaIVA::IVA10`, no `10`.
- **`codUnidadMedida: 77` es la unidad (UNI)** de `src/Resources/xsd/Unidades_Medida_v141.xsd`.
- **Decimales de la moneda:** el `precisionMoneda` de `addItem()` y el de `calcTotSub()` son los decimales de la moneda
  de la operación, iguales en todo el documento: `0` para PYG, `2` para USD.
- **Argumentos con nombre** en `setEmisor()`, `setReceptor()`, `addItem()` y los demás métodos largos: tienen muchos
  parámetros que se pasan en `null` y el orden se confunde fácil.
- **Hora de Asunción** (`Constants::SIFEN_TIMEZONE`): la fecha de emisión y la de firma, con
  `new \DateTime('now', new \DateTimeZone('America/Asuncion'))`. La librería no convierte las fechas que recibe; una
  firma posterior a la hora del SIFEN se rechaza con 1004.
- **`calcTotSub()` después del último `addItem()`.** Sin él, `facturaToRDE()` y los demás lanzan
  `CampoInvalidoException` con el campo F001.
- **No informar `dInfAdic` (J003):** no pases el tercer parámetro de `Sifen::FirmarDE()`. El XSD lo admite, pero el
  SIFEN rechaza el DE con 2503 (verificado en `sifen-test` el 13/10/2026).
- **No informar `dCilin` (E786):** no uses `GVehNuevo::setDCilin()`. El XSD de producción le pone el patrón `/d` y el
  SIFEN lo aplica tal cual: rechaza cualquier cilindrada con 0160 (13/10/2026).
- **Monedas que no se pueden usar:** ANG, BMD, FKP, KYD, MXV, SBD, TMT, TTD, UYI, XCD, XBA, XBB, XBC, XTS y XXX. Su
  nombre ISO tiene más de los 20 caracteres que admite la descripción; la librería la recorta, pero el SIFEN rechazó el
  recorte con 1206 (con ANG, el 11/10/2026) y no se conoce una descripción que acepte. El validador lo avisa.
- **Obligaciones afectadas (`addObligacionAfectada()`, D030): no más de 11**, el tope de la NT-018. El XSD de
  producción y la librería aceptan 12 (`GOpeCom::MAX_OBLIGACIONES_AFECTADAS`); se documenta el tope menor.
- **Tasa de solicitudes:** `$config->wsdlCacheEnabled = true` y nada de reintentos en un bucle inmediato: ante un
  exceso, el SIFEN bloquea al RUC por un rato. En `sifen-test`, un 0160 sobre un XML que `Sifen::ValidarXSD()` da por
  válido suele ser el ambiente degradado: se reintenta al minuto, consultando antes el CDC (ver abajo).
- **Lote:** `Sifen::EnviarLoteDE()` con hasta 50 rDE firmados, del mismo tipo y del mismo RUC emisor, sin CDC
  repetidos. El resultado se consulta recién 10 minutos después del 0300 y cada 10 mientras dé 0361 (guía de mejores
  prácticas de la DNIT, §3.4): `Sifen::EsperarResultadoLote()` ya lo hace
  (`Constants::ESPERA_MINIMA_CONSULTA_LOTE_SEG`).
- **Cancelación en `sifen-test`:** esperá 3 minutos desde la aprobación. El reloj de recepción del ambiente de pruebas
  va adelantado y una cancelación inmediata recibe 4009.
- **xmlseclibs y la versión de PHP:** en PHP 8.3.13 o posterior, Composer instala xmlseclibs 5.0.3. En PHP 8.1 y 8.2
  usa la 4.0.2, que no se instala sin ignorar el aviso `PKSA-8t27-w1tz-x58n` en el `composer.json` del proyecto. Con
  xmlseclibs 5 en PHP 8.3.0 a 8.3.12, firmar lanza `FirmaException` (un error de PHP, GH-16149): se corrige
  actualizando PHP, no el documento. Detalle en el README, "xmlseclibs según la versión de PHP".

### Autocorregir un rechazo

1. Cada motivo de `getMotivos()` trae `getCodigo()`, `getMensaje()` y `getInfoValidacion()` (campo del MT, regla y
   método de PKuatia).
2. Del código al campo y al método: `vendor/bin/pkuatia codigo 1309` (con `--json` para leerlo sin PHP) o
   `CatalogoValidaciones::describir()`. Dice que 1309 es D207 (`dDVRec`) y que se corrige con `setReceptor()`.
3. Del campo a la clase: `vendor/bin/pkuatia campo D207` o `CatalogoCampos::porId()`: elemento, clase, setter, enum,
   longitud y ocurrencia.
4. Antes de reenviar, sin red: `validarReglas()` sobre el builder y `Sifen::ValidarXSD()` sobre el XML firmado (para
   eventos, `Sifen::ValidarEvento()`). La receta [docs/recetas/22-leer-rechazo.php](docs/recetas/22-leer-rechazo.php)
   hace el recorrido completo.
5. **Reenvío.** El SIFEN no guarda un DE rechazado: una consulta por su CDC devuelve 0420.
   - Si la corrección **no altera el CDC**, se reenvía con el mismo CDC, las veces que haga falta (según la
     documentación; falta confirmarlo en `sifen-test`). El CDC se forma con
     el tipo de documento, el RUC y el DV del emisor, el establecimiento, el punto de expedición, el número, el tipo de
     contribuyente, la fecha de emisión, el tipo de emisión y el código de seguridad (B004), que cada builder nuevo
     genera al azar: para conservar el CDC hay que conservar también ese código.
   - Si la corrección **altera el CDC**, el número se inutiliza (`Sifen::InutilizarNumeros()`) y se emite un DE nuevo,
     con un CDC nuevo.
   - **Ante un timeout** o una respuesta perdida, nunca reenviar sin consultar antes el CDC: 0422 es que ya está
     aprobado (no se reenvía) y 0420, que no lo está.

```php
use IonysDev\Pkuatia\Core\Constants\CamCondOpe;
use IonysDev\Pkuatia\Core\DocumentosElectronicos\Factura;
use IonysDev\Pkuatia\Sifen;

$rde = $factura->facturaToRDE();
$cdc = $rde->getDE()->getId(); // el CDC existe antes de enviar
$codigoDeSeguridad = $factura->gOpeDE->getDCodSeg(); // guardalo con el CDC y el XML firmado

// La corrección no toca los datos del CDC: un builder nuevo con el mismo código de seguridad da el mismo CDC.
$corregida = new Factura(CamCondOpe::Contado);
$corregida->gOpeDE->setDCodSeg($codigoDeSeguridad);
// … los mismos datos, con la corrección …

// Timeout: consultar antes de reenviar.
if (Sifen::ConsultarDE($cdc)->fueEncontrado()) {
    echo "0422: ya está aprobado, no se reenvía\n";
}
```

### Nombres: del elemento del XML al método

Cada elemento del XSD se informa en la clase de su grupo con `set` + el nombre del elemento con la primera letra en
mayúscula, y se lee con `get`: `dDVRec` es `GDatRec::setDDVRec()` y `GDatRec::getDDVRec()`, y la propiedad se llama
como el elemento. Los builders agrupan esos setters en métodos de más alto nivel (`setReceptor()`), que es lo que
conviene usar; el catálogo de campos dice qué método del builder carga cada campo. Estas son todas las excepciones a la
regla (`CatalogoCampos::excepcionesDeNombres()`, con el motivo de cada una):

| Campo del MT | Elemento | Clase | Propiedad · setter · getter |
|---|---|---|---|
| `B001` | `gOpeDE` | `DE` | `$gOpeDe` · `setGOpeDe()` · `getGOpeDE()` |
| `E001` | `gDtipDE` | `DE` | `$gDtipDe` · `setGDtipDe()` · `getGDtipDE()` |
| `A002` | `Id` | `DE` | `$id` · `setId()` · `getId()` |
| `GEC003` | `mOtEve` | `RGeVeCan` | `$mOtEve` · `setMotEve()` · `getMotEve()` |
| `GEI008` | `mOtEve` | `RGeVeInu` | `$mOtEve` · `setMotEve()` · `getMotEve()` |
| `GDI004` | `mOtEve` | `RGeVeDisconf` | `$mOtEve` · `setMotEve()` · `getMotEve()` |
| `GED011` | `mOtEve` | `RGeVeDescon` | `$mOtEve` · `setMotEve()` · `getMotEve()` |
| `GET005` | `dDesDepEnt` | `RGeVeTr` | `$dDesDepEnt` · sin setter · `getDDesDepEnt()` |
| `GET007` | `dDesDisEnt` | `RGeVeTr` | `$dDesDisEnt` · sin setter · `getDDesDisEnt()` |
| `GET009` | `dDesCiuEnt` | `RGeVeTr` | `$dDesCiuEnt` · sin setter · `getDDesCiuEnt()` |
| `GET020` | `dDTipIDTrans` | `RGeVeTr` | `$dDTipIDTrans` · sin setter · `getDDTipIDTrans()` |
| `GET023` | `dDesTipTrans` | `RGeVeTr` | `$dDesTipTrans` · sin setter · `getDDesTipTrans()` |
| `GET025` | `dDesModTrans` | `RGeVeTr` | `$dDesModTrans` · sin setter · `getDDesModTrans()` |
| `GENFE001` | `rGEveNom` | `GGroupTiEvt` | `$rGeVeNom` · `setRGeVeNom()` · `getRGeVeNom()` |
| `GENFE002` | `Id` | `RGEveNom` | `$id` · `setId()` · `getId()` |
| `GENFE003` | `mOtEve` | `RGEveNom` | `$mOtEve` · `setMotEve()` · `getMotEve()` |
| `GDE002` | `rEve` | `RGesEve` | `$REve` · `setREve()` · `getREve()` |

Los seis "sin setter" de `RGeVeTr` son descripciones que la clase calcula del código. PHP no distingue mayúsculas en los
nombres de método, así que `setGOpeDE()` también funciona; en las propiedades sí las distingue.

### Enums

Los enums están en `src/Core/Constants/`. `vendor/bin/pkuatia campo E731` (o `CatalogoCampos::porId()` y su
`getEnum()`) dice qué enum acepta un campo, y `CamIVAAfecIVA::cases()` lista sus casos. Los nombres de los casos no
siempre se adivinan; los del flujo de un documento:

| Enum | Casos |
|---|---|
| `CamCondOpe` | `Contado`, `Credito` |
| `CamIVAAfecIVA` | `Gravado`, `Exonerado`, `Exento`, `GravadoParcial` |
| `CamIVATasaIVA` | `IVA10`, `IVA5`, `ExentoExonerado` (no hay un caso para el 0 %: es este) |
| `RecTiOpe` | `B2B`, `B2C`, `B2G`, `B2F` |
| `RecNat` | `Contribuyente`, `NoContribuyente` |
| `EmisRecTipCont` | `PersonaFisica`, `PersonaJuridica` |
| `TipIDRec` | `CedulaParaguaya`, `Pasaporte`, `CedulaExtranjera`, `CarnetDeResidencia`, `Innominado`, `TajetaDiplomatica` (así, sin la r), `Otro` |
| `CamFEIndPres` | `Presencial`, `Electronica`, `Telemarketing`, `ADomicilio`, `Bancaria`, `CiclicaOSuscripcion`, `Otro` |
| `OpeComTipTrans` | `VentaMercaderia`, `PrestacionServicios`, `MixtoMercaderiaServicios`, `CompraProductos`, `CompraServicios` y 8 más |
| `PaConEIniTiPago` | `Efectivo`, `Cheque`, `TarjetaCredito`, `TarjetaDebito`, `Transferencia` y 17 más |
| `MotEmi` (NC y ND) | `DevolucionYAjustePrecio`, `Devolucion`, `Descuento`, `Bonificacion`, `CreditoIncobrable`, `RecuperoDeCosto`, `RecuperoDeGasto`, `AjusteDePrecio` |
| `TimbTiDE` | `Factura`, `Autofactura`, `NotaDeCredito`, `NotaDeDebito`, `NotaDeRemision` y 5 más, que solo sirven para leer |

### Lo que PKuatia no hace

- **KuDE:** no genera la representación gráfica (el PDF). Sí genera el enlace del código QR que el KuDE imprime.
- **Boletas (tipos 9 y 10):** no hay builder; `TimbTiDE` las reconoce solo al leer. Los tipos 2, 3 y 8 figuran en el
  MT, pero el XSD de producción los rechaza.
- **DTOs:** no hay `fromArray()` ni `fromJson()`; los documentos se arman con los builders.

### Dónde está cada caso

- [docs/recetas/README.md](docs/recetas/README.md): 22 recetas ejecutables sin red, una por caso de uso (cada tipo de
  documento, cada evento, el lote, las consultas, validar antes de enviar y leer un rechazo). El código entre
  `// receta:inicio` y `// receta:fin` es el de producción.
- [README.md](README.md): los mismos ejemplos, más la configuración, la validación, las excepciones que conviene
  capturar y las recomendaciones para producción.
- `src/Resources/codigos/`: los catálogos del SIFEN (validaciones, respuestas, elementos y campos), que se consultan con
  `CatalogoValidaciones` y `CatalogoCampos`, o con `vendor/bin/pkuatia` y `--json`.

## 2. Trabajar en el repositorio

### Comandos

```bash
composer install
composer test        # PHPUnit: tests/Unit, con las recetas y los doc-tests del README y de esta guía
composer phpstan     # nivel 3 con baseline justificada
composer cs-check    # estilo (php-cs-fixer); composer cs-fix lo corrige
php tools/sincronizar-readme.php --comprobar   # los ejemplos del README coinciden con las recetas
```

- **Windows y finales de línea:** con `core.autocrlf=true`, la copia de trabajo mezcla CRLF y LF, y `composer cs-check`
  marca los archivos CRLF aunque estén bien. Corré el fixer con `PKUATIA_CS_EOL=crlf` sobre los archivos CRLF y sin la
  variable sobre los LF; en el CI (Linux) funciona tal cual ([CONTRIBUTING.md](CONTRIBUTING.md)). Un archivo nuevo
  sigue el final de línea de la copia de trabajo: comprobalo con `git ls-files --eol`. `bin/pkuatia` va siempre en LF.
- Los tests de sincronía con ekuat-ia (XSD, catálogos, capturas y comentarios contra el MT) omiten esa parte sin su
  clon local, también en el CI: cuáles son, cómo correrlos y en qué commit de ekuat-ia, en
  [CONTRIBUTING.md](CONTRIBUTING.md#tests-que-dependen-de-docssifen-ai).
- Nada de llamadas al SIFEN desde los tests: `Sifen::SetSoapClientFactory()` con `tests/Support/StubSoapClient.php` o
  `tests/Support/CapturaSoapClient.php`.

### Reglas

- **API aditiva.** Ninguna firma pública se elimina ni cambia. Se permiten clases, métodos, constantes y casos nuevos,
  parámetros opcionales al final y la ampliación `int` → `int|Enum`. Los parámetros no se renombran: los integradores
  usan argumentos con nombre. Una errata se corrige con un alias nuevo y el viejo queda `@deprecated`. Control mínimo:
  `git diff main -- src/ | grep "^-.*public "`; los mantenedores comparan además un volcado de la API por reflexión
  antes y después de cada fase (los scripts api_dump y api_compare, fuera del repositorio).
- **La serialización no cambia sin querer:** un cambio que no busca cambiar el XML no mueve un byte de los documentos
  serializados. Los tests de `tests/Unit/Conformidad/` (XSD de producción) y de `tests/Unit/Deserializacion/` (ida y
  vuelta, también firmado) atrapan buena parte; los mantenedores comparan además, antes y después de cada fase, el XML
  de una línea base de documentos (fuera del repositorio).
- **Tests rojos primero:** cada cambio de comportamiento lleva un test que falla antes y pasa después, con la fuente
  (archivo y línea del XSD, sección del MT, NT o captura) en el docblock y en el commit.
- **Generados:** los catálogos de `src/Resources/codigos/`, salvo `src/Resources/codigos/campos-metodos.php`, se
  regeneran con `php tools/generar-catalogos.php` y `php tools/generar-catalogo-campos.php`, nunca a mano. Los
  ejemplos del README salen de las recetas: se edita la receta y se corre `php tools/sincronizar-readme.php`.
- **Conventional Commits en castellano** (`fix(Sifen): …`, `docs(readme): …`), un commit por tema, `CHANGELOG.md` bajo
  la versión en curso. Sin push, merge, tag ni publicación sin pedido del mantenedor.
- **PHP 8.1:** el CI corre 8.1 a 8.4 (8.5 como experimental), así que nada de sintaxis posterior (para una constante
  dinámica, `constant()`, no `Clase::{$expr}`). Los tests que tocan archivos o procesos tienen que andar en Linux y en
  Windows.

### Minas

- **Literales byte a byte:** el SIFEN compara los literales de las enumeraciones carácter por carácter y uno distinto
  es un 0160. Se copian del XSD (`src/Resources/xsd/`), nunca del PDF del MT ni de memoria: `IVA - Renta` con guion
  ASCII, `Exonerado (Art. 100 - Ley 6380/2019)`, `Gravado parcial (Grav- Exento)`.
- **`gOblAfe`:** el código acepta 12 (`GOpeCom::MAX_OBLIGACIONES_AFECTADAS`, como el XSD) y la documentación dice 11
  (NT-018), por el criterio conservador. No cambies el código sin acordarlo con el mantenedor.
- **`Id` con mayúscula en los eventos:** es un atributo de `rEve` (`src/Resources/xsd/Evento_v150.xsd`) y también va
  con mayúscula en el `rProtDe` de la respuesta; el `gResProcEVe` de la respuesta de eventos trae `id` en minúscula.
- **Orden del XSD:** cada `toDOMElement()` agrega los hijos en el orden de la secuencia del XSD; un elemento nuevo va en
  su lugar (en `rGEveNom`: `iTipIDRec`, `dDTipIDRec`, `dNumIDRec`).
- **Sobrefirmado:** una instancia de `RobRichards\XMLSecLibs\XMLSecurityDSig` firma una sola vez; `SignHelper` crea
  una por firma. Reusarla deja el segundo documento sobrefirmado (con más de una firma o de una referencia). La
  regresión está en `tests/Unit/Helpers/SignHelperTest.php`.
- **Enum → string:** un setter `int|Enum` asigna a la propiedad de la descripción `->getDescription()` o
  `::getDescriptionFromValue()`, nunca el enum (es un `TypeError`). Copiá un setter que ya funcione.
- **Rutas de los WSDL:** las de `Constants` son las que responden; las que publica el MT (`recepcion.wsdl`…) no
  existen. No las "corrijas".
- **ZIP del lote:** el WSDL declara `xDE` como `base64Binary` y `SoapClient` lo codifica solo: se le pasa el ZIP crudo
  (un único `rLoteDE.xml`), nunca codificado a mano.

### Fuentes: orden de autoridad

1. **XSD de producción** (`https://ekuatia.set.gov.py/sifen/xsd/`; copias en `src/Resources/xsd/`): estructura,
   nombres, ocurrencias y literales exactos.
2. **MT v150 con sus Notas Técnicas** (la más nueva gana).
3. **ekuat-ia** ([github.com/abiliomp/ekuat-ia](https://github.com/abiliomp/ekuat-ia)), el repositorio de
   documentación del SIFEN para agentes de donde salen los catálogos; tiene su propio
   [AGENTS.md](https://github.com/abiliomp/ekuat-ia/blob/master/AGENTS.md), con su orden de autoridad y sus reglas de
   edición.

Lo homologado (las capturas de `tests/Resources/sifen/respuestas-ws/`) decide la forma real de una respuesta cuando el
MT es ambiguo. Cuando el XSD y el MT dan restricciones distintas para un campo (longitud, ocurrencia, cantidad), la
**documentación** sigue el criterio conservador: la intersección de las longitudes, obligatorio si alguno lo exige y
el tope menor; las enumeraciones no amplían la longitud. El código sigue aceptando lo que acepta el XSD, salvo que sea
más estricto que los dos: entonces se corrige. `CatalogoCampos` y `pkuatia campo` ya documentan así.

### Secretos y datos

- El certificado, su contraseña, el CSC real y la configuración local viven fuera del repositorio, en un harness
  privado del mantenedor: no se leen, no se copian y no se imprimen. `.gitignore` ignora certificados y claves.
- Los tests, las recetas y la documentación usan datos ficticios: emisor 80000000-5, receptor 80012345-0, timbrado
  12345678 (los de `tests/Support/DocumentoFactory.php` y las recetas). Ningún RUC, timbrado, CDC ni nombre real.
- Las capturas reales del SIFEN se anonimizan con `php tools/anonimizar-capturas.php` antes de entrar al repositorio
  ([CONTRIBUTING.md](CONTRIBUTING.md)).

### Archivos para agentes

Esta guía es la única fuente. `CLAUDE.md` la importa para Claude Code (`@AGENTS.md`) y `.cursor/rules/pkuatia.mdc`, una
regla de Cursor con `alwaysApply: true`, remite a ella; ninguno de los dos viaja en el paquete. Las versiones recientes
de Cursor leen también `AGENTS.md` por su cuenta [PENDIENTE DE VERIFICACIÓN]. Una regla nueva va acá, no en esos dos.
`tests/Unit/Documentacion/AgentsDocTest.php` controla que existan las rutas, las clases, los métodos, los casos, los
scripts y los comandos que nombra esta guía.
