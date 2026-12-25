<?php

namespace IonysDev\Pkuatia\Tests\Unit\DocumentosElectronicos;

use IonysDev\Pkuatia\Core\Constants\CamAENatVen;
use IonysDev\Pkuatia\Core\Constants\CamAETipIDVen;
use IonysDev\Pkuatia\Core\Constants\CamCondOpe;
use IonysDev\Pkuatia\Core\Constants\CamFEIndPres;
use IonysDev\Pkuatia\Core\Constants\CamIVAAfecIVA;
use IonysDev\Pkuatia\Core\Constants\CamIVATasaIVA;
use IonysDev\Pkuatia\Core\Constants\EmisRecTipCont;
use IonysDev\Pkuatia\Core\Constants\MotEmi;
use IonysDev\Pkuatia\Core\Constants\OpeComTipTrans;
use IonysDev\Pkuatia\Core\Constants\PaConEIniTiPago;
use IonysDev\Pkuatia\Core\Constants\RecTiOpe;
use IonysDev\Pkuatia\Core\DocumentosElectronicos\Autofactura;
use IonysDev\Pkuatia\Core\DocumentosElectronicos\Factura;
use IonysDev\Pkuatia\Core\DocumentosElectronicos\NotaDeCredito;
use IonysDev\Pkuatia\Core\DocumentosElectronicos\NotaDeDebito;
use IonysDev\Pkuatia\Core\DocumentosElectronicos\NotaDeRemision;
use IonysDev\Pkuatia\Core\Exceptions\CampoInvalidoException;
use IonysDev\Pkuatia\Core\Exceptions\ValidacionException;
use IonysDev\Pkuatia\Tests\Support\DocumentoFactory as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Fase E, paso E1 (EVALUACION §10, prioridad DX 1): facturaToRDE(), notaDeCreditoToRDE(), notaDeDebitoToRDE() y
 * autofacturaToRDE() sin calcTotSub() terminaban en "Error: Typed property …::$gTotSub must not be accessed before
 * initialization" (sondeo del 16/12/2026 sobre 81c9641). Desde 0.3.2 lanzan CampoInvalidoException (una
 * ValidacionException) con el campo F001 (gTotSub), la validación 2350 del SIFEN y el remedio: calcTotSub(<decimales>)
 * después del último addItem(). Los totales no se calculan solos: la precisión y el redondeo (F013) los elige el
 * emisor. Cada documento repite el de DocumentoFactory sin la llamada a calcTotSub().
 */
final class ToRdeSinTotalesTest extends TestCase
{
    private static function facturaSinTotales(): Factura
    {
        $fe = new Factura(CamCondOpe::Contado);
        F::configurarBase($fe, 1);
        F::receptorContribuyente($fe);
        $fe->setTipoDeTransaccion(OpeComTipTrans::VentaMercaderia);
        $fe->setIndicadorPresencia(CamFEIndPres::Presencial);
        $fe->addItem('PROD001', 'Producto de ejemplo', 77, '1', 0, '100000', null, CamIVAAfecIVA::Gravado, '100', CamIVATasaIVA::IVA10);
        $fe->addPago(PaConEIniTiPago::Efectivo, '100000', 'PYG');
        return $fe;
    }

    private static function notaDeCreditoSinTotales(): NotaDeCredito
    {
        $nc = new NotaDeCredito(MotEmi::Devolucion);
        F::configurarBase($nc, 10);
        F::receptorContribuyente($nc);
        $nc->addItem('PROD001', 'Devolucion producto gravado 10%', 77, '1', 0, '55000', null, CamIVAAfecIVA::Gravado, '100', CamIVATasaIVA::IVA10);
        $nc->addDocumentoElectronicoAsociado(F::CDC_ASOCIADO);
        return $nc;
    }

    private static function notaDeDebitoSinTotales(): NotaDeDebito
    {
        $nd = new NotaDeDebito(MotEmi::AjusteDePrecio);
        F::configurarBase($nd, 11);
        F::receptorContribuyente($nd);
        $nd->addItem('AJU001', 'Ajuste de precio', 77, '1', 0, '10000', null, CamIVAAfecIVA::Gravado, '100', CamIVATasaIVA::IVA10);
        $nd->addDocumentoElectronicoAsociado(F::CDC_ASOCIADO);
        return $nd;
    }

