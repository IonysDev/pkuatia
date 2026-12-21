<?php

/**
 * Receta 02: factura electrónica a crédito en dos cuotas a un consumidor final (B2C con cédula).
 *
 * Correr: php docs/recetas/02-fe-credito-cuotas.php
 * Imprime: 0260 Aprobado (2 cuotas)
 * Responde: la captura del 11/10/2026 de una FE en dos cuotas (RespuestasSifenFactory::ENVIO_FE_CUOTAS_0260).
 *
 * El cuerpo entre "receta:inicio" y "receta:fin" es el de producción (ver _arranque.php).
 */

require __DIR__ . '/_arranque.php';

\IonysDev\Pkuatia\Recetas\Arranque::iniciar([
    'rEnviDe' => \IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory::ENVIO_FE_CUOTAS_0260,
]);

// receta:inicio
use IonysDev\Pkuatia\Core\Constants\CamCondOpe;
use IonysDev\Pkuatia\Core\Constants\CamFEIndPres;
use IonysDev\Pkuatia\Core\Constants\CamIVAAfecIVA;
use IonysDev\Pkuatia\Core\Constants\CamIVATasaIVA;
use IonysDev\Pkuatia\Core\Constants\EmisRecTipCont;
use IonysDev\Pkuatia\Core\Constants\OpeComTipTrans;
use IonysDev\Pkuatia\Core\Constants\RecTiOpe;
use IonysDev\Pkuatia\Core\Constants\TipIDRec;
use IonysDev\Pkuatia\Core\DocumentosElectronicos\Factura;
use IonysDev\Pkuatia\Sifen;

$ahora = new \DateTime('now', new \DateTimeZone('America/Asuncion'));

// readme:inicio
$factura = new Factura(CamCondOpe::Credito);
// readme:fin
$factura->setTimbrado(numTimb: 12345678, fechaInicio: new \DateTime('2024-01-01'), numEst: 1, numExp: 1, numDoc: 2);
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
// readme:inicio
$factura->setReceptor(
    nombre: 'Juan Perez',
    esContribuyente: false,
    tipoOperacion: RecTiOpe::B2C,
    codPais: 'PRY',
    tipoContribuyente: null,
    ruc: null,
    dv: null,
    tipoIdentificacion: TipIDRec::CedulaParaguaya,
    nroIdentificacion: '1234567',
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
// readme:fin
$factura->setTipoDeTransaccion(OpeComTipTrans::VentaMercaderia);
$factura->setIndicadorPresencia(CamFEIndPres::Presencial);
$factura->addItem(
    codigo: 'PROD001',
    descripcion: 'Producto de ejemplo',
    codUnidadMedida: 77, // UNI
    cantidad: '2',
    precisionMoneda: 0,
    precioUnit: '75000',
    totalBruto: null,
    afectIVA: CamIVAAfecIVA::Gravado,
    proporcionGravadaIVA: '100',
    tasaDeIVA: CamIVATasaIVA::IVA10
);
// readme:inicio
$factura->calcTotSub(0);

// Las cuotas suman el total de la operación (150 000); sin entrega inicial no hace falta informar un pago (E605a).
$factura->setOperacionCreditoEnCuotas(
    montoCuotas: ['75000', '75000'],
    vencimientos: [(clone $ahora)->modify('+30 days'), (clone $ahora)->modify('+60 days')]
);

$respuesta = Sifen::EnviarDE(Sifen::FirmarDE($factura->facturaToRDE(), $ahora));
// readme:fin

echo $respuesta->getCodigo() . ' ' . $respuesta->getEstado()?->value . " (2 cuotas)\n";
// receta:fin
