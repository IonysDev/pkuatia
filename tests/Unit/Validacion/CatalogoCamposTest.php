<?php

namespace IonysDev\Pkuatia\Tests\Unit\Validacion;

use IonysDev\Pkuatia\Core\Constants\OpeDETipEmi;
use IonysDev\Pkuatia\Core\Fields\DE\A\DE;
use IonysDev\Pkuatia\Core\Fields\DE\C\GTimb;
use IonysDev\Pkuatia\Core\Fields\DE\E\GCamItem;
use IonysDev\Pkuatia\Core\Fields\DE\E\GGrupPolSeg;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\RGeVeCan;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\RGeVeInu;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\RGeVeTr;
use IonysDev\Pkuatia\Validacion\CatalogoCampos;
use IonysDev\Pkuatia\Validacion\InfoCampo;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Fase E, paso E3: catálogo de campos (src/Resources/codigos/campos.php) y su API, CatalogoCampos e InfoCampo. La
 * sincronía del catálogo con src/Core/Fields y los XSD está en Resources\CatalogoCamposSincroniaTest.
 */
final class CatalogoCamposTest extends TestCase
{
    public function testPorIdDevuelveClasePropiedadSetterYGetter(): void
    {
        $c = CatalogoCampos::porId('E701');
        $this->assertInstanceOf(InfoCampo::class, $c);
        $this->assertSame('E701', $c->getCampoMT());
        $this->assertSame('elementos-de', $c->getFuenteCampoMT());
        $this->assertSame('dCodInt', $c->getElemento());
        $this->assertSame('tgCamItem', $c->getPadre());
        $this->assertSame('gCamItem', $c->getElementoPadre());
        $this->assertSame('de', $c->getDocumento());
        $this->assertMatchesRegularExpression('/^DE_v150\.xsd:\d+$/', $c->cita());
        $this->assertSame(GCamItem::class, $c->getClase());
        $this->assertSame('dCodInt', $c->getPropiedad());
        $this->assertSame('setDCodInt', $c->getSetter());
        $this->assertSame('getDCodInt', $c->getGetter());
        $this->assertSame('1-50', $c->getLongitud());
        $this->assertSame('1-1', $c->getOcurrencia());
        $this->assertSame('1-1', $c->getOcurrenciaXsd());
        $this->assertSame('Código interno', $c->getDescripcion());
        $this->assertTrue($c->sigueReglaDeNombres());
        $this->assertNull($c->getExcepcion());
        $this->assertTrue($c->esObligatorio());
        $this->assertFalse($c->esLista());
        $this->assertFalse($c->esAtributo());
    }

    public function testPorIdConIdQueSoloDaElComentario(): void
    {
        // elementos-de asigna los IDs por nombre y le da a dCodInt de gGrupPolSeg el E701 de gCamItem: el EA797 sale del
        // comentario de la propiedad (ekuat-ia no transcribe esa tabla del MT).
        $c = CatalogoCampos::porId('EA797');
        $this->assertSame(GGrupPolSeg::class, $c->getClase());
        $this->assertSame('dCodInt', $c->getElemento());
        $this->assertSame('comentario', $c->getFuenteCampoMT());
        $this->assertSame('gGrupPolSeg', $c->getElementoPadre());
    }

    public function testPorIdDeEventosYCasosLimite(): void
    {
        $c = CatalogoCampos::porId('GEC002');
        $this->assertSame(RGeVeCan::class, $c->getClase());
        $this->assertSame('Id', $c->getElemento());
        $this->assertSame('evento', $c->getDocumento());
        $this->assertMatchesRegularExpression('/^Evento_v150\.xsd:\d+$/', $c->cita());

        $this->assertSame('E701', CatalogoCampos::porId('E701a')?->getCampoMT(), 'variante de una validación: ID base');
        $this->assertSame('E701', CatalogoCampos::porId(' E701 ')?->getCampoMT());
        $this->assertNull(CatalogoCampos::porId('X999'));
        $this->assertNull(CatalogoCampos::porId(''));
        $this->assertNull(CatalogoCampos::porId('e701'), 'los IDs del MT van en mayúsculas');
        // En 'sinClase': la raíz del sobre y la firma de cada evento, que no son propiedades.
        $this->assertNull(CatalogoCampos::porId('GDE000'));
        $this->assertNull(CatalogoCampos::porId('GDE008'));
    }

