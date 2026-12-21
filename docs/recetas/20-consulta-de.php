<?php

/**
 * Receta 20: consultar un documento por su CDC y leer sus datos como objetos de la librería.
 *
 * Correr: php docs/recetas/20-consulta-de.php
 * Imprime: 0422 Factura electrónica 001-001-0000113 a Cliente Receptor SA por 12150000
 * Responde: la captura anonimizada del 09/10/2026 (RespuestasSifenFactory::CONSULTA_DE_0422).
 *
 * El cuerpo entre "receta:inicio" y "receta:fin" es el de producción (ver _arranque.php).
 */

require __DIR__ . '/_arranque.php';

\IonysDev\Pkuatia\Recetas\Arranque::iniciar([
    'rEnviConsDe' => \IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory::CONSULTA_DE_0422,
]);

// receta:inicio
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
// receta:fin
