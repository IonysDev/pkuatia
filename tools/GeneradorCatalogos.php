<?php

/**
 * Generador de los catálogos de src/Resources/codigos/ a partir de ekuat-ia (Fase C, paso C5; elementos-evento en la
 * Fase E, paso E2).
 *
 * No forma parte del autoload de la librería: lo usan tools/generar-catalogos.php (línea de comandos) y
 * tests/Unit/Resources/CatalogosSincroniaTest.php (require_once). Lee las tablas Markdown de
 * 08-errores-y-respuestas/*.md y 03-estructura-xml/campos-obligatorios.md y los XSD fieles de 00-fuentes/xsd/
 * (DE_v150.xsd; Evento_v150.xsd, Evento_Types_v150.xsd y siRecepEvento_v150.xsd).
 *
 * Reglas de lectura:
 * - Las marcas del MT ([NUEVO], [MODIFICADO], [NT-023], **negrita**) se quitan de todas las celdas.
 * - Las filas ~~tachadas~~ (eliminadas en v150) se conservan con vigente = false.
 * - Los códigos repetidos, si los hubiera, se conservan todos (desde la NT-018 la tabla 11.6.7 ya no repite 4313-4323).
 * - En respuestas-ws.md se omite la tabla "tal como aparece en el MT" (12.3.4.3, con el 0421 "(sic)") y se toman los
 *   "Códigos vigentes" de la resolución del 03/10/2026 con los IDs BL01, BL02 y BL03.
 */
final class GeneradorCatalogos
{
    private const IDS_CONSULTA_DE = ['0420' => 'BL01', '0421' => 'BL02', '0422' => 'BL03'];

    /** @return array<string, array> nombre de catálogo => datos (lo que devuelve cada archivo PHP) */
    public static function generarTodo(string $docs): array
    {
        $errores = "$docs/08-errores-y-respuestas";
        $ids = self::idsPorCampo(file_get_contents("$docs/03-estructura-xml/campos-obligatorios.md"));
        return [
          'validaciones-de' => self::validacionesDe(file_get_contents("$errores/errores-validacion.md")),
          'validaciones-evento' => self::validacionesEvento(file_get_contents("$errores/eventos-respuesta.md")),
          'respuestas-ws' => self::respuestasWs(file_get_contents("$errores/respuestas-ws.md")),
          'elementos-de' => self::elementosDe("$docs/00-fuentes/xsd/DE_v150.xsd", $ids),
          'elementos-evento' => self::elementosEvento("$docs/00-fuentes/xsd", file_get_contents("$errores/eventos-respuesta.md")),
        ];
    }

    /** Validaciones del DE (MT §12.4): tablas con ID, Mensaje, Código y Tipo. */
    public static function validacionesDe(string $md): array
    {
        $entradas = [];
        foreach (self::tablas($md) as $tabla) {
            $c = self::columnas($tabla['columnas'], ['id' => ['ID'], 'mensaje' => ['Mensaje'], 'codigo' => ['Código'], 'estado' => ['Tipo'], 'observacion' => ['Observación']]);
            if ($c === null) {
                continue;
            }
            foreach ($tabla['filas'] as $fila) {
                $entrada = self::entrada($fila, $c, $tabla['seccion'], 'errores-validacion.md');
                if ($entrada !== null) {
                    $entradas[] = $entrada;
                }
            }
        }
        return ['origen' => 'ekuat-ia 08-errores-y-respuestas/errores-validacion.md (MT v150 §12.4)', 'entradas' => $entradas];
    }

    /** Validaciones de los eventos (MT §11.6): tablas con N° Val, ID, Mensaje de Validación, Código, Observación y E. */
    public static function validacionesEvento(string $md): array
    {
        $entradas = [];
        foreach (self::tablas($md) as $tabla) {
            $c = self::columnas($tabla['columnas'], ['id' => ['ID'], 'mensaje' => ['Mensaje de Validación'], 'codigo' => ['Código'], 'estado' => ['E'], 'observacion' => ['Observación']]);
            if ($c === null || !in_array('N° Val', $tabla['columnas'], true)) {
                continue;
            }
            foreach ($tabla['filas'] as $fila) {
                $entrada = self::entrada($fila, $c, $tabla['seccion'], 'eventos-respuesta.md');
                if ($entrada !== null) {
                    $entradas[] = $entrada;
                }
            }
        }
        return ['origen' => 'ekuat-ia 08-errores-y-respuestas/eventos-respuesta.md (MT v150 §11.6)', 'entradas' => $entradas];
    }

