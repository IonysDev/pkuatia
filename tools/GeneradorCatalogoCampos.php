<?php

/**
 * Generador del catálogo de campos src/Resources/codigos/campos.php (Fase E, paso E3; evaluación §11.2 punto 2).
 *
 * No forma parte del autoload de la librería: lo usan tools/generar-catalogo-campos.php (línea de comandos) y
 * tests/Unit/Resources/CatalogoCamposSincroniaTest.php (require_once). Necesita el autoload de Composer, porque lee las
 * clases por reflexión.
 *
 * Fuentes, todas versionadas (por eso el test de sincronía corre también en el CI, sin docs/sifen-ai):
 * - Reflexión sobre src/Core/Fields: clase, propiedad, tipo PHP, setter, getter, agregador (add…) y el enum que acepta
 *   el setter. El setter y el getter se buscan primero por la regla de nombres sobre el nombre del ELEMENTO (dNumTim →
 *   setDNumTim / getDNumTim) y, si la clase no tiene un método con ese nombre, entre sus métodos públicos que asignan o
 *   devuelven la propiedad.
 * - src/Resources/codigos/elementos-de.php y elementos-evento.php (Fase C y Fase E, paso E2; salen de DE_v150.xsd y
 *   Evento_v150.xsd): cada propiedad se cruza por (padre, nombre de elemento), sin distinguir mayúsculas (DE::$gOpeDe es
 *   gOpeDE). El padre es el tipo complejo del elemento que serializa la clase (tgDTim para GTimb) o el propio elemento
 *   si su tipo es en línea (rDE). De ahí salen el ID del MT, la línea citable, minOccurs/maxOccurs y el contenedor. Los
 *   atributos del XSD que una clase modela como propiedad (Id de DE, A002) entran con contenedor "atributo".
 * - src/Resources/xsd (copias versionadas de los XSD de producción, con las mismas líneas que las fieles): la longitud
 *   que declara el XSD (facetas length/minLength/maxLength sin un patrón propio; literales de una enumeración).
 * - src/Resources/codigos/campos-metodos.php: el método del builder (Factura, NotaDeCredito…) que informa el campo.
 * - El comentario de la propiedad, con la forma `// C004 - 8 - 1-1 - Número del timbrado` (ID - longitud - ocurrencia -
 *   descripción; los grupos llevan "G" o nada como longitud): longitud, ocurrencia y descripción del catálogo.
 * - tools/mt-complemento.php: filas del MT v150 y de sus Notas Técnicas que ekuat-ia no transcribe o transcribe distinto
 *   del MT vigente (conComplemento()).
 *
 * El comentario es control cruzado (discrepancias()) con el criterio conservador XSD↔MT (regla de Abilio del
 * 20/12/2026): ante restricciones distintas vale la que cumple las dos a la vez. Su ID se compara con el del catálogo.
 * Su longitud tiene que ser la intersección de la del XSD (facetas length/minLength/maxLength) y la del MT: el mínimo
 * mayor y el máximo menor. Su ocurrencia, la intersección de la del XSD y la del MT: obligatoria si cualquiera de los dos
 * la exige, con el máximo menor (en un xs:choice el mínimo es el del MT, porque el XSD lo declara para la opción
 * elegida). Sin fila del MT, longitud y ocurrencia tienen que caber en las del XSD. Las filas del MT son las de
 * tools/mt-complemento.php y, si se le pasan, las de ekuat-ia (filasMT(), desde docs/sifen-ai). Las enumeraciones del XSD
 * no amplían la longitud: los literales que quedan fuera van a 'literalesFueraDeLongitud'. Con las filas del MT también
 * se verifica el nombre de los IDs que solo están en el comentario. Una intersección vacía es una discrepancia que no se
 * corrige sola. Cada discrepancia se corrige en el comentario, que no es API.
 *
 * Secciones del catálogo además de 'campos', todas con su motivo:
 * - 'excepciones': campos cuyo nombre no sigue la regla elemento dXxx → propiedad $dXxx, setDXxx(), getDXxx() (E8).
 * - 'idsDelComentario': campos cuyo ID del MT sale del comentario porque los catálogos no lo tienen (ekuat-ia no
 *   transcribe esa tabla del MT, como transporte E900-E997 o la nominación rGEveNom, o es un atributo) o porque
 *   elementos-de lo asigna por nombre y el nombre se repite (dCodInt de gGrupPolSeg recibe el E701 de gCamItem).
 * - 'literalesFueraDeLongitud': literales de una enumeración del XSD más largos o más cortos que la longitud documentada
 *   (criterio conservador): diferencias entre el XSD y el MT, anotadas como devolución a ekuat-ia.
 * - 'sinClase': elementos con ID del MT que ninguna propiedad representa.
 * - 'sinElemento': propiedades de src/Core/Fields que no son un elemento ni un atributo del DE ni del sobre de eventos
 *   (respuestas de los web services, firma XML, eventos fuera del sobre, auxiliares privadas).
 */
final class GeneradorCatalogoCampos
{
    private const PREFIJO = 'IonysDev\\Pkuatia\\Core\\Fields\\';

    public const ORIGEN = 'Reflexión sobre src/Core/Fields + src/Resources/codigos/elementos-de.php y elementos-evento.php (ID del MT y ocurrencias del XSD de producción) + campos-metodos.php (método del builder) + comentario de cada propiedad (longitud y ocurrencia con el criterio conservador XSD↔MT, y descripción)';

    /**
     * Comentario de propiedad con la forma canónica: `// ID - longitud - ocurrencia - descripción`. La longitud puede
     * faltar (grupos); la ocurrencia es "min-max" con "n" para sin límite.
     */
    public const PATRON_COMENTARIO = '/^\/\/\s*(?<id>[A-Z]{1,5}\d{2,3}[a-z]?)\s+-\s+(?<longitud>\S+)?\s*-\s+(?<ocurrencia>\d+-(?:\d+|n))\s+-\s+(?<descripcion>\S.*?)\s*$/u';

    /** Patrones de XSD que no restringen la longitud (solo piden un carácter visible): no anulan las facetas. */
    private const PATRONES_GENERICOS = ['.*[^\s].*', '.+', '.*', '[^\s].*', '.*\S.*'];

    /**
     * Motivos escritos a mano para casos que el generador no puede explicar solo. Clave "Clase::propiedad" (sinElemento)
     * o "documento:padre:elemento" (sinClase). Una nota que deja de usarse hace fallar el generador.
     */
    private const NOTAS = [
      'GTransp::dPaisDest' => 'No se serializa: el elemento dDesPaisDest (E912) lo escribe getDDesPaisDest(), que lo calcula desde cPaisDest (setCPaisDest()); esta propiedad no se usa.',
      'evento:trGesEve:Signature' => 'La firma de cada evento (una Signature por rEve) la agrega SignHelper::SignEvents() al firmar el sobre (Sifen::RegistrarEvento y los wrappers): RGesEve no la modela.',
    ];

    /** @var array<string, list<string>> */
    private static array $lineas = [];

    /** Catálogo de campos (lo que devuelve src/Resources/codigos/campos.php). */
    public static function generar(string $raiz): array
    {
        return self::analizar($raiz)['catalogo'];
    }

