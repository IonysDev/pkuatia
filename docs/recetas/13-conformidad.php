<?php

/**
 * Receta 13: dar conformidad total con un documento recibido (evento del receptor).
 *
 * Correr: php docs/recetas/13-conformidad.php
 * Imprime: 0600 Aprobado
 * Responde: la respuesta de un evento aprobado (RespuestasSifenFactory::EVENTO_0600). No hay captura de un evento del
 * receptor aprobado: el rRetEnviEventoDe tiene el mismo formato para todos los eventos, pero esta respuesta es
 * ilustrativa. Los eventos del receptor se firman con el certificado del receptor (si no, el SIFEN responde 0143).
 *
 * El cuerpo entre "receta:inicio" y "receta:fin" es el de producción (ver _arranque.php).
 */

require __DIR__ . '/_arranque.php';

\IonysDev\Pkuatia\Recetas\Arranque::iniciar([
    'rEnviEventoDe' => \IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory::EVENTO_0600,
]);

// receta:inicio
use IonysDev\Pkuatia\Sifen;

$cdc = '01800000005001001000000122026011517391544290'; // CDC del documento recibido

// 1: conformidad total; 2: parcial, que además exige la fecha estimada de recepción.
$respuesta = Sifen::ConformarDE($cdc, 1);

$evento = $respuesta->getResultados()[0];
echo $evento->getCodigo() . ' ' . $evento->getEstado()?->value . "\n";
// receta:fin
