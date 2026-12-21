<?php

/**
 * Receta 16: nominar una factura emitida sin receptor identificado (evento del emisor).
 *
 * Correr: php docs/recetas/16-nominacion.php
 * Imprime: 0600 Aprobado
 * Responde: la respuesta de un evento aprobado (RespuestasSifenFactory::EVENTO_0600). No hay captura de una
 * nominación: el rRetEnviEventoDe tiene el mismo formato para todos los eventos, pero esta respuesta es ilustrativa.
 *
 * El cuerpo entre "receta:inicio" y "receta:fin" es el de producción (ver _arranque.php).
 */

require __DIR__ . '/_arranque.php';

\IonysDev\Pkuatia\Recetas\Arranque::iniciar([
    'rEnviEventoDe' => \IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory::EVENTO_0600,
]);

// receta:inicio
use IonysDev\Pkuatia\Core\Constants\RecNat;
use IonysDev\Pkuatia\Core\Constants\RecTiOpe;
use IonysDev\Pkuatia\Core\Constants\TipIDRec;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\RGEveNom;
use IonysDev\Pkuatia\Sifen;

$nominacion = new RGEveNom();
$nominacion->setId('01800000005001001000000122026011517391544290'); // CDC de la factura innominada
$nominacion->setMotEve('Nominación de factura innominada');
$nominacion->setINatRec(RecNat::NoContribuyente);
$nominacion->setITiOpe(RecTiOpe::B2C);
$nominacion->setCPaisRec('PRY');
$nominacion->setITipIDRec(TipIDRec::CedulaParaguaya);
$nominacion->setDNumIDRec('1234567');
$nominacion->setDNomRec('Juan Perez');

$respuesta = Sifen::NominarFE($nominacion);

$evento = $respuesta->getResultados()[0];
echo $evento->getCodigo() . ' ' . $evento->getEstado()?->value . "\n";
// receta:fin