    /** Códigos de los web services (MT §12.2 y §12.3). */
    public static function respuestasWs(string $md): array
    {
        $entradas = [];
        foreach (self::tablas($md) as $tabla) {
            // Tabla de la resolución 0420/0421/0422: Código | Resultado | E | Fuente.
            if ($tabla['columnas'][0] === 'Código' && in_array('Fuente', $tabla['columnas'], true)) {
                foreach ($tabla['filas'] as $fila) {
                    $codigo = self::codigo($fila['celdas'][0]);
                    if ($codigo === null) {
                        continue;
                    }
                    $entradas[] = [
                      'codigo' => $codigo,
                      'id' => self::IDS_CONSULTA_DE[$codigo] ?? null,
                      'mensaje' => self::sinParentesisFinal(self::limpiar($fila['celdas'][1])),
                      'estado' => self::limpiar($fila['celdas'][2]),
                      'grupo' => $tabla['seccion'],
                      'observacion' => self::limpiar($fila['celdas'][3] ?? ''),
                      'vigente' => !$fila['tachada'],
                      'fuente' => 'respuestas-ws.md:' . $fila['linea'],
                    ];
                }
                continue;
            }
            $c = self::columnas($tabla['columnas'], ['id' => ['ID'], 'mensaje' => ['Resultado de Validación'], 'codigo' => ['Código'], 'estado' => ['E'], 'observacion' => ['Observaciones']]);
            if ($c === null || str_contains($tabla['columnas'][$c['codigo']], 'MT 12.3.4.3')) {
                continue;
            }
            foreach ($tabla['filas'] as $fila) {
                $entrada = self::entrada($fila, $c, $tabla['seccion'], 'respuestas-ws.md');
                if ($entrada !== null) {
                    $entrada['mensaje'] = self::sinParentesisFinal($entrada['mensaje']);
                    $entradas[] = $entrada;
                }
            }
        }
        return ['origen' => 'ekuat-ia 08-errores-y-respuestas/respuestas-ws.md (MT v150 §12.2-12.3, resolución 0420/0421/0422 del 03/10/2026)', 'entradas' => $entradas];
    }

    /** ID del MT por nombre de elemento XML (03-estructura-xml/campos-obligatorios.md). */
    public static function idsPorCampo(string $md): array
    {
        $ids = [];
        foreach (self::tablas($md) as $tabla) {
            $c = self::columnas($tabla['columnas'], ['id' => ['ID'], 'campo' => ['Campo']]);
            if ($c === null) {
                continue;
            }
            foreach ($tabla['filas'] as $fila) {
                $campo = self::limpiar($fila['celdas'][$c['campo']] ?? '');
                $id = self::limpiar($fila['celdas'][$c['id']] ?? '');
                if ($campo !== '' && preg_match('/^[A-Z]{1,3}\d{3}[a-z]?$/', $id) && !isset($ids[$campo])) {
                    $ids[$campo] = $id;
                }
            }
        }
        return $ids;
    }

    /**
     * Elementos y tipos complejos del XSD fiel, con línea, ocurrencias, padre y el ID del MT.
     *
     * @param array<string, string> $idsPorCampo
     */
    public static function elementosDe(string $xsd, array $idsPorCampo): array
    {
        $doc = new DOMDocument();
        $doc->load($xsd, LIBXML_NONET);
        $xp = new DOMXPath($doc);
        $xp->registerNamespace('xs', 'http://www.w3.org/2001/XMLSchema');
        $tipos = [];
        foreach ($xp->query('//xs:complexType[@name]') as $nodo) {
            /** @var DOMElement $nodo */
            $tipos[$nodo->getAttribute('name')] = ['linea' => $nodo->getLineNo(), 'hijos' => []];
        }
        $elementos = [];
        foreach ($xp->query('//xs:element') as $nodo) {
            /** @var DOMElement $nodo */
            $ocurrencia = self::ocurrencia($nodo, $xp);
            if ($ocurrencia === null || $ocurrencia['padre'] === null) {
                continue;
            }
            $nombre = $ocurrencia['nombre'];
            $tipo = $ocurrencia['tipo'];
            $ocurrencia['campoMT'] = $idsPorCampo[$nombre] ?? null;
            $ocurrencia['esGrupo'] = $ocurrencia['esGrupo'] || ($tipo !== null && str_starts_with($tipo, 'tg')) || $tipo === 'tDE';
            $elementos[$nombre][] = $ocurrencia;
            if (isset($tipos[$ocurrencia['padre']])) {
                $tipos[$ocurrencia['padre']]['hijos'][] = $nombre;
            }
        }
        return ['origen' => 'ekuat-ia 00-fuentes/xsd/DE_v150.xsd (copia fiel, líneas citables) + 03-estructura-xml/campos-obligatorios.md (ID del MT)', 'tipos' => $tipos, 'elementos' => $elementos];
    }

