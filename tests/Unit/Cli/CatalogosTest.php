<?php

namespace IonysDev\Pkuatia\Tests\Unit\Cli;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * pkuatia campo y pkuatia codigo (Fase E, E5): consultas a CatalogoCampos y CatalogoValidaciones. E701 sale del catálogo
 * de campos (elementos-de tiene mal el ID de dCodInt); 1221 nombra addObligacionAfectada(); 4256 lleva la nota de la
 * errata del MT §11.6.6.
 */
final class CatalogosTest extends CliTestCase
{
    public function testCodigoDeRechazoDelDe(): void
    {
        $r = self::ejecutar(['codigo', '1221']);
        self::assertSame(0, $r['codigo']);
        self::assertSalidaEsperada('codigo-1221.txt', $r['salida']);
        self::assertStringContainsString('Método:   addObligacionAfectada()', $r['salida']);
    }

    public function testCodigoDeLosWebServicesEnJson(): void
    {
        $r = self::ejecutar(['codigo', '0160', '--json']);
        self::assertSame(0, $r['codigo']);
        self::assertSalidaEsperada('codigo-0160.json', $r['salida']);
        $entrada = self::json($r['salida'])['entradas'][0];
        self::assertSame(['0160', 'AE01', 'R', 'ws', null], [$entrada['codigo'], $entrada['id'], $entrada['estado'], $entrada['origen'], $entrada['campoMT']]);
    }

    public function testCodigoDeEventoVerificableSinRed(): void
    {
        $r = self::ejecutar(['codigo', '4301']);
        self::assertSame(0, $r['codigo']);
        self::assertSalidaEsperada('codigo-4301.txt', $r['salida']);
        $entrada = self::json(self::ejecutar(['codigo', '4301', '--json'])['salida'])['entradas'][0];
        self::assertSame(['GET004a', 'GET004', 'cDepEnt', 'RGeVeTr::setCDepEnt()', true], [
          $entrada['id'], $entrada['campoMT'], $entrada['elemento'], $entrada['metodo'], $entrada['verificableSinRed'],
        ]);
    }

    public function testCodigoDeEventoNoVerificableSinRed(): void
    {
        $entrada = self::json(self::ejecutar(['codigo', '4009', '--json'])['salida'])['entradas'][0];
        self::assertFalse($entrada['verificableSinRed']);
        self::assertStringContainsString('48 h', $entrada['motivoNoVerificable']);
    }

    public function testCodigoConErrataDeIdEnElMt(): void
    {
        $entrada = self::json(self::ejecutar(['codigo', '4256', '--json'])['salida'])['entradas'][0];
        self::assertSame(['GEN007a', 'GED007', 'dRucRec'], [$entrada['id'], $entrada['campoMT'], $entrada['elemento']]);
        self::assertSame('El MT le pone el ID GEN007a (errata del MT §11.6.6); el campo que controla es GED007.', $entrada['nota']);
    }

    public function testCodigoConVariasEntradasYSinCerosALaIzquierda(): void
    {
        $r = self::ejecutar(['codigo', '143']);
        self::assertSame(0, $r['codigo']);
        self::assertStringStartsWith("Código 0143: 2 entradas en el catálogo\n\nCódigo 0143 — rechazo\n", $r['salida']);
        self::assertCount(2, self::json(self::ejecutar(['codigo', '0143', '--json'])['salida'])['entradas']);
    }

    public function testCampoPorIdDelMt(): void
    {
        $r = self::ejecutar(['campo', 'E701']);
        self::assertSame(0, $r['codigo']);
        self::assertSalidaEsperada('campo-E701.txt', $r['salida']);

        $json = self::json(self::ejecutar(['campo', 'E701', '--json'])['salida']);
        self::assertSame('id', $json['tipoDeConsulta']);
        self::assertCount(1, $json['campos']);
        $campo = $json['campos'][0];
        self::assertSame(['E701', 'dCodInt', 'gCamItem', 'DE_v150.xsd:870', 'setDCodInt'], [
          $campo['campoMT'], $campo['elemento'], $campo['elementoPadre'], $campo['xsd'], $campo['setter'],
        ]);
    }

