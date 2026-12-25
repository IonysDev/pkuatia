# Catálogos de códigos del SIFEN (generados desde ekuat-ia)

| Archivo | Contenido | Origen en ekuat-ia |
|---|---|---|
| `validaciones-de.php` | Validaciones del DE (MT §12.4): código, ID del MT, mensaje, estado (A/AO/R), grupo, observación (la regla), vigencia y línea de origen. Incluye las eliminadas en v150 con `vigente = false`. | `08-errores-y-respuestas/errores-validacion.md` |
| `validaciones-evento.php` | Validaciones de los eventos (MT §11.6). Sin códigos repetidos desde la NT-018: los que el MT repetía en 4313-4323 (GET022–GET030) pasaron a 4325-4335 y GET002 a 4336. | `08-errores-y-respuestas/eventos-respuesta.md` |
| `respuestas-ws.php` | Códigos de resultado de los web services (MT §12.2 y §12.3), con la resolución 0420/0421/0422 del 03/10/2026. | `08-errores-y-respuestas/respuestas-ws.md` |
| `elementos-de.php` | Elementos y tipos complejos de `DE_v150.xsd` (copia fiel): ocurrencias, padre, línea citable e ID del MT. | `00-fuentes/xsd/DE_v150.xsd` + `03-estructura-xml/campos-obligatorios.md` |
| `elementos-evento.php` | Elementos de `Evento_v150.xsd` (copia fiel) alcanzables desde `gGroupGesEve`, con el mismo formato que `elementos-de.php` más el archivo de la línea (`xsd`) y el ID del MT **por evento** (`Id` es GEC002 en la cancelación y GET002 en el transporte). Aparte: `huerfanos` (tipos que el sobre no usa, como `trGeDeVTr`) y `diferencias` (filas del MT fuera del catálogo y ocurrencias MT↔XSD distintas: el catálogo guarda la del XSD; los comentarios de `src/Core/Fields` y `campos.php` siguen el criterio conservador). | `00-fuentes/xsd/Evento_v150.xsd`, `Evento_Types_v150.xsd` y `siRecepEvento_v150.xsd` + `08-errores-y-respuestas/eventos-respuesta.md` |
| `campos-metodos.php` | **Mantenido a mano:** qué método de PKuatia informa cada campo del MT. | — |
| `campos.php` | Catálogo de campos (Fase E, E3): por cada elemento o atributo del DE y del sobre de eventos que modela `src/Core/Fields`, la clase, la propiedad, el setter, el getter, el agregador, el enum que acepta el setter, el método del builder, el ID del MT y la longitud, la ocurrencia y la descripción del comentario de la propiedad. Aparte, cada uno con su motivo: `excepciones` (campos que no siguen la regla dXxx → `$dXxx`, `setDXxx()`, `getDXxx()`), `idsDelComentario`, `literalesFueraDeLongitud` (literales de una enumeración del XSD que no entran en la longitud documentada), `sinClase` y `sinElemento`. | No sale de ekuat-ia: `src/Core/Fields` (reflexión) + `elementos-de.php`, `elementos-evento.php`, `campos-metodos.php`, `src/Resources/xsd` y `tools/mt-complemento.php` |

Se consultan a través de `IonysDev\Pkuatia\Validacion\CatalogoValidaciones`; `campos.php`, a través de
`IonysDev\Pkuatia\Validacion\CatalogoCampos`. Los códigos que no están en las tablas
del MT pero el SIFEN responde (0100, 0143), los de la NT-011 (0520-0523) y el 0364 de la guía de la DNIT salen del
enum `CodigoResultadoWS`.

## Regenerar

Cuando cambie alguno de los archivos de origen en ekuat-ia:

```
php tools/generar-catalogos.php            # usa docs/sifen-ai; --docs=<ruta> para otro clon
vendor/bin/phpunit tests/Unit/Resources/CatalogosSincroniaTest.php
```

El test de sincronía regenera en memoria y compara con lo versionado (se omite sin `docs/sifen-ai`, p. ej. en CI).
No editar los archivos generados a mano.

`campos.php` se regenera cuando cambia una propiedad, un setter, un getter o el comentario de una propiedad de
`src/Core/Fields`, `campos-metodos.php`, `tools/mt-complemento.php` o alguno de los `elementos-*.php`:

```
php tools/generar-catalogo-campos.php      # con docs/sifen-ai controla también las longitudes del MT
vendor/bin/phpunit tests/Unit/Resources/CatalogoCamposSincroniaTest.php
```

El generador controla el comentario de cada propiedad (`// ID - longitud - ocurrencia - descripción`) contra el XSD,
los catálogos y el MT, y no escribe nada si alguno no coincide: lista la corrección propuesta. Si el XSD y el MT dan
restricciones distintas, el comentario lleva la más conservadora (regla del 20/12/2026): la intersección de las
longitudes; la ocurrencia obligatoria si cualquiera de los dos la exige, con el máximo menor. Las enumeraciones del XSD
no amplían la longitud: los literales que no entran van a `literalesFueraDeLongitud`. Las filas del MT son las de
`tools/mt-complemento.php` (las que ekuat-ia no transcribe o transcribe sin las Notas Técnicas) y, con `docs/sifen-ai`,
las de ekuat-ia. Su test de sincronía no depende de `docs/sifen-ai` y corre también en el CI.

## Reglas de eventos que no se verifican sin red (0.3.2)

`ValidadorEvento` (`Sifen::ValidarEvento()`) comprueba 63 de las 88 validaciones vigentes de `validaciones-evento.php`
(`ValidadorEvento::codigosVerificables()`). Las otras 25 aplican al evento pero dependen de datos que solo tiene el
SIFEN: se informan como `ReglaNoVerificable` en `ResultadoValidacion::getNoVerificables()`, sin invalidar el resultado,
y `ValidadorEvento::codigosNoVerificables()` las lista (`motivoNoVerificable()` da el motivo de cada una).

| Evento | Códigos | Dependen de |
|---|---|---|
| Cancelación | 4002, 4003, 4009, 4010 | CDC aprobado, eventos ya registrados y plazo desde la aprobación (4009 solo para una FE; 4010 para AF, NC, ND y NR) |
| Inutilización | 4052, 4053, 4054, 4055, 4060, 4065, 4066 | registro de timbrados, DTE aprobados e inutilizaciones dentro del rango |
| Notificación de recepción | 4113, 4101 | eventos previos sobre el CDC |
| Conformidad | 4156, 4150, 4152, 4155 | eventos previos, existencia del CDC y plazo, DTE cancelado o ajustado por NC |
| Disconformidad | 4205, 4200, 4202, 4204 | eventos previos, existencia del CDC y plazo, DTE cancelado |
| Desconocimiento | 4251 | eventos previos sobre el CDC |
| Actualización del transporte | 4315, 4316, 4336 | RUC del transportista en Marangatu (solo si hay RUC o el transportista es contribuyente) y CDC aprobado |

De las 63 que sí comprueba, falta confirmar en `sifen-test` cómo aplica el SIFEN estas:

- 4000 (versión del formato): se comprueba solo en la cancelación, el único evento donde la lista el MT.
- 4068 (rango de la inutilización): se marca un número final menor que el inicial, pero no uno igual.
- 4103 y 4253 (plazo de 45 días): se cuentan días de calendario en Asunción desde la fecha de emisión.
- 4104 y 4254 (recepción anterior a la emisión): se comparan fecha y hora, no solo la fecha.
