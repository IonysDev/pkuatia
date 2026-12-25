<?php

namespace IonysDev\Pkuatia\Tests\Unit\Validacion;

use IonysDev\Pkuatia\Core\Constants\CodigoResultadoWS;
use IonysDev\Pkuatia\Core\Constants\EstadoResultado;
use IonysDev\Pkuatia\Core\Responses\RResEnviConsArchivoRUC;
use IonysDev\Pkuatia\Core\Responses\RResEnviConsLoteDe;
use IonysDev\Pkuatia\Core\Responses\RResEnviConsRUC;
use IonysDev\Pkuatia\Core\Responses\RResEnviLoteDe;
use IonysDev\Pkuatia\Validacion\CatalogoValidaciones;
use IonysDev\Pkuatia\Validacion\InfoElemento;
use IonysDev\Pkuatia\Validacion\InfoValidacion;
use PHPUnit\Framework\TestCase;

/**
 * Paso C5 de la Fase C: catálogo de validaciones del SIFEN generado desde ekuat-ia (tools/generar-catalogos.php) a
 * src/Resources/codigos/. Fuentes: 08-errores-y-respuestas/errores-validacion.md (MT §12.4, 282 validaciones
 * vigentes del DE y 18 eliminadas), eventos-respuesta.md (MT §11.6, validaciones de eventos), respuestas-ws.md
 * (MT §12.2-12.3) y 03-estructura-xml/campos-obligatorios.md (ID del MT por elemento) más DE_v150.xsd fiel
 * (ocurrencias y líneas). Las pruebas de sincronía con ekuat-ia están en CatalogosSincroniaTest.
 */
final class CatalogoValidacionesTest extends TestCase
{
    public function testDescribeUnaValidacionDelDe(): void
    {
        $info = CatalogoValidaciones::describir('1004');
        $this->assertInstanceOf(InfoValidacion::class, $info);
        $this->assertSame('1004', $info->codigo);
        $this->assertSame('A004a', $info->id);
        $this->assertSame('La fecha y hora de la firma digital es adelantada', $info->mensaje);
        $this->assertSame('R', $info->estado);
        $this->assertSame(EstadoResultado::Rechazado, $info->getEstadoResultado());
        $this->assertTrue($info->vigente);
        $this->assertSame('de', $info->origen);
        $this->assertStringStartsWith('errores-validacion.md:', $info->fuente);
        $this->assertStringContainsString('no debe ser posterior', $info->observacion);
        $this->assertSame('1004 (A004a): La fecha y hora de la firma digital es adelantada', (string) $info);

        $this->assertSame('D208c', CatalogoValidaciones::describir(1321)->id, 'acepta entero');
        $this->assertSame('E304', CatalogoValidaciones::describir('2562')->id);
        $this->assertSame('D016', CatalogoValidaciones::describir('1206')->id);
        $this->assertSame('AO', CatalogoValidaciones::describir('1005')->estado, 'extemporaneidad: aprobado con observaciones');
        $this->assertSame(EstadoResultado::AprobadoConObservacion, CatalogoValidaciones::describir('1005')->getEstadoResultado());
        $this->assertNull(CatalogoValidaciones::describir('9999'));
        $this->assertNull(CatalogoValidaciones::describir('abc'));
    }

    public function testDescribeEventosYCodigosDeWs(): void
    {
        $evento = CatalogoValidaciones::describir('4009');
        $this->assertSame('GDE004a', $evento->id);
        $this->assertSame('evento', $evento->origen);
        $this->assertStringContainsString('extemporáneo', $evento->mensaje);

        $ws = CatalogoValidaciones::describir('0422');
        $this->assertSame('ws', $ws->origen);
        $this->assertSame('BL03', $ws->id, 'resolución 0420/0421/0422 del 03/10/2026');
        $this->assertSame('CDC encontrado', $ws->mensaje);
        $this->assertSame('A', $ws->estado);
        $this->assertSame('BL02', CatalogoValidaciones::describir('0421')->id);

        // Los códigos que no están en las tablas de ekuat-ia se describen desde el enum (observados, NT-011, guía).
        $this->assertSame('La firma digital del evento debe corresponder al receptor del DE/DTE', CatalogoValidaciones::describir('0143')->mensaje);
        $this->assertSame('Error Inesperado', CatalogoValidaciones::describir('0100')->mensaje);
        $this->assertNotNull(CatalogoValidaciones::describir('0364'));
    }