    private static function autofacturaSinTotales(): Autofactura
    {
        $af = new Autofactura(CamCondOpe::Contado);
        F::configurarBase($af, 30);
        $af->setReceptor('Empresa Emisora de Ejemplo SA', true, RecTiOpe::B2C, 'PRY', EmisRecTipCont::PersonaJuridica, F::RUC_EMISOR, F::DV_EMISOR,
            null, null, null, null, null, null, null, null, null, null, null, null);
        $af->setTipoDeTransaccion(OpeComTipTrans::CompraProductos);
        $af->setDatosVendedor(CamAENatVen::NoContribuyente, CamAETipIDVen::CedulaParaguaya, '1234567', 'Vendedor Prueba', 'Calle Vendedor', 100, 1, 1, 1);
        $af->setLugarTransaccion('Lugar de la transaccion', 1, 1, 1);
        $af->addItem('COMP001', 'Compra a no contribuyente 1', 77, '5', 0, '20000', null, null, null, null);
        $af->addItem('COMP002', 'Compra a no contribuyente 2', 77, '1', 0, '30000', null, null, null, null);
        $af->addPago(PaConEIniTiPago::Efectivo, '130000', 'PYG');
        $af->addConstanciaDeNoSerContribuyente(12345678901, 'A1B2C3D4');
        return $af;
    }

    /** @return iterable<string, array{string, callable(): object, callable(): object}> */
    public static function documentos(): iterable
    {
        yield 'factura' => ['facturaToRDE', self::facturaSinTotales(...), static fn () => F::facturaContado()];
        yield 'nota de crédito' => ['notaDeCreditoToRDE', self::notaDeCreditoSinTotales(...), static fn () => F::notaDeCredito()];
        yield 'nota de débito' => ['notaDeDebitoToRDE', self::notaDeDebitoSinTotales(...), static fn () => F::notaDeDebito()];
        yield 'autofactura' => ['autofacturaToRDE', self::autofacturaSinTotales(...), static fn () => F::autofactura()];
    }

    #[DataProvider('documentos')]
    public function testSinCalcTotSubLanzaUnaExcepcionDeLaLibreriaConElRemedio(string $metodo, callable $sinTotales): void
    {
        $doc = $sinTotales();
        try {
            $doc->{$metodo}();
            $this->fail("$metodo() sin calcTotSub() tenía que lanzar CampoInvalidoException.");
        } catch (CampoInvalidoException $e) {
            $this->assertInstanceOf(ValidacionException::class, $e);
            $this->assertSame('F001', $e->getCampoMT());
            $this->assertSame('gTotSub', $e->getElemento());
            $this->assertSame('2350', $e->getCodigoSifen());
            $this->assertStringContainsString('calcTotSub(', (string) $e->getReglaEsperada());
            $this->assertStringContainsString('F001', $e->getMessage());
            $this->assertStringContainsString('gTotSub', $e->getMessage());
            $this->assertStringContainsString('calcTotSub(<decimales>)', $e->getMessage());
            $this->assertStringContainsString('addItem()', $e->getMessage());
            $this->assertStringContainsString("$metodo()", $e->getMessage());
        }
    }

    /**
     * El remedio que propone el mensaje alcanza: el aviso no deja el documento a medio armar y, con calcTotSub(), el XML
     * es el mismo de DocumentoFactory (el de la línea base de la serialización).
     */
    #[DataProvider('documentos')]
    public function testDespuesDelAvisoAlcanzaConCalcTotSubYElXmlEsElDeSiempre(string $metodo, callable $sinTotales, callable $referencia): void
    {
        $doc = $sinTotales();
        try {
            $doc->{$metodo}();
            $this->fail("$metodo() sin calcTotSub() tenía que lanzar CampoInvalidoException.");
        } catch (CampoInvalidoException) {
            // esperado
        }
        $doc->calcTotSub(0);
        $this->assertSame(F::rde($referencia())->toXMLString(), F::rde($doc)->toXMLString());
    }

    /** La nota de remisión no tiene totales (F001 no corresponde con C002 = 7, validación 2351): no aplica. */
    public function testLaNotaDeRemisionNoTieneTotalesYNoAplica(): void
    {
        $this->assertFalse(property_exists(NotaDeRemision::class, 'gTotSub'));
        $this->assertFalse(method_exists(NotaDeRemision::class, 'calcTotSub'));
        $this->assertStringNotContainsString('<gTotSub>', F::rde(F::notaDeRemision())->toXMLString());
    }
}
