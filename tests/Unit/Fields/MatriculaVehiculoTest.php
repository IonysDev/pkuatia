<?php

namespace IonysDev\Pkuatia\Tests\Unit\Fields;

use DOMDocument;
use IonysDev\Pkuatia\Core\Fields\DE\E\GVehTras;
use IonysDev\Pkuatia\Core\Exceptions\ValidacionException;
use IonysDev\Pkuatia\Tests\Support\DocumentoFactory;
use IonysDev\Pkuatia\Tests\Support\EventoFactory;
use IonysDev\Pkuatia\Tests\Support\SifenTestEnvironment;
use IonysDev\Pkuatia\Tests\Support\XsdAssertions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Número de matrícula del vehículo (Fase E, ajuste de E3; decisión de Abilio del 20/12/2026).
 *
 * En el DE, E965 `dNroMatVeh` admite 6 o 7 caracteres: la NT-005 lo fija en 6-7 y el XSD de producción lo limita a 7
 * (DE_v150.xsd:1174-1185). Hasta 0.3.1 `GVehTras::setDNroMatVeh()` exigía exactamente 6.
 *
 * En el evento de actualización de datos del transporte, GET030 `dNroMatVeh` sigue siendo de exactamente 6: el tipo
 * `tdNroMatVeh` del XSD de eventos tiene `xs:length` 6 (Evento_Types_v150.xsd:524-533) y el MT dice 6; la NT-005 no lo
 * toca. `RGeVeTr::validar()` no cambia.
 */
final class MatriculaVehiculoTest extends TestCase
{
    /** @var callable|null */
    private $cleanup = null;

    protected function tearDown(): void
    {
        if ($this->cleanup !== null) {
            ($this->cleanup)();
        }
    }

    /** @return iterable<string, array{string}> */
    public static function matriculasValidasDelDe(): iterable
    {
        yield '6 caracteres' => ['ABC123'];
        yield '7 caracteres' => ['ABC1234'];
    }

    /** @return iterable<string, array{string}> */
    public static function matriculasInvalidasDelDe(): iterable
    {
        yield '5 caracteres' => ['ABC12'];
        yield '8 caracteres' => ['ABC12345'];
        yield 'vacía' => [''];
    }

    #[DataProvider('matriculasValidasDelDe')]
    public function testElSetterDelDeAcepta6O7Caracteres(string $matricula): void
    {
        $this->assertSame($matricula, (new GVehTras())->setDNroMatVeh($matricula)->getDNroMatVeh());
    }

    #[DataProvider('matriculasInvalidasDelDe')]
    public function testElSetterDelDeRechazaOtrasLongitudes(string $matricula): void
    {
        $this->expectException(ValidacionException::class);
        $this->expectExceptionMessage('Debe tener 6 o 7 caracteres (E965, NT-005)');
        (new GVehTras())->setDNroMatVeh($matricula);
    }

    public function testNotaDeRemisionConMatriculaDe7CaracteresEsValidaContraElXsd(): void
    {
        $this->cleanup = SifenTestEnvironment::init()['cleanup'];
        $nr = DocumentoFactory::notaDeRemision(23, true, true, 'ABC1234');
        $nr->validar();
        $xml = DocumentoFactory::firmar($nr->notaDeRemisionToRDE());
        XsdAssertions::assertRdeValido($xml, 'NR con matrícula de 7 caracteres');
        $this->assertStringContainsString('<dNroMatVeh>ABC1234</dNroMatVeh>', $xml);
    }

    public function testLaDeserializacionLeeUnaMatriculaDe7Caracteres(): void
    {
        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->loadXML('<gVehTras><dTiVehTras>Camion</dTiVehTras><dMarVeh>Mercedes</dMarVeh><dTipIdenVeh>2</dTipIdenVeh>'
            . '<dNroMatVeh>ABC1234</dNroMatVeh></gVehTras>');
        $vehiculo = GVehTras::FromDOMElement($doc->documentElement);
        $this->assertSame('ABC1234', $vehiculo->getDNroMatVeh());
        $this->assertSame('ABC1234', GVehTras::FromSimpleXMLElement(simplexml_import_dom($doc))->getDNroMatVeh());
    }

    public function testElEventoAcepta6Caracteres(): void
    {
        $this->cleanup = SifenTestEnvironment::init()['cleanup'];
        $gti = EventoFactory::transporteCambioVehiculo('ABC123');
        $gti->getRGeVeTr()->validar();
        $xml = EventoFactory::firmar(EventoFactory::sobreDe($gti));
        XsdAssertions::assertEventoValido($xml, 'evento con matrícula de 6 caracteres');
        $this->assertStringContainsString('<dNroMatVeh>ABC123</dNroMatVeh>', $xml);
    }

    /** @return iterable<string, array{string}> */
    public static function matriculasInvalidasDelEvento(): iterable
    {
        yield '5 caracteres' => ['ABC12'];
        yield '7 caracteres (válida en el DE, no en el evento)' => ['ABC1234'];
        yield '8 caracteres' => ['ABC12345'];
    }

    #[DataProvider('matriculasInvalidasDelEvento')]
    public function testElEventoSigueExigiendoExactamente6Caracteres(string $matricula): void
    {
        $this->expectException(ValidacionException::class);
        $this->expectExceptionMessage('dNroMatVeh (GET030) debe tener exactamente 6 caracteres en el evento');
        EventoFactory::transporteCambioVehiculo($matricula)->getRGeVeTr()->validar();
    }
}