    public function testLosCodigosRepetidosSeConservanTodos(): void
    {
        // Hasta ekuat-ia 1c89709 la tabla 11.6.7 repetía 4313-4323 para GET015-GET021 y GET022-GET030 (devolución de la
        // Fase C); dad0ee3 (18/10/2026) renumeró GET022-GET030 a 4325-4335. El catálogo sigue conservando repetidos si los hay.
        $todos = CatalogoValidaciones::describirTodos('4313');
        $this->assertCount(1, $todos, '4313 quedó solo para GET015 tras la corrección de ekuat-ia');
        $this->assertSame('GET015', CatalogoValidaciones::describir('4313')->id);
        $this->assertSame('GET022', CatalogoValidaciones::describir('4325')->id, 'GET022 pasó de 4313 a 4325');
        $this->assertSame('GET030', CatalogoValidaciones::describir('4335')->id, 'GET030 pasó de 4323 a 4335');
        $this->assertSame('GET021', CatalogoValidaciones::describir('4324')->id, 'GET021 ocupa el 4324, que la tabla vieja no usaba');
    }

    public function testBuscaPorCampoDelMt(): void
    {
        $d208 = CatalogoValidaciones::porCampo('D208');
        // D208e-D208g (1331, 1333, 1335) entraron con ekuat-ia dad0ee3 (18/10/2026).
        $this->assertSame(['D208', 'D208a', 'D208b', 'D208c', 'D208d', 'D208e', 'D208f', 'D208g'], array_map(fn (InfoValidacion $i) => $i->id, $d208));
        $this->assertSame(['1310', '1311', '1319', '1321', '1322', '1331', '1333', '1335'], array_map(fn (InfoValidacion $i) => $i->codigo, $d208));
        $this->assertSame([], CatalogoValidaciones::porCampo('Z999'));
    }

    public function testConservaLasEliminadasYLasCuenta(): void
    {
        $c009 = CatalogoValidaciones::describir('1108');
        $this->assertSame('C009', $c009->id);
        $this->assertFalse($c009->vigente, 'eliminada en v150, se conserva para describir un código inesperado');

        $de = CatalogoValidaciones::todas('de');
        $this->assertCount(313, $de, '295 vigentes + 18 eliminadas (ekuat-ia dad0ee3; hasta 1c89709: 282 + 18)');
        $this->assertCount(295, array_filter($de, fn (InfoValidacion $i) => $i->vigente));
        $this->assertGreaterThanOrEqual(88, count(array_filter(CatalogoValidaciones::todas('evento'), fn (InfoValidacion $i) => $i->vigente)));
        $this->assertGreaterThanOrEqual(40, count(array_filter(CatalogoValidaciones::todas('ws'), fn (InfoValidacion $i) => $i->vigente)));
        // ekuat-ia dad0ee3 deja vacía la columna E de los códigos de WS que no están en el MT v150 (0364 de la guía de la
        // DNIT; 0520-0523 de la NT-011): se tolera solo para esos cinco (devolución a ekuat-ia: completar la columna).
        $sinEstadoEnEkuatIa = ['0364', '0520', '0521', '0522', '0523'];
        foreach (CatalogoValidaciones::todas() as $info) {
            $this->assertMatchesRegularExpression('/^\d{4}$/', $info->codigo, $info->fuente);
            if ($info->origen === 'ws' && in_array($info->codigo, $sinEstadoEnEkuatIa, true) && $info->estado === '') {
                continue;
            }
            $this->assertContains($info->estado, ['A', 'AO', 'R'], $info->fuente);
            $this->assertNotSame('', $info->mensaje, $info->fuente);
        }
    }

    public function testTodoCodigoQueUsaLaLibreriaEstaEnElCatalogo(): void
    {
        foreach (CodigoResultadoWS::cases() as $caso) {
            $this->assertNotNull(CatalogoValidaciones::describir($caso->value), $caso->name);
        }
        foreach ([RResEnviConsRUC::class, RResEnviLoteDe::class, RResEnviConsLoteDe::class, RResEnviConsArchivoRUC::class] as $clase) {
            foreach ((new \ReflectionClass($clase))->getConstants() as $nombre => $valor) {
                if (str_starts_with($nombre, 'COD_RES_')) {
                    $this->assertNotNull(CatalogoValidaciones::describir($valor), "$clase::$nombre");
                }
            }
        }
    }