    public function testLosIdsDelCatalogoNoSeRepiten(): void
    {
        $ids = array_values(array_filter(array_map(static fn (InfoCampo $c): ?string => $c->getCampoMT(), CatalogoCampos::todos())));
        $this->assertSame(count($ids), count(array_unique($ids)));
        $this->assertCount(count(CatalogoCampos::todos()), $ids, 'todo campo del catálogo tiene ID del MT');
    }

    public function testPorElementoConNombreUnico(): void
    {
        $c = CatalogoCampos::porElemento('dFeEmiDE');
        $this->assertSame('D002', $c->getCampoMT());
        $this->assertSame($c, CatalogoCampos::porElemento('dFeEmiDE', 'gDatGralOpe'));
        $this->assertNull(CatalogoCampos::porElemento('dFeEmiDE', 'gCamItem'), 'otro padre: null');
        $this->assertNull(CatalogoCampos::porElemento('noExiste'));
        $this->assertSame([], CatalogoCampos::ocurrenciasElemento('noExiste'));
    }

    public function testPorElementoAmbiguoEntreGruposDelDe(): void
    {
        $this->assertNull(CatalogoCampos::porElemento('dCodInt'), 'dCodInt está en gCamItem y en gGrupPolSeg');
        $this->assertSame(['EA797', 'E701'], self::ids(CatalogoCampos::ocurrenciasElemento('dCodInt')));
        foreach (['gCamItem', 'tgCamItem', 'GCamItem', GCamItem::class, '\\' . GCamItem::class, 'gcamitem'] as $padre) {
            $this->assertSame('E701', CatalogoCampos::porElemento('dCodInt', $padre)?->getCampoMT(), $padre);
        }
        foreach (['gGrupPolSeg', 'tgGrupPolSeg', 'GGrupPolSeg'] as $padre) {
            $this->assertSame('EA797', CatalogoCampos::porElemento('dCodInt', $padre)?->getCampoMT(), $padre);
        }
    }

    public function testPorElementoAmbiguoEntreDeYEventos(): void
    {
        $this->assertNull(CatalogoCampos::porElemento('dNumTim'), 'C004 en gTimb y GEI002 en rGeVeInu');
        $this->assertSame(['C004', 'GEI002'], self::ids(CatalogoCampos::ocurrenciasElemento('dNumTim')));
        $this->assertSame(GTimb::class, CatalogoCampos::porElemento('dNumTim', 'gTimb')?->getClase());
        $this->assertSame(RGeVeInu::class, CatalogoCampos::porElemento('dNumTim', 'rGeVeInu')?->getClase());

        $this->assertNull(CatalogoCampos::porElemento('Id'));
        $this->assertSame(['A002', 'GEC002', 'GEN002', 'GCO002', 'GDI002', 'GED002', 'GET002', 'GENFE002', 'GDE003'], self::ids(CatalogoCampos::ocurrenciasElemento('Id')));
        $this->assertSame('GET002', CatalogoCampos::porElemento('Id', 'rGeVeTr')?->getCampoMT());
        $this->assertSame('GET002', CatalogoCampos::porElemento('Id', 'trGeVeTr')?->getCampoMT());
        $this->assertSame('GET002', CatalogoCampos::porElemento('Id', 'RGeVeTr')?->getCampoMT());
        $this->assertSame(['GET002'], self::ids(CatalogoCampos::ocurrenciasElemento('Id', RGeVeTr::class)));

        $this->assertNull(CatalogoCampos::porElemento('mOtEve'));
        $this->assertSame('GEI008', CatalogoCampos::porElemento('mOtEve', 'rGeVeInu')?->getCampoMT());
    }

    public function testElAtributoIdDelDe(): void
    {
        $c = CatalogoCampos::porElemento('Id', 'DE');
        $this->assertSame('A002', $c->getCampoMT());
        $this->assertSame(DE::class, $c->getClase());
        $this->assertSame('id', $c->getPropiedad(), 'la propiedad es $id; el atributo del XML, Id');
        $this->assertTrue($c->esAtributo());
        $this->assertSame('atributo', $c->getContenedor());
        $this->assertTrue($c->esObligatorio());
        $this->assertFalse($c->sigueReglaDeNombres());
    }