    /**
     * Elementos del sobre de eventos (Fase E, paso E2; Q-C7): las declaraciones de Evento_v150.xsd (copia fiel, líneas
     * citables) que se alcanzan desde gGroupGesEve, la raíz de siRecepEvento_v150.xsd, con el formato de elementos-de más
     * la clave 'xsd' (archivo de la línea), y el ID del MT por evento de las tablas de campos de eventos-respuesta.md.
     *
     * - Cada tabla de campos se asigna al subárbol de su primera fila (GDE: gGroupGesEve; GEC: rGeVeCan; GET: rGeVeTr…),
     *   así un mismo nombre recibe el ID de su evento (Id = GEC002 en trGeVeCan y GET002 en trGeVeTr). La búsqueda no
     *   baja a un tipo que contiene la raíz de otra tabla (tgGroupEvt, el contenido de gGroupTiEvt).
     * - 'huerfanos': tipos complejos de Evento_v150.xsd que no se alcanzan desde gGroupGesEve (trGeDeVTr, los grupos
     *   Recep/Emi/Set, los eventos de la SET…) y tipos simples de Evento_Types_v150.xsd que nada alcanzable usa. No
     *   entran al catálogo.
     * - 'diferencias': toda fila de las tablas de campos que no queda como campoMT de un elemento del catálogo (fuera del
     *   sobre, atributo, eliminada, solo en el MT), las ocurrencias que difieren entre el MT y el XSD (el catálogo guarda
     *   la del XSD, que es la que valida; la documentación sigue el criterio conservador XSD↔MT) y los elementos
     *   alcanzables sin fila en el MT.
     *
     * @param string $dirXsd Carpeta de las copias fieles (00-fuentes/xsd de ekuat-ia).
     * @param string $md     Contenido de 08-errores-y-respuestas/eventos-respuesta.md.
     */
    public static function elementosEvento(string $dirXsd, string $md): array
    {
        $xsd = 'Evento_v150.xsd';
        $doc = new DOMDocument();
        $doc->load("$dirXsd/$xsd", LIBXML_NONET);
        $xp = new DOMXPath($doc);
        $xp->registerNamespace('xs', 'http://www.w3.org/2001/XMLSchema');
        $complejos = [];
        $atributos = [];
        foreach ($xp->query('/xs:schema/xs:complexType[@name]') as $nodo) {
            /** @var DOMElement $nodo */
            $nombreTipo = $nodo->getAttribute('name');
            $complejos[$nombreTipo] = $nodo->getLineNo();
            foreach ($xp->query('./xs:attribute[@name]', $nodo) as $atributo) {
                /** @var DOMElement $atributo */
                $atributos[$nombreTipo][$atributo->getAttribute('name')] = ['linea' => $atributo->getLineNo(), 'tipo' => $atributo->getAttribute('type')];
            }
        }
        $todas = [];
        foreach ($xp->query('//xs:element') as $nodo) {
            /** @var DOMElement $nodo */
            $ocurrencia = self::ocurrencia($nodo, $xp);
            if ($ocurrencia === null || $ocurrencia['padre'] === null) {
                continue;
            }
            $ocurrencia['esGrupo'] = $ocurrencia['esGrupo'] || isset($complejos[$ocurrencia['tipo'] ?? '']);
            $ocurrencia['xsd'] = $xsd;
            $todas[] = $ocurrencia;
        }

        // La raíz es el único elemento global de siRecepEvento_v150.xsd (gGroupGesEve, de tipo tgGroupGesEve).
        $docRaiz = new DOMDocument();
        $docRaiz->load("$dirXsd/siRecepEvento_v150.xsd", LIBXML_NONET);
        $xpRaiz = new DOMXPath($docRaiz);
        $xpRaiz->registerNamespace('xs', 'http://www.w3.org/2001/XMLSchema');
        /** @var DOMElement $nodoRaiz */
        $nodoRaiz = $xpRaiz->query('/xs:schema/xs:element[@name]')->item(0);
        $raiz = self::ocurrencia($nodoRaiz, $xpRaiz);
        $raiz['esGrupo'] = $raiz['esGrupo'] || isset($complejos[$raiz['tipo'] ?? '']);
        $raiz['xsd'] = 'siRecepEvento_v150.xsd';

        $alcanzables = [];
        $pendientes = [self::contenido($raiz, $complejos)];
        while ($pendientes !== []) {
            $padre = array_shift($pendientes);
            if ($padre === null || isset($alcanzables[$padre])) {
                continue;
            }
            $alcanzables[$padre] = true;
            foreach ($todas as $ocurrencia) {
                if ($ocurrencia['padre'] === $padre) {
                    $pendientes[] = self::contenido($ocurrencia, $complejos);
                }
            }
        }
        $lista = [$raiz];
        foreach ($todas as $ocurrencia) {
            if (isset($alcanzables[$ocurrencia['padre']])) {
                $lista[] = $ocurrencia;
            }
        }

        $tablas = self::tablasDeCampos($md);
        $raices = array_map(fn (array $filas) => $filas[0]['campo'], $tablas);
        $diferencias = [];
        foreach ($tablas as $filas) {
            $cabeza = $filas[0];
            $desde = array_keys(array_filter($lista, fn (array $o) => $o['nombre'] === $cabeza['campo']));
            if ($desde === []) {
                // Toda la tabla queda fuera del sobre (eventos automáticos por interoperabilidad: GER, GERA, GEA, GERE).
                $declaracion = null;
                foreach ($todas as $ocurrencia) {
                    if ($ocurrencia['nombre'] === $cabeza['campo']) {
                        $declaracion = $ocurrencia;
                        break;
                    }
                }
                $contenido = $declaracion !== null ? self::contenido($declaracion, $complejos) : null;
                $detalle = $declaracion === null
                    ? "{$cabeza['campo']} no se declara en $xsd."
                    : "{$cabeza['campo']} se declara en {$declaracion['padre']} ($xsd:{$declaracion['linea']}), que no se alcanza desde gGroupGesEve: no forma parte del sobre de siRecepEvento.";
                foreach ($filas as $k => $fila) {
                    $ocurrencia = $declaracion;
                    if ($k > 0) {
                        $hijas = array_values(array_filter($todas, fn (array $o) => $o['nombre'] === $fila['campo'] && $o['padre'] === $contenido));
                        $ocurrencia = $hijas[0] ?? null;
                    }
                    $diferencias[] = self::diferencia('fuera-del-sobre', $fila, $ocurrencia, $detalle);
                }
                continue;
            }
            self::asignar($lista, $desde, $cabeza, $diferencias);
            [$indices, $tiposDelAlcance] = self::subarbol($lista, $desde, $raices, $complejos);
            foreach (array_slice($filas, 1) as $fila) {
                $encontrados = array_values(array_filter($indices, fn (int $i) => $lista[$i]['nombre'] === $fila['campo']));
                if ($fila['tachada']) {
                    $ocurrencia = $encontrados !== [] ? $lista[$encontrados[0]] : null;
                    $diferencias[] = self::diferencia('eliminado', $fila, $ocurrencia, $ocurrencia === null
                        ? 'Tachado en el MT (eliminado en v150) y sin declaración en el XSD.'
                        : 'Tachado en el MT (eliminado en v150) pero declarado en el XSD: el catálogo no le asigna el ID.');
                    continue;
                }
                if ($encontrados !== []) {
                    self::asignar($lista, $encontrados, $fila, $diferencias);
                    continue;
                }
                foreach ($tiposDelAlcance as $tipo) {
                    if (isset($atributos[$tipo][$fila['campo']])) {
                        $duenos = array_values(array_filter($lista, fn (array $o) => self::contenido($o, $complejos) === $tipo));
                        $dueno = $duenos[0]['nombre'] ?? $tipo;
                        $diferencias[] = self::diferencia('atributo', $fila, ['nombre' => $fila['campo'], 'padre' => $tipo, 'xsd' => $xsd, 'linea' => $atributos[$tipo][$fila['campo']]['linea']],
                            "Es un atributo de $dueno ($tipo), no un elemento: el catálogo lista elementos y libxml nombra a $dueno en sus errores.");
                        continue 2;
                    }
                }
                $diferencias[] = self::diferencia('solo-en-mt', $fila, null, "No se declara en el subárbol de {$cabeza['campo']} en $xsd.");
            }
        }

        // Elementos alcanzables sin fila en el MT: se informan si el grupo que los contiene tiene ID; los hijos de un grupo
        // que tampoco lo tiene quedan cubiertos por la entrada del grupo.
        foreach ($lista as $i => $ocurrencia) {
            if ($ocurrencia['campoMT'] !== null || $ocurrencia['padre'] === null) {
                continue;
            }
            $duenos = array_values(array_filter($lista, fn (array $o) => $o['campoMT'] !== null && self::contenido($o, $complejos) === $ocurrencia['padre']));
            if ($duenos === []) {
                continue;
            }
            $detalle = "Se declara en {$ocurrencia['padre']} ({$duenos[0]['nombre']}, {$duenos[0]['campoMT']}) y no tiene fila en las tablas de campos del MT";
            if ($ocurrencia['esGrupo']) {
                $detalle .= ': grupo sin tabla de campos en eventos-respuesta.md; sus ' . count(self::subarbol($lista, [$i], [], $complejos)[0]) . ' elementos quedan sin ID del MT';
            }
            $diferencias[] = self::diferencia('solo-en-xsd', null, $ocurrencia, $detalle . '.');
        }

        $elementos = [];
        $tipos = [];
        $usados = [];
        foreach ($lista as $ocurrencia) {
            $elementos[$ocurrencia['nombre']][] = $ocurrencia;
            $usados[] = $ocurrencia['tipo'];
        }
        $huerfanos = [];
        foreach ($complejos as $nombreTipo => $linea) {
            if (!isset($alcanzables[$nombreTipo])) {
                $huerfanos[$nombreTipo] = ['xsd' => $xsd, 'linea' => $linea];
                continue;
            }
            $hijos = array_filter($lista, fn (array $o) => $o['padre'] === $nombreTipo);
            $tipos[$nombreTipo] = ['linea' => $linea, 'hijos' => array_values(array_map(fn (array $o) => $o['nombre'], $hijos))];
            foreach ($atributos[$nombreTipo] ?? [] as $atributo) {
                $usados[] = $atributo['tipo'];
            }
        }
        foreach (self::simplesSinUso("$dirXsd/Evento_Types_v150.xsd", array_values(array_filter($usados))) as $nombreTipo => $linea) {
            $huerfanos[$nombreTipo] = ['xsd' => 'Evento_Types_v150.xsd', 'linea' => $linea];
        }
        return [
          'origen' => 'ekuat-ia 00-fuentes/xsd/Evento_v150.xsd (copia fiel, líneas citables; solo lo alcanzable desde gGroupGesEve de siRecepEvento_v150.xsd) + Evento_Types_v150.xsd (tipos simples sin uso) + 08-errores-y-respuestas/eventos-respuesta.md (ID del MT por evento, tablas de campos)',
          'tipos' => $tipos,
          'elementos' => $elementos,
          'huerfanos' => $huerfanos,
          'diferencias' => $diferencias,
        ];
    }

