<?php

/**
 * Receta 22: leer un rechazo del SIFEN y llegar del código al campo y al método de PKuatia que lo corrige, con el
 * catálogo de validaciones (CatalogoValidaciones) y el de campos (CatalogoCampos). La factura lleva a propósito un
 * dígito verificador del RUC del receptor incorrecto.
 *
 * Correr: php docs/recetas/22-leer-rechazo.php
 * Imprime: 1309 Rechazado: D207 dDVRec, se corrige con setReceptor() (GDatRec::setDDVRec)
 * Responde: la captura del 13/10/2026 de ese rechazo (RespuestasSifenFactory::C14_1309).
 *
 * Desde la consola, lo mismo con: vendor/bin/pkuatia codigo 1309
 *
 * El cuerpo entre "receta:inicio" y "receta:fin" es el de producción (ver _arranque.php).
 */

require __DIR__ . '/_arranque.php';

\IonysDev\Pkuatia\Recetas\Arranque::iniciar([
    'rEnviDe' => \IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory::C14_1309,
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
use IonysDev\Pkuatia\Validacion\CatalogoCampos;

$ahora = new \DateTime('now', new \DateTimeZone('America/Asuncion'));

$factura = new Factura(CamCondOpe::Contado);
$factura->setTimbrado(numTimb: 12345678, fechaInicio: new \DateTime('2024-01-01'), numEst: 1, numExp: 1, numDoc: 8);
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
    dv: 1, // el correcto es 0: el SIFEN rechaza con 1309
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
$respuesta = Sifen::EnviarDE(Sifen::FirmarDE($factura->facturaToRDE(), $ahora));

if ($respuesta->esRechazado()) {
    foreach ($respuesta->getMotivos() as $motivo) {
        // Del código al campo del MT y al método del builder: CatalogoValidaciones::describir($motivo->getCodigo()).
        $validacion = $motivo->getInfoValidacion();
        $linea = "{$motivo->getCodigo()} {$respuesta->getEstado()?->value}: {$validacion?->id}";
        // Del campo del MT a la clase y el setter que lo cargan (catálogo de campos).
        $campo = $validacion?->id !== null ? CatalogoCampos::porId($validacion->id) : null;
        if ($campo !== null) {
            $clase = (new \ReflectionClass($campo->getClase()))->getShortName();
            $linea .= " {$campo->getElemento()}, se corrige con {$validacion->metodoPkuatia} ($clase::{$campo->getSetter()})";
        }
        echo "$linea\n"; // el texto del SIFEN, en $motivo->getMensaje()
    }
}
// readme:fin
// receta:fin