    public function testElCatalogoDeElementosDelXsd(): void
    {
        $numTim = CatalogoValidaciones::elemento('dNumTim');
        $this->assertInstanceOf(InfoElemento::class, $numTim);
        $this->assertSame('C004', $numTim->campoMT);
        $this->assertSame(1, $numTim->minOccurs);
        $this->assertSame(1, $numTim->maxOccurs);
        $this->assertSame('tgDTim', $numTim->padre);
        $this->assertGreaterThan(0, $numTim->linea, 'línea del XSD fiel, para citar');

        $serie = CatalogoValidaciones::elemento('dSerieNum');
        $this->assertSame('C010', $serie->campoMT);
        $this->assertSame(0, $serie->minOccurs);

        $entCont = CatalogoValidaciones::elemento('dEntCont');
        $this->assertSame('E022', $entCont->campoMT);
        $this->assertSame('dEntCont ', $entCont->nombreOriginal, 'el XSD oficial lo declara con un espacio final (PK-44)');
        $this->assertSame(327, $entCont->linea);

        $this->assertNull(CatalogoValidaciones::elemento('noExiste'));
        $this->assertSame('C004', CatalogoValidaciones::campoMT('dNumTim'));

        $this->assertSame(['iTiDE', 'dDesTiDE', 'dNumTim', 'dEst', 'dPunExp', 'dNumDoc', 'dSerieNum', 'dFeIniT'],
            array_map(fn (InfoElemento $e) => $e->nombre, CatalogoValidaciones::hijosDe('gTimb')), 'por nombre de elemento');
        $this->assertSame(['dModCont', 'dEntCont', 'dAnoCont', 'dSecCont', 'dFeCodCont'],
            array_map(fn (InfoElemento $e) => $e->nombre, CatalogoValidaciones::hijosDe('tgCompPub')), 'por nombre de tipo');
        $items = CatalogoValidaciones::elemento('gCamItem');
        $this->assertSame(999, $items->maxOccurs);
        $this->assertNull(CatalogoValidaciones::elemento('gActEco')->padre === 'tgEmis' ? null : 'x');
        $this->assertSame(9, CatalogoValidaciones::elemento('gActEco')->maxOccurs);
    }

