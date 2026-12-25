<?php

namespace IonysDev\Pkuatia\Tests\Unit\Recetas;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Las recetas de docs/recetas (Fase E, E6) corren de punta a punta, cada una en un proceso aparte (el facade es estático)
 * con PHP_BINARY y desde otra carpeta, como en Linux y en Windows: código de salida 0, la línea de resultado esperada y
 * nada en la salida de errores. El arranque (_arranque.php) responde con capturas anonimizadas del SIFEN y hace fallar
 * la receta si invoca una operación no prevista, deja una sin invocar o envía algo que no valida contra el XSD de
 * producción, no tiene una firma válida o rompe una regla que la respuesta capturada no informa.
 *
 * También el contrato de cada receta: una sola región "receta:inicio" … "receta:fin" con el cuerpo de producción, sin
 * nada del arranque ni de los tests adentro, y una entrada en este proveedor para cada receta de la carpeta.
 */
final class RecetasTest extends TestCase
{
    private const DIR = __DIR__ . '/../../../docs/recetas';

    /** @return array<string, array{string, string}> Archivo de la receta y la línea que imprime. */
    public static function recetas(): array
    {
        return [
            '01 FE contado' => ['01-fe-contado.php', '0260 Aprobado'],
            '02 FE a crédito en cuotas' => ['02-fe-credito-cuotas.php', '0260 Aprobado (2 cuotas)'],
            '03 FE en moneda extranjera' => ['03-fe-moneda-extranjera.php', '0260 Aprobado (USD 331.1)'],
            '04 FE con IVA mixto y descuento' => ['04-fe-iva-mixto-descuento.php', '0260 Aprobado (total 192000)'],
            '05 nota de crédito' => ['05-nota-de-credito.php', '0260 Aprobado'],
            '06 nota de débito' => ['06-nota-de-debito.php', '0260 Aprobado'],
            '07 nota de remisión' => ['07-nota-de-remision.php', '0260 Aprobado'],
            '08 autofactura' => ['08-autofactura.php', '0260 Aprobado'],
            '09 lote' => ['09-lote.php', '0300 lote encolado; 0362 a los 600 s: 2 de 2 aprobados'],
            '10 cancelación' => ['10-cancelacion.php', '0600 Aprobado'],
            '11 inutilización' => ['11-inutilizacion.php', '0600 Aprobado'],
            '12 notificación de recepción' => ['12-notificacion-recepcion.php', '0600 Aprobado'],
            '13 conformidad' => ['13-conformidad.php', '0600 Aprobado'],
            '14 disconformidad' => ['14-disconformidad.php', '0600 Aprobado'],
            '15 desconocimiento' => ['15-desconocimiento.php', '0600 Aprobado'],
            '16 nominación' => ['16-nominacion.php', '0600 Aprobado'],
            '17 actualización de transporte' => ['17-actualizacion-transporte.php', '0600 Aprobado'],
            '18 varios eventos en un sobre' => ['18-varios-eventos.php', '0 de 5 aprobados; rechazados: 1:0143, 2:0143, 3:0143, 4:0143, 5:0143'],
            '19 consulta de RUC' => ['19-consulta-ruc.php', '0502 EMPRESA DE PRUEBA S.A., Activo, facturador electrónico: no'],
            '20 consulta de un DE' => ['20-consulta-de.php', '0422 Factura electrónica 001-001-0000113 a Cliente Receptor SA por 12150000'],
            '21 validar antes de enviar' => ['21-validar-antes-de-enviar.php', 'DE: 0 errores de reglas, XSD válido; cancelación: 4001 en GEC002'],
            '22 leer un rechazo' => ['22-leer-rechazo.php', '1309 Rechazado: D207 dDVRec, se corrige con setReceptor() (GDatRec::setDDVRec)'],
        ];
    }