    /**
     * Discrepancias entre los comentarios de las propiedades del catálogo y sus fuentes, con el criterio conservador
     * XSD↔MT. Sin $filasMT las filas del MT son solo las de tools/mt-complemento.php; con las de ekuat-ia (filasMT())
     * se controlan todos los campos que tienen fila en alguna de las dos.
     *
     * @param array<string, array{campo: string, longitud: string, ocurrencia: string, descripcion: string, fuente: string}>|null $filasMT
     * @return list<array{tipo: string, clase: string, propiedad: string, archivo: string, linea: int, comentario: string, propuesta: string|null, detalle: string}>
     */
    public static function discrepancias(string $raiz, ?array $filasMT = null): array
    {
        return self::analizar($raiz, $filasMT)['discrepancias'];
    }

    /**
     * Filas de las tablas de campos del MT en ekuat-ia (03-estructura-xml/campos-obligatorios.md para el DE y las tablas
     * de campos de 08-errores-y-respuestas/eventos-respuesta.md): ID => elemento, longitud, ocurrencia, descripción y
     * línea. Las filas tachadas (eliminadas en v150) no entran.
     *
     * @return array<string, array{campo: string, longitud: string, ocurrencia: string, descripcion: string, fuente: string}>
     */
    public static function filasMT(string $docs): array
    {
        require_once __DIR__ . '/GeneradorCatalogos.php';
        $res = [];
        $fuentes = [
          '03-estructura-xml/campos-obligatorios.md' => ['Long.', 'Ocurr.'],
          '08-errores-y-respuestas/eventos-respuesta.md' => ['Longitud', 'Ocurrencia'],
        ];
        foreach ($fuentes as $archivo => [$colLongitud, $colOcurrencia]) {
            foreach (GeneradorCatalogos::tablas((string) file_get_contents("$docs/$archivo")) as $tabla) {
                $c = [];
                foreach (['id' => 'ID', 'campo' => 'Campo', 'descripcion' => 'Descripción', 'longitud' => $colLongitud, 'ocurrencia' => $colOcurrencia] as $clave => $nombre) {
                    $i = array_search($nombre, $tabla['columnas'], true);
                    if ($i === false) {
                        continue 2;
                    }
                    $c[$clave] = $i;
                }
                foreach ($tabla['filas'] as $fila) {
                    $id = (string) preg_replace('/^.*\s/', '', GeneradorCatalogos::limpiar($fila['celdas'][$c['id']] ?? '')); // "[NUEVO en v150] C010"
                    $campo = GeneradorCatalogos::limpiar($fila['celdas'][$c['campo']] ?? '');
                    if ($fila['tachada'] || $campo === '' || preg_match('/^[A-Z]{1,5}\d{3}[a-z]?$/', $id) !== 1 || isset($res[$id])) {
                        continue;
                    }
                    $res[$id] = [
                      'campo' => $campo,
                      'longitud' => GeneradorCatalogos::limpiar($fila['celdas'][$c['longitud']] ?? ''),
                      'ocurrencia' => GeneradorCatalogos::limpiar($fila['celdas'][$c['ocurrencia']] ?? ''),
                      'descripcion' => GeneradorCatalogos::limpiar($fila['celdas'][$c['descripcion']] ?? ''),
                      'fuente' => basename($archivo) . ':' . $fila['linea'],
                    ];
                }
            }
        }
        return $res;
    }

    /**
     * Filas del MT de ekuat-ia ($filasMT, o ninguna) con las de tools/mt-complemento.php encima: el complemento manda,
     * porque corrige filas que ekuat-ia transcribe del MT sin sus Notas Técnicas.
     *
     * @param array<string, array{campo: string, longitud: string, ocurrencia: string, descripcion: string, fuente: string}>|null $filasMT
     * @return array<string, array{campo: string, longitud: string, ocurrencia: string, descripcion: string, fuente: string}>
     */
    public static function conComplemento(?array $filasMT): array
    {
        $res = $filasMT ?? [];
        foreach (require __DIR__ . '/mt-complemento.php' as $id => $fila) {
            $res[$id] = [
              'campo' => $fila['campo'],
              'longitud' => $fila['longitud'],
              'ocurrencia' => $fila['ocurrencia'],
              'descripcion' => $res[$id]['descripcion'] ?? '',
              'fuente' => 'mt-complemento.php, ' . $fila['fuente'],
            ];
        }
        return $res;
    }

    /**
     * Longitud normalizada para comparar: sin espacios, sin el tipo entre paréntesis del MT de eventos ("1-10 (N)") y sin
     * la "p" de los decimales ("1-10p(0-4)" = "1-10(0-4)"); "—", "-", "G" y "X" (grupos) quedan como "".
     */
    public static function normalizarLongitud(?string $longitud): string
    {
        $l = (string) preg_replace('/\s+/u', '', (string) $longitud);
        $l = (string) preg_replace('/\([A-Z]\)$/', '', $l);
        $l = (string) preg_replace('/p(?=\()/', '', $l);
        return in_array(strtoupper($l), ['', '—', '-', 'G', 'X'], true) ? '' : $l;
    }

