<?php

/**
 * Receta 01: factura electrónica al contado (B2B, un ítem gravado al 10 %), firmarla y enviarla con EnviarDE.
 *
 * Correr: php docs/recetas/01-fe-contado.php
 * Imprime: 0260 Aprobado
 * Responde: la captura anonimizada del 09/10/2026 (RespuestasSifenFactory::ENVIO_DE_0260).
 *
 * El cuerpo entre "receta:inicio" y "receta:fin" es el de producción: el arranque solo reemplaza el certificado, el
 * CSC y el SIFEN por los de prueba (ver _arranque.php).
 */

require __DIR__ . '/_arranque.php';

\IonysDev\Pkuatia\Recetas\Arranque::iniciar([
    'rEnviDe' => \IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory::ENVIO_DE_0260,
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
$factura->setTimbrado(numTimb: 12345678, fechaInicio: new \DateTime('2024-01-01'), numEst: 1, numExp: 1, numDoc: 1);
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
    precioUnit: '100000',
    totalBruto: null,
    afectIVA: CamIVAAfecIVA::Gravado,
    proporcionGravadaIVA: '100',
    tasaDeIVA: CamIVATasaIVA::IVA10
);
$factura->calcTotSub(0); // totales (gTotSub): la precisión de la moneda, 0 para PYG
$factura->addPago(PaConEIniTiPago::Efectivo, '100000', 'PYG');

$xmlFirmado = Sifen::FirmarDE($factura->facturaToRDE(), $ahora);
$respuesta = Sifen::EnviarDE($xmlFirmado);

// Guardá el CDC ($respuesta->getCdc()) y el protocolo ($respuesta->getProtocolo()) junto con el XML firmado.
echo $respuesta->getCodigo() . ' ' . $respuesta->getEstado()?->value . "\n";
// receta:fin