    #[DataProvider('recetas')]
    public function testLaRecetaCorreEImprimeSuResultado(string $archivo, string $linea): void
    {
        $receta = realpath(self::DIR . '/' . $archivo);
        self::assertIsString($receta, "No existe la receta $archivo.");
        $tuberias = [];
        $proceso = proc_open([PHP_BINARY, $receta], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $tuberias, sys_get_temp_dir());
        self::assertIsResource($proceso);
        fclose($tuberias[0]);
        $salida = (string) stream_get_contents($tuberias[1]);
        $errores = (string) stream_get_contents($tuberias[2]);
        fclose($tuberias[1]);
        fclose($tuberias[2]);
        $codigo = proc_close($proceso);

        self::assertSame(0, $codigo, "La receta $archivo terminó con $codigo:\n$errores$salida");
        self::assertSame('', $errores, "La receta $archivo escribió en la salida de errores.");
        self::assertSame($linea . "\n", str_replace("\r\n", "\n", $salida));
    }

    #[DataProvider('recetas')]
    public function testLaRecetaTieneUnaSolaRegionDeProduccion(string $archivo): void
    {
        $contenido = (string) file_get_contents(self::DIR . '/' . $archivo);
        self::assertSame(1, substr_count($contenido, '// receta:inicio'), "$archivo: una sola marca de inicio.");
        self::assertSame(1, substr_count($contenido, '// receta:fin'), "$archivo: una sola marca de fin.");
        $inicio = strpos($contenido, '// receta:inicio');
        $fin = strpos($contenido, '// receta:fin');
        self::assertLessThan($fin, $inicio, "$archivo: la región empieza antes de terminar.");
        self::assertSame('', trim(substr($contenido, $fin + strlen('// receta:fin'))), "$archivo: nada después de la región.");

        $region = substr($contenido, $inicio, $fin - $inicio);
        foreach (['Tests\\Support', 'Arranque', 'RespuestasSifenFactory', '_arranque', 'sleep('] as $ajeno) {
            self::assertStringNotContainsString($ajeno, $region, "$archivo: la región de producción no usa $ajeno.");
        }
        self::assertStringContainsString('echo ', $region, "$archivo: la región imprime su resultado.");
    }

    /**
     * Los fragmentos que el README muestra (E7, tools/sincronizar-readme.php): líneas "// readme:inicio" y
     * "// readme:fin" que alternan dentro de la región, empezando por la de inicio, sin fragmentos vacíos ni `use`
     * adentro (el README agrega los `use` que el fragmento nombra). Una receta sin marcas se muestra completa.
     */
    #[DataProvider('recetas')]
    public function testLosFragmentosDelReadmeEstanBienFormados(string $archivo): void
    {
        $lineas = explode("\n", str_replace("\r\n", "\n", (string) file_get_contents(self::DIR . '/' . $archivo)));
        $dentroDeLaRegion = false;
        $fragmento = null;
        foreach ($lineas as $n => $linea) {
            $marca = trim($linea);
            $donde = "$archivo:" . ($n + 1);
            if ($marca === '// receta:inicio' || $marca === '// receta:fin') {
                $dentroDeLaRegion = $marca === '// receta:inicio';
                self::assertNull($fragmento, "$donde: un fragmento del README no puede cruzar el borde de la región.");
                continue;
            }
            if (str_contains($linea, 'readme:') && $marca !== '// readme:inicio' && $marca !== '// readme:fin') {
                self::assertStringNotContainsString('// readme:', $linea, "$donde: la marca de fragmento va sola en su línea.");
            }
            if ($marca === '// readme:inicio') {
                self::assertTrue($dentroDeLaRegion, "$donde: el fragmento empieza fuera de la región.");
                self::assertNull($fragmento, "$donde: el fragmento anterior no se cerró.");
                $fragmento = [];
            } elseif ($marca === '// readme:fin') {
                self::assertNotNull($fragmento, "$donde: \"// readme:fin\" sin su inicio.");
                self::assertNotSame([], array_filter($fragmento, fn (string $l) => trim($l) !== ''), "$donde: fragmento vacío.");
                $fragmento = null;
            } elseif ($fragmento !== null) {
                self::assertDoesNotMatchRegularExpression('/^use\s/', $marca, "$donde: un fragmento no lleva `use`.");
                $fragmento[] = $linea;
            }
        }
        self::assertNull($fragmento, "$archivo: el último fragmento no se cierra.");
    }

    public function testCadaRecetaDeLaCarpetaTieneSuCaso(): void
    {
        $archivos = array_map('basename', (array) glob(self::DIR . '/[0-9][0-9]-*.php'));
        sort($archivos);
        $casos = array_column(self::recetas(), 0);
        sort($casos);
        self::assertSame($casos, $archivos);
    }
}