    public function testElNombreDelElementoSeBuscaSinMayusculasSiNoHayExacto(): void
    {
        // La propiedad es DE::$gOpeDe; el elemento, gOpeDE.
        $this->assertSame('B001', CatalogoCampos::porElemento('gOpeDE')?->getCampoMT());
        $this->assertSame('B001', CatalogoCampos::porElemento('gOpeDe')?->getCampoMT());
        $this->assertSame('B001', CatalogoCampos::porElemento('GOPEDE')?->getCampoMT());
    }

    public function testBuscarSinMayusculasNiAcentos(): void
    {
        $esperado = ['EA797', 'E701'];
        $this->assertSame($esperado, self::ids(CatalogoCampos::buscar('código interno')));
        $this->assertSame($esperado, self::ids(CatalogoCampos::buscar('CÓDIGO INTERNO')));
        $this->assertSame($esperado, self::ids(CatalogoCampos::buscar('codigo   interno')));
        $this->assertSame($esperado, self::ids(CatalogoCampos::buscar('Interno, código')), 'el orden de las palabras no importa');
        $this->assertSame($esperado, self::ids(CatalogoCampos::buscar('dCodInt')));

        $this->assertContains('C004', self::ids(CatalogoCampos::buscar('número del timbrado')));
        $this->assertContains('E701', self::ids(CatalogoCampos::buscar('E701')));
        $this->assertContains('D001', self::ids(CatalogoCampos::buscar('gDatGralOpe')), 'por clase');
        $this->assertContains('C004', self::ids(CatalogoCampos::buscar('setNumeroDeTimbrado')), 'por método del builder');
        $this->assertContains('E991', self::ids(CatalogoCampos::buscar('nombre chofer')));
        $this->assertSame([], CatalogoCampos::buscar(''));
        $this->assertSame([], CatalogoCampos::buscar(' ,; '));
        $this->assertSame([], CatalogoCampos::buscar('palabraquenoexiste'));
    }

    public function testTodosEnElOrdenDelCatalogo(): void
    {
        $todos = CatalogoCampos::todos();
        $this->assertCount(485, $todos);
        $this->assertSame('de', $todos[0]->getDocumento());
        $this->assertSame('evento', $todos[count($todos) - 1]->getDocumento());
        $documentos = array_map(static fn (InfoCampo $c): string => $c->getDocumento(), $todos);
        $this->assertSame(381, count(array_keys($documentos, 'de', true)));
        $this->assertSame(104, count(array_keys($documentos, 'evento', true)));
        $this->assertSame($todos, CatalogoCampos::todos(), 'mismas instancias en cada llamada');
    }

    public function testExcepcionesALaReglaDeNombres(): void
    {
        $excepciones = CatalogoCampos::excepcionesDeNombres();
        $this->assertSame(
            ['B001', 'E001', 'A002', 'GEC003', 'GEI008', 'GDI004', 'GED011', 'GET005', 'GET007', 'GET009', 'GET020', 'GET023',
              'GET025', 'GENFE001', 'GENFE002', 'GENFE003', 'GDE002'],
            self::ids($excepciones),
        );
        foreach ($excepciones as $c) {
            $this->assertFalse($c->sigueReglaDeNombres());
            $this->assertNotEmpty($c->getExcepcion(), (string) $c->getCampoMT());
        }

        $motEve = CatalogoCampos::porId('GEC003');
        $this->assertSame('setMotEve', $motEve->getSetter());
        $this->assertStringContainsString('setMOtEve() también funciona', (string) $motEve->getExcepcion());

        $sinSetter = CatalogoCampos::porId('GET005');
        $this->assertNull($sinSetter->getSetter());
        $this->assertSame('getDDesDepEnt', $sinSetter->getGetter());
        $this->assertStringContainsString('No hay setDDesDepEnt()', (string) $sinSetter->getExcepcion());
    }