    /**
     * Análisis completo: el catálogo y las discrepancias de los comentarios.
     *
     * @param array<string, array{campo: string, longitud: string, ocurrencia: string, descripcion: string, fuente: string}>|null $filasMT
     * @return array{catalogo: array, discrepancias: list<array>}
     */
    public static function analizar(string $raiz, ?array $filasMT = null): array
    {
        $filasMT = self::conComplemento($filasMT);
        $codigos = "$raiz/src/Resources/codigos";
        $catalogos = ['de' => require "$codigos/elementos-de.php", 'evento' => require "$codigos/elementos-evento.php"];
        $archivoXsd = ['de' => 'DE_v150.xsd', 'evento' => 'Evento_v150.xsd'];
        $metodosBuilder = require "$codigos/campos-metodos.php";
        $xsd = self::leerXsd("$raiz/src/Resources/xsd");

        // Índices: (documento, padre, nombre en minúsculas) => declaraciones; ID del MT => declaraciones que lo llevan.
        $porPadre = [];
        $idsCatalogo = [];
        foreach ($catalogos as $doc => $cat) {
            foreach ($cat['elementos'] as $nombre => $ocurrencias) {
                foreach ($ocurrencias as $o) {
                    $porPadre[$doc][(string) $o['padre']][strtolower($nombre)][] = $o;
                    if ($o['campoMT'] !== null) {
                        $idsCatalogo[$o['campoMT']][] = (string) $o['padre'];
                    }
                }
            }
        }

        $campos = [];
        $sinElemento = [];
        $discrepancias = [];
        $idsDelComentario = [];
        $literalesFuera = [];
        $clasesPorPadre = [];
        $notasUsadas = [];
        foreach (self::clases($raiz) as $clase) {
            $rc = new ReflectionClass($clase);
            $archivo = self::relativo($raiz, (string) $rc->getFileName());
            $mapeos = self::mapeos($rc, $catalogos, $porPadre);
            foreach ($mapeos as $m) {
                foreach ($m['padres'] as $padre) {
                    $clasesPorPadre[$m['documento']][$padre][] = $rc->getShortName();
                }
            }
            foreach ($rc->getProperties() as $rp) {
                if ($rp->isStatic() || $rp->getDeclaringClass()->getName() !== $clase) {
                    continue;
                }
                $prop = $rp->getName();
                $encontradas = [];
                if ($rp->isPublic()) {
                    foreach ($mapeos as $m) {
                        foreach ($m['padres'] as $padre) {
                            foreach ($porPadre[$m['documento']][$padre][strtolower($prop)] ?? [] as $o) {
                                $encontradas[] = [$m, $o];
                            }
                            foreach ($xsd['atributos'][$m['documento']][$padre] ?? [] as $nombreAtributo => $atributo) {
                                if (strcasecmp($nombreAtributo, $prop) === 0) {
                                    $encontradas[] = [$m, $atributo + ['padre' => $padre]];
                                }
                            }
                        }
                    }
                }
                $nota = self::NOTAS[$rc->getShortName() . "::$prop"] ?? null;
                if ($encontradas === [] || $nota !== null) {
                    if ($nota !== null) {
                        $notasUsadas[$rc->getShortName() . "::$prop"] = true;
                    }
                    $sinElemento[] = ['clase' => $clase, 'propiedad' => $prop, 'motivo' => $nota ?? self::motivoSinElemento($rc, $rp, $mapeos, $xsd['elementosEvento'])];
                    continue;
                }
                [$lineaProp, $comentario] = self::comentario($rc, $prop);
                $c = $comentario !== null && preg_match(self::PATRON_COMENTARIO, $comentario, $mc) === 1 ? $mc : null;
                foreach ($encontradas as [$m, $o]) {
                    $doc = $m['documento'];
                    $elemento = $o['nombre'];
                    $setter = self::setter($rc, $prop, $elemento);
                    $getter = self::getter($rc, $prop, $elemento);
                    $agregador = self::agregador($rc, $prop, $elemento);
                    $idCatalogo = $o['campoMT'];
                    $idComentario = $c['id'] ?? self::comentarioFlexible($comentario)['id'];
                    $campoMT = $idCatalogo;
                    $fuenteId = $idCatalogo !== null ? "elementos-$doc" : null;
                    $compartido = $idCatalogo !== null && count($idsCatalogo[$idCatalogo]) > 1;
                    if ($compartido && $idComentario !== null && $idComentario !== $idCatalogo && !isset($idsCatalogo[$idComentario])) {
                        $campoMT = $idComentario;
                        $fuenteId = 'comentario';
                        $otras = array_values(array_diff($idsCatalogo[$idCatalogo], [$o['padre']]));
                        $idsDelComentario[] = ['campoMT' => $idComentario, 'elemento' => $elemento, 'padre' => $o['padre'], 'documento' => $doc,
                          'motivo' => "elementos-$doc asigna los IDs por nombre: $idCatalogo es el de $elemento en " . implode(', ', $otras) . '; el MT de ekuat-ia no tiene la fila de esta declaración.'];
                    } elseif ($idCatalogo === null && $idComentario !== null && !isset($idsCatalogo[$idComentario])) {
                        $campoMT = $idComentario;
                        $fuenteId = 'comentario';
                        $idsDelComentario[] = ['campoMT' => $idComentario, 'elemento' => $elemento, 'padre' => $o['padre'], 'documento' => $doc,
                          'motivo' => $o['contenedor'] === 'atributo'
                            ? "Atributo: elementos-$doc lista solo elementos."
                            : "elementos-$doc no tiene ID del MT para $elemento en {$o['padre']} (ekuat-ia no transcribe esa tabla de campos del MT)."];
                    }
                    $esAtributo = $o['contenedor'] === 'atributo';
                    $minMax = $o['minOccurs'] . '-' . ($o['maxOccurs'] ?? 'n');
                    $cita = $esAtributo ? $o['cita'] : (($o['xsd'] ?? $archivoXsd[$doc]) . ':' . $o['linea']);
                    $entrada = [
                      'campoMT' => $campoMT,
                      'fuenteCampoMT' => $fuenteId,
                      'elemento' => $elemento,
                      'padre' => $o['padre'],
                      'elementoPadre' => $m['elemento'],
                      'documento' => $doc,
                      'xsd' => $cita,
                      'ocurrenciaXsd' => $minMax,
                      'contenedor' => $o['contenedor'],
                      'clase' => $clase,
                      'propiedad' => $prop,
                      'tipo' => $rp->hasType() ? (string) $rp->getType() : null,
                      'setter' => $setter,
                      'getter' => $getter,
                      'agregador' => $agregador,
                      'enum' => self::enumAceptado($rc, $setter ?? $agregador),
                      'metodoBuilder' => $campoMT !== null ? ($metodosBuilder[$campoMT] ?? $metodosBuilder[(string) preg_replace('/[a-z]$/', '', $campoMT)] ?? null) : null,
                      'longitud' => $c !== null && self::normalizarLongitud($c['longitud'] ?? '') !== '' ? $c['longitud'] : null,
                      'ocurrencia' => $c['ocurrencia'] ?? null,
                      'descripcion' => $c['descripcion'] ?? null,
                      'regla' => $prop === $elemento && $setter === 'set' . ucfirst($elemento) && $getter === 'get' . ucfirst($elemento),
                    ];
                    $campos[] = $entrada;

                    // Control cruzado del comentario, con el criterio conservador XSD↔MT.
                    $facetas = self::facetasDelElemento($o, $archivoXsd[$doc], $xsd);
                    $longitud = self::longitudEsperada($o, $archivoXsd[$doc], $facetas, $campoMT, $filasMT);
                    $ocurrencia = self::ocurrenciaEsperada($o, $campoMT, $filasMT, $cita);
                    $base = ['clase' => $clase, 'propiedad' => $prop, 'archivo' => $archivo, 'linea' => $lineaProp, 'comentario' => (string) $comentario,
                      'propuesta' => self::propuesta($entrada, $comentario, $c, $longitud, $ocurrencia, $filasMT)];
                    foreach (['Longitud' => $longitud, 'Ocurrencia' => $ocurrencia] as $que => $esperada) {
                        if ($esperada !== null && $esperada['modo'] === 'vacia') {
                            $discrepancias[] = $base + ['tipo' => 'interseccion-vacia', 'detalle' => "$que: {$esperada['fuente']} no deja ningún valor."];
                        }
                    }
                    if ($comentario === null) {
                        $discrepancias[] = $base + ['tipo' => 'sin-comentario', 'detalle' => 'La propiedad no tiene comentario.'];
                        continue;
                    }
                    if ($c === null) {
                        $discrepancias[] = $base + ['tipo' => 'formato', 'detalle' => 'El comentario no tiene la forma "// ID - longitud - ocurrencia - descripción".'];
                        continue;
                    }
                    if ($campoMT === null) {
                        $discrepancias[] = $base + ['tipo' => 'id', 'detalle' => "El ID {$c['id']} del comentario es de otro elemento en los catálogos."];
                    } elseif ($c['id'] !== $campoMT) {
                        $discrepancias[] = $base + ['tipo' => 'id', 'detalle' => "ID {$c['id']} en el comentario y $campoMT en elementos-$doc."];
                    } elseif ($fuenteId === 'comentario' && $filasMT !== null && isset($filasMT[$campoMT]) && strcasecmp($filasMT[$campoMT]['campo'], $elemento) !== 0) {
                        $discrepancias[] = $base + ['tipo' => 'id', 'detalle' => "El MT asigna $campoMT a {$filasMT[$campoMT]['campo']} ({$filasMT[$campoMT]['fuente']})."];
                    }
                    $problema = self::fueraDe($ocurrencia, $c['ocurrencia'], true);
                    if ($problema !== null) {
                        $discrepancias[] = $base + ['tipo' => 'ocurrencia', 'detalle' => "Ocurrencia {$c['ocurrencia']} en el comentario: $problema."];
                    }
                    $problema = self::fueraDe($longitud, $c['longitud'] ?? '', false);
                    if ($problema !== null) {
                        $discrepancias[] = $base + ['tipo' => 'longitud', 'detalle' => 'Longitud "' . ($c['longitud'] ?? '') . "\" en el comentario: $problema."];
                    }
                    $documentada = self::normalizarLongitud($c['longitud'] ?? '');
                    foreach (self::literalesFuera($facetas, $documentada) as [$literal, $largo]) {
                        $literalesFuera[] = [
                          'campoMT' => $campoMT,
                          'elemento' => $elemento,
                          'padre' => $o['padre'],
                          'documento' => $doc,
                          'xsd' => $cita,
                          'clase' => $clase,
                          'tipo' => "{$facetas['nombreTipo']} ({$facetas['citaTipo']})",
                          'literal' => $literal,
                          'largo' => $largo,
                          'longitud' => $documentada,
                          'motivo' => "El XSD admite \"$literal\" ($largo caracteres), fuera de la longitud documentada $documentada. Con el criterio conservador XSD↔MT la enumeración no amplía el rango: es una diferencia entre el XSD y el MT, anotada para ekuat-ia.",
                        ];
                    }
                }
            }
        }

        usort($campos, fn (array $a, array $b) => self::orden($a) <=> self::orden($b));
        usort($literalesFuera, fn (array $a, array $b) => [...self::orden($a), $a['literal']] <=> [...self::orden($b), $b['literal']]);

        // Elementos con ID del MT que ninguna propiedad representa.
        $representados = [];
        foreach ($campos as $e) {
            $representados["{$e['documento']}:{$e['padre']}:{$e['elemento']}"] = true;
        }
        $sinClase = [];
        foreach ($catalogos as $doc => $cat) {
            foreach ($cat['elementos'] as $nombre => $ocurrencias) {
                foreach ($ocurrencias as $o) {
                    $clave = "$doc:{$o['padre']}:$nombre";
                    if ($o['campoMT'] === null || isset($representados[$clave])) {
                        continue;
                    }
                    if (isset(self::NOTAS[$clave])) {
                        $notasUsadas[$clave] = true;
                    }
                    $sinClase[] = [
                      'campoMT' => $o['campoMT'],
                      'elemento' => $nombre,
                      'padre' => $o['padre'],
                      'documento' => $doc,
                      'xsd' => ($o['xsd'] ?? $archivoXsd[$doc]) . ':' . $o['linea'],
                      'motivo' => self::NOTAS[$clave] ?? self::motivoSinClase($doc, $o, $clasesPorPadre, $catalogos),
                    ];
                }
            }
        }
        usort($sinClase, fn (array $a, array $b) => self::orden($a) <=> self::orden($b));

        $sinUso = array_diff(array_keys(self::NOTAS), array_keys($notasUsadas));
        if ($sinUso !== []) {
            throw new RuntimeException('Notas de GeneradorCatalogoCampos::NOTAS sin uso: ' . implode(', ', $sinUso));
        }

        $excepciones = [];
        foreach ($campos as $e) {
            if (!$e['regla']) {
                $excepciones[] = self::excepcion($e);
            }
        }

        return [
          'catalogo' => [
            'origen' => self::ORIGEN,
            'campos' => $campos,
            'excepciones' => $excepciones,
            'idsDelComentario' => $idsDelComentario,
            'literalesFueraDeLongitud' => $literalesFuera,
            'sinClase' => $sinClase,
            'sinElemento' => $sinElemento,
          ],
          'discrepancias' => $discrepancias,
        ];
    }