    /**
     * Una declaración xs:element (por nombre o por ref) con su padre (el tipo complejo con nombre o el elemento que la
     * contiene; null si es global), el contenedor, las ocurrencias y la línea. campoMT queda en null y esGrupo dice solo
     * si declara un tipo complejo en línea: cada catálogo completa los dos. Null si no tiene name ni ref.
     */
    private static function ocurrencia(DOMElement $nodo, DOMXPath $xp): ?array
    {
        if ($nodo->hasAttribute('name')) {
            $original = $nodo->getAttribute('name');
            $nombre = trim($original);
            $tipo = $nodo->hasAttribute('type') ? $nodo->getAttribute('type') : null;
        } elseif ($nodo->hasAttribute('ref')) {
            $ref = $nodo->getAttribute('ref');
            $original = $ref;
            $nombre = str_contains($ref, ':') ? substr($ref, strpos($ref, ':') + 1) : $ref;
            $tipo = $ref;
        } else {
            return null;
        }
        $padre = null;
        $contenedor = 'sequence';
        $contenedorFijado = false;
        for ($a = $nodo->parentNode; $a instanceof DOMElement; $a = $a->parentNode) {
            if (!$contenedorFijado && in_array($a->localName, ['sequence', 'choice', 'all'], true)) {
                $contenedor = $a->localName;
                $contenedorFijado = true;
            }
            if ($a->localName === 'complexType' && $a->hasAttribute('name')) {
                $padre = $a->getAttribute('name');
                break;
            }
            if ($a->localName === 'element' && $a->hasAttribute('name')) {
                $padre = trim($a->getAttribute('name'));
                break;
            }
        }
        $max = $nodo->hasAttribute('maxOccurs') ? $nodo->getAttribute('maxOccurs') : '1';
        return [
          'nombre' => $nombre,
          'nombreOriginal' => $original,
          'tipo' => $tipo,
          'minOccurs' => $nodo->hasAttribute('minOccurs') ? (int) $nodo->getAttribute('minOccurs') : 1,
          'maxOccurs' => $max === 'unbounded' ? null : (int) $max,
          'padre' => $padre,
          'contenedor' => $contenedor,
          'linea' => $nodo->getLineNo(),
          'campoMT' => null,
          'esGrupo' => $xp->query('./xs:complexType', $nodo)->length > 0,
        ];
    }

