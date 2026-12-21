<?php

/**
 * Receta 15: desconocer un documento emitido a nombre propio (evento del receptor no contribuyente, con cédula).
 *
 * Correr: php docs/recetas/15-desconocimiento.php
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
use IonysDev\Pkuatia\Core\Constants\TipIDRec;
use IonysDev\Pkuatia\Sifen;

$asuncion = new \DateTimeZone('America/Asuncion');
$cdc = '01800000005001001000000122026011517391544290'; // CDC del documento desconocido

$respuesta = Sifen::DesconocerDE(
    cdc: $cdc,
    fechaEmision: new \DateTime('2026-01-15 10:00:00', $asuncion),
    fechaRecepcion: new \DateTime('2026-01-15 18:00:00', $asuncion),
    nombreReceptor: 'Juan Perez',
    motivo: 'No reconozco esta operación comercial',
    tipoDocumentoIdentidad: TipIDRec::CedulaParaguaya, // receptor no contribuyente: tipo y número de documento
    nroDocumentoIdentidad: '1234567'
);

$evento = $respuesta->getResultados()[0];
echo $evento->getCodigo() . ' ' . $evento->getEstado()?->value . "\n";
// receta:fin
