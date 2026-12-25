<?php

namespace IonysDev\Pkuatia\Tests\Unit\Resources;

use IonysDev\Pkuatia\Validacion\CatalogoCampos;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Fase E, paso E3: src/Resources/codigos/campos.php se genera con tools/generar-catalogo-campos.php desde fuentes que
 * están todas en el repositorio (src/Core/Fields por reflexión, elementos-de.php, elementos-evento.php,
 * campos-metodos.php, src/Resources/xsd y tools/mt-complemento.php), así que estas pruebas corren también en el CI. Solo
 * la última, que controla los comentarios contra las tablas del MT de ekuat-ia, necesita docs/sifen-ai y se omite sin la
 * carpeta. Longitudes y ocurrencias se controlan con el criterio conservador XSD↔MT (regla de Abilio del 20/12/2026).
 */
final class CatalogoCamposSincroniaTest extends TestCase
{
    private const RAIZ = __DIR__ . '/../../..';
    private const CODIGOS = self::RAIZ . '/src/Resources/codigos';
    private const DOCS = self::RAIZ . '/docs/sifen-ai';

    protected function setUp(): void
    {
        require_once self::RAIZ . '/tools/GeneradorCatalogoCampos.php';
    }

    public function testElCatalogoVersionadoCoincideConElGenerado(): void
    {
        $this->assertSame(\GeneradorCatalogoCampos::generar(self::RAIZ), require self::CODIGOS . '/campos.php',
            'campos.php difiere de lo generado: correr php tools/generar-catalogo-campos.php');
    }

    public function testLosComentariosDeLasPropiedadesCoincidenConElCatalogo(): void
    {
        $this->assertSame([], self::resumen(\GeneradorCatalogoCampos::discrepancias(self::RAIZ)),
            'Corregir los comentarios (la propuesta de cada uno la lista php tools/generar-catalogo-campos.php)');
    }