    public function testEnumMetodoDelBuilderGruposYListas(): void
    {
        $tipEmi = CatalogoCampos::porId('B002');
        $this->assertSame(OpeDETipEmi::class, $tipEmi->getEnum());
        $this->assertSame('setTipoEmisionDocumento()', $tipEmi->getMetodoBuilder());

        $actEco = CatalogoCampos::porId('D130');
        $this->assertNull($actEco->getLongitud(), 'grupo');
        $this->assertSame('1-9', $actEco->getOcurrenciaXsd());
        $this->assertTrue($actEco->esLista());
        $this->assertTrue($actEco->esObligatorio());
        $this->assertSame('addActEco', $actEco->getAgregador());

        $this->assertFalse(CatalogoCampos::porId('B005')->esObligatorio(), 'dInfoEmi es 0-1');
        $cancelacion = CatalogoCampos::porId('GEC001');
        $this->assertSame('choice', $cancelacion->getContenedor());
        $this->assertFalse($cancelacion->esObligatorio(), 'opción de un xs:choice');
    }

    /** Longitud y ocurrencia con el criterio conservador XSD↔MT (regla de Abilio del 20/12/2026); la del XSD aparte. */
    public function testLongitudYOcurrenciaSiguenElCriterioConservador(): void
    {
        $chofer = CatalogoCampos::porId('GET013');
        $this->assertSame('4-60', $chofer->getLongitud(), 'MT 4-60 contra XSD 4-255');
        $this->assertSame('1-1', $chofer->getOcurrencia(), 'MT 1-1 contra XSD 0-1');
        $this->assertSame('0-1', $chofer->getOcurrenciaXsd());
        $this->assertTrue($chofer->esObligatorio());
        $this->assertTrue(CatalogoCampos::porId('GET025')->esObligatorio());

        $obligaciones = CatalogoCampos::porId('D030');
        $this->assertSame('0-11', $obligaciones->getOcurrencia(), 'NT-018 0-11 contra XSD 0-12');
        $this->assertSame('0-12', $obligaciones->getOcurrenciaXsd());
        $this->assertTrue($obligaciones->esLista());
        $this->assertFalse($obligaciones->esObligatorio());

        $this->assertSame('4-30', CatalogoCampos::porId('E713')->getLongitud(), 'MT 4-30 contra XSD 4-50');
        $this->assertSame('4-50', CatalogoCampos::porId('D204')->getLongitud(), 'NT-005 4-50 = XSD 4-50');
        $this->assertSame('5-39', CatalogoCampos::porId('D012')->getLongitud(), 'NT-010 5-39');
        $this->assertSame('6-7', CatalogoCampos::porId('E965')->getLongitud(), 'NT-005 6-7 contra XSD 1-7');
        // Las enumeraciones no amplían el rango: CHACO (5) y NN (2) quedan fuera y van a 'literalesFueraDeLongitud'.
        $this->assertSame('6-16', CatalogoCampos::porId('D112')->getLongitud());
        $this->assertSame('3', CatalogoCampos::porId('D203')->getLongitud());
        $this->assertSame('6-15', CatalogoCampos::porId('E732')->getLongitud());
        $this->assertSame('7-11', CatalogoCampos::porId('H003')->getLongitud());

        $fuera = [];
        foreach ((require __DIR__ . '/../../../src/Resources/codigos/campos.php')['literalesFueraDeLongitud'] as $l) {
            $fuera[] = "{$l['campoMT']} {$l['literal']}";
        }
        $this->assertSame([
            'D112 CHACO', 'D203 NN', 'D220 CHACO',
            'E732 Exonerado (Art. 100 - Ley 6380/2019)', 'E732 Gravado parcial (Grav- Exento)',
            'E712 NN', 'E988 NN', 'E911 NN', 'E311 CHACO', 'E318 CHACO',
            'H003 Constancia Electrónica', 'GENFE005 NN',
        ], $fuera);
    }

    public function testInfoCampoEsInmutable(): void
    {
        $rc = new ReflectionClass(InfoCampo::class);
        $this->assertTrue($rc->isFinal());
        $this->assertTrue($rc->getConstructor()->isPrivate());
        foreach ($rc->getProperties() as $p) {
            $this->assertTrue($p->isReadOnly(), $p->getName());
            $this->assertFalse($p->isPublic(), $p->getName());
        }
    }

    /**
     * @param list<InfoCampo> $campos
     * @return list<string|null>
     */
    private static function ids(array $campos): array
    {
        return array_map(static fn (InfoCampo $c): ?string => $c->getCampoMT(), $campos);
    }
}
