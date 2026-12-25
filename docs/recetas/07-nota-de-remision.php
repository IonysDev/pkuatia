<?php

/**
 * Receta 07: nota de remisión electrónica con transporte terrestre propio (vehículo, chofer y locales de salida y
 * entrega), asociada a la factura de la venta.
 *
 * Correr: php docs/recetas/07-nota-de-remision.php
 * Imprime: 0260 Aprobado
 * Responde: la captura del 11/10/2026 de una NR (RespuestasSifenFactory::ENVIO_NR_0260).
 *
 * El cuerpo entre "receta:inicio" y "receta:fin" es el de producción (ver _arranque.php).
 */

require __DIR__ . '/_arranque.php';

\IonysDev\Pkuatia\Recetas\Arranque::iniciar([
    'rEnviDe' => \IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory::ENVIO_NR_0260,
]);

// receta:inicio
use IonysDev\Pkuatia\Core\Constants\EmisRecTipCont;
use IonysDev\Pkuatia\Core\Constants\GTranspModTrans;
use IonysDev\Pkuatia\Core\Constants\GTranspRespFlete;
use IonysDev\Pkuatia\Core\Constants\GTranspTipTrans;
use IonysDev\Pkuatia\Core\Constants\MotEmiNR;
use IonysDev\Pkuatia\Core\Constants\RecTiOpe;
use IonysDev\Pkuatia\Core\Constants\RespEmiNR;
use IonysDev\Pkuatia\Core\DocumentosElectronicos\NotaDeRemision;
use IonysDev\Pkuatia\Sifen;

$ahora = new \DateTime('now', new \DateTimeZone('America/Asuncion'));
// readme:inicio
$inicioTraslado = (clone $ahora)->modify('+1 day');
$finTraslado = (clone $ahora)->modify('+2 days');
$cdcFactura = '01800000005001001000000122026011517391544290'; // factura de la venta que origina el traslado

$remision = new NotaDeRemision(
    motivoEmision: MotEmiNR::TrasladoPorVentas,
    responsableEmision: RespEmiNR::EmisorFactura,
    tipoTransporte: GTranspTipTrans::Propio,
    modalidadTransporte: GTranspModTrans::Terrestre,
    responsableFlete: GTranspRespFlete::EmisorFactura,
    fechaInicioTraslado: $inicioTraslado
);
// readme:fin
$remision->setTimbrado(numTimb: 12345678, fechaInicio: new \DateTime('2024-01-01'), numEst: 1, numExp: 1, numDoc: 20);
$remision->setFechaEmision($ahora);
$remision->setEmisor(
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
$remision->addEmisorActividadEconomica(47190, 'Comercio al por menor');
// En la NR la dirección del receptor es obligatoria (D213).
$remision->setReceptor(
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
    callePrincipal: 'Calle Entrega',
    numeroCasa: 123,
    codigoDepartamento: 1,
    codigoDistrito: 1,
    codigoCiudad: 1,
    telefono: null,
    celular: null,
    email: null,
    codigoDeCliente: null
);
// readme:inicio
$remision->setInfoDeInteresFiscal('Mercaderias sin cadena de frio ni carga peligrosa');
$remision->setKilometrosRecorrido(25);
$remision->setTransporteFechasTraslado($inicioTraslado, $finTraslado);
$remision->setTransporteLocalSalida(
    direccion: 'Av. Principal',
    numeroCasa: 100,
    codigoDepartamento: 1,
    codigoCiudad: 1,
    codigoDistrito: 1
);
$remision->addTransporteLocalEntrega(
    direccion: 'Calle Entrega',
    numeroCasa: 123,
    codigoDepartamento: 1,
    codigoCiudad: 1,
    codigoDistrito: 1
);
$remision->addTransporteVehiculo(
    tipoVehiculo: 'Camion',
    marca: 'Mercedes',
    tipoIdentificacion: 1, // 1: número de identificación del vehículo (chasis); 2: matrícula
    numeroIdentificacion: 'CHASIS00012345',
    numeroMatricula: null
);
$remision->setTransporteTransportista(
    esContribuyente: false,
    nombre: 'Transportista Juan',
    numeroDocumentoChofer: '4123456',
    nombreChofer: 'Chofer Pedro Gomez',
    tipoDocumentoIdentidad: 1, // cédula paraguaya
    numeroDocumentoIdentidad: '4123456',
    nacionalidad: 'PRY',
    domicilioFiscal: 'Domicilio fiscal del transportista 123',
    direccionChofer: 'Direccion del chofer 456'
);
$remision->addItem(codigo: 'PROD001', descripcion: 'Producto a trasladar', codUnidadMedida: 77, cantidad: '10');
$remision->addDocumentoElectronicoAsociado($cdcFactura);

$respuesta = Sifen::EnviarDE(Sifen::FirmarDE($remision->notaDeRemisionToRDE(), $ahora));
// readme:fin

echo $respuesta->getCodigo() . ' ' . $respuesta->getEstado()?->value . "\n";
// receta:fin
