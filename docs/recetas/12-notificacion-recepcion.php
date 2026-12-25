<?php

/**
 * Receta 12: notificar la recepción de un documento recibido (evento del receptor contribuyente).
 *
 * Correr: php docs/recetas/12-notificacion-recepcion.php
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
use IonysDev\Pkuatia\Utils\RucUtils;

$asuncion = new \DateTimeZone('America/Asuncion');
$cdc = '01800000005001001000000122026011517391544290'; // CDC del documento recibido

$respuesta = Sifen::NotificarRecepcionDE(
    cdc: $cdc,
    fechaEmision: new \DateTime('2026-01-15 10:00:00', $asuncion), // la del documento recibido
    fechaRecepcion: new \DateTime('2026-01-15 18:00:00', $asuncion),
    nombreReceptor: 'Empresa Receptora S.A.',
    totalGs: 150000, // total del documento en guaraníes
    rucReceptor: '80012345', // receptor contribuyente: RUC y DV; sin RUC, tipo y número de documento
    dvReceptor: RucUtils::CalcDV('80012345')
);

$evento = $respuesta->getResultados()[0];
echo $evento->getCodigo() . ' ' . $evento->getEstado()?->value . "\n";
// receta:fin
