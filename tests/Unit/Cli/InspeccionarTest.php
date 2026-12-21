<?php

namespace IonysDev\Pkuatia\Tests\Unit\Cli;

use IonysDev\Pkuatia\Tests\Support\DocumentoFactory;
use IonysDev\Pkuatia\Tests\Support\EventoFactory;
use IonysDev\Pkuatia\Tests\Support\RespuestasSifenFactory as R;
use IonysDev\Pkuatia\Tests\Support\SifenTestEnvironment;

/**
 * pkuatia inspeccionar (Fase E, E5): los campos de un rDE y de un sobre de eventos con su ID del MT (catálogo de campos
 * de E3) y, para una respuesta del SIFEN, lo que lee PKuatia y la descripción de cada código.
 */
final class InspeccionarTest extends CliTestCase
{
    /** @var callable|null */
    private static $limpiar = null;
    private static string $fe = '';
    private static string $evento = '';

    public static function setUpBeforeClass(): void
    {
        $entorno = SifenTestEnvironment::init();
        self::$limpiar = $entorno['cleanup'];
        self::$fe = DocumentoFactory::firmar(DocumentoFactory::rde(DocumentoFactory::facturaContado()));
        self::$evento = EventoFactory::firmar(EventoFactory::sobreDe(EventoFactory::cancelacion()));
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$limpiar !== null) {
            (self::$limpiar)();
            self::$limpiar = null;
        }
    }

    public function testFacturaEnTexto(): void
    {
        $r = self::ejecutar(['inspeccionar', '-'], self::$fe);
        self::assertSame(0, $r['codigo']);
        self::assertSalidaEsperada('inspeccionar-fe.txt', $r['salida']);
    }

    public function testFacturaEnJsonTraeIdDelMtYMetodo(): void
    {
        $json = self::json(self::ejecutar(['inspeccionar', '-', '--json'], self::$fe)['salida']);
        self::assertSame('rDE', $json['tipo']);
        $porRuta = array_column($json['campos'], null, 'ruta');
        $esperados = [
          'rDE.DE.@Id' => ['A002', '01800000005001001000000122026011511234567891', 'DE::setId()'],
          'rDE.DE.gTimb.dNumTim' => ['C004', '12345678', 'setTimbrado() / setNumeroDeTimbrado()'],
          // Método del builder (campos-metodos.php) cuando lo hay; si no, Clase::setter() del catálogo de campos.
          'rDE.DE.gDtipDE.gCamItem.dCodInt' => ['E701', 'PROD001', 'addItem()'],
          'rDE.DE.gDatGralOpe.gDatRec.dNomRec' => ['D211', 'Cliente Receptor SA', 'setReceptor()'],
          'rDE.DE.gDatGralOpe.gEmis.dDVEmi' => ['D102', '5', 'setEmisor() / setEmisorRUC()'],
        ];
        foreach ($esperados as $ruta => [$campoMT, $valor, $metodo]) {
            self::assertArrayHasKey($ruta, $porRuta);
            self::assertSame([$campoMT, $valor, $metodo], [$porRuta[$ruta]['campoMT'], $porRuta[$ruta]['valor'], $porRuta[$ruta]['metodo']], $ruta);
        }
        self::assertSame('B001', $porRuta['rDE.DE.gOpeDE']['campoMT']);
        self::assertNull($porRuta['rDE.DE.gOpeDE']['valor'], 'Los grupos no tienen valor.');
        self::assertStringStartsWith('firma XMLDSig de #0180', $porRuta['rDE.Signature']['valor']);
    }

    public function testEventoEnTexto(): void
    {
        $r = self::ejecutar(['inspeccionar', '-'], self::$evento);
        self::assertSame(0, $r['codigo']);
        self::assertSalidaEsperada('inspeccionar-evento.txt', $r['salida']);
    }

    public function testHermanosRepetidosLlevanIndice(): void
    {
        $sobre = EventoFactory::sobre([
          EventoFactory::rGesEve(EventoFactory::cancelacion(), 1),
          EventoFactory::rGesEve(EventoFactory::inutilizacion(), 2),
        ]);
        $json = self::json(self::ejecutar(['inspeccionar', '-', '--json'], EventoFactory::firmar($sobre))['salida']);
        self::assertSame('sobre de eventos (2 eventos: rGeVeCan, rGeVeInu)', $json['documento']);
        $porRuta = array_column($json['campos'], null, 'ruta');
        self::assertSame('GEC002', $porRuta['gGroupGesEve.rGesEve[1].rEve.gGroupTiEvt.rGeVeCan.Id']['campoMT']);
        self::assertSame('GEI002', $porRuta['gGroupGesEve.rGesEve[2].rEve.gGroupTiEvt.rGeVeInu.dNumTim']['campoMT']);
        self::assertSame('2', $porRuta['gGroupGesEve.rGesEve[2].rEve.@Id']['valor']);
    }

    public function testRespuestaDelSifen(): void
    {
        $r = self::ejecutar(['inspeccionar', '-'], self::captura(R::ENVIO_AF_2562));
        self::assertSame(0, $r['codigo']);
        self::assertSalidaEsperada('inspeccionar-respuesta-2562.txt', $r['salida']);

        $r = self::ejecutar(['inspeccionar', '-', '--json'], self::captura(R::CONSULTA_LOTE_0362));
        self::assertSame(0, $r['codigo']);
        self::assertSalidaEsperada('inspeccionar-lote-0362.json', $r['salida']);
        $json = self::json($r['salida']);
        self::assertSame('respuesta', $json['tipo']);
        self::assertSame('0362', $json['respuesta']['codigo']);
        self::assertSame(['0362', '0260'], array_column($json['codigos'], 'codigo'));
    }

    public function testXmlMalFormadoEsUsoIncorrecto(): void
    {
        $r = self::ejecutar(['inspeccionar', '-'], '<rDE><DE>');
        self::assertSame(2, $r['codigo']);
        self::assertStringStartsWith('pkuatia: El XML está mal formado (línea 1): ', $r['errores']);
    }
}
