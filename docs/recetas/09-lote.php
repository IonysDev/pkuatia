<?php

/**
 * Receta 09: enviar dos facturas en un lote (EnviarLoteDE) y esperar su resultado (EsperarResultadoLote).
 *
 * Correr: php docs/recetas/09-lote.php
 * Imprime: 0300 lote encolado; 0362 a los 600 s: 2 de 2 aprobados
 * Responde: las capturas del 11/10/2026 de la recepción del lote y de su consulta a los 10 minutos
 * (RespuestasSifenFactory::LOTE_0300 y CONSULTA_LOTE_0362).
 *
 * El cuerpo entre "receta:inicio" y "receta:fin" es el de producción (ver _arranque.php), salvo la función $esperar,
 * que en la receta solo suma los segundos en lugar de dormir: en producción se omite (EsperarResultadoLote usa
 * sleep()) o se reemplaza por una que reprograme la consulta en una cola propia.
 */

require __DIR__ . '/_arranque.php';

\IonysDev\Pkuatia\Recetas\Arranque::iniciar([
    'rEnvioLote' => \IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory::LOTE_0300,
    'rEnviConsLoteDe' => \IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory::CONSULTA_LOTE_0362,
]);

// receta:inicio
use IonysDev\Pkuatia\Core\Constants\CamCondOpe;
use IonysDev\Pkuatia\Core\Constants\CamFEIndPres;
use IonysDev\Pkuatia\Core\Constants\CamIVAAfecIVA;
use IonysDev\Pkuatia\Core\Constants\CamIVATasaIVA;
use IonysDev\Pkuatia\Core\Constants\EmisRecTipCont;
use IonysDev\Pkuatia\Core\Constants\OpeComTipTrans;
use IonysDev\Pkuatia\Core\Constants\PaConEIniTiPago;
use IonysDev\Pkuatia\Core\Constants\RecTiOpe;
use IonysDev\Pkuatia\Core\DocumentosElectronicos\Factura;
use IonysDev\Pkuatia\Sifen;

$ahora = new \DateTime('now', new \DateTimeZone('America/Asuncion'));

// readme:inicio
// Hasta 50 rDE firmados, del mismo tipo de documento y del mismo RUC emisor, sin CDC repetidos.
$facturaFirmada = function (int $numero, string $precio) use ($ahora): string {
    // readme:fin
    $factura = new Factura(CamCondOpe::Contado);
    $factura->setTimbrado(numTimb: 12345678, fechaInicio: new \DateTime('2024-01-01'), numEst: 1, numExp: 1, numDoc: $numero);
    $factura->setFechaEmision($ahora);
    $factura->setEmisor(
        rucEmisor: '80000000',
        dv: 5,
        tipoContribuyente: EmisRecTipCont::PersonaJuridica,
        tipoRegimen: null,
        nombreEmisor: 'Empresa Emisora de Ejemplo SA',
        nombreFantasia: null,
        callePrincipal: 'Av. Principal',
        casaNro: '100',
        calleSecundaria: null,
        complementoDir: null,
        codDep: 1,
        codDistrito: null,
        codCiud: 1,
        telefono: '021000000',
        email: 'emisor@example.com',
        nombreSucursal: null
    );
    $factura->addEmisorActividadEconomica(47190, 'Comercio al por menor');
    $factura->setReceptor(
        nombre: 'Cliente Receptor SA',
        esContribuyente: true,
        tipoOperacion: RecTiOpe::B2B,
        codPais: 'PRY',
        tipoContribuyente: EmisRecTipCont::PersonaJuridica,
        ruc: '80012345',
        dv: 0,
        tipoIdentificacion: null,
        nroIdentificacion: null,
        nombreFantasia: null,
        callePrincipal: null,
        numeroCasa: null,
        codigoDepartamento: null,
        codigoDistrito: null,
        codigoCiudad: null,
        telefono: null,
        celular: null,
        email: null,
        codigoDeCliente: null
    );
    $factura->setTipoDeTransaccion(OpeComTipTrans::VentaMercaderia);
    $factura->setIndicadorPresencia(CamFEIndPres::Presencial);
    $factura->addItem(
        codigo: 'PROD001',
        descripcion: 'Producto de ejemplo',
        codUnidadMedida: 77, // UNI
        cantidad: '1',
        precisionMoneda: 0,
        precioUnit: $precio,
        totalBruto: null,
        afectIVA: CamIVAAfecIVA::Gravado,
        proporcionGravadaIVA: '100',
        tasaDeIVA: CamIVATasaIVA::IVA10
    );
    $factura->calcTotSub(0);
    $factura->addPago(PaConEIniTiPago::Efectivo, $precio, 'PYG');
    // readme:inicio
    return Sifen::FirmarDE($factura->facturaToRDE(), $ahora);
};

$recepcion = Sifen::EnviarLoteDE([$facturaFirmada(5, '100000'), $facturaFirmada(6, '250000')]);
if (!$recepcion->fueEncolado()) { // 0300
    throw new \RuntimeException("Lote no recibido: {$recepcion->getCodigo()} {$recepcion->getMensaje()}");
}
$nroLote = $recepcion->getNumeroLote(); // guardarlo como texto: tiene 17 dígitos o más

// Primera consulta a los 10 minutos y después cada 10, mientras el lote siga en procesamiento (0361).
$segundosEsperados = 0;
$resultado = Sifen::EsperarResultadoLote(
    $nroLote,
    esperar: function (int $segundos) use (&$segundosEsperados): void {
        $segundosEsperados += $segundos;
    }
);

$documentos = $resultado->getDocumentos();
$aprobados = count(array_filter($documentos, fn ($documento) => $documento->esAprobado()));
echo "{$recepcion->getCodigo()} lote encolado; {$resultado->getCodigo()} a los $segundosEsperados s: "
    . "$aprobados de " . count($documentos) . " aprobados\n";
// readme:fin
// receta:fin