    public function testCampoPorElementoRepetidoListaLasOcurrencias(): void
    {
        $r = self::ejecutar(['campo', 'dCodInt']);
        self::assertSame(0, $r['codigo']);
        self::assertSalidaEsperada('campo-dCodInt.txt', $r['salida']);
        $json = self::json(self::ejecutar(['campo', 'dCodInt', '--json'])['salida']);
        self::assertSame('elemento', $json['tipoDeConsulta']);
        self::assertSame(['EA797', 'E701'], array_column($json['campos'], 'campoMT'));
    }

    public function testCampoPorElementoConPadre(): void
    {
        $r = self::ejecutar(['campo', 'Id', '--padre=rGeVeCan', '--json']);
        self::assertSame(0, $r['codigo']);
        self::assertSalidaEsperada('campo-Id-rGeVeCan.json', $r['salida']);
        $json = self::json($r['salida']);
        self::assertSame('rGeVeCan', $json['padre']);
        self::assertSame(['GEC002'], array_column($json['campos'], 'campoMT'));
        self::assertSame(['4001', '4002', '4003', '4004'], array_column($json['campos'][0]['validaciones'], 'codigo'));
        // El tipo del XSD y la clase también sirven de padre.
        foreach (['trGeVeCan', 'RGeVeCan'] as $padre) {
            self::assertSame(['GEC002'], array_column(self::json(self::ejecutar(['campo', 'Id', "--padre=$padre", '--json'])['salida'])['campos'], 'campoMT'));
        }
    }

    public function testCampoPorTextoSinAcentosNiMayusculas(): void
    {
        $json = self::json(self::ejecutar(['campo', 'CODIGO', 'interno', '--json'])['salida']);
        self::assertSame('texto', $json['tipoDeConsulta']);
        self::assertSame('CODIGO interno', $json['consulta']);
        self::assertSame(['EA797', 'E701'], array_column($json['campos'], 'campoMT'));
    }

    /** @return array<string, array{list<string>, string}> argumentos, mensaje */
    public static function consultasSinResultado(): array
    {
        return [
          'código inexistente' => [['codigo', '9999'], 'El código 9999 no está en el catálogo de validaciones (DE, eventos y web services).'],
          'código no numérico' => [['codigo', 'abc'], 'El código "abc" no es válido: son números de hasta cuatro dígitos (p. ej. 1221 o 0160).'],
          'código faltante' => [['codigo'], 'Falta el código: pkuatia codigo <código> [--json]'],
          'dos códigos' => [['codigo', '1221', '0160'], 'El comando codigo recibe un solo código.'],
          'ID inexistente' => [['campo', 'ZZZ999'], 'No se encontró ningún campo para "ZZZ999" (se buscó por ID del MT).'],
          'texto sin resultados' => [['campo', 'xyzzy'], 'No se encontró ningún campo para "xyzzy" (se buscó por texto).'],
          'campo faltante' => [['campo'], 'Falta qué buscar: pkuatia campo <ID del MT|elemento|texto> [--padre=<elemento>] [--json]'],
          'padre equivocado' => [['campo', 'dCodInt', '--padre=gTimb'], 'El elemento dCodInt no está dentro de gTimb; está en: gGrupPolSeg, gCamItem.'],
          'padre con un ID' => [['campo', 'E701', '--padre=gCamItem'], 'La opción --padre se usa con un nombre de elemento, no con un ID del MT.'],
          'padre con un texto' => [['campo', 'codigo interno', '--padre=gCamItem'], 'La opción --padre se usa con un nombre de elemento y "codigo interno" no es un elemento del XML.'],
        ];
    }

    /** @param list<string> $argumentos */
    #[DataProvider('consultasSinResultado')]
    public function testConsultaSinResultadoSaleConDos(array $argumentos, string $mensaje): void
    {
        $r = self::ejecutar($argumentos);
        self::assertSame(2, $r['codigo']);
        self::assertSame('', $r['salida']);
        self::assertSame("pkuatia: $mensaje\n", $r['errores']);
    }
}
