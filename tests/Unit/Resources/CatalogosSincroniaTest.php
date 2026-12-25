<?php

namespace IonysDev\Pkuatia\Tests\Unit\Resources;

use PHPUnit\Framework\TestCase;

/**
 * Los catálogos de src/Resources/codigos/ se generan desde ekuat-ia con tools/generar-catalogos.php. Esta prueba
 * los regenera en memoria desde docs/sifen-ai y compara los datos con los versionados, como XsdResourcesTest hace
 * con los XSD. Sin docs/sifen-ai (p. ej. en CI) se omite: la carpeta es local y está excluida del repositorio.
 * elementos-evento.php (Fase E, E2) se suma a los cuatro de la Fase C.
 */
final class CatalogosSincroniaTest extends TestCase
{
    private const DOCS = __DIR__ . '/../../../docs/sifen-ai';
    private const CODIGOS = __DIR__ . '/../../../src/Resources/codigos';
    private const GENERADOR = __DIR__ . '/../../../tools/GeneradorCatalogos.php';

    protected function setUp(): void
    {
        if (!is_dir(self::DOCS . '/08-errores-y-respuestas')) {
            $this->markTestSkipped('docs/sifen-ai no está disponible en este entorno.');
        }
        require_once self::GENERADOR;
    }

    public function testLosCatalogosVersionadosCoincidenConEkuatIa(): void
    {
        $generados = \GeneradorCatalogos::generarTodo(self::DOCS);
        foreach ($generados as $nombre => $datos) {
            $versionado = require self::CODIGOS . "/$nombre.php";
            $this->assertSame($datos, $versionado, "$nombre.php difiere de lo generado desde docs/sifen-ai: correr php tools/generar-catalogos.php");
        }
        $this->assertSame(['validaciones-de', 'validaciones-evento', 'respuestas-ws', 'elementos-de', 'elementos-evento'], array_keys($generados));
    }

    public function testElGeneradorCuentaLoEsperado(): void
    {
        $g = \GeneradorCatalogos::generarTodo(self::DOCS);
        // ekuat-ia dad0ee3 (18/10/2026): 313 validaciones del DE (295 vigentes); hasta 1c89709 eran 300 (282 vigentes).
        $this->assertCount(313, $g['validaciones-de']['entradas']);
        $this->assertCount(295, array_filter($g['validaciones-de']['entradas'], fn (array $e) => $e['vigente']));
        $this->assertGreaterThanOrEqual(95, count($g['validaciones-evento']['entradas']));
        $this->assertGreaterThanOrEqual(40, count(array_filter($g['respuestas-ws']['entradas'], fn (array $e) => $e['vigente'])));
        $this->assertArrayHasKey('tgDTim', $g['elementos-de']['tipos']);
        $this->assertArrayHasKey('dEntCont', $g['elementos-de']['elementos']);

        // elementos-evento (ekuat-ia 536d01d): 99 nombres y 129 declaraciones alcanzables desde gGroupGesEve, 77 con ID del
        // MT; 13 tipos complejos alcanzables, 19 complejos y 18 simples huérfanos; 28 diferencias MT↔XSD.
        $ev = $g['elementos-evento'];
        $this->assertCount(99, $ev['elementos']);
        $this->assertSame(129, array_sum(array_map('count', $ev['elementos'])));
        $this->assertSame(77, count(array_filter(array_merge(...array_values($ev['elementos'])), fn (array $o) => $o['campoMT'] !== null)));
        $this->assertCount(13, $ev['tipos']);
        $this->assertCount(37, $ev['huerfanos']);
        $this->assertSame(19, count(array_filter($ev['huerfanos'], fn (array $h) => $h['xsd'] === 'Evento_v150.xsd')));
        $this->assertCount(28, $ev['diferencias']);
    }

    /**
     * Fase E, E2: toda fila de las tablas de campos de eventos-respuesta.md (GDE, GEC, GEI, GEN, GCO, GDI, GED, GER, GERA,
     * GEA, GERE y GET: 100 filas) termina como campoMT de una declaración del catálogo, con el mismo nombre, o en la lista
     * explícita de diferencias MT↔XSD; nunca en las dos. Las filas se leen aquí sin el generador.
     */
    public function testCadaFilaDeLasTablasDeCamposDeEventosEstaEnElCatalogoOEnLasDiferencias(): void
    {
        $filas = [];
        $enTablaDeCampos = false;
        foreach (preg_split('/\r?\n/', (string) file_get_contents(self::DOCS . '/08-errores-y-respuestas/eventos-respuesta.md')) as $i => $linea) {
            if (!str_starts_with($linea, '|')) {
                $enTablaDeCampos = false;
                continue;
            }
            $celdas = array_map([\GeneradorCatalogos::class, 'limpiar'], explode('|', trim($linea, '|')));
            if (in_array('ID', $celdas, true)) {
                $enTablaDeCampos = in_array('Campo', $celdas, true) && in_array('Ocurrencia', $celdas, true);
                continue;
            }
            if ($enTablaDeCampos && preg_match('/^[A-Z]{2,4}\d{3}$/', $celdas[1] ?? '') === 1) {
                $filas[] = ['id' => $celdas[1], 'campo' => $celdas[2], 'linea' => $i + 1];
            }
        }
        $this->assertCount(100, $filas);

        $catalogo = require self::CODIGOS . '/elementos-evento.php';
        $enCatalogo = [];
        foreach ($catalogo['elementos'] as $nombre => $ocurrencias) {
            foreach ($ocurrencias as $o) {
                if ($o['campoMT'] !== null) {
                    $enCatalogo[$o['campoMT']] = $nombre;
                }
            }
        }
        $enDiferencias = [];
        foreach ($catalogo['diferencias'] as $d) {
            if ($d['id'] !== null && $d['tipo'] !== 'ocurrencia') { // las de ocurrencia son de elementos que sí están
                $enDiferencias[$d['id']] = $d['elemento'];
            }
        }
        foreach ($filas as $fila) {
            $donde = "{$fila['id']} {$fila['campo']} (eventos-respuesta.md:{$fila['linea']})";
            $this->assertFalse(isset($enCatalogo[$fila['id']], $enDiferencias[$fila['id']]), "$donde no puede estar en el catálogo y en las diferencias");
            $this->assertSame($fila['campo'], $enCatalogo[$fila['id']] ?? $enDiferencias[$fila['id']] ?? null, "$donde no está en el catálogo ni en las diferencias");
        }
        $this->assertCount(77, $enCatalogo);
        $this->assertCount(23, $enDiferencias, 'GDE003 (atributo), GDE006 (eliminado) y las 21 filas de GER, GERA, GEA y GERE (fuera del sobre)');
    }
}
