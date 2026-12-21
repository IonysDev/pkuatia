<?php

/**
 * Receta 03: factura electrónica en dólares con tipo de cambio global y pago en la misma moneda.
 *
 * Correr: php docs/recetas/03-fe-moneda-extranjera.php
 * Imprime: 0260 Aprobado (USD 331.1)
 * Responde: la captura del 13/10/2026 de una FE en USD (RespuestasSifenFactory::C14_USD_ITEM_0260).
 *
 * El cuerpo entre "receta:inicio" y "receta:fin" es el de producción (ver _arranque.php).
 */

require __DIR__ . '/_arranque.php';

\IonysDev\Pkuatia\Recetas\Arranque::iniciar([
    'rEnviDe' => \IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory::C14_USD_ITEM_0260,
]);

// receta:inicio
use IonysDev\Pkuatia\Core\Constants\CamCondOpe;
use IonysDev\Pkuatia\Core\Constants\CamFEIndPres;
use IonysDev\Pkuatia\Core\Constants\CamIVAAfecIVA;
use IonysDev\Pkuatia\Core\Constants\CamIVATasaIVA;
use IonysDev\Pkuatia\Core\Constants\EmisRecTipCont;
use IonysDev\Pkuatia\Core\Constants\OpeComCondTipCam;
use IonysDev\Pkuatia\Core\Constants\OpeComTipTrans;
use IonysDev\Pkuatia\Core\Constants\PaConEIniTiPago;
use IonysDev\Pkuatia\Core\Constants\RecTiOpe;
use IonysDev\Pkuatia\Core\DocumentosElectronicos\Factura;
use IonysDev\Pkuatia\Sifen;

$ahora = new \DateTime('now', new \DateTimeZone('America/Asuncion'));

$factura = new Factura(CamCondOpe::Contado);
$factura->setTimbrado(numTimb: 12345678, fechaInicio: new \DateTime('2024-01-01'), numEst: 1, numExp: 1, numDoc: 3);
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
$factura->setIndicadorPresencia(CamFEIndPres::Electronica);

// readme:inicio
// Moneda de la operación y tipo de cambio global (un solo tipo de cambio para todo el documento).
$factura->setMoneda('USD');
$factura->setCondicionTipoDeCambio(OpeComCondTipCam::Global);
$factura->setTipoDeCambio('7300');

$factura->addItem(
    codigo: 'EXP001',
    descripcion: 'Producto en moneda extranjera',
    codUnidadMedida: 77, // UNI
    cantidad: '2',
    precisionMoneda: 2, // el USD se informa con dos decimales
    precioUnit: '165.55',
    totalBruto: null,
    afectIVA: CamIVAAfecIVA::Gravado,
    proporcionGravadaIVA: '100',
    tasaDeIVA: CamIVATasaIVA::IVA10
);
$factura->calcTotSub(2);

// El pago va en la moneda de la operación, con el mismo tipo de cambio; el total sale de los totales calculados.
$total = $factura->gTotSub->getDTotGralOpe();
$factura->addPago(PaConEIniTiPago::Efectivo, $total, 'USD', '7300');

$respuesta = Sifen::EnviarDE(Sifen::FirmarDE($factura->facturaToRDE(), $ahora));
// readme:fin

echo $respuesta->getCodigo() . ' ' . $respuesta->getEstado()?->value . " (USD $total)\n";
// receta:fin
