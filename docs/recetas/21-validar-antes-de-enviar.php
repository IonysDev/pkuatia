<?php

/**
 * Receta 21: validar sin red antes de enviar: las reglas del MT sobre el documento (validarReglas), el XML firmado
 * contra el XSD de producción (ValidarXSD) y las reglas de un evento (ValidarEvento), acá con un CDC mal tipeado.
 *
 * Correr: php docs/recetas/21-validar-antes-de-enviar.php
 * Imprime: DE: 0 errores de reglas, XSD válido; cancelación: 4001 en GEC002
 * Responde: nada; la receta no llama al SIFEN.
 *
 * El cuerpo entre "receta:inicio" y "receta:fin" es el de producción (ver _arranque.php).
 */

require __DIR__ . '/_arranque.php';

\IonysDev\Pkuatia\Recetas\Arranque::iniciar();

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
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\GGroupTiEvt;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\REve;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\RGesEve;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\RGeVeCan;
use IonysDev\Pkuatia\Sifen;

// También se puede pedir que EnviarDE, EnviarLoteDE y RegistrarEvento validen solos antes de enviar (opcional):
// $config->validarXsdAntesDeEnviar = true; $config->validarEventosAntesDeEnviar = true;

$ahora = new \DateTime('now', new \DateTimeZone('America/Asuncion'));

$factura = new Factura(CamCondOpe::Contado);
$factura->setTimbrado(numTimb: 12345678, fechaInicio: new \DateTime('2024-01-01'), numEst: 1, numExp: 1, numDoc: 7);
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
$factura->calcTotSub(0);
$factura->addPago(PaConEIniTiPago::Efectivo, '100000', 'PYG');

// readme:inicio
// 1. Reglas del Manual Técnico verificables sin red, sobre el documento armado.
$reglas = $factura->validarReglas();
foreach ($reglas->getErrores() as $error) {
    echo "$error\n"; // código del SIFEN, campo del MT, valor y sugerencia
}

// 2. Esquema: el XML firmado contra el XSD de producción.
$xmlFirmado = Sifen::FirmarDE($factura->facturaToRDE(), $ahora);
$xsd = Sifen::ValidarXSD($xmlFirmado);
foreach ($xsd->getErrores() as $error) {
    echo "$error\n";
}

// 3. Reglas de un evento antes de registrarlo: una cancelación con el último dígito del CDC mal tipeado.
$cancelacion = new RGeVeCan();
$cancelacion->setId('01800000005001001000000122026011517391544291');
$cancelacion->setMotEve('Anulación por error en los datos del comprobante');
$tipo = new GGroupTiEvt();
$tipo->setRGeVeCan($cancelacion);
$evento = new REve();
$evento->setId(1);
$evento->setDFecFirma($ahora);
$evento->setDVerFor(150);
$evento->setGGroupTiEvt($tipo);
$rGesEve = new RGesEve();
$rGesEve->setREve($evento);

$reglasEvento = Sifen::ValidarEvento($rGesEve);
$codigos = array_map(fn ($error) => "{$error->codigoSifen} en {$error->campoMT}", $reglasEvento->getErrores());
// readme:fin

echo 'DE: ' . count($reglas->getErrores()) . ' errores de reglas, XSD ' . ($xsd->esValido() ? 'válido' : 'inválido')
    . '; cancelación: ' . implode(', ', $codigos) . "\n";
// receta:fin
