<?php

/**
 * Receta 05: nota de crédito electrónica por devolución, asociada a la factura que corrige.
 *
 * Correr: php docs/recetas/05-nota-de-credito.php
 * Imprime: 0260 Aprobado
 * Responde: la respuesta de una FE aprobada (RespuestasSifenFactory::ENVIO_DE_0260). No hay captura de una NC: el
 * rRetEnviDe tiene el mismo formato para todos los tipos de documento, pero esta respuesta es ilustrativa.
 *
 * El cuerpo entre "receta:inicio" y "receta:fin" es el de producción (ver _arranque.php).
 */

require __DIR__ . '/_arranque.php';

\IonysDev\Pkuatia\Recetas\Arranque::iniciar([
    'rEnviDe' => \IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory::ENVIO_DE_0260,
]);

// receta:inicio
use IonysDev\Pkuatia\Core\Constants\CamIVAAfecIVA;
use IonysDev\Pkuatia\Core\Constants\CamIVATasaIVA;
use IonysDev\Pkuatia\Core\Constants\EmisRecTipCont;
use IonysDev\Pkuatia\Core\Constants\MotEmi;
use IonysDev\Pkuatia\Core\Constants\RecTiOpe;
use IonysDev\Pkuatia\Core\DocumentosElectronicos\NotaDeCredito;
use IonysDev\Pkuatia\Sifen;

$ahora = new \DateTime('now', new \DateTimeZone('America/Asuncion'));
// readme:inicio
$cdcFactura = '01800000005001001000000122026011517391544290'; // CDC de la factura aprobada que se corrige

$nota = new NotaDeCredito(MotEmi::Devolucion);
// readme:fin
$nota->setTimbrado(numTimb: 12345678, fechaInicio: new \DateTime('2024-01-01'), numEst: 1, numExp: 1, numDoc: 10);
$nota->setFechaEmision($ahora);
$nota->setEmisor(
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
$nota->addEmisorActividadEconomica(47190, 'Comercio al por menor');
$nota->setReceptor(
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
$nota->addItem(
    codigo: 'PROD001',
    descripcion: 'Devolucion producto gravado 10%',
    codUnidadMedida: 77, // UNI
    cantidad: '1',
    precisionMoneda: 0,
    precioUnit: '55000',
    totalBruto: null,
    afectIVA: CamIVAAfecIVA::Gravado,
    proporcionGravadaIVA: '100',
    tasaDeIVA: CamIVATasaIVA::IVA10
);
// readme:inicio
$nota->calcTotSub(0);
$nota->addDocumentoElectronicoAsociado($cdcFactura); // la NC y la ND llevan al menos un documento asociado

$respuesta = Sifen::EnviarDE(Sifen::FirmarDE($nota->notaDeCreditoToRDE(), $ahora));
// readme:fin

echo $respuesta->getCodigo() . ' ' . $respuesta->getEstado()?->value . "\n";
// receta:fin