    /**
     * Fase E, E2 (Q-C7): elementos-evento.php, las declaraciones de Evento_v150.xsd alcanzables desde gGroupGesEve con el ID
     * del MT de las tablas de campos de eventos-respuesta.md (dMotEv: GET003, eventos-respuesta.md:188, Evento_v150.xsd:272).
     */
    public function testElCatalogoDeElementosDeEventos(): void
    {
        $motivo = CatalogoValidaciones::elementoEvento('dMotEv');
        $this->assertInstanceOf(InfoElemento::class, $motivo);
        $this->assertSame('GET003', $motivo->campoMT);
        $this->assertSame('trGeVeTr', $motivo->padre);
        $this->assertSame('tdMotEv', $motivo->tipo);
        $this->assertTrue($motivo->esObligatorio());
        $this->assertSame('Evento_v150.xsd:272', $motivo->cita());

        $raiz = CatalogoValidaciones::elementoEvento('gGroupGesEve');
        $this->assertSame('GDE000', $raiz->campoMT);
        $this->assertNull($raiz->padre);
        $this->assertTrue($raiz->esGrupo);
        $this->assertSame('siRecepEvento_v150.xsd:9', $raiz->cita(), 'la raíz se declara en el esquema del WS');
        $this->assertSame(15, CatalogoValidaciones::elementoEvento('rGesEve')->maxOccurs);
        $this->assertSame('GDE008', CatalogoValidaciones::elementoEvento('Signature')->campoMT);
        $this->assertSame('choice', CatalogoValidaciones::elementoEvento('rGeVeTr')->contenedor);

        // dNomChof: el catálogo guarda la ocurrencia del XSD de producción, la que valida (minOccurs="0" en
        // Evento_v150.xsd:282); el MT dice 1-1 (eventos-respuesta.md:198) y es la que se documenta (criterio conservador), y
        // la declaración es la de trGeVeTr, no la del tipo huérfano trGeDeVTr (Evento_v150.xsd:210, tipo fecHhmmss).
        $chofer = CatalogoValidaciones::elementoEvento('dNomChof');
        $this->assertSame(0, $chofer->minOccurs);
        $this->assertSame('tdNomRec', $chofer->tipo);
        $this->assertSame('GET013', $chofer->campoMT);
        $this->assertCount(1, CatalogoValidaciones::ocurrenciasElementoEvento('dNomChof'));

        // Un nombre repetido: sin padre, la primera declaración; con padre (elemento o tipo), la de ese evento.
        $this->assertSame('trGeVeCan', CatalogoValidaciones::elementoEvento('Id')->padre);
        $this->assertSame('GET002', CatalogoValidaciones::elementoEvento('Id', 'rGeVeTr')->campoMT);
        $this->assertSame('GEN002', CatalogoValidaciones::elementoEvento('Id', 'trGeVeNotRec')->campoMT);
        $this->assertSame(['trGeVeCan', 'trGeVeNotRec', 'trGeVeConf', 'trGeVeDisconf', 'trGeVeDescon', 'trGeVeEnd', 'trGeVeTr', 'trGEveNom'],
            array_map(fn (InfoElemento $e) => $e->padre, CatalogoValidaciones::ocurrenciasElementoEvento('Id')));
        $this->assertCount(1, CatalogoValidaciones::ocurrenciasElementoEvento('mOtEve', 'rGeVeInu'));
        $this->assertNull(CatalogoValidaciones::elementoEvento('Id', 'rGeVeInu'), 'la inutilización no lleva Id');
        $this->assertNull(CatalogoValidaciones::elementoEvento('noExiste'));
        $this->assertSame([], CatalogoValidaciones::ocurrenciasElementoEvento('dNomChof', 'trGeDeVTr'), 'los tipos huérfanos no entran');

        // Los catálogos no se mezclan: dNumTim es C004 en el DE y GEI002 en la inutilización.
        $this->assertSame('C004', CatalogoValidaciones::campoMT('dNumTim'));
        $this->assertSame('GEI002', CatalogoValidaciones::campoMTEvento('dNumTim'));
        $this->assertStringStartsWith('DE_v150.xsd:', CatalogoValidaciones::elemento('dNumTim')->cita());
        $this->assertNull(CatalogoValidaciones::elemento('dMotEv'), 'dMotEv no existe en el DE');
    }

    /** Fase E, E2: campoMTEvento() con y sin padre; ante un nombre ambiguo y sin padre devuelve null, nunca otro evento. */
    public function testCampoMTEventoConYSinPadre(): void
    {
        $this->assertSame('GET003', CatalogoValidaciones::campoMTEvento('dMotEv'), 'único: no necesita padre');
        $this->assertSame('GDE004', CatalogoValidaciones::campoMTEvento('dFecFirma'));
        $this->assertSame('GEC001', CatalogoValidaciones::campoMTEvento('rGeVeCan'));
        $this->assertSame('GDE007', CatalogoValidaciones::campoMTEvento('gGroupTiEvt'));

        $this->assertSame('GEC002', CatalogoValidaciones::campoMTEvento('Id', 'rGeVeCan'), 'padre por nombre de elemento');
        $this->assertSame('GEC002', CatalogoValidaciones::campoMTEvento('Id', 'trGeVeCan'), 'padre por nombre de tipo');
        $this->assertSame('GET002', CatalogoValidaciones::campoMTEvento('Id', 'rGeVeTr'));
        $this->assertSame('GEI008', CatalogoValidaciones::campoMTEvento('mOtEve', 'rGeVeInu'));
        $this->assertSame('GDI004', CatalogoValidaciones::campoMTEvento('mOtEve', 'rGeVeDisconf'), 'el MT salta de GDI002 a GDI004');
        $this->assertSame('GCO004', CatalogoValidaciones::campoMTEvento('dFecRecep', 'rGeVeConf'));
        $this->assertSame('GEN011', CatalogoValidaciones::campoMTEvento('dTotalGs', 'rGeVeNotRec'));
        $this->assertSame('GET001', CatalogoValidaciones::campoMTEvento('rGeVeTr', 'gGroupTiEvt'));
        $this->assertSame('GET003', CatalogoValidaciones::campoMTEvento('dMotEv', 'rGeVeTr'));

        foreach (['Id', 'mOtEve', 'dFecEmi', 'dFecRecep', 'iTipRec', 'dNomRec', 'dTotalGs'] as $ambiguo) {
            $this->assertNull(CatalogoValidaciones::campoMTEvento($ambiguo), "$ambiguo es ambiguo sin padre");
        }
        $this->assertNull(CatalogoValidaciones::campoMTEvento('Id', 'rGEveNom'), 'la nominación no tiene tabla de campos en eventos-respuesta.md');
        $this->assertNull(CatalogoValidaciones::campoMTEvento('dRucEmi'), 'el endoso tampoco');
        $this->assertNull(CatalogoValidaciones::campoMTEvento('dSerieNum', 'rGeVeInu'), 'solo en el XSD');
        $this->assertNull(CatalogoValidaciones::campoMTEvento('dMotEv', 'rGeVeCan'), 'dMotEv no está en la cancelación');
        $this->assertNull(CatalogoValidaciones::campoMTEvento('noExiste'));
        $this->assertNull(CatalogoValidaciones::campoMTEvento('Id', 'noExiste'));
    }

