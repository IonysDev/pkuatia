# Recetas

Scripts cortos y ejecutables, uno por caso de uso. Son la fuente de los ejemplos del README de la librería. Se
versionan en el repositorio, pero no viajan en el paquete de Composer (`/docs export-ignore` en `.gitattributes`).

Cada receta tiene una sola región entre `// receta:inicio` y `// receta:fin`. Ese cuerpo es código de producción: se
copia tal cual a un proyecto, cambiando los datos ficticios por los propios. Lo que está fuera de la región solo prepara
el entorno de prueba con `_arranque.php`, que no se copia:

- arma un certificado autofirmado en el directorio temporal (en el repositorio no hay certificados);
- inicializa `Sifen` en ambiente `dev` con el CSC de prueba;
- registra con `Sifen::SetSoapClientFactory()` un cliente SOAP de prueba. Este cliente responde con capturas
  anonimizadas del SIFEN (`tests/Resources/sifen/respuestas-ws`), en el orden que declara la receta. Falla si la
  receta invoca una operación no prevista o deja una sin invocar. También falla si lo que enviaría no valida contra
  el XSD de producción, no tiene una firma válida o rompe una regla verificable sin red que la respuesta no informe.

Ninguna receta toca la red. Los datos son los ficticios de `tests/Support`: RUC 80000000-5, receptor 80012345-0 y
timbrado 12345678.

## Correr

```bash
php docs/recetas/01-fe-contado.php      # una receta: imprime su línea de resultado
vendor/bin/phpunit tests/Unit/Recetas   # todas, cada una en un proceso aparte
```

Hace falta haber corrido `composer install`: el arranque usa las clases de `tests/Support`.

## Índice

| Receta | Caso | Imprime |
|---|---|---|
| `01-fe-contado.php` | Factura al contado: armar, firmar y enviar | `0260 Aprobado` |
| `02-fe-credito-cuotas.php` | Factura a crédito en dos cuotas, B2C con cédula | `0260 Aprobado (2 cuotas)` |
| `03-fe-moneda-extranjera.php` | Factura en USD con tipo de cambio global | `0260 Aprobado (USD 331.1)` |
| `04-fe-iva-mixto-descuento.php` | Ítems exento, 5 % y 10 % con descuento | `0260 Aprobado (total 192000)` |
| `05-nota-de-credito.php` | Nota de crédito por devolución, con documento asociado | `0260 Aprobado` |
| `06-nota-de-debito.php` | Nota de débito por ajuste de precio | `0260 Aprobado` |
| `07-nota-de-remision.php` | Nota de remisión con transporte propio | `0260 Aprobado` |
| `08-autofactura.php` | Autofactura con constancia de no contribuyente | `0260 Aprobado` |
| `09-lote.php` | Lote con `EnviarLoteDE` y `EsperarResultadoLote` | `0300 lote encolado; 0362 a los 600 s: 2 de 2 aprobados` |
| `10-cancelacion.php` | Cancelación (`CancelarDE`) | `0600 Aprobado` |
| `11-inutilizacion.php` | Inutilización de números (`InutilizarNumeros`) | `0600 Aprobado` |
| `12-notificacion-recepcion.php` | Notificación de recepción (`NotificarRecepcionDE`) | `0600 Aprobado` |
| `13-conformidad.php` | Conformidad (`ConformarDE`) | `0600 Aprobado` |
| `14-disconformidad.php` | Disconformidad (`DisconformarDE`) | `0600 Aprobado` |
| `15-desconocimiento.php` | Desconocimiento (`DesconocerDE`) | `0600 Aprobado` |
| `16-nominacion.php` | Nominación de una factura innominada (`NominarFE`) | `0600 Aprobado` |
| `17-actualizacion-transporte.php` | Actualización de transporte (`ActualizarDatosTransporte`) | `0600 Aprobado` |
| `18-varios-eventos.php` | Varios eventos en un sobre (`RegistrarEvento`) y el resultado de cada uno | `0 de 5 aprobados; rechazados: 1:0143, …` |
| `19-consulta-ruc.php` | Consulta de RUC | `0502 EMPRESA DE PRUEBA S.A., Activo, …` |
| `20-consulta-de.php` | Consultar un DE por CDC y leerlo deserializado | `0422 Factura electrónica 001-001-0000113 …` |
| `21-validar-antes-de-enviar.php` | `validarReglas`, `ValidarXSD` y `ValidarEvento`, sin red | `DE: 0 errores de reglas, XSD válido; …` |
| `22-leer-rechazo.php` | Leer un rechazo: código → campo → método (`CatalogoCampos`) | `1309 Rechazado: D207 dDVRec, …` |

El docblock de cada receta dice con qué captura responde. Algunas respuestas son ilustrativas porque no hay captura
de ese tipo de documento o evento: las notas de crédito y débito, y los eventos salvo la cancelación. El
`rRetEnviDe` y el `rRetEnviEventoDe` tienen el mismo formato para todos.

## En el README

Los ejemplos del [README](../../README.md) salen de estas recetas: el README no tiene código propio de los casos de uso
que una receta cubre. En el README, el bloque de código PHP que sigue a una línea

```text
<!-- receta: docs/recetas/NN-nombre.php -->
```

es el código de esa receta, y lo escribe `tools/sincronizar-readme.php`:

- **Sin marcas de fragmento**, toda la región entre `// receta:inicio` y `// receta:fin`. Así se muestran la factura al
  contado (01), los eventos (10–18) y las consultas (19 y 20).
- **Con marcas**, solo lo que está entre cada `// readme:inicio` y su `// readme:fin`, en orden. Así el README muestra,
  para cada tipo de documento, solo lo que cambia respecto de la factura al contado. Una línea `// …` ocupa el lugar del
  código que se omite (entre dos fragmentos y, si queda código antes del primero o después del último, también al
  principio o al final), con la sangría del fragmento que sigue. Antes van los `use` de la región que los fragmentos
  nombran.

Las marcas `// readme:…` son comentarios de una línea, siempre dentro de la región: la receta corre igual y su región
sigue siendo una sola. `RecetasTest` controla que alternen empezando por la de inicio, que ningún fragmento quede vacío
y que no tengan `use` adentro.

Después de editar una receta que el README muestra:

```bash
php tools/sincronizar-readme.php              # copia los fragmentos al README
php tools/sincronizar-readme.php --comprobar  # solo compara: sale con 1 si algún bloque no coincide
```

`tests/Unit/Documentacion/ReadmeDocTest.php` falla si el README no está sincronizado. También falla si un bloque PHP no
compila o nombra una clase, un método o una propiedad que no existe, o si un enlace lleva a un archivo o a una sección
que no existe.

## Agregar una receta

1. Copiá una receta parecida a `NN-nombre.php`.
2. Declarale a `Arranque::iniciar()` las operaciones que invoca, con la captura de `RespuestasSifenFactory` que
   responde a cada una.
3. Dentro de la región no uses nada de `tests/Support` ni del arranque.
4. Agregala con su línea de resultado en `RecetasTest::recetas()`. El test falla si una receta de la carpeta no tiene
   su caso.
5. Si va en el README, marcá en la región los fragmentos que tiene que mostrar (o ninguno, para mostrarla completa).
   En el README, agregá la línea `<!-- receta: docs/recetas/NN-nombre.php -->`, un bloque de código PHP vacío debajo
   y un enlace a la receta. Después corré `php tools/sincronizar-readme.php`.

Si escribe archivos, que sea en `sys_get_temp_dir()`: los `*.xml` están ignorados en el repositorio.
