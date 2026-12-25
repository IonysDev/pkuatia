<?php

/**
 * Receta 19: consultar un RUC en el SIFEN (razón social, estado y si es facturador electrónico).
 *
 * Correr: php docs/recetas/19-consulta-ruc.php
 * Imprime: 0502 EMPRESA DE PRUEBA S.A., Activo, facturador electrónico: no
 * Responde: la captura anonimizada del 09/10/2026 (RespuestasSifenFactory::RUC_0502).
 *
 * El cuerpo entre "receta:inicio" y "receta:fin" es el de producción (ver _arranque.php).
 */

require __DIR__ . '/_arranque.php';

\IonysDev\Pkuatia\Recetas\Arranque::iniciar([
    'rEnviConsRUC' => \IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory::RUC_0502,
]);

// receta:inicio
use IonysDev\Pkuatia\Sifen;

$respuesta = Sifen::ConsultarRUC('80000000'); // sin el dígito verificador

if ($respuesta->fueEncontrado()) { // 0502
    $facturador = $respuesta->esFacturadorElectronico() ? 'sí' : 'no';
    echo "{$respuesta->getCodigo()} {$respuesta->getRazonSocial()}, {$respuesta->getEstadoRuc()?->descripcion()}, "
        . "facturador electrónico: $facturador\n";
} else { // por ejemplo, 0500 "RUC inexistente"
    echo "{$respuesta->getCodigo()} {$respuesta->getMensaje()}\n";
}
// receta:fin