    /** Escribe el catálogo como archivo PHP que devuelve el arreglo, con el final de línea $eol. */
    public static function escribir(string $ruta, array $datos, string $encabezado, string $eol = "\n"): void
    {
        $texto = "<?php\n\n// " . str_replace("\n", "\n// ", $encabezado) . "\n// Generado por tools/generar-catalogo-campos.php. NO EDITAR A MANO.\n\nreturn " . self::exportar($datos, 0) . ";\n";
        file_put_contents($ruta, str_replace("\n", $eol, $texto));
    }

    /** @return array{0: int, 1: int, 2: string, 3: string} documento, línea del XSD, clase, elemento */
    private static function orden(array $e): array
    {
        return [$e['documento'] === 'de' ? 0 : 1, (int) substr($e['xsd'], strrpos($e['xsd'], ':') + 1), $e['clase'] ?? '', $e['elemento']];
    }

    // --- Reflexión ---------------------------------------------------------------------------------------------------

    /** @return list<class-string> Clases concretas de src/Core/Fields, en orden de ruta. */
    private static function clases(string $raiz): array
    {
        $dir = "$raiz/src/Core/Fields";
        $rutas = [];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $archivo) {
            /** @var SplFileInfo $archivo */
            if ($archivo->getExtension() === 'php') {
                $rutas[] = str_replace('\\', '/', substr($archivo->getPathname(), strlen($dir) + 1));
            }
        }
        sort($rutas);
        $clases = [];
        foreach ($rutas as $ruta) {
            $clase = self::PREFIJO . str_replace('/', '\\', substr($ruta, 0, -4));
            if (class_exists($clase) && !(new ReflectionClass($clase))->isAbstract()) {
                $clases[] = $clase;
            }
        }
        return $clases;
    }

    /**
     * Elementos de los catálogos que serializa la clase: el nombre de la clase con la inicial en minúscula (GTimb →
     * gTimb, RGeVeCan → rGeVeCan) o tal cual (DE). Cada mapeo trae los padres de sus hijos: el tipo complejo de cada
     * declaración y el propio nombre (tipo en línea, como rDE).
     *
     * @return list<array{documento: string, elemento: string, padres: list<string>}>
     */
    private static function mapeos(ReflectionClass $rc, array $catalogos, array $porPadre): array
    {
        $res = [];
        $corto = $rc->getShortName();
        foreach (array_unique([lcfirst($corto), $corto]) as $nombre) {
            foreach ($catalogos as $doc => $cat) {
                $declaraciones = $cat['elementos'][$nombre] ?? [];
                if ($declaraciones === [] && !isset($porPadre[$doc][$nombre])) {
                    continue;
                }
                $padres = [];
                foreach ($declaraciones as $o) {
                    $padres[] = $o['tipo'] !== null && isset($cat['tipos'][$o['tipo']]) ? $o['tipo'] : $o['nombre'];
                }
                $padres[] = $nombre;
                $res[] = ['documento' => $doc, 'elemento' => $nombre, 'padres' => array_values(array_unique($padres))];
            }
            if ($res !== []) {
                break;
            }
        }
        return $res;
    }

    /** Setter: set + elemento (la grafía declarada) o, si no existe, el primer método público set… que asigna la propiedad. */
    private static function setter(ReflectionClass $rc, string $prop, string $elemento): ?string
    {
        return self::metodoPorNombre($rc, 'set' . ucfirst($elemento))
            ?? self::buscarMetodo($rc, 'set', '/\$this->' . preg_quote($prop, '/') . '\b\s*=(?![=>])/');
    }

    /** Getter: get + elemento (la grafía declarada) o, si no existe, el primer método público get… que devuelve la propiedad. */
    private static function getter(ReflectionClass $rc, string $prop, string $elemento): ?string
    {
        return self::metodoPorNombre($rc, 'get' . ucfirst($elemento))
            ?? self::buscarMetodo($rc, 'get', '/return\s+\$this->' . preg_quote($prop, '/') . '\s*;/');
    }

    /** Agregador de listas: add + elemento o el primer método público add… que agrega a la propiedad. */
    private static function agregador(ReflectionClass $rc, string $prop, string $elemento): ?string
    {
        $p = preg_quote($prop, '/');
        return self::metodoPorNombre($rc, 'add' . ucfirst($elemento))
            ?? self::buscarMetodo($rc, 'add', '/\$this->' . $p . '\s*\[[^\]]*\]\s*=(?![=>])|array_push\(\s*\$this->' . $p . '\b/');
    }

    /** Nombre declarado del método público de instancia (PHP no distingue mayúsculas al buscarlo), o null. */
    private static function metodoPorNombre(ReflectionClass $rc, string $nombre): ?string
    {
        if (!$rc->hasMethod($nombre)) {
            return null;
        }
        $rm = $rc->getMethod($nombre);
        return self::esDeInstancia($rm) ? $rm->getName() : null;
    }

    private static function buscarMetodo(ReflectionClass $rc, string $prefijo, string $patron): ?string
    {
        foreach ($rc->getMethods() as $rm) {
            if (!self::esDeInstancia($rm) || stripos($rm->getName(), $prefijo) !== 0) {
                continue;
            }
            if (preg_match($patron, self::cuerpo($rm)) === 1) {
                return $rm->getName();
            }
        }
        return null;
    }

    private static function esDeInstancia(ReflectionMethod $rm): bool
    {
        return $rm->isPublic() && !$rm->isStatic();
    }

    /** Enum que acepta el primer parámetro del método (p. ej. int|TimbTiDE → TimbTiDE), o null. */
    private static function enumAceptado(ReflectionClass $rc, ?string $metodo): ?string
    {
        if ($metodo === null) {
            return null;
        }
        $parametros = $rc->getMethod($metodo)->getParameters();
        $tipo = isset($parametros[0]) ? $parametros[0]->getType() : null;
        $tipos = $tipo instanceof ReflectionUnionType ? $tipo->getTypes() : ($tipo !== null ? [$tipo] : []);
        foreach ($tipos as $t) {
            if ($t instanceof ReflectionNamedType && !$t->isBuiltin() && enum_exists($t->getName())) {
                return $t->getName();
            }
        }
        return null;
    }

    private static function cuerpo(ReflectionMethod $rm): string
    {
        $lineas = self::lineas((string) $rm->getFileName());
        return implode("\n", array_slice($lineas, (int) $rm->getStartLine() - 1, (int) $rm->getEndLine() - (int) $rm->getStartLine() + 1));
    }

    /**
     * Línea y comentario (desde "//") de la declaración de una propiedad; comentario null si no tiene.
     *
     * @return array{0: int, 1: string|null}
     */
    private static function comentario(ReflectionClass $rc, string $prop): array
    {
        $lineas = self::lineas((string) $rc->getFileName());
        $patron = '/^\s*(?:public|protected|private)\b(?:\s+(?:static|readonly))*\s+(?:[?\\\\\w|]+\s+)?\$' . preg_quote($prop, '/') . '\b[^;]*;\s*(\/\/.*)?$/';
        for ($i = (int) $rc->getStartLine() - 1; $i < (int) $rc->getEndLine(); $i++) {
            if (preg_match($patron, $lineas[$i], $m) === 1) {
                return [$i + 1, isset($m[1]) ? rtrim($m[1]) : null];
            }
        }
        return [0, null];
    }

    /** @return list<string> */
    private static function lineas(string $archivo): array
    {
        return self::$lineas[$archivo] ??= preg_split('/\r?\n/', (string) file_get_contents($archivo));
    }

    /** Nombre de la regla incumplida y el detalle de una excepción a la regla de nombres. */
    private static function excepcion(array $e): array
    {
        $elemento = $e['elemento'];
        $detalles = [];
        if ($e['propiedad'] !== $elemento) {
            $detalles[] = "la propiedad se llama \${$e['propiedad']} (las propiedades distinguen mayúsculas)";
        }
        foreach (['setter' => 'set', 'getter' => 'get'] as $clave => $prefijo) {
            $esperado = $prefijo . ucfirst($elemento);
            $real = $e[$clave];
            if ($real === $esperado) {
                continue;
            }
            if ($real === null) {
                $detalles[] = $clave === 'setter'
                  ? "no hay $esperado() ni otro método público que asigne la propiedad" . ($e['getter'] !== null ? " (el valor que se serializa sale de {$e['getter']}())" : '')
                  : "no hay $esperado()";
            } elseif (strcasecmp($real, $esperado) === 0) {
                $detalles[] = "el $clave es $real() (otra grafía: PHP no distingue mayúsculas en los métodos, así que $esperado() también funciona)";
            } else {
                $detalles[] = "el $clave es $real() y no $esperado()";
            }
        }
        return [
          'campoMT' => $e['campoMT'],
          'elemento' => $elemento,
          'clase' => $e['clase'],
          'propiedad' => $e['propiedad'],
          'setterEsperado' => 'set' . ucfirst($elemento),
          'setter' => $e['setter'],
          'getterEsperado' => 'get' . ucfirst($elemento),
          'getter' => $e['getter'],
          'detalle' => ucfirst(implode('; ', $detalles)) . '.',
        ];
    }

    // --- Motivos -----------------------------------------------------------------------------------------------------

    /** @param list<array{documento: string, elemento: string, padres: list<string>}> $mapeos */
    private static function motivoSinElemento(ReflectionClass $rc, ReflectionProperty $rp, array $mapeos, array $elementosEvento): string
    {
        $clase = $rc->getName();
        $prop = $rp->getName();
        if (!$rp->isPublic()) {
            return 'Propiedad auxiliar no pública: no se serializa como elemento.';
        }
        if (str_contains($clase, '\\Fields\\Response\\')) {
            return 'Respuesta de un web service del SIFEN: su XSD no forma parte de los catálogos (la clase solo se lee).';
        }
        if (str_contains($clase, '\\Fields\\Signature\\') || $rc->getShortName() === 'Signature') {
            return 'Firma XML (ds:Signature, xmldsig-core-schema.xsd): fuera de DE_v150.xsd y Evento_v150.xsd.';
        }
        $elemento = $mapeos === [] ? lcfirst($rc->getShortName()) : $prop;
        foreach (array_keys($elementosEvento) as $nombre) {
            if (strcasecmp($nombre, $elemento) === 0) {
                return "$nombre se declara en Evento_v150.xsd:{$elementosEvento[$nombre]}, fuera del sobre: gGroupGesEve no lo alcanza (ver 'huerfanos' en elementos-evento.php).";
            }
        }
        if ($mapeos === []) {
            return 'La clase no serializa ningún elemento de los catálogos.';
        }
        return "No se declara en {$mapeos[0]['padres'][0]} (" . ($mapeos[0]['documento'] === 'de' ? 'DE_v150.xsd' : 'Evento_v150.xsd') . ').';
    }

    private static function motivoSinClase(string $doc, array $o, array $clasesPorPadre, array $catalogos): string
    {
        if ($o['padre'] === null) {
            foreach ($clasesPorPadre[$doc] ?? [] as $clases) {
                foreach ($clases as $corto) {
                    if (strcasecmp(lcfirst($corto), $o['nombre']) === 0) {
                        return "Raíz del documento: la representa la clase $corto, que no es propiedad de otra.";
                    }
                }
            }
            return 'Raíz del documento.';
        }
        $clases = array_values(array_unique($clasesPorPadre[$doc][$o['padre']] ?? []));
        if ($clases !== []) {
            return 'La clase ' . implode(', ', $clases) . " no tiene la propiedad {$o['nombre']}.";
        }
        return "Ninguna clase de src/Core/Fields serializa {$o['padre']}.";
    }

    // --- XSD ----------------------------------------------------------------------------------------------------------

    /**
     * Lo que el generador lee de los XSD versionados (src/Resources/xsd): elementos y atributos de DE_v150.xsd y
     * Evento_v150.xsd por línea, tipos simples con nombre de todos los XSD y la primera línea de cada nombre de elemento
     * de Evento_v150.xsd.
     */
    private static function leerXsd(string $dir): array
    {
        $res = ['nodos' => [], 'atributos' => [], 'simples' => [], 'elementosEvento' => []];
        $archivos = glob("$dir/*.xsd") ?: [];
        sort($archivos);
        foreach ($archivos as $archivo) {
            $doc = new DOMDocument();
            $doc->load($archivo, LIBXML_NONET);
            $xp = new DOMXPath($doc);
            $xp->registerNamespace('xs', 'http://www.w3.org/2001/XMLSchema');
            foreach ($xp->query('/xs:schema/xs:simpleType[@name]') as $st) {
                /** @var DOMElement $st */
                $res['simples'][$st->getAttribute('name')] ??= $st;
            }
            $nombre = basename($archivo);
            $documento = ['DE_v150.xsd' => 'de', 'Evento_v150.xsd' => 'evento'][$nombre] ?? null;
            if ($documento === null) {
                continue;
            }
            foreach ($xp->query('//xs:element') as $e) {
                /** @var DOMElement $e */
                $res['nodos'][$nombre][$e->getLineNo()] = $e;
                if ($documento === 'evento' && $e->hasAttribute('name')) {
                    $res['elementosEvento'][trim($e->getAttribute('name'))] ??= $e->getLineNo();
                }
            }
            foreach ($xp->query('//xs:attribute[@name]') as $a) {
                /** @var DOMElement $a */
                for ($p = $a->parentNode; $p instanceof DOMElement; $p = $p->parentNode) {
                    if (($p->localName === 'complexType' || $p->localName === 'element') && $p->hasAttribute('name')) {
                        $requerido = $a->getAttribute('use') === 'required';
                        $res['atributos'][$documento][trim($p->getAttribute('name'))][$a->getAttribute('name')] = [
                          'nombre' => $a->getAttribute('name'),
                          'tipo' => $a->getAttribute('type') ?: null,
                          'minOccurs' => $requerido ? 1 : 0,
                          'maxOccurs' => 1,
                          'contenedor' => 'atributo',
                          'campoMT' => null,
                          'linea' => $a->getLineNo(),
                          'cita' => "$nombre:" . $a->getLineNo(),
                          'esGrupo' => false,
                        ];
                        break;
                    }
                }
            }
        }
        return $res;
    }

    /**
     * Longitud que debe decir el comentario, con el criterio conservador (regla de Abilio del 20/12/2026): si el XSD y el
     * MT dan rangos distintos, vale la intersección, el mínimo mayor y el máximo menor. Del XSD cuentan las facetas
     * length, minLength y maxLength de un tipo sin patrón propio ni unión; los literales de una enumeración no amplían el
     * rango (los que no entran van a 'literalesFueraDeLongitud').
     *
     * - 'igual': con fila del MT, el comentario dice la intersección (o el MT, si el XSD no declara longitud: decimales,
     *   listas como "8,12,13,14").
     * - 'dentro': sin fila del MT (ekuat-ia no transcribe todas las tablas), el rango del comentario tiene que caber en el
     *   del XSD; puede ser más estricto, porque el MT puede pedir menos.
     * - 'vacia': la intersección no deja ningún valor.
     *
     * Grupos: 'igual' a "". Null si no hay con qué comparar.
     *
     * @return array{modo: string, valor: ?string, min: ?int, max: ?int, fuente: string}|null
     */
    private static function longitudEsperada(array $o, string $archivo, array $f, ?string $campoMT, ?array $filasMT): ?array
    {
        if ($o['esGrupo']) {
            return ['modo' => 'igual', 'valor' => '', 'min' => null, 'max' => null, 'fuente' => 'grupo'];
        }
        $xMin = null;
        $xMax = null;
        if (!isset($f['patron']) && !isset($f['union'])) {
            $xMin = isset($f['length']) ? (int) $f['length'] : (isset($f['minLength']) ? (int) $f['minLength'] : null);
            $xMax = isset($f['length']) ? (int) $f['length'] : (isset($f['maxLength']) ? (int) $f['maxLength'] : null);
        }
        $rangoXsd = self::rango($xMin, $xMax);
        $citaXsd = $o['contenedor'] === 'atributo' ? $o['cita'] : "$archivo:{$o['linea']}";
        $fila = $filasMT !== null && $campoMT !== null ? ($filasMT[$campoMT] ?? null) : null;
        $mt = $fila !== null ? self::normalizarLongitud($fila['longitud']) : '';
        if ($mt !== '') {
            if (preg_match('/^(\d+)(?:-(\d+))?$/', $mt, $r) === 1) {
                $min = max((int) $r[1], $xMin ?? 0);
                $max = min((int) ($r[2] ?? $r[1]), $xMax ?? PHP_INT_MAX);
                $fuente = $rangoXsd === null
                  ? "el MT ({$fila['fuente']}: $mt)"
                  : "la intersección del MT ({$fila['fuente']}: $mt) y el XSD ($citaXsd: $rangoXsd)";
                return ['modo' => $min > $max ? 'vacia' : 'igual', 'valor' => $min > $max ? null : self::rango($min, $max), 'min' => $min, 'max' => $max, 'fuente' => $fuente];
            }
            return ['modo' => 'igual', 'valor' => $mt, 'min' => null, 'max' => null, 'fuente' => "el MT ({$fila['fuente']}: $mt)"];
        }
        if ($rangoXsd === null) {
            return null;
        }
        return ['modo' => 'dentro', 'valor' => null, 'min' => $xMin, 'max' => $xMax, 'fuente' => "el XSD ($citaXsd: $rangoXsd)"];
    }

    /**
     * Ocurrencia que debe decir el comentario, con el criterio conservador: con fila del MT ('igual'), obligatorio si
     * cualquiera de los dos lo exige y el máximo menor de los dos. En un xs:choice el minOccurs del XSD vale solo para la
     * opción elegida: el mínimo es el del MT. Sin fila del MT ('dentro'), el comentario tiene que caber en el XSD (puede
     * ser más estricto). 'vacia' si el mínimo supera al máximo.
     *
     * @return array{modo: string, valor: ?string, min: int, max: ?int, fuente: string}
     */
    private static function ocurrenciaEsperada(array $o, ?string $campoMT, ?array $filasMT, string $cita): array
    {
        $xMin = (int) $o['minOccurs'];
        $xMax = $o['maxOccurs'] === null ? null : (int) $o['maxOccurs'];
        $eleccion = $o['contenedor'] === 'choice';
        $xsd = "el XSD ($cita: $xMin-" . ($xMax ?? 'n') . ($eleccion ? ', opción de un xs:choice' : '') . ')';
        $fila = $filasMT !== null && $campoMT !== null ? ($filasMT[$campoMT] ?? null) : null;
        if ($fila !== null && preg_match('/^(\d+)-(\d+|n)$/', $fila['ocurrencia'], $r) === 1) {
            $mMax = $r[2] === 'n' ? null : (int) $r[2];
            $min = $eleccion ? (int) $r[1] : max($xMin, (int) $r[1]);
            $max = $xMax === null ? $mMax : ($mMax === null ? $xMax : min($xMax, $mMax));
            $vacia = $max !== null && $min > $max;
            return ['modo' => $vacia ? 'vacia' : 'igual', 'valor' => $vacia ? null : $min . '-' . ($max ?? 'n'), 'min' => $min, 'max' => $max,
              'fuente' => "la intersección de $xsd y el MT ({$fila['fuente']}: {$fila['ocurrencia']})"];
        }
        return ['modo' => 'dentro', 'valor' => null, 'min' => $eleccion ? 0 : $xMin, 'max' => $xMax, 'fuente' => $xsd];
    }

    /** Qué tiene de malo el valor del comentario frente a lo esperado, o null si cumple (o no hay con qué comparar). */
    private static function fueraDe(?array $esperada, string $valor, bool $esOcurrencia): ?string
    {
        if ($esperada === null || $esperada['modo'] === 'vacia') {
            return null;
        }
        $normal = $esOcurrencia ? $valor : self::normalizarLongitud($valor);
        if ($esperada['modo'] === 'igual') {
            return $normal === $esperada['valor'] ? null : "se espera \"{$esperada['valor']}\" según {$esperada['fuente']}";
        }
        $rango = self::rangoDe($normal, $esOcurrencia);
        $limites = $esOcurrencia ? $esperada['min'] . '-' . ($esperada['max'] ?? 'n') : (string) self::rango($esperada['min'], $esperada['max']);
        if ($rango === null) {
            return $normal === '' ? "falta; tiene que caber en $limites según {$esperada['fuente']}" : null;
        }
        [$min, $max] = $rango;
        $cabe = ($esperada['min'] === null || $min >= $esperada['min']) && ($esperada['max'] === null || ($max !== null && $max <= $esperada['max']));
        return $cabe ? null : "tiene que caber en $limites según {$esperada['fuente']}";
    }

    /** "4-60", "3", "mín. 4" o "máx. 255"; null sin límites. */
    private static function rango(?int $min, ?int $max): ?string
    {
        if ($min === null && $max === null) {
            return null;
        }
        if ($min === null) {
            return "máx. $max";
        }
        if ($max === null) {
            return "mín. $min";
        }
        return $min === $max ? (string) $min : "$min-$max";
    }

    /**
     * Límites de una longitud normalizada ("4-60", "3") o de una ocurrencia ("0-1", "1-n"; máximo null = sin límite);
     * null si no es un rango simple (decimales, listas, vacío).
     *
     * @return array{0: int, 1: ?int}|null
     */
    private static function rangoDe(string $valor, bool $esOcurrencia): ?array
    {
        if ($esOcurrencia) {
            return preg_match('/^(\d+)-(\d+|n)$/', $valor, $r) === 1 ? [(int) $r[1], $r[2] === 'n' ? null : (int) $r[2]] : null;
        }
        return preg_match('/^(\d+)(?:-(\d+))?$/', $valor, $r) === 1 ? [(int) $r[1], (int) ($r[2] ?? $r[1])] : null;
    }

    /** Facetas del tipo simple de una declaración (o de un atributo), como las da facetas(); [] si no tiene. */
    private static function facetasDelElemento(array $o, string $archivo, array $xsd): array
    {
        $nodo = $o['contenedor'] === 'atributo' ? null : ($xsd['nodos'][$archivo][$o['linea']] ?? null);
        $tipoSimple = null;
        if ($nodo !== null) {
            $inline = null;
            foreach ($nodo->childNodes as $hijo) {
                if ($hijo instanceof DOMElement && $hijo->localName === 'simpleType') {
                    $inline = $hijo;
                }
            }
            $nombreTipo = (string) preg_replace('/^.*:/', '', $nodo->getAttribute('type'));
            $tipoSimple = $inline ?? ($xsd['simples'][$nombreTipo] ?? null);
        } elseif ($o['tipo'] !== null) {
            $tipoSimple = $xsd['simples'][(string) preg_replace('/^.*:/', '', $o['tipo'])] ?? null;
        }
        return $tipoSimple !== null ? self::facetas($tipoSimple, $xsd['simples']) : [];
    }

    /**
     * Literales de la enumeración del XSD cuya longitud no entra en la longitud documentada (un rango simple).
     *
     * @return list<array{0: string, 1: int}> literal y cantidad de caracteres
     */
    private static function literalesFuera(array $f, string $documentada): array
    {
        $rango = self::rangoDe($documentada, false);
        if ($rango === null || !isset($f['literales'])) {
            return [];
        }
        $res = [];
        foreach ($f['literales'] as $literal) {
            $largo = (int) preg_match_all('/./su', $literal);
            if ($largo < $rango[0] || $largo > $rango[1]) {
                $res[] = [$literal, $largo];
            }
        }
        return $res;
    }

    /**
     * Facetas de un tipo simple, del más derivado al tipo base (las del derivado mandan): length, minLength, maxLength,
     * 'literales' (los de la enumeración, con 'nombreTipo' y 'citaTipo' del tipo que los declara), 'patron' (si hay un
     * patrón que fija la forma) y 'union'.
     *
     * @return array<string, mixed>
     */
    private static function facetas(DOMElement $tipo, array $simples, int $profundidad = 0): array
    {
        $res = [];
        foreach ($tipo->childNodes as $hijo) {
            if (!$hijo instanceof DOMElement) {
                continue;
            }
            if ($hijo->localName === 'union' || $hijo->localName === 'list') {
                $res['union'] = '1';
            }
            if ($hijo->localName !== 'restriction') {
                continue;
            }
            $literales = [];
            foreach ($hijo->childNodes as $faceta) {
                if (!$faceta instanceof DOMElement) {
                    continue;
                }
                $valor = $faceta->getAttribute('value');
                if (in_array($faceta->localName, ['length', 'minLength', 'maxLength'], true)) {
                    $res[$faceta->localName] ??= $valor;
                } elseif ($faceta->localName === 'pattern' && !in_array($valor, self::PATRONES_GENERICOS, true)) {
                    $res['patron'] = $valor;
                } elseif ($faceta->localName === 'enumeration') {
                    $literales[] = $valor;
                }
            }
            if ($literales !== [] && !isset($res['literales'])) {
                $res['literales'] = $literales;
                $res['nombreTipo'] = $tipo->getAttribute('name') !== '' ? $tipo->getAttribute('name') : '(en línea)';
                $res['citaTipo'] = basename(str_replace('\\', '/', (string) $tipo->ownerDocument?->documentURI)) . ':' . $tipo->getLineNo();
            }
            $base = (string) preg_replace('/^.*:/', '', $hijo->getAttribute('base'));
            if ($profundidad < 8 && isset($simples[$base])) {
                $res += self::facetas($simples[$base], $simples, $profundidad + 1);
            }
        }
        return $res;
    }

    // --- Comentarios ---------------------------------------------------------------------------------------------------

    /**
     * Lectura tolerante de un comentario que no tiene la forma canónica ("//E921 Dirección del local de salida",
     * "// GEC002 - Identificador del DTE - 44 - 1-1"): ID, longitud, ocurrencia y descripción, lo que se reconozca.
     *
     * @return array{id: ?string, longitud: ?string, ocurrencia: ?string, descripcion: ?string}
     */
    public static function comentarioFlexible(?string $comentario): array
    {
        $res = ['id' => null, 'longitud' => null, 'ocurrencia' => null, 'descripcion' => null];
        if ($comentario === null) {
            return $res;
        }
        $t = trim((string) preg_replace('/^\/+\s*/', '', $comentario));
        if (preg_match('/^([A-Z]{1,5}\d{2,3}[a-z]?)\b\s*-?\s*(.*)$/u', $t, $m) !== 1) {
            return $res;
        }
        $res['id'] = $m[1];
        $resto = $m[2];
        // De atrás para adelante: ocurrencia y longitud, separadas por " - ", "-" o espacios.
        if (preg_match('/^(.*?)[\s-]*\b(\d+-(?:\d+|n))\s*$/u', $resto, $x) === 1) {
            $res['ocurrencia'] = $x[2];
            $resto = $x[1];
        }
        if (preg_match('/^(.*?)(?:\s+-\s*|\s+|^)((?:\d+(?:-\d+)?(?:p\(\d+(?:-\d+)?\)|p\d+)?)|[xXG])(?:\s*\([^)]*\))?[\s-]*$/u', $resto, $x) === 1) {
            $res['longitud'] = $x[2];
            $resto = $x[1];
        }
        $descripcion = trim((string) preg_replace('/[\s;:-]+$/u', '', trim($resto)));
        $res['descripcion'] = $descripcion !== '' ? $descripcion : null;
        return $res;
    }

    /**
     * Comentario canónico propuesto para corregir una discrepancia: ID del catálogo, longitud y ocurrencia con el
     * criterio conservador (la esperada; o la del comentario si cabe en lo que permite el XSD, y si no, recortada a eso)
     * y la descripción del comentario (o la del MT).
     */
    private static function propuesta(array $entrada, ?string $comentario, ?array $c, ?array $longitud, array $ocurrencia, ?array $filasMT): ?string
    {
        $flexible = $c !== null ? ['id' => $c['id'], 'longitud' => $c['longitud'] ?? null, 'ocurrencia' => $c['ocurrencia'], 'descripcion' => $c['descripcion']] : self::comentarioFlexible($comentario);
        $id = $entrada['campoMT'] ?? $flexible['id'];
        if ($id === null) {
            return null;
        }
        $mt = $filasMT[$id] ?? null;
        $delComentario = (string) preg_replace('/\s+/u', '', (string) $flexible['longitud']);
        if ($longitud !== null && $longitud['modo'] === 'igual') {
            $valor = (string) $longitud['valor'];
        } elseif ($longitud !== null && $longitud['modo'] === 'dentro') {
            $valor = self::recortar(self::normalizarLongitud($delComentario), $longitud, false);
        } elseif ($longitud !== null) {
            $valor = '';
        } else {
            $valor = self::normalizarLongitud($delComentario);
            if ($valor === '' && $mt !== null) {
                $valor = self::normalizarLongitud($mt['longitud']);
            }
        }
        // Notación de los comentarios: la del comentario si dice lo mismo; los decimales con "p" ("1-15p(0-8)").
        $valor = $delComentario !== '' && self::normalizarLongitud($delComentario) === $valor ? $delComentario : (string) preg_replace('/(?<=\d)\(/', 'p(', $valor);
        $ocurrenciaPropuesta = $ocurrencia['modo'] === 'igual' ? (string) $ocurrencia['valor'] : self::recortar((string) $flexible['ocurrencia'], $ocurrencia, true);
        $esGrupo = $longitud !== null && $longitud['fuente'] === 'grupo';
        $descripcion = $flexible['descripcion'] ?? (($mt['descripcion'] ?? '') !== '' ? $mt['descripcion'] : '?');
        return "// $id - " . ($esGrupo ? 'G' : ($valor === '' ? '?' : $valor)) . ' - ' . ($ocurrenciaPropuesta === '' ? '?' : $ocurrenciaPropuesta) . " - $descripcion";
    }

    /** El valor del comentario si cabe en los límites de $esperada ('dentro'); si no, recortado a ellos ("" si no se puede). */
    private static function recortar(string $valor, array $esperada, bool $esOcurrencia): string
    {
        if (self::fueraDe($esperada, $valor, $esOcurrencia) === null && $valor !== '') {
            return $valor;
        }
        $rango = self::rangoDe($valor, $esOcurrencia);
        $min = $esperada['min'];
        $max = $esperada['max'];
        if ($rango !== null) {
            $min = $min === null ? $rango[0] : max($min, $rango[0]);
            $max = $max === null ? $rango[1] : ($rango[1] === null ? $max : min($max, $rango[1]));
        }
        if ($esOcurrencia) {
            return $max !== null && $min > $max ? '' : $min . '-' . ($max ?? 'n');
        }
        return $min === null || $max === null || $min > $max ? '' : (string) self::rango($min, $max);
    }

    private static function relativo(string $raiz, string $ruta): string
    {
        $r = str_replace('\\', '/', $ruta);
        $base = rtrim(str_replace('\\', '/', $raiz), '/') . '/';
        return str_starts_with($r, $base) ? substr($r, strlen($base)) : $r;
    }

    private static function exportar(mixed $valor, int $nivel): string
    {
        if (!is_array($valor)) {
            return var_export($valor, true);
        }
        $lista = array_is_list($valor);
        if (array_filter($valor, 'is_array') === []) {
            $partes = [];
            foreach ($valor as $k => $x) {
                $partes[] = ($lista ? '' : var_export($k, true) . ' => ') . var_export($x, true);
            }
            return '[' . implode(', ', $partes) . ']';
        }
        $sangria = str_repeat('  ', $nivel + 1);
        $partes = [];
        foreach ($valor as $k => $x) {
            $partes[] = $sangria . ($lista ? '' : var_export($k, true) . ' => ') . self::exportar($x, $nivel + 1) . ',';
        }
        return "[\n" . implode("\n", $partes) . "\n" . str_repeat('  ', $nivel) . ']';
    }
}
