<?php

/**
 * Receta 08: autofactura electrónica por la compra a un vendedor no contribuyente, con la constancia de no ser
 * contribuyente.
 *
 * Correr: php docs/recetas/08-autofactura.php
 * Imprime: 0260 Aprobado
 * Responde: la captura del 11/10/2026 de una AF con constancia (RespuestasSifenFactory::ENVIO_AF_0260).
 *
 * El cuerpo entre "receta:inicio" y "receta:fin" es el de producción (ver _arranque.php).
 */

require __DIR__ . '/_arranque.php';

\IonysDev\Pkuatia\Recetas\Arranque::iniciar([
    'rEnviDe' => \IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory::ENVIO_AF_0260,
]);

// receta:inicio
use IonysDev\Pkuatia\Core\Constants\CamAENatVen;
use IonysDev\Pkuatia\Core\Constants\CamAETipIDVen;
use IonysDev\Pkuatia\Core\Constants\CamCondOpe;
use IonysDev\Pkuatia\Core\Constants\EmisRecTipCont;
use IonysDev\Pkuatia\Core\Constants\OpeComTipTrans;
use IonysDev\Pkuatia\Core\Constants\PaConEIniTiPago;
use IonysDev\Pkuatia\Core\Constants\RecTiOpe;
use IonysDev\Pkuatia\Core\DocumentosElectronicos\Autofactura;
use IonysDev\Pkuatia\Sifen;

$ahora = new \DateTime('now', new \DateTimeZone('America/Asuncion'));

// readme:inicio
$autofactura = new Autofactura(CamCondOpe::Contado);
// readme:fin
$autofactura->setTimbrado(numTimb: 12345678, fechaInicio: new \DateTime('2024-01-01'), numEst: 1, numExp: 1, numDoc: 30);
$autofactura->setFechaEmision($ahora);
$autofactura->setEmisor(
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
$autofactura->addEmisorActividadEconomica(47190, 'Comercio al por menor');
// readme:inicio
// En la autofactura el receptor es el propio emisor (D206e) y la operación es B2C (D202a).
$autofactura->setReceptor(
    nombre: 'Empresa Emisora de Ejemplo SA',
    esContribuyente: true,
    tipoOperacion: RecTiOpe::B2C,
    codPais: 'PRY',
    tipoContribuyente: EmisRecTipCont::PersonaJuridica,
    ruc: '80000000',
    dv: 5,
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
$autofactura->setTipoDeTransaccion(OpeComTipTrans::CompraProductos);
$autofactura->setDatosVendedor(
    iNatVen: CamAENatVen::NoContribuyente,
    iTipIDVen: CamAETipIDVen::CedulaParaguaya,
    dNumIDVen: '1234567',
    dNomVen: 'Vendedor Prueba',
    dDirVen: 'Calle Vendedor',
    dNumCasVen: 100,
    cDepVen: 1,
    cDisVen: 1,
    cCiuVen: 1
);
$autofactura->setLugarTransaccion(dDirProv: 'Lugar de la transaccion', cDepProv: 1, cDisProv: 1, cCiuProv: 1);
// En la autofactura los ítems no llevan IVA: afectación, proporción y tasa van en null.
$autofactura->addItem(
    codigo: 'COMP001',
    descripcion: 'Compra a no contribuyente',
    codUnidadMedida: 77, // UNI
    cantidad: '5',
    precisionMoneda: 0,
    precioUnit: '20000',
    totalBruto: null,
    afectIVA: null,
    proporcionGravadaIVA: null,
    tasaDeIVA: null
);
$autofactura->calcTotSub(0);
$autofactura->addPago(PaConEIniTiPago::Efectivo, $autofactura->gTotSub->getDTotGralOpe(), 'PYG');
// Número (11 dígitos) y código de control (8 caracteres) de la constancia de no ser contribuyente del vendedor.
$autofactura->addConstanciaDeNoSerContribuyente(12345678901, 'A1B2C3D4');

$respuesta = Sifen::EnviarDE(Sifen::FirmarDE($autofactura->autofacturaToRDE(), $ahora));
// readme:fin

echo $respuesta->getCodigo() . ' ' . $respuesta->getEstado()?->value . "\n";
// receta:fin