    /** De qué cuelgan los hijos de una ocurrencia: su tipo complejo con nombre, su nombre (tipo en línea) o null. */
    private static function contenido(array $ocurrencia, array $complejos): ?string
    {
        if ($ocurrencia['tipo'] !== null && isset($complejos[$ocurrencia['tipo']])) {
            return $ocurrencia['tipo'];
        }
        return $ocurrencia['esGrupo'] ? $ocurrencia['nombre'] : null;
    }

    /**
     * Índices de $lista en el subárbol de las ocurrencias $desde y tipos recorridos. No baja a un tipo que contiene la
     * raíz de otra tabla del MT ($raices), como tgGroupEvt, que despacha a rGeVeCan, rGeVeTr…
     *
     * @param list<int>    $desde
     * @param list<string> $raices
     * @return array{0: list<int>, 1: list<string>}
     */
    private static function subarbol(array $lista, array $desde, array $raices, array $complejos): array
    {
        $propias = array_map(fn (int $i) => $lista[$i]['nombre'], $desde);
        $indices = [];
        $tipos = [];
        $pendientes = array_map(fn (int $i) => self::contenido($lista[$i], $complejos), $desde);
        while ($pendientes !== []) {
            $padre = array_shift($pendientes);
            if ($padre === null || in_array($padre, $tipos, true)) {
                continue;
            }
            $hijos = array_keys(array_filter($lista, fn (array $o) => $o['padre'] === $padre));
            $despacha = array_filter($hijos, fn (int $i) => in_array($lista[$i]['nombre'], $raices, true) && !in_array($lista[$i]['nombre'], $propias, true));
            if ($despacha !== []) {
                continue;
            }
            $tipos[] = $padre;
            foreach ($hijos as $i) {
                $indices[] = $i;
                $pendientes[] = self::contenido($lista[$i], $complejos);
            }
        }
        return [$indices, $tipos];
    }

