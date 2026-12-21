<?php

/**
 * Regenera src/Resources/codigos/campos.php, el catálogo de campos (Fase E, paso E3; evaluación §11.2 punto 2).
 *
 * Uso: php tools/generar-catalogo-campos.php [--docs=<ruta al clon de ekuat-ia>]   (por defecto docs/sifen-ai, si está)
 *
 * Las fuentes del catálogo están todas en el repositorio: src/Core/Fields (reflexión), src/Resources/codigos
 * (elementos-de.php, elementos-evento.php y campos-metodos.php), src/Resources/xsd y tools/mt-complemento.php. Antes de
 * escribir controla el comentario de cada propiedad (ID, longitud y ocurrencia) con el criterio conservador XSD↔MT:
 * contra el XSD, las filas de tools/mt-complemento.php y, si encuentra el clon de ekuat-ia, las tablas de campos del MT.
 * Si hay alguna discrepancia no escribe nada: lista cada una con el comentario propuesto y sale con 1. Los comentarios
 * no son API: se corrigen en la propiedad.
 *
 * Cuándo correrlo: al agregar o renombrar una propiedad, un setter o un getter de src/Core/Fields, al cambiar el
 * comentario de una propiedad o campos-metodos.php, y después de regenerar elementos-de.php o elementos-evento.php con
 * tools/generar-catalogos.php. tests/Unit/Resources/CatalogoCamposSincroniaTest.php detecta la diferencia, también en
 * el CI.
 */
require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/GeneradorCatalogoCampos.php';

$raiz = dirname(__DIR__);
$docs = "$raiz/docs/sifen-ai";
$docsPedido = false;
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--docs=')) {
        $docs = substr($arg, 7);
        $docsPedido = true;
    }
}
$conMT = is_file("$docs/03-estructura-xml/campos-obligatorios.md");
if ($docsPedido && !$conMT) {
    fwrite(STDERR, "No se encontró el clon de ekuat-ia en $docs.\n");
    exit(1);
}

$analisis = GeneradorCatalogoCampos::analizar($raiz, $conMT ? GeneradorCatalogoCampos::filasMT($docs) : null);
if ($analisis['discrepancias'] !== []) {
    foreach ($analisis['discrepancias'] as $d) {
        fwrite(STDERR, "[{$d['tipo']}] {$d['archivo']}:{$d['linea']} \${$d['propiedad']}\n    {$d['detalle']}\n"
          . "    actual:    {$d['comentario']}\n    propuesta: " . ($d['propuesta'] ?? '(sin propuesta)') . "\n");
    }
    fwrite(STDERR, count($analisis['discrepancias']) . " comentarios no coinciden con el catálogo: corregirlos y volver a correr. No se escribió campos.php.\n");
    exit(1);
}

$codigos = "$raiz/src/Resources/codigos";
$ruta = "$codigos/campos.php";
$referencia = is_file($ruta) ? $ruta : "$codigos/elementos-de.php";
$eol = str_contains((string) file_get_contents($referencia), "\r\n") ? "\r\n" : "\n";
$catalogo = $analisis['catalogo'];
GeneradorCatalogoCampos::escribir($ruta, $catalogo, GeneradorCatalogoCampos::ORIGEN, $eol);

$conSetter = count(array_filter($catalogo['campos'], fn (array $e) => $e['setter'] !== null));
echo 'campos.php: ' . count($catalogo['campos']) . " campos ($conSetter con setter), " . count($catalogo['excepciones']) . ' excepciones a la regla de nombres, '
  . count($catalogo['idsDelComentario']) . ' IDs del comentario, ' . count($catalogo['literalesFueraDeLongitud']) . ' literales fuera de longitud, '
  . count($catalogo['sinClase']) . ' elementos sin clase, '
  . count($catalogo['sinElemento']) . " propiedades sin elemento.\n";
echo $conMT ? "Comentarios controlados contra el XSD, los catálogos, tools/mt-complemento.php y el MT de $docs.\n" : "Sin el clon de ekuat-ia: comentarios controlados contra el XSD, los catálogos y tools/mt-complemento.php (no contra las tablas del MT de ekuat-ia).\n";
