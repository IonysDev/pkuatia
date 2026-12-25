<?php

namespace IonysDev\Pkuatia\Tests\Unit\Sifen;

use DateTime;
use IonysDev\Pkuatia\Core\Config;
use IonysDev\Pkuatia\Core\Exceptions\DocumentoInvalidoException;
use IonysDev\Pkuatia\Core\Requests\REnviEventoDe;
use IonysDev\Pkuatia\Sifen;
use IonysDev\Pkuatia\Tests\Support\EventoFactory as E;
use IonysDev\Pkuatia\Tests\Support\SifenTestEnvironment;
use IonysDev\Pkuatia\Tests\Support\StubSoapClient;
use IonysDev\Pkuatia\Validacion\ErrorValidacion;
use PHPUnit\Framework\TestCase;

/**
 * Paso E4 de la Fase E: Config::$validarEventosAntesDeEnviar (opt-in). Apagada (por defecto), RegistrarEvento() envía
 * lo mismo que hasta 0.3.1 aunque el validador de eventos encuentre errores; encendida, un evento con errores no llega
 * al cliente SOAP y lanza DocumentoInvalidoException con el resultado adjunto. Sin red: SetSoapClientFactory y stubs.
 */
final class ValidarEventosAntesDeEnviarTest extends TestCase
{
    /** @var array{config: Config, cleanup: callable} */
    private array $entorno;

    protected function setUp(): void
    {
        $this->entorno = SifenTestEnvironment::init();
    }

    protected function tearDown(): void
    {
        ($this->entorno['cleanup'])();
    }

    /** CDC con la estructura de tId pero con el dígito verificador cambiado: 4001/4151/4201 para el validador. */
    private static function cdcInvalido(): string
    {
        return substr(E::CDC, 0, 43) . ((((int) E::CDC[43]) + 1) % 10);
    }

    private function encender(): void
    {
        $this->entorno['config']->setValidarEventosAntesDeEnviar(true);
        Sifen::Init($this->entorno['config']);
    }

    /** XML del sobre que recibió el cliente SOAP en la última llamada. */
    private static function sobreEnviado(): string
    {
        $request = StubSoapClient::ultimoRequest();
        self::assertInstanceOf(REnviEventoDe::class, $request);
        return (string) $request->getDEvReg()->enc_value;
    }

    public function testLaOpcionSeConfiguraPorPropiedadSetterYJson(): void
    {
        $config = new Config();
        $this->assertFalse($config->validarEventosAntesDeEnviar, 'opt-in: por defecto RegistrarEvento no cambia');
        $this->assertSame($config, $config->setValidarEventosAntesDeEnviar(true));
        $this->assertTrue($config->validarEventosAntesDeEnviar);
        $base = ['privateKeyFilePath' => 'x.pem', 'privateKeyPassphrase' => 'x'];
        $this->assertTrue(Config::ParseObject((object) ($base + ['validarEventosAntesDeEnviar' => true]))->validarEventosAntesDeEnviar);
        $this->assertTrue(Config::ParseJson('{"privateKeyFilePath":"x.pem","privateKeyPassphrase":"x","validarEventosAntesDeEnviar":"true"}')->validarEventosAntesDeEnviar);
        $this->assertFalse(Config::ParseObject((object) ($base + ['validarEventosAntesDeEnviar' => '0']))->validarEventosAntesDeEnviar);
        $this->assertFalse(Config::ParseObject((object) $base)->validarEventosAntesDeEnviar);
    }

    public function testConLaOpcionApagadaRegistrarEventoEnviaComoAntes(): void
    {
        $this->assertFalse($this->entorno['config']->validarEventosAntesDeEnviar);
        $invalido = E::sobreDe(E::cancelacion(self::cdcInvalido()));
        $this->assertSame(['4001'], array_map(static fn (ErrorValidacion $e): ?string => $e->codigoSifen, Sifen::ValidarEvento($invalido, E::fecha())->getErrores()));

        StubSoapClient::instalar(['rEnviEventoDe' => static fn () => StubSoapClient::respuestaEventoAprobado()]);
        $this->assertTrue(Sifen::RegistrarEvento($invalido)->esExitosa());
        $this->assertStringContainsString('<Id>' . self::cdcInvalido() . '</Id>', self::sobreEnviado(), 'el evento llega al cliente como hasta 0.3.1');

        StubSoapClient::instalar(['rEnviEventoDe' => static fn () => StubSoapClient::respuestaEventoAprobado()]);
        $this->assertTrue(Sifen::CancelarDE(self::cdcInvalido(), 'Cancelación con DV inválido', E::fecha())->esExitosa());
        $this->assertNotNull(StubSoapClient::ultimoRequest());
    }