    /** Asigna el ID de una fila del MT a las ocurrencias y registra si la ocurrencia del MT difiere de la del XSD. */
    private static function asignar(array &$lista, array $indices, array $fila, array &$diferencias): void
    {
        foreach ($indices as $i) {
            $ocurrencia = $lista[$i];
            if ($ocurrencia['campoMT'] !== null && $ocurrencia['campoMT'] !== $fila['id']) {
                $diferencias[] = self::diferencia('conflicto', $fila, $ocurrencia, "Ya tenía el ID {$ocurrencia['campoMT']} por otra tabla del MT.");
                continue;
            }
            $lista[$i]['campoMT'] = $fila['id'];
            if ($ocurrencia['contenedor'] === 'choice' || preg_match('/^(\d+)-(\d+)$/', $fila['ocurrencia'], $m) !== 1) {
                continue;
            }
            if ((int) $m[1] !== $ocurrencia['minOccurs'] || (int) $m[2] !== $ocurrencia['maxOccurs']) {
                $enXsd = $ocurrencia['minOccurs'] . '-' . ($ocurrencia['maxOccurs'] ?? 'n');
                // Criterio conservador XSD↔MT: obligatorio si cualquiera lo exige y el máximo menor.
                $conservadora = max((int) $m[1], $ocurrencia['minOccurs']) . '-' . min((int) $m[2], $ocurrencia['maxOccurs'] ?? PHP_INT_MAX);
                $cual = $conservadora === $fila['ocurrencia'] ? ' (la del MT)' : ($conservadora === $enXsd ? ' (la del XSD)' : '');
                $diferencias[] = self::diferencia('ocurrencia', $fila, $ocurrencia, "Ocurrencia {$fila['ocurrencia']} en el MT y $enXsd en el XSD (minOccurs/maxOccurs de la declaración): "
                  . "se documenta $conservadora$cual por el criterio conservador XSD↔MT; la validación sigue al XSD.");
            }
        }
    }

