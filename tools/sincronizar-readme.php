<?php

/**
 * Copia en el README los ejemplos de las recetas de docs/recetas (Fase E, E7; Q-E5 = A).
 *
 * Uso: php tools/sincronizar-readme.php [--comprobar] [<archivo.md> ...]   (por defecto, README.md)
 *
 * Cada bloque ```php que sigue a una línea <!-- receta: docs/recetas/NN-nombre.php --> pasa a ser el código de esa
 * receta: la región de producción completa o, si la receta marca fragmentos con "// readme:inicio" y "// readme:fin",
 * solo esos fragmentos con los `use` que nombran (el detalle, en tools/SincronizadorReadme.php y docs/recetas/README.md).
 *
 * Sin opciones escribe el archivo (conserva sus finales de línea). Con --comprobar no escribe nada: lista los bloques
 * que no coinciden con su receta y sale con 1 si hay alguno. Sale con 2 si un archivo no existe o una marca o una
 * receta está mal formada.
 *
 * Cuándo correrlo: después de editar una receta que el README muestra. tests/Unit/Documentacion/ReadmeDocTest.php
 * falla, también en el CI, si el README no está sincronizado.
 */
require_once __DIR__ . '/SincronizadorReadme.php';

$raiz = dirname(__DIR__);
$comprobar = false;
$archivos = [];
foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--comprobar') {
        $comprobar = true;
    } elseif (str_starts_with($arg, '-')) {
        fwrite(STDERR, "Opción desconocida: $arg\nUso: php tools/sincronizar-readme.php [--comprobar] [<archivo.md> ...]\n");
        exit(2);
    } else {
        $archivos[] = $arg;
    }
}
if ($archivos === []) {
    $archivos[] = "$raiz/README.md";
}

$diferencias = 0;
foreach ($archivos as $archivo) {
    $contenido = is_file($archivo) ? file_get_contents($archivo) : false;
    if ($contenido === false) {
        fwrite(STDERR, "No existe $archivo.\n");
        exit(2);
    }
    try {
        $resultado = SincronizadorReadme::sincronizar($raiz, $contenido);
    } catch (RuntimeException $e) {
        fwrite(STDERR, "$archivo: {$e->getMessage()}\n");
        exit(2);
    }
    $nombre = basename($archivo);
    $distintos = array_filter($resultado['bloques'], fn (array $b) => $b['actual'] !== $b['esperado']);
    foreach ($distintos as $bloque) {
        echo "$nombre:{$bloque['linea']}: el bloque de {$bloque['receta']} no coincide con la receta.\n";
    }
    $diferencias += count($distintos);
    $recetas = count(array_unique(array_column($resultado['bloques'], 'receta')));
    $resumen = count($resultado['bloques']) . " bloques de $recetas recetas";
    if ($comprobar) {
        echo $distintos === [] ? "$nombre: sincronizado ($resumen).\n" : "$nombre: " . count($distintos) . " de $resumen sin sincronizar: correr php tools/sincronizar-readme.php.\n";
    } elseif ($resultado['contenido'] !== $contenido) {
        file_put_contents($archivo, $resultado['contenido']);
        echo "$nombre: " . count($distintos) . " bloques actualizados ($resumen).\n";
    } else {
        echo "$nombre: sin cambios ($resumen).\n";
    }
}
exit($comprobar && $diferencias > 0 ? 1 : 0);
