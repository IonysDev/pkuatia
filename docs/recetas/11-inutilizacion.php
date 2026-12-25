<?php

/**
 * Receta 11: inutilizar un rango de números de factura que no se van a emitir (evento del emisor).
 *
 * Correr: php docs/recetas/11-inutilizacion.php
 * Imprime: 0600 Aprobado
 * Responde: la respuesta de un evento aprobado (RespuestasSifenFactory::EVENTO_0600). No hay captura de una
 * inutilización: el rRetEnviEventoDe tiene el mismo formato para todos los eventos, pero esta respuesta es ilustrativa.
 *
 * El cuerpo entre "receta:inicio" y "receta:fin" es el de producción (ver _arranque.php).
 */

require __DIR__ . '/_arranque.php';

\IonysDev\Pkuatia\Recetas\Arranque::iniciar([
    'rEnviEventoDe' => \IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory::EVENTO_0600,
]);

// receta:inicio
use IonysDev\Pkuatia\Core\Constants\TimbTiDE;
use IonysDev\Pkuatia\Sifen;

// Facturas 0000050 a 0000060 del establecimiento 001, punto de expedición 001, timbrado 12345678.
$respuesta = Sifen::InutilizarNumeros(
    timbrado: 12345678,
    nroEstablecimiento: 1,
    nroPuntoEmision: 1,
    nroDocumentoInicial: 50,
    nroDocumentoFinal: 60,
    tipoDE: TimbTiDE::Factura,
    motivo: 'Numeración salteada por error del sistema de facturación'
);

$evento = $respuesta->getResultados()[0];
echo $evento->getCodigo() . ' ' . $evento->getEstado()?->value . "\n";
// receta:fin