    /** Fase E, E2: los tipos huérfanos y las diferencias MT↔XSD quedan en listas aparte del catálogo. */
    public function testElCatalogoDeEventosDejaAparteHuerfanosYDiferencias(): void
    {
        $datos = require __DIR__ . '/../../../src/Resources/codigos/elementos-evento.php';
        $this->assertSame(['xsd' => 'Evento_v150.xsd', 'linea' => 192], $datos['huerfanos']['trGeDeVTr']);
        $this->assertSame('Evento_Types_v150.xsd', $datos['huerfanos']['tdTiGDE']['xsd'], 'GDE006 dTiGDE, eliminado en v150');
        $this->assertArrayHasKey('tdNomChof', $datos['huerfanos'], 'dNomChof se declara con tdNomRec');
        foreach (['tgGroupEvtRecep', 'tgGroupEvtEmi', 'tgGroupEvtSet', 'trGeVeOA', 'trGeVeRetAce'] as $tipo) {
            $this->assertArrayHasKey($tipo, $datos['huerfanos'], $tipo);
            $this->assertArrayNotHasKey($tipo, $datos['tipos'], $tipo);
        }
        $claves = ['nombre', 'nombreOriginal', 'tipo', 'minOccurs', 'maxOccurs', 'padre', 'contenedor', 'linea', 'campoMT', 'esGrupo', 'xsd'];
        foreach ($datos['elementos'] as $nombre => $ocurrencias) {
            foreach ($ocurrencias as $o) {
                $this->assertSame($claves, array_keys($o), "$nombre: formato de elementos-de más 'xsd'");
                $this->assertArrayNotHasKey((string) $o['padre'], $datos['huerfanos'], "$nombre cuelga de un tipo huérfano");
            }
        }

        $porTipo = array_count_values(array_column($datos['diferencias'], 'tipo'));
        ksort($porTipo);
        $this->assertSame(['atributo' => 1, 'eliminado' => 1, 'fuera-del-sobre' => 21, 'ocurrencia' => 2, 'solo-en-xsd' => 3], $porTipo);
        $ocurrencia = array_values(array_filter($datos['diferencias'], fn (array $d) => $d['tipo'] === 'ocurrencia'));
        $this->assertSame(['GET013', 'GET025'], array_column($ocurrencia, 'id'));
        $this->assertSame(['eventos-respuesta.md:198', 'Evento_v150.xsd:282'], [$ocurrencia[0]['mt'], $ocurrencia[0]['xsd']]);
        $this->assertSame(['dSerieNum', 'rGeVeEnd', 'rGEveNom'], array_column(array_filter($datos['diferencias'], fn (array $d) => $d['tipo'] === 'solo-en-xsd'), 'elemento'));
    }

    public function testElMapaDeMetodosOrientaAlProgramador(): void
    {
        $this->assertStringContainsString('setTimbrado', CatalogoValidaciones::metodoPkuatia('C004'));
        $this->assertStringContainsString('setReceptor', CatalogoValidaciones::metodoPkuatia('D208'));
        $this->assertStringContainsString('calcTotSub', CatalogoValidaciones::metodoPkuatia('F014'));
        $this->assertStringContainsString('addItem', CatalogoValidaciones::metodoPkuatia('E734'));
        $this->assertNull(CatalogoValidaciones::metodoPkuatia('Z999'));
        $this->assertStringContainsString('setReceptor', CatalogoValidaciones::describir('1321')->metodoPkuatia);
    }
}