    /**
     * Toda propiedad declarada en una clase de src/Core/Fields está en el catálogo: como campo (es un elemento o un
     * atributo del XSD) o en 'sinElemento' con su motivo. Las clases se recorren aquí, sin el generador.
     */
    public function testCadaPropiedadDeCoreFieldsEstaEnElCatalogo(): void
    {
        $catalogo = require self::CODIGOS . '/campos.php';
        $enCatalogo = [];
        foreach ($catalogo['campos'] as $e) {
            $enCatalogo[$e['clase'] . '::' . $e['propiedad']] = true;
        }
        foreach ($catalogo['sinElemento'] as $s) {
            $this->assertNotSame('', $s['motivo']);
            $enCatalogo[$s['clase'] . '::' . $s['propiedad']] = true;
        }

        $faltan = [];
        $propiedades = 0;
        $base = realpath(self::RAIZ . '/src');
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::RAIZ . '/src/Core/Fields', \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $archivo) {
            if ($archivo->getExtension() !== 'php') {
                continue;
            }
            $relativo = substr(str_replace('\\', '/', (string) $archivo->getRealPath()), strlen(str_replace('\\', '/', (string) $base)) + 1);
            $clase = 'IonysDev\\Pkuatia\\' . str_replace('/', '\\', substr($relativo, 0, -4));
            if (!class_exists($clase)) {
                continue;
            }
            $rc = new ReflectionClass($clase);
            if ($rc->isAbstract()) {
                continue;
            }
            foreach ($rc->getProperties() as $rp) {
                if ($rp->isStatic() || $rp->getDeclaringClass()->getName() !== $clase) {
                    continue;
                }
                $propiedades++;
                if (!isset($enCatalogo["$clase::{$rp->getName()}"])) {
                    $faltan[] = "$clase::\${$rp->getName()}";
                }
            }
        }
        $this->assertSame([], $faltan, 'Propiedades fuera del catálogo: correr php tools/generar-catalogo-campos.php');
        $this->assertSame($propiedades, count($catalogo['campos']) + count($catalogo['sinElemento']) - self::camposRepetidos($catalogo['campos']));
    }

    /** Cada campo del catálogo apunta a una clase, una propiedad y métodos que existen. */
    public function testLosCamposApuntanAClasesPropiedadesYMetodosQueExisten(): void
    {
        foreach (CatalogoCampos::todos() as $c) {
            $donde = $c->getCampoMT() . ' ' . $c->getElemento();
            $rc = new ReflectionClass($c->getClase());
            $this->assertTrue($rc->hasProperty($c->getPropiedad()), $donde);
            foreach ([$c->getSetter(), $c->getGetter(), $c->getAgregador()] as $metodo) {
                if ($metodo !== null) {
                    $this->assertTrue($rc->hasMethod($metodo) && $rc->getMethod($metodo)->isPublic(), "$donde: $metodo");
                }
            }
            if ($c->getEnum() !== null) {
                $this->assertTrue(enum_exists($c->getEnum()), $donde);
            }
        }
    }

    /**
     * Cobertura de IDs: cada ID del MT de elementos-de.php (293) y de elementos-evento.php (77) lleva a su clase y su
     * setter, o figura con el motivo en 'excepciones' (sin setter) o en 'sinClase'.
     */
    public function testCadaIdDelMtDeLosCatalogosLlevaASuClaseYSetterOTieneMotivo(): void
    {
        $catalogo = require self::CODIGOS . '/campos.php';
        $sinClase = [];
        foreach ($catalogo['sinClase'] as $s) {
            $this->assertNotSame('', $s['motivo']);
            $sinClase[$s['campoMT']] = $s;
        }
        $esperado = [
          'de' => ['ids' => 293, 'conSetter' => 293, 'sinSetter' => [], 'sinClase' => []],
          'evento' => ['ids' => 77, 'conSetter' => 69, 'sinSetter' => ['GET005', 'GET007', 'GET009', 'GET020', 'GET023', 'GET025'], 'sinClase' => ['GDE000', 'GDE008']],
        ];
        foreach ($esperado as $documento => $cuentas) {
            $elementos = (require self::CODIGOS . "/elementos-$documento.php")['elementos'];
            $ids = [];
            foreach ($elementos as $nombre => $ocurrencias) {
                foreach ($ocurrencias as $o) {
                    if ($o['campoMT'] !== null) {
                        $ids[$o['campoMT']] = $nombre;
                    }
                }
            }
            $conSetter = 0;
            $sinSetter = [];
            $enSinClase = [];
            foreach ($ids as $id => $nombre) {
                $campo = CatalogoCampos::porId($id);
                if ($campo === null) {
                    $this->assertArrayHasKey($id, $sinClase, "$id ($nombre) no lleva a ninguna clase ni está en sinClase");
                    $this->assertSame($nombre, $sinClase[$id]['elemento']);
                    $enSinClase[] = $id;
                    continue;
                }
                $this->assertSame($nombre, $campo->getElemento(), $id);
                $this->assertSame($documento, $campo->getDocumento(), $id);
                if ($campo->getSetter() !== null) {
                    $conSetter++;
                } else {
                    $this->assertNotNull($campo->getExcepcion(), "$id no tiene setter ni motivo en 'excepciones'");
                    $sinSetter[] = $id;
                }
            }
            $this->assertCount($cuentas['ids'], $ids, $documento);
            $this->assertSame($cuentas['conSetter'], $conSetter, $documento);
            $this->assertSame($cuentas['sinSetter'], $sinSetter, $documento);
            $this->assertSame($cuentas['sinClase'], $enSinClase, $documento);
        }
    }

    /**
     * Cada literal de 'literalesFueraDeLongitud' existe en la enumeración, de verdad queda fuera de la longitud
     * documentada del campo y lleva motivo; y todo literal fuera de esa longitud está en la lista.
     */
    public function testLosLiteralesFueraDeLongitudSonExactamenteLosQueNoEntran(): void
    {
        $catalogo = require self::CODIGOS . '/campos.php';
        $porId = [];
        foreach ($catalogo['campos'] as $e) {
            $porId[$e['campoMT']] = $e;
        }
        $this->assertNotEmpty($catalogo['literalesFueraDeLongitud']);
        foreach ($catalogo['literalesFueraDeLongitud'] as $l) {
            $campo = $porId[$l['campoMT']] ?? null;
            $this->assertNotNull($campo, $l['campoMT']);
            $this->assertSame($campo['longitud'], $l['longitud'], $l['campoMT']);
            $this->assertSame(1, preg_match('/^(\d+)(?:-(\d+))?$/', $l['longitud'], $r), $l['campoMT']);
            $largo = (int) preg_match_all('/./su', $l['literal']);
            $this->assertSame($largo, $l['largo'], $l['literal']);
            $this->assertTrue($largo < (int) $r[1] || $largo > (int) ($r[2] ?? $r[1]), "{$l['campoMT']} {$l['literal']}");
            $this->assertStringContainsString($l['literal'], $l['motivo']);
            $this->assertSame(1, preg_match('/^(.+) \((\w+\.xsd):(\d+)\)$/', $l['tipo'], $t), $l['tipo']);
            $this->assertStringContainsString("name=\"{$t[1]}\"", file(self::RAIZ . "/src/Resources/xsd/{$t[2]}")[$t[3] - 1], $l['tipo']);
        }
    }

    /** Cada fila de tools/mt-complemento.php es de un campo del catálogo con el mismo elemento, y cita su fuente. */
    public function testElComplementoDelMtApuntaACamposDelCatalogo(): void
    {
        $catalogo = require self::CODIGOS . '/campos.php';
        $elementos = [];
        foreach ($catalogo['campos'] as $e) {
            $elementos[$e['campoMT']] = $e['elemento'];
        }
        $complemento = require self::RAIZ . '/tools/mt-complemento.php';
        $this->assertGreaterThan(100, count($complemento));
        foreach ($complemento as $id => $fila) {
            $this->assertArrayHasKey($id, $elementos, $id);
            $this->assertSame(strtolower($elementos[$id]), strtolower($fila['campo']), $id);
            $this->assertMatchesRegularExpression('/^(MT v150|NT-\d{3}), p\. \d+$/', $fila['fuente'], $id);
            $this->assertMatchesRegularExpression('/^\d+-(\d+|n)$/', $fila['ocurrencia'], $id);
        }
    }

    public function testLosComentariosCoincidenConLasTablasDelMtDeEkuatIa(): void
    {
        if (!is_file(self::DOCS . '/03-estructura-xml/campos-obligatorios.md')) {
            $this->markTestSkipped('docs/sifen-ai no está disponible en este entorno.');
        }
        $filas = \GeneradorCatalogoCampos::filasMT(self::DOCS);
        $this->assertGreaterThan(300, count($filas));
        $this->assertSame([], self::resumen(\GeneradorCatalogoCampos::discrepancias(self::RAIZ, $filas)),
            'Corregir los comentarios (la propuesta de cada uno la lista php tools/generar-catalogo-campos.php)');
    }

    /** @return list<string> */
    private static function resumen(array $discrepancias): array
    {
        return array_map(static fn (array $d): string => "[{$d['tipo']}] {$d['archivo']}:{$d['linea']} {$d['detalle']} Propuesta: " . ($d['propuesta'] ?? '-'), $discrepancias);
    }

    /** Propiedades que representan más de un elemento (cuentan una vez entre las propiedades). */
    private static function camposRepetidos(array $campos): int
    {
        $vistas = [];
        $repetidas = 0;
        foreach ($campos as $e) {
            $clave = $e['clase'] . '::' . $e['propiedad'];
            if (isset($vistas[$clave])) {
                $repetidas++;
            }
            $vistas[$clave] = true;
        }
        return $repetidas;
    }
}
