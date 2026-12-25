<?php

/**
 * Receta 10: cancelar un documento aprobado (evento del emisor) con CancelarDE.
 *
 * Correr: php docs/recetas/10-cancelacion.php
 * Imprime: 0600 Aprobado
 * Responde: la captura del 09/10/2026 de una cancelación aprobada (RespuestasSifenFactory::EVENTO_0600).
 *
 * En sifen-test, esperá al menos 3 minutos entre la aprobación del DE y la cancelación: el reloj del servicio va
 * adelantado y una cancelación inmediata se rechaza con 4009.
 *
 * El cuerpo entre "receta:inicio" y "receta:fin" es el de producción (ver _arranque.php).
 */

require __DIR__ . '/_arranque.php';

\IonysDev\Pkuatia\Recetas\Arranque::iniciar([
    'rEnviEventoDe' => \IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory::EVENTO_0600,
]);

// receta:inicio
use IonysDev\Pkuatia\Sifen;

$cdc = '01800000005001001000000122026011517391544290'; // CDC del documento aprobado (44 dígitos)

// El motivo lleva entre 5 y 500 caracteres; la fecha de firma es la hora actual de Asunción.
$respuesta = Sifen::CancelarDE($cdc, 'Anulación por error en los datos del comprobante');

$evento = $respuesta->getResultados()[0]; // un resultado por evento del sobre
echo $evento->getCodigo() . ' ' . $evento->getEstado()?->value . "\n";
// receta:fin
