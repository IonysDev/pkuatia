<?php

/**
 * Receta 04: factura electrónica con ítems exento, gravado al 5 % y gravado al 10 % con descuento por ítem.
 *
 * Correr: php docs/recetas/04-fe-iva-mixto-descuento.php
 * Imprime: 0260 Aprobado (total 192000)
 * Responde: la captura del 13/10/2026 de una FE con redondeo de IVA (RespuestasSifenFactory::C14_REDONDEO_0260).
 *
 * El cuerpo entre "receta:inicio" y "receta:fin" es el de producción (ver _arranque.php).
 */

require __DIR__ . '/_arranque.php';

\IonysDev\Pkuatia\Recetas\Arranque::iniciar([
    'rEnviDe' => \IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory::C14_REDONDEO_0260,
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

$factura = new Factura(CamCondOpe::Contado);
$factura->setTimbrado(numTimb: 12345678, fechaInicio: new \DateTime('2024-01-01'), numEst: 1, numExp: 1, numDoc: 4);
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
// readme:inicio
$factura->setTipoDeTransaccion(OpeComTipTrans::MixtoMercaderiaServicios);
$factura->setIndicadorPresencia(CamFEIndPres::Presencial);

// Exento: afectación Exento, proporción gravada 0 y tasa 0.
$factura->addItem(
    codigo: 'SRV001',
    descripcion: 'Servicio exento',
    codUnidadMedida: 77, // UNI
    cantidad: '1',
    precisionMoneda: 0,
    precioUnit: '50000',
    totalBruto: null,
    afectIVA: CamIVAAfecIVA::Exento,
    proporcionGravadaIVA: '0',
    tasaDeIVA: CamIVATasaIVA::ExentoExonerado
);
// Gravado al 5 %.
$factura->addItem(
    codigo: 'PROD005',
    descripcion: 'Producto gravado 5%',
    codUnidadMedida: 77,
    cantidad: '2',
    precisionMoneda: 0,
    precioUnit: '21000',
    totalBruto: null,
    afectIVA: CamIVAAfecIVA::Gravado,
    proporcionGravadaIVA: '100',
    tasaDeIVA: CamIVATasaIVA::IVA5
);
// Gravado al 10 % con un descuento particular de 10 000 por unidad: el IVA se calcula sobre el precio con descuento.
$factura->addItem(
    codigo: 'PROD010',
    descripcion: 'Producto gravado 10% con descuento',
    codUnidadMedida: 77,
    cantidad: '1',
    precisionMoneda: 0,
    precioUnit: '110000',
    totalBruto: null,
    afectIVA: CamIVAAfecIVA::Gravado,
    proporcionGravadaIVA: '100',
    tasaDeIVA: CamIVATasaIVA::IVA10,
    descuentoUnitarioParticular: '10000'
);
$factura->calcTotSub(0); // calcula subtotales por tasa, descuentos e IVA con el redondeo del SIFEN

$total = $factura->gTotSub->getDTotGralOpe(); // 50 000 + 42 000 + 100 000
$factura->addPago(PaConEIniTiPago::Efectivo, $total, 'PYG');
// readme:fin

$respuesta = Sifen::EnviarDE(Sifen::FirmarDE($factura->facturaToRDE(), $ahora));

echo $respuesta->getCodigo() . ' ' . $respuesta->getEstado()?->value . " (total $total)\n";
// receta:fin
