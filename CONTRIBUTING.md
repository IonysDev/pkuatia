# Contribuir a PKuatia

Gracias por interesarte en mejorar la librería. Este documento resume el flujo de trabajo, cómo ejecutar las
verificaciones locales y las convenciones del proyecto.

## Antes de abrir un PR

1. **Rama:** creá una rama desde `dev` (o `main` si `dev` ya fue mergeada).
2. **Alcance:** un PR por tema lógico (bugfix, feature, docs, tests).
3. **Sin secretos:** nunca commitear certificados (`.p12`, `.pem`, `.pfx`), passphrases, CSC reales ni rutas
   personales (OneDrive, etc.). Tampoco datos de personas reales: los RUC, cédulas y nombres de los tests y de la
   documentación son inventados.
4. **API pública:** no eliminar ni cambiar firmas públicas sin justificación. Las ampliaciones compatibles
   (`int` → `int|Enum`, parámetros opcionales al final, métodos nuevos) están bien. Un nombre con errata se corrige
   con un alias nuevo y el viejo queda `@deprecated`; si solo difiere en mayúsculas, se corrige la declaración (PHP no
   distingue mayúsculas en los nombres de método, así que la grafía vieja sigue funcionando).
5. **Verificaciones locales** (ver [Pruebas](#pruebas)): deben quedar en verde.

## Flujo de Pull Request

1. Fork del repositorio (o rama en el repo si tenés permisos).
2. `git checkout -b tipo/descripcion-corta` (ej. `fix/signhelper-mensaje`, `docs/ejemplo-nc`).
3. Implementá el cambio con el menor diff razonable.
4. Actualizá `CHANGELOG.md` bajo la versión en curso (`## [x.y.z] — No publicado`) si el cambio es notable para
   consumidores.
5. Push y abrí el PR hacia `dev` (o `main` según acuerde el mantenedor).
6. El CI debe pasar: lint, estilo, PHPUnit, PHPStan, `composer validate` y `composer audit` en PHP 8.1, 8.2, 8.3 y
   8.4; PHP 8.5 corre como experimental y no bloquea. La cobertura de líneas se mide en el job de 8.3 contra el
   umbral de `.github/workflows/ci.yml`.

## Estilo de código

- **PSR-12 con cuatro espacios**, aplicado por php-cs-fixer con `.php-cs-fixer.dist.php` (solo reglas sin cambio
  semántico) y `.editorconfig`. Antes de abrir el PR: `composer cs-check`; para corregir: `composer cs-fix`.
- **Finales de línea:** git los normaliza a LF en el repositorio (`.gitattributes`, `text=auto`). Ni el fixer ni
  `.editorconfig` los tocan. En Windows con `core.autocrlf=true` la copia de trabajo mezcla CRLF y LF y
  `composer cs-check` marca los archivos CRLF aunque estén bien formateados (el fixer fija un único final de línea
  por corrida): corré el fixer con `PKUATIA_CS_EOL=crlf` sobre los archivos CRLF y sin la variable sobre los LF, o
  trabajá con una copia en LF. En el CI (Linux) funciona tal cual.
- **`git blame`:** el commit de reindentación de 0.3.1 está en `.git-blame-ignore-revs`; GitHub lo aplica solo y en
  local basta una vez: `git config blame.ignoreRevsFile .git-blame-ignore-revs`.
- Comentarios solo para lógica de negocio o detalles no obvios (SIFEN, OpenSSL legacy, etc.). Los docblocks van en
  castellano y deben coincidir con la firma nativa (PHPStan los verifica).
- Literales del SIFEN: respetar mayúsculas, acentos y guiones **exactamente** como exige el XSD de producción (un
  carácter distinto → rechazo del WS).
- Setters duales `int|Enum`: la descripción string debe obtenerse con `->getDescription()` /
  `::getDescriptionFromValue()`, nunca asignar el enum a una propiedad `string`. Los enums de códigos del MT usan el
  trait `EnumDescripcion`.
- Montos y cantidades decimales viajan como cadenas BCMath (`"1500.50"`), nunca como `float`; los setters que los
  reciben aceptan `int|string`.

## Commits

Convención acordada en el proyecto: **Conventional Commits en español**, con cuerpo en bullets cuando el cambio lo
amerite. Ejemplos:

- `feat(Sifen): agregar SetSoapClientFactory para pruebas`
- `fix(RRetEnviEventoDe): parsear múltiples gResProcEVe en XML`
- `test: regresión del sobrefirmado en SignHelperTest`
- `docs: ejemplo de FE contado en README`

## Pruebas

Requisitos: PHP ≥ 8.1, extensiones `soap`, `dom`, `openssl`, `zip`, `bcmath`, `mbstring`; dependencias instaladas con
`composer install`. Para la cobertura, xdebug o pcov.

```bash
# Lint de sintaxis (Linux/macOS; en Windows, php -l archivo por archivo o confiar en el CI)
find src test tests tools docs/recetas -name '*.php' -print0 | xargs -0 -n1 php -l
php -l bin/pkuatia

# Suite PHPUnit (tests/Unit/)
composer test

# Análisis estático: nivel 3 + reglas de obsolescencia, con baseline
composer phpstan

# Estilo
composer cs-check        # informa
composer cs-fix          # corrige

# Cobertura de líneas (el CI exige el umbral de ci.yml en PHP 8.3)
XDEBUG_MODE=coverage vendor/bin/phpunit --coverage-clover build/clover.xml
php tools/cobertura-minima.php build/clover.xml 75

# Smoke test manual (no corre en el CI desde 0.3.1: PHPUnit cubre lo mismo)
php test/SmokeTest.php
```

### PHPStan y la baseline

`phpstan-baseline.neon` no es un cajón de errores ignorados: cada entrada tiene una justificación en el plan de la
fase que la agregó (hoy, `docs/evaluacion-2026-10-02/PLAN-FASE-D.md`, bitácora de D9 y D10) con una de tres
etiquetas: **sin runtime** (`isset`/`??` sobre una propiedad tipada no anulable, que la librería usa para distinguir
"no informado"), **API** (corregirlo exige cambiar una firma pública: queda para una versión mayor) o **deprecado a
propósito** (código propio que sigue poblando o leyendo miembros obsoletos por compatibilidad). Un PR no agrega
entradas a la baseline salvo que las justifique en su descripción, y nunca para esconder un error de runtime.

### Tests que dependen de `docs/sifen-ai`

Cuatro clases de tests comparan lo versionado con [ekuat-ia](https://github.com/abiliomp/ekuat-ia), el repositorio
de documentación del SIFEN del que salen los catálogos y con el que se comparan los XSD y las capturas. Buscan su clon
en `docs/sifen-ai` (carpeta ignorada por git) y, si no está, **omiten** la parte que lo necesita; el resto de cada
clase corre siempre. En el CI no hay clon, así que esa parte no corre allí: se corre en local antes de cada release
([docs/PUBLICAR.md](docs/PUBLICAR.md#antes-de-publicar)).

| Clase | Qué compara con ekuat-ia | Qué se omite sin el clon | Si falla |
|---|---|---|---|
| `XsdResourcesTest` | Los 11 XSD de `src/Resources/xsd/` con los de `04-schemas-xsd/validacion-local/`, sin contar los finales de línea. | `testLasCopiasCoincidenConEkuatIa` | Copiar de nuevo los XSD desde `validacion-local/` (ver "Mantenimiento" en [src/Resources/xsd/README.md](src/Resources/xsd/README.md#mantenimiento)). |
| `CatalogosSincroniaTest` | Los catálogos que escribe `tools/generar-catalogos.php` (`validaciones-de`, `validaciones-evento`, `respuestas-ws`, `elementos-de` y `elementos-evento`), regenerados en memoria desde el clon, con los de `src/Resources/codigos/`; también cuántas entradas da el generador y que cada fila de las tablas de campos de eventos esté en el catálogo o en sus diferencias. | Toda la clase (se omite en `setUp()`). | `php tools/generar-catalogos.php` y revisar el diff antes de commitear; después, `php tools/generar-catalogo-campos.php`, porque `campos.php` se arma con `elementos-de.php` y `elementos-evento.php`. Si lo que cambió es la cantidad de entradas, actualizar las cuentas de `testElGeneradorCuentaLoEsperado`, con el commit de ekuat-ia que las explica en el comentario. |
| `RespuestasWsSincroniaTest` | Las capturas de `tests/Resources/sifen/respuestas-ws/` con las de `06-ejemplos/respuestas-ws/`: el mismo conjunto de archivos y el mismo contenido, sin contar los finales de línea. | `testLasCopiasCoincidenConEkuatIa` | Copiar de nuevo desde ekuat-ia. Una carpeta de capturas que el clon todavía no tiene deja el test incompleto, no rojo, hasta que ekuat-ia la commitee. |
| `CatalogoCamposSincroniaTest` | Los comentarios de las propiedades de `src/Core/Fields` (ID, longitud y ocurrencia) con las tablas de campos del MT de ekuat-ia. | `testLosComentariosCoincidenConLasTablasDelMtDeEkuatIa`; los demás tests de la clase corren siempre, también en el CI. | `php tools/generar-catalogo-campos.php` lista cada comentario que no coincide, con el que propone, y no escribe nada: corregir los comentarios y volver a correrlo para regenerar `campos.php`. |

Para correrlos, cloná ekuat-ia en `docs/sifen-ai`, ponelo en el commit que citan los catálogos (ver abajo) y corré la
suite completa:

```bash
git clone https://github.com/abiliomp/ekuat-ia docs/sifen-ai
composer test
```

La corrida vale si el resumen de PHPUnit no informa tests omitidos (`Skipped`) ni incompletos (`Incomplete`):
cualquiera de los dos quiere decir que una parte de estos tests no corrió.

#### En qué commit de ekuat-ia

Los catálogos citan en su cabecera el commit de ekuat-ia del que salieron: `tools/generar-catalogos.php` escribe
`// ekuat-ia @ <commit>` en cada uno, y es el mismo en todos. Los tests comparan contra lo que haya en el clon, así que
el resultado que vale es el de ese commit:

```bash
grep -h "ekuat-ia @" src/Resources/codigos/*.php   # el commit que citan los catálogos
git -C docs/sifen-ai fetch                         # si el clon ya existía
git -C docs/sifen-ai checkout <commit>
git -C docs/sifen-ai log -1 --oneline              # dónde quedó el clon
```

**Ese commit puede no estar todavía en GitHub.** ekuat-ia es un repositorio aparte, que se publica a su propio ritmo,
y los catálogos pueden salir de un commit que todavía no se publicó. Entonces `checkout` responde
`pathspec '<commit>' did not match any file(s) known to git` y el clon se queda en el último commit publicado. Los
tests corren igual contra ese commit, pero lo que haya cambiado en ekuat-ia entre los dos puede fallar sin que sea un
defecto de PKuatia: catálogos regenerados que no coinciden, cuentas distintas en `testElGeneradorCuentaLoEsperado` o
un archivo de capturas distinto. Esas fallas no se corrigen regenerando ni copiando desde el commit publicado: los
catálogos, los XSD y las capturas volverían atrás. La corrida completa, sin omitidos ni fallas, la hace el mantenedor
antes de cada release, con el clon en el commit citado.

### Capturas reales del SIFEN

Las respuestas reales de `tests/Resources/sifen/respuestas-ws/` salen del ambiente de pruebas del SIFEN
(`sifen-test`) y se indexan también en ekuat-ia (`06-ejemplos/respuestas-ws/`). El flujo:

1. **Grabar.** Requiere un certificado habilitado por la DNIT, así que lo hace el mantenedor con un harness privado
   que llama al SIFEN con `Sifen::SetSoapClientFactory()` y guarda cada solicitud y respuesta cruda
   (`__getLastRequest()`/`__getLastResponse()`) en una carpeta por fecha, con un `meta.json` de resumen.
2. **Anonimizar** con la herramienta versionada:
   `php tools/anonimizar-capturas.php --dir=<capturas> --out=<destino> --mapa=<mapa.json>`. El mapa de valores
   reales → ficticios (RUC y DV del emisor y del receptor, razón social, direcciones, teléfonos, correos, números de
   casa) vive **fuera del repositorio**; `tools/anonimizar-capturas.mapa.ejemplo.json` muestra su forma con valores
   inventados. La herramienta reemplaza además los CDC (con el dígito verificador recalculado), el timbrado, el
   certificado, la firma, los digests y los hashes del QR por marcadores, también dentro del `xContenDE` escapado, y
   sale con 1 si alguna cadena sensible del mapa sigue presente. Su lógica está en `tools/AnonimizadorCapturas.php`
   (test `AnonimizadorCapturasTest`).
3. **Archivar.** Copiar la salida a `tests/Resources/sifen/respuestas-ws/<fecha>/` y a
   `ekuat-ia/06-ejemplos/respuestas-ws/<fecha>/`, indexarla en el README de esa carpeta y correr los tests de
   sincronía (ver arriba). Revisar el diff a mano antes de commitear: ningún dato real puede entrar al repositorio.

Si tenés una captura que aporta un caso nuevo y no podés grabarla, abrí un issue describiéndolo y coordinamos cómo
incorporarla.

### Auditoría de la API pública

Tras cambios en `src/`, conviene comprobar que no se haya removido API pública:

```bash
git diff main -- src/ | grep "^-.*public "
```

Cada remoción o cambio de una firma pública debe estar justificado en el PR (una grafía corregida solo en
mayúsculas o un parámetro opcional nuevo al final no cuentan como remoción).

### Qué no va en el repo

- Pruebas que dependan del harness privado, certificados reales o la red (las integraciones online van en un proyecto
  aparte).
- Datos de timbrado/RUC de producción en tests o documentación versionada.

## Publicar releases

Los pasos de Packagist y etiquetado SemVer son manuales del mantenedor, incluida la corrida local de los tests de
sincronía con ekuat-ia antes del PR a `main`: ver [docs/PUBLICAR.md](docs/PUBLICAR.md).

## Seguridad

Las vulnerabilidades se reportan en privado: ver [SECURITY.md](SECURITY.md).

## Dudas

Para cambios de contrato SOAP o literales SIFEN, verificar contra el XSD de producción antes de modificar `Constants`
o rutas WSDL. Ante duda, abrí un issue describiendo el caso de uso.