    private static function diferencia(string $tipo, ?array $fila, ?array $ocurrencia, string $detalle): array
    {
        return [
          'tipo' => $tipo,
          'id' => $fila['id'] ?? null,
          'elemento' => $fila['campo'] ?? $ocurrencia['nombre'] ?? null,
          'padre' => $ocurrencia['padre'] ?? null,
          'mt' => $fila !== null ? 'eventos-respuesta.md:' . $fila['linea'] : null,
          'xsd' => $ocurrencia !== null ? $ocurrencia['xsd'] . ':' . $ocurrencia['linea'] : null,
          'detalle' => $detalle,
        ];
    }

    /**
     * Tablas de campos de eventos-respuesta.md (las que tienen ID, Campo y Ocurrencia; no las de validaciones): filas con
     * ID del MT, nombre del elemento, ocurrencia, línea y si está tachada. La primera fila es la raíz del evento.
     *
     * @return list<list<array{id: string, campo: string, ocurrencia: string, linea: int, tachada: bool}>>
     */
    public static function tablasDeCampos(string $md): array
    {
        $res = [];
        foreach (self::tablas($md) as $tabla) {
            $c = self::columnas($tabla['columnas'], ['id' => ['ID'], 'campo' => ['Campo'], 'ocurrencia' => ['Ocurrencia']]);
            if ($c === null || in_array('N° Val', $tabla['columnas'], true)) {
                continue;
            }
            $filas = [];
            foreach ($tabla['filas'] as $fila) {
                $id = self::limpiar($fila['celdas'][$c['id']] ?? '');
                $campo = self::limpiar($fila['celdas'][$c['campo']] ?? '');
                if ($campo === '' || preg_match('/^[A-Z]{2,4}\d{3}$/', $id) !== 1) {
                    continue;
                }
                $filas[] = ['id' => $id, 'campo' => $campo, 'ocurrencia' => self::limpiar($fila['celdas'][$c['ocurrencia']] ?? ''), 'linea' => $fila['linea'], 'tachada' => $fila['tachada']];
            }
            if ($filas !== []) {
                $res[] = $filas;
            }
        }
        return $res;
    }

    /**
     * Tipos simples con nombre de un XSD que no usa ninguno de $usados, ni directa ni indirectamente (restriction/base,
     * list/itemType, union/memberTypes).
     *
     * @param list<string> $usados
     * @return array<string, int> nombre => línea
     */
    private static function simplesSinUso(string $archivo, array $usados): array
    {
        $doc = new DOMDocument();
        $doc->load($archivo, LIBXML_NONET);
        $xp = new DOMXPath($doc);
        $xp->registerNamespace('xs', 'http://www.w3.org/2001/XMLSchema');
        $simples = [];
        foreach ($xp->query('/xs:schema/xs:simpleType[@name]') as $nodo) {
            /** @var DOMElement $nodo */
            $referencias = [];
            foreach ($xp->query('.//xs:restriction/@base | .//xs:list/@itemType | .//xs:union/@memberTypes', $nodo) as $atributo) {
                array_push($referencias, ...preg_split('/\s+/', trim($atributo->nodeValue)));
            }
            $simples[$nodo->getAttribute('name')] = ['linea' => $nodo->getLineNo(), 'referencias' => $referencias];
        }
        $vistos = [];
        while ($usados !== []) {
            $tipo = array_shift($usados);
            if (isset($vistos[$tipo])) {
                continue;
            }
            $vistos[$tipo] = true;
            array_push($usados, ...$simples[$tipo]['referencias'] ?? []);
        }
        $res = [];
        foreach ($simples as $nombre => $simple) {
            if (!isset($vistos[$nombre])) {
                $res[$nombre] = $simple['linea'];
            }
        }
        return $res;
    }