    public function testConLaOpcionEncendidaUnEventoInvalidoNoLlegaAlCliente(): void
    {
        $this->encender();
        StubSoapClient::instalar(['rEnviEventoDe' => static fn () => throw new \RuntimeException('cliente llamado')]);
        try {
            Sifen::RegistrarEvento(E::sobre([E::rGesEve(E::cancelacion(), 1), E::rGesEve(E::inutilizacion(10, 9), 2)]));
            $this->fail('debe lanzar DocumentoInvalidoException');
        } catch (DocumentoInvalidoException $e) {
            $this->assertNull(StubSoapClient::ultimoRequest(), 'no se llamó al cliente');
            $this->assertStringContainsString('RegistrarEvento', $e->getMessage());
            $this->assertStringContainsString('validarEventosAntesDeEnviar', $e->getMessage());
            $this->assertStringContainsString('4068', $e->getMessage());
            $this->assertSame('gGroupGesEve.rGesEve[2].rEve.gGroupTiEvt.rGeVeInu', $e->getResultado()?->getErrores()[0]->ruta);
        }

        // Los atajos pasan por RegistrarEvento(): tampoco llegan al cliente.
        $atajos = [
          'CancelarDE' => fn () => Sifen::CancelarDE(self::cdcInvalido(), 'Cancelación con DV inválido'),
          'ConformarDE' => fn () => Sifen::ConformarDE(self::cdcInvalido()),
          'DisconformarDE' => fn () => Sifen::DisconformarDE(self::cdcInvalido(), 'Disconformidad con DV inválido'),
          'DesconocerDE' => fn () => Sifen::DesconocerDE(self::cdcInvalido(), new DateTime('2026-01-15T10:00:00'), new DateTime('2026-01-15T18:00:00'), 'Juan Perez', 'No reconozco esta operación', null, null, 1, '1234567'),
        ];
        foreach ($atajos as $nombre => $atajo) {
            try {
                $atajo();
                $this->fail("$nombre debe lanzar DocumentoInvalidoException");
            } catch (DocumentoInvalidoException $e) {
                $this->assertNull(StubSoapClient::ultimoRequest(), "$nombre no llamó al cliente");
                $this->assertCount(1, $e->getResultado() ?? [], $nombre);
            }
        }
    }

    public function testConLaOpcionEncendidaUnEventoValidoSeEnviaIgual(): void
    {
        $sobre = static fn () => E::sobreDe(E::cancelacion());
        StubSoapClient::instalar(['rEnviEventoDe' => static fn () => StubSoapClient::respuestaEventoAprobado()]);
        Sifen::RegistrarEvento($sobre());
        $apagada = self::sobreEnviado();

        $this->encender();
        StubSoapClient::instalar(['rEnviEventoDe' => static fn () => StubSoapClient::respuestaEventoAprobado()]);
        $this->assertTrue(Sifen::RegistrarEvento($sobre())->esExitosa());
        $this->assertSame($apagada, self::sobreEnviado(), 'el validador no modifica el evento: se firma y envía lo mismo');

        // Las advertencias (4103, AO) y las no verificables no frenan el envío.
        $notificacion = E::notificacionContribuyente();
        $notificacion->rGeVeNotRec->setDFecEmi(new DateTime('2025-01-15T10:00:00'));
        StubSoapClient::instalar(['rEnviEventoDe' => static fn () => StubSoapClient::respuestaEventoAprobado()]);
        $this->assertTrue(Sifen::RegistrarEvento(E::sobreDe($notificacion))->esExitosa());
        $this->assertNotNull(StubSoapClient::ultimoRequest());
    }
}
