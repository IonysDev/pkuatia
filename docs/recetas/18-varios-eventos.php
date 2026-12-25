<?php

/**
 * Receta 18: registrar varios eventos en un solo sobre con RegistrarEvento (cinco conformidades) y leer el resultado
 * de cada uno.
 *
 * Correr: php docs/recetas/18-varios-eventos.php
 * Imprime: 0 de 5 aprobados; rechazados: 1:0143, 2:0143, 3:0143, 4:0143, 5:0143
 * Responde: la captura del 11/10/2026 de cinco eventos del receptor firmados con el certificado del emisor, que el
 * SIFEN rechazó uno por uno con 0143 (RespuestasSifenFactory::EVENTOS_RECEPTOR_0143). Con el certificado del receptor
 * se aprueban: la receta muestra cómo leer cada resultado, también cuando el sobre se rechaza.
 *
 * El cuerpo entre "receta:inicio" y "receta:fin" es el de producción (ver _arranque.php).
 */

require __DIR__ . '/_arranque.php';

\IonysDev\Pkuatia\Recetas\Arranque::iniciar([
    'rEnviEventoDe' => \IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory::EVENTOS_RECEPTOR_0143,
]);

// receta:inicio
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
// receta:fin