    /** Escribe un catálogo como archivo PHP que devuelve el arreglo (una línea por entrada). */
    public static function escribir(string $ruta, array $datos, string $encabezado): void
    {
        file_put_contents($ruta, "<?php\n\n// " . str_replace("\n", "\n// ", $encabezado) . "\n// Generado por tools/generar-catalogos.php. NO EDITAR A MANO.\n\nreturn " . self::exportar($datos, 0) . ";\n");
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

    // --- Lectura de Markdown -------------------------------------------------------------------------------------

    /**
     * Tablas del Markdown: sección (último encabezado), columnas (limpias), filas (celdas crudas, línea, tachada).
     *
     * @return list<array{seccion: string, columnas: list<string>, filas: list<array{celdas: list<string>, linea: int, tachada: bool}>, linea: int}>
     */
    public static function tablas(string $md): array
    {
        $lineas = preg_split('/\r?\n/', $md);
        $n = count($lineas);
        $tablas = [];
        $seccion = '';
        for ($i = 0; $i < $n; $i++) {
            $l = $lineas[$i];
            if (preg_match('/^#{1,6}\s+(.*)$/', $l, $m)) {
                $seccion = self::limpiar($m[1]);
                continue;
            }
            if (str_starts_with($l, '|') && isset($lineas[$i + 1]) && preg_match('/^\|\s*:?-{2,}/', $lineas[$i + 1])) {
                $columnas = array_map([self::class, 'limpiar'], self::celdas($l));
                $filas = [];
                for ($j = $i + 2; $j < $n && str_starts_with($lineas[$j], '|'); $j++) {
                    $celdas = self::celdas($lineas[$j]);
                    $filas[] = ['celdas' => $celdas, 'linea' => $j + 1, 'tachada' => str_starts_with(trim($celdas[0] ?? ''), '~~')];
                }
                $tablas[] = ['seccion' => $seccion, 'columnas' => $columnas, 'filas' => $filas, 'linea' => $i + 1];
                $i = $j - 1;
            }
        }
        return $tablas;
    }

    /** Quita las marcas del MT y la negrita; colapsa espacios. */
    public static function limpiar(string $texto): string
    {
        $t = preg_replace('/\*\*\[[^\]]*\]\*\*/', '', $texto);
        $t = preg_replace('/\[(NUEVO|MODIFICADO|NT-\d+)[^\]]*\]/', '', $t);
        $t = str_replace(['~~', '**', '`'], '', $t);
        return trim(preg_replace('/\s+/', ' ', $t));
    }

    /** @return list<string> */
    private static function celdas(string $linea): array
    {
        $t = trim($linea);
        $t = preg_replace('/^\|/', '', $t);
        $t = preg_replace('/\|$/', '', $t);
        return array_map('trim', preg_split('/(?<!\\\\)\|/', $t));
    }

    /**
     * Índices de columna por nombre lógico; null si falta alguna de las obligatorias (las que no empiezan con '?').
     *
     * @param list<string> $columnas
     * @param array<string, list<string>> $buscadas
     * @return array<string, int>|null
     */
    private static function columnas(array $columnas, array $buscadas): ?array
    {
        $res = [];
        foreach ($buscadas as $clave => $nombres) {
            $indice = null;
            foreach ($columnas as $i => $col) {
                foreach ($nombres as $nombre) {
                    if ($col === $nombre || str_starts_with($col, $nombre . ' ')) {
                        $indice = $i;
                        break 2;
                    }
                }
            }
            if ($indice === null) {
                if ($clave === 'observacion') {
                    continue;
                }
                return null;
            }
            $res[$clave] = $indice;
        }
        return $res;
    }

    private static function entrada(array $fila, array $c, string $seccion, string $archivo): ?array
    {
        $celdas = $fila['celdas'];
        $codigo = self::codigo($celdas[$c['codigo']] ?? '');
        if ($codigo === null) {
            return null;
        }
        return [
          'codigo' => $codigo,
          'id' => self::limpiar($celdas[$c['id']] ?? '') ?: null,
          'mensaje' => self::limpiar($celdas[$c['mensaje']] ?? ''),
          'estado' => self::limpiar($celdas[$c['estado']] ?? ''),
          'grupo' => $seccion,
          'observacion' => isset($c['observacion']) ? self::limpiar($celdas[$c['observacion']] ?? '') : '',
          'vigente' => !$fila['tachada'],
          'fuente' => $archivo . ':' . $fila['linea'],
        ];
    }

    private static function codigo(string $celda): ?string
    {
        return preg_match('/(?<!\d)(\d{4})(?!\d)/', self::limpiar($celda), $m) ? $m[1] : null;
    }

    private static function sinParentesisFinal(string $texto): string
    {
        return trim(preg_replace('/\s*\([^()]*\)\s*$/', '', $texto));
    }
}
