<?php

/**
 * Receta 17: actualizar los datos del transporte de una nota de remisión: cambio de chofer (evento del emisor).
 *
 * Correr: php docs/recetas/17-actualizacion-transporte.php
 * Imprime: 0600 Aprobado
 * Responde: la respuesta de un evento aprobado (RespuestasSifenFactory::EVENTO_0600). No hay captura de una
 * actualización de transporte: el rRetEnviEventoDe tiene el mismo formato para todos los eventos, pero esta respuesta
 * es ilustrativa.
 *
 * El cuerpo entre "receta:inicio" y "receta:fin" es el de producción (ver _arranque.php).
 */

require __DIR__ . '/_arranque.php';

\IonysDev\Pkuatia\Recetas\Arranque::iniciar([
    'rEnviEventoDe' => \IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory::EVENTO_0600,
]);

// receta:inicio
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\RGeVeTr;
use IonysDev\Pkuatia\Sifen;

// Motivos (dMotEv): 1 cambio del local de entrega, 2 cambio del chofer, 3 cambio del transportista, 4 cambio del vehículo.
$transporte = new RGeVeTr();
$transporte->setId('01800000005001001000000122026011517391544290'); // CDC de la nota de remisión
$transporte->setDMotEv(2);
$transporte->setDNomChof('Chofer Nuevo Lopez');
$transporte->setDNumIDChof('7654321');

$respuesta = Sifen::ActualizarDatosTransporte($transporte);

$evento = $respuesta->getResultados()[0];
echo $evento->getCodigo() . ' ' . $evento->getEstado()?->value . "\n";
// receta:fin
