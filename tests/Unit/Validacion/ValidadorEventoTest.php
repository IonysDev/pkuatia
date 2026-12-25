<?php

namespace IonysDev\Pkuatia\Tests\Unit\Validacion;

use Closure;
use DateTime;
use DateTimeZone;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\GGroupGesEve;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\GGroupTiEvt;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\RGesEve;
use IonysDev\Pkuatia\Sifen;
use IonysDev\Pkuatia\Tests\Support\EventoFactory as E;
use IonysDev\Pkuatia\Utils\RucUtils;
use IonysDev\Pkuatia\Validacion\CatalogoValidaciones;
use IonysDev\Pkuatia\Validacion\ErrorValidacion;
use IonysDev\Pkuatia\Validacion\InfoValidacion;
use IonysDev\Pkuatia\Validacion\OrigenError;
use IonysDev\Pkuatia\Validacion\ReglaNoVerificable;
use IonysDev\Pkuatia\Validacion\ResultadoValidacion;
use IonysDev\Pkuatia\Validacion\ValidadorEvento;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Paso E4 de la Fase E: validador de reglas de eventos (MT §11.6, catálogo validaciones-evento.php). Cada caso parte de
 * un evento válido de EventoFactory y le introduce una sola violación; el validador debe predecir exactamente el código
 * con el que el SIFEN lo rechazaría. Las reglas que dependen de datos del SIFEN se informan aparte, como no verificables.
 * Clasificación de las 88 vigentes: docs/evaluacion-2026-10-02/evidencia-fase-e/e4/clasificacion.md.
 */
final class ValidadorEventoTest extends TestCase
{
    private const CAPTURAS = __DIR__ . '/../../Resources/sifen/respuestas-ws';

    /** El MT les pone a 4256, 4258 y 4262 el ID de otro campo (GEN007a, GEN008a, GED10a): el campo es el del desconocimiento. */
    private const CAMPO_ERRATA = ['4256' => 'GED007', '4258' => 'GED008', '4262' => 'GED010'];

    private static function ahora(): DateTime
    {
        return E::fecha();
    }

    /** CDC válido (estructura y DV) del tipo de documento indicado. */
    private static function cdc(string $tipo = '01'): string
    {
        $base = $tipo . substr(E::CDC, 2, 41);
        return $base . RucUtils::CalcDV($base);
    }

    /** Mismo CDC con el dígito verificador cambiado. */
    private static function cdcConDvInvalido(): string
    {
        return substr(E::CDC, 0, 43) . ((((int) E::CDC[43]) + 1) % 10);
    }

    /** Sobre con el evento de $gti después de aplicarle $cambio al grupo $evento (rGeVeCan, rGeVeTr…). */
    private static function con(GGroupTiEvt $gti, string $evento, ?Closure $cambio = null): GGroupGesEve
    {
        if ($cambio !== null) {
            $cambio($gti->{$evento});
        }
        return E::sobreDe($gti);
    }

    /** Receptor de notificación (rGeVeNotRec) o desconocimiento (rGeVeDescon) válido, contribuyente o no. */
    private static function receptor(string $evento, bool $contribuyente): GGroupTiEvt
    {
        $gti = $evento === 'rGeVeNotRec' ? E::notificacionContribuyente() : E::desconocimientoNoContribuyente();
        $ev = $gti->{$evento};
        if ($contribuyente) {
            $ev->iTipRec = 1;
            $ev->dRucRec = '80012345';
            $ev->dDVRec = RucUtils::CalcDV('80012345');
            unset($ev->dTipIDRec, $ev->dNumID);
        } else {
            $ev->iTipRec = 2;
            $ev->dTipIDRec = 1;
            $ev->dNumID = '1234567';
            unset($ev->dRucRec, $ev->dDVRec);
        }
        return $gti;
    }

    /** @return array<string, array{string, Closure(): GGroupGesEve}> código => [código, sobre con esa sola violación] */
    public static function casos(): array
    {
        $c = [
          '4000' => static function (): GGroupGesEve {
              $sobre = E::sobreDe(E::cancelacion());
              $sobre->rGesEve[0]->REve->setDVerFor(141);
              return $sobre;
          },
          '4001' => static fn () => E::sobreDe(E::cancelacion(self::cdcConDvInvalido())),
          '4067' => static fn () => E::sobreDe(E::inutilizacion(1, 1002)),
          '4068' => static fn () => E::sobreDe(E::inutilizacion(10, 9)),
          '4102' => static fn () => E::sobreDe(E::notificacionContribuyente(self::cdcConDvInvalido())),
          '4103' => static fn () => self::con(E::notificacionContribuyente(), 'rGeVeNotRec', static function ($ev): void {
              $ev->setDFecEmi(new DateTime('2025-11-20T10:00:00'));
              $ev->setDFecRecep(new DateTime('2025-11-21T10:00:00'));
          }),
          '4104' => static fn () => self::con(E::notificacionContribuyente(), 'rGeVeNotRec', static function ($ev): void {
              $ev->setDFecEmi(new DateTime('2026-01-15T18:00:00'));
              $ev->setDFecRecep(new DateTime('2026-01-15T10:00:00'));
          }),
          '4151' => static fn () => E::sobreDe(E::conformidad(1, null, self::cdcConDvInvalido())),
          '4154' => static fn () => E::sobreDe(E::conformidad(2)),
          '4201' => static fn () => E::sobreDe(E::disconformidad(self::cdcConDvInvalido())),
          '4252' => static fn () => E::sobreDe(E::desconocimientoNoContribuyente(1, self::cdcConDvInvalido())),
          '4253' => static fn () => self::con(E::desconocimientoNoContribuyente(), 'rGeVeDescon', static function ($ev): void {
              $ev->setDFecEmi(new DateTime('2025-11-20T10:00:00'));
              $ev->setDFecRecep(new DateTime('2025-11-21T10:00:00'));
          }),
          '4254' => static fn () => self::con(E::desconocimientoNoContribuyente(), 'rGeVeDescon', static function ($ev): void {
              $ev->setDFecEmi(new DateTime('2026-01-15T18:00:00'));
              $ev->setDFecRecep(new DateTime('2026-01-15T10:00:00'));
          }),
        ];

        // Receptor: mismas condiciones en la notificación (4105-4112) y en el desconocimiento (4255-4262).
        $receptor = [
          [true, static function ($ev): void { unset($ev->dRucRec); }],
          [false, static function ($ev): void { $ev->dRucRec = '80012345'; }],
          [true, static function ($ev): void { unset($ev->dDVRec); }],
          [false, static function ($ev): void { $ev->dDVRec = 0; }],
          [false, static function ($ev): void { unset($ev->dTipIDRec); }],
          [true, static function ($ev): void { $ev->dTipIDRec = 1; }],
          [false, static function ($ev): void { unset($ev->dNumID); }],
          [true, static function ($ev): void { $ev->dNumID = '1234567'; }],
        ];
        foreach (['rGeVeNotRec' => 4105, 'rGeVeDescon' => 4255] as $evento => $primero) {
            foreach ($receptor as $i => [$contribuyente, $cambio]) {
                $c[(string) ($primero + $i)] = static fn () => self::con(self::receptor($evento, $contribuyente), $evento, $cambio);
            }
        }

        // Actualización de datos del transporte.
        $local = static fn (Closure $cambio) => static fn () => self::con(E::transporteCambioLocalEntrega(), 'rGeVeTr', $cambio);
        $chofer = static fn (Closure $cambio) => static fn () => self::con(E::transporteCambioChofer(), 'rGeVeTr', $cambio);
        $transportista = static fn (int $nat, Closure $cambio) => static fn () => self::con(E::transporteCambioTransportista($nat), 'rGeVeTr', $cambio);
        $vehiculo = static fn (Closure $cambio) => static fn () => self::con(E::transporteCambioVehiculo(), 'rGeVeTr', $cambio);
        $c += [
          '4300' => $local(static function ($ev): void { $ev->cCiuEnt = 3298; }), // Puerto Stamato, Alto Paraná
          '4301' => $local(static function ($ev): void { unset($ev->cDepEnt); }),
          '4302' => $local(static function ($ev): void { $ev->dDesDepEnt = ''; }),
          '4303' => $local(static function ($ev): void { $ev->dDesDepEnt = 'ALTO PARANA'; }),
          '4304' => $local(static function ($ev): void { $ev->dDesDisEnt = ''; }),
          '4305' => $local(static function ($ev): void { $ev->dDesDisEnt = 'HERNANDARIAS'; }),
          '4306' => $local(static function ($ev): void { unset($ev->cCiuEnt); }),
          '4307' => $local(static function ($ev): void { $ev->dDesCiuEnt = ''; }),
          '4308' => $local(static function ($ev): void { $ev->dDesCiuEnt = 'PUERTO STAMATO'; }),
          '4309' => $local(static function ($ev): void { unset($ev->dDirEnt); }),
          '4310' => $local(static function ($ev): void { unset($ev->dNumCas); }),
          '4311' => $chofer(static function ($ev): void { unset($ev->dNomChof); }),
          '4312' => $chofer(static function ($ev): void { unset($ev->dNumIDChof); }),
          '4313' => $transportista(1, static function ($ev): void { unset($ev->iNatTrans); }),
          '4314' => $transportista(1, static function ($ev): void { unset($ev->dRucTrans); }),
          '4317' => $transportista(2, static function ($ev): void { $ev->dRucTrans = '80000005'; }),
          '4318' => $transportista(1, static function ($ev): void { $ev->dDVTrans = (RucUtils::CalcDV('80000005') + 1) % 10; }),
          '4319' => $transportista(1, static function ($ev): void { unset($ev->dNomTrans); }),
          '4320' => $transportista(2, static function ($ev): void { unset($ev->iTipIDTrans); }),
          '4321' => $transportista(1, static function ($ev): void {
              $ev->iTipIDTrans = 1;
              $ev->dNumIDTrans = '2345678';
          }),
          '4322' => $transportista(2, static function ($ev): void { $ev->dDTipIDTrans = ''; }),
          '4323' => $transportista(2, static function ($ev): void { $ev->dDTipIDTrans = 'Pasaporte'; }),
          '4324' => $transportista(2, static function ($ev): void { unset($ev->dNumIDTrans); }),
          '4325' => $vehiculo(static function ($ev): void { unset($ev->iTipTrans); }),
          '4326' => $vehiculo(static function ($ev): void { $ev->dDesTipTrans = ''; }),
          '4327' => $vehiculo(static function ($ev): void { $ev->dDesTipTrans = 'Tercero'; }),
          '4328' => $vehiculo(static function ($ev): void { unset($ev->iModTrans); }),
          '4329' => $vehiculo(static function ($ev): void { $ev->dDesModTrans = ''; }),
          '4330' => $vehiculo(static function ($ev): void { $ev->dDesModTrans = 'Fluvial'; }),
          '4331' => $vehiculo(static function ($ev): void { unset($ev->dTiVehTras); }),
          '4332' => $vehiculo(static function ($ev): void { unset($ev->dMarVeh); }),
          '4333' => $vehiculo(static function ($ev): void { unset($ev->dTipIdenVeh); }),
          '4334' => $vehiculo(static function ($ev): void { $ev->dTipIdenVeh = 1; }),
          '4335' => $vehiculo(static function ($ev): void { unset($ev->dNroMatVeh); }),
        ];

        $casos = [];
        foreach ($c as $codigo => $crear) {
            $casos[(string) $codigo] = [(string) $codigo, $crear];
        }
        return $casos;
    }

    private static function infoEvento(string $codigo): InfoValidacion
    {
        foreach (CatalogoValidaciones::describirTodos($codigo) as $info) {
            if ($info->origen === 'evento' && $info->vigente) {
                return $info;
            }
        }
        self::fail("$codigo no es una validación de eventos vigente");
    }

    /** @return list<string> */
    private static function codigos(ResultadoValidacion $r): array
    {
        return array_map(static fn (ErrorValidacion $e): string => (string) $e->codigoSifen, $r->getTodos());
    }

    /** @param Closure(): GGroupGesEve $crear */
    #[DataProvider('casos')]
    public function testCadaReglaVerificableDaExactamenteSuCodigo(string $codigo, Closure $crear): void
    {
        $r = ValidadorEvento::validar($crear(), self::ahora());
        $this->assertSame([$codigo], self::codigos($r), (string) $r);

        $error = $r->getTodos()[0];
        $info = self::infoEvento($codigo);
        $this->assertSame(OrigenError::Regla, $error->origen);
        $this->assertSame($info->mensaje, $error->mensaje);
        $this->assertSame(self::CAMPO_ERRATA[$codigo] ?? preg_replace('/[a-z]$/', '', (string) $info->id), $error->campoMT, "campo del MT de $codigo");
        $this->assertNotNull($error->elemento);
        $this->assertStringStartsWith('gGroupGesEve.rGesEve[1].rEve', (string) $error->ruta);
        $this->assertNotNull($error->sugerencia);
        $this->assertSame($info->estado === 'AO', $error->esAdvertencia, "$codigo es {$info->estado}");
        $this->assertSame($info->estado === 'AO', $r->esValido(), 'una regla AO no invalida el evento');
    }

    public function testLaClasificacionCubreLas88VigentesSinRepetir(): void
    {
        $vigentes = array_values(array_map(static fn (InfoValidacion $i): string => $i->codigo,
            array_filter(CatalogoValidaciones::todas('evento'), static fn (InfoValidacion $i): bool => $i->vigente)));
        $this->assertCount(88, $vigentes);

        $verificables = ValidadorEvento::codigosVerificables();
        $noVerificables = ValidadorEvento::codigosNoVerificables();
        $todos = array_merge($verificables, $noVerificables);
        $this->assertSame(count($todos), count(array_unique($todos)), 'ningún código dos veces');
        sort($todos);
        sort($vigentes);
        $this->assertSame($vigentes, $todos, 'implementados + no verificables = las 88 vigentes');
        $this->assertCount(63, $verificables);
        $this->assertCount(25, $noVerificables);

        $conCaso = array_keys(self::casos());
        sort($conCaso);
        sort($verificables);
        $this->assertSame($verificables, array_map('strval', $conCaso), 'un caso de prueba por código implementado');
        foreach ($noVerificables as $codigo) {
            $this->assertNotSame('', trim((string) ValidadorEvento::motivoNoVerificable($codigo)), "motivo de $codigo");
        }
        $this->assertNull(ValidadorEvento::motivoNoVerificable('4001'));
    }

    public function testLosEventosDeLaFabricaNoTienenErroresNiAdvertencias(): void
    {
        $eventos = [E::cancelacion(), E::inutilizacion(), E::inutilizacion(5, 5), E::inutilizacion(1, 1001), E::notificacionContribuyente(),
          E::conformidad(1), E::conformidad(2, new DateTime('2026-01-20T09:00:00')), E::disconformidad(), E::desconocimientoNoContribuyente(1),
          E::desconocimientoNoContribuyente(4), E::transporteCambioLocalEntrega(), E::transporteCambioChofer(), E::transporteCambioTransportista(1),
          E::transporteCambioTransportista(2), E::transporteCambioVehiculo(), E::nominacion()];
        $sobre = E::sobre(array_map(static fn (GGroupTiEvt $g, int $i): RGesEve => E::rGesEve($g, $i + 1), $eventos, array_keys($eventos)));

        $r = ValidadorEvento::validar($sobre, self::ahora());
        $this->assertSame([], $r->getTodos(), (string) $r);
        $this->assertTrue($r->esValido());
        $this->assertSame('Válido', (string) $r, 'las no verificables no cambian el texto del resultado');
        $this->assertNotSame([], $r->getNoVerificables());
    }

    /** @return array<string, array{string, string, list<string>}> */
    public static function capturas(): array
    {
        return [
          '2026-10-09 cancelación 04' => ['2026-10-09/04-rEnviEventoDe-request.xml', '2026-10-09T17:17:06-03:00', ['4002', '4003', '4009']],
          '2026-10-09 cancelación 06' => ['2026-10-09/06-rEnviEventoDe-request.xml', '2026-10-09T17:17:06-03:00', ['4002', '4003', '4009']],
          '2026-10-09 cancelación 08' => ['2026-10-09/08-rEnviEventoDe-request.xml', '2026-10-09T17:17:06-03:00', ['4002', '4003', '4009']],
          '2026-10-11 receptor x5' => ['2026-10-11/15-rEnviEventoDe-receptor-request.xml', '2026-10-11T11:51:23-03:00',
            ['4156', '4150', '4152', '4155', '4156', '4150', '4152', '4155', '4205', '4200', '4202', '4204', '4251', '4113', '4101']],
        ];
    }

    /** @param list<string> $noVerificables */
    #[DataProvider('capturas')]
    public function testLosSobresCapturadosEnSifenTestNoTienenErrores(string $archivo, string $ahora, array $noVerificables): void
    {
        $xml = file_get_contents(self::CAPTURAS . '/' . $archivo);
        $r = ValidadorEvento::validar((string) $xml, new DateTime($ahora));
        $this->assertSame([], $r->getTodos(), (string) $r);
        $this->assertSame($noVerificables, array_map(static fn (ReglaNoVerificable $n): string => $n->codigo, $r->getNoVerificables()));
    }

    public function testLasNoVerificablesSeInformanAparteYNoInvalidan(): void
    {
        $r = ValidadorEvento::validar(E::sobreDe(E::cancelacion(self::cdc('01'))), self::ahora());
        $this->assertTrue($r->esValido());
        $this->assertCount(0, $r);
        $nv = $r->getNoVerificables();
        $this->assertSame(['4002', '4003', '4009'], array_map(static fn (ReglaNoVerificable $n): string => $n->codigo, $nv));
        $this->assertSame('GEC002', $nv[0]->campoMT);
        $this->assertSame('GDE004', $nv[2]->campoMT);
        $this->assertSame(self::infoEvento('4002')->mensaje, $nv[0]->mensaje);
        $this->assertSame('gGroupGesEve.rGesEve[1].rEve.gGroupTiEvt.rGeVeCan', $nv[0]->ruta);
        $this->assertStringContainsString('aprobado en el SIFEN', $nv[0]->motivo);
        $this->assertSame('4002', $nv[0]->getInfoValidacion()?->codigo);
        $this->assertStringContainsString('4002', (string) $nv[0]);

        // El plazo de cancelación depende del tipo de documento del CDC: 48 h la FE (4009), 168 h AF, NC, ND y NR (4010).
        $nc = ValidadorEvento::validar(E::sobreDe(E::cancelacion(self::cdc('05'))), self::ahora());
        $this->assertSame(['4002', '4003', '4010'], array_map(static fn (ReglaNoVerificable $n): string => $n->codigo, $nc->getNoVerificables()));

        // El RUC del transportista (4315 y 4316) solo se marca cuando hay RUC o el transportista es contribuyente.
        $chofer = ValidadorEvento::validar(E::sobreDe(E::transporteCambioChofer()), self::ahora());
        $this->assertSame(['4336'], array_map(static fn (ReglaNoVerificable $n): string => $n->codigo, $chofer->getNoVerificables()));
        $transportista = ValidadorEvento::validar(E::sobreDe(E::transporteCambioTransportista(1)), self::ahora());
        $this->assertSame(['4315', '4316', '4336'], array_map(static fn (ReglaNoVerificable $n): string => $n->codigo, $transportista->getNoVerificables()));
    }

    public function testAceptaElObjetoElRGesEveYElXml(): void
    {
        $sobre = E::sobreDe(E::cancelacion(self::cdcConDvInvalido()));
        $porObjeto = ValidadorEvento::validar($sobre, self::ahora());
        $this->assertSame(['4001'], self::codigos($porObjeto));

        $porRGesEve = ValidadorEvento::validar($sobre->rGesEve[0], self::ahora());
        $this->assertSame(['4001'], self::codigos($porRGesEve));
        $this->assertSame('rGesEve.rEve.gGroupTiEvt.rGeVeCan', $porRGesEve->getErrores()[0]->ruta);

        $porXml = ValidadorEvento::validar($sobre->toXMLString(), self::ahora());
        $this->assertSame(['4001'], self::codigos($porXml));
        $this->assertSame('gGroupGesEve.rGesEve[1].rEve.gGroupTiEvt.rGeVeCan', $porXml->getErrores()[0]->ruta);
        $this->assertSame(self::cdcConDvInvalido(), $porXml->getErrores()[0]->valor);

        $dos = E::sobre([E::rGesEve(E::cancelacion(self::cdcConDvInvalido()), 1), E::rGesEve(E::inutilizacion(10, 9), 2)]);
        foreach ([$dos, $dos->toXMLString()] as $entrada) {
            $r = ValidadorEvento::validar($entrada, self::ahora());
            $this->assertSame(['4001', '4068'], self::codigos($r));
            $this->assertSame('gGroupGesEve.rGesEve[2].rEve.gGroupTiEvt.rGeVeInu', $r->getErrores()[1]->ruta);
        }

        $this->assertSame((string) $porObjeto, (string) Sifen::ValidarEvento($sobre, self::ahora()), 'la fachada delega en ValidadorEvento');
    }

    public function testUnXmlIlegibleDa0160SinLanzar(): void
    {
        foreach (['<gGroupGesEve><rGesEve>', '<otro/>', ''] as $xml) {
            $r = ValidadorEvento::validar($xml, self::ahora());
            $this->assertCount(1, $r, var_export($xml, true));
            $this->assertSame('0160', $r->getErrores()[0]->codigoSifen);
            $this->assertSame(OrigenError::Xsd, $r->getErrores()[0]->origen);
        }
    }

    public function testLasReglasDeFechasUsanLaZonaDelSifen(): void
    {
        // Emisión el 15/01 a las 22:00 en Asunción; $ahora el 01/03 a las 00:30 de Asunción, que en UTC es todavía el 01/03.
        // Son 45 días de calendario: sin advertencia. Con $ahora en UTC el 02/03 a las 03:30 (02/03 00:30 en Asunción) son 46.
        $sobre = static fn () => self::con(E::notificacionContribuyente(), 'rGeVeNotRec', static function ($ev): void {
            $ev->setDFecEmi(new DateTime('2026-01-15T22:00:00'));
            $ev->setDFecRecep(new DateTime('2026-01-16T08:00:00'));
        });
        $this->assertSame([], self::codigos(ValidadorEvento::validar($sobre(), new DateTime('2026-03-01T00:30:00', new DateTimeZone('America/Asuncion')))));
        $this->assertSame(['4103'], self::codigos(ValidadorEvento::validar($sobre(), new DateTime('2026-03-02T03:30:00', new DateTimeZone('UTC')))));
    }

    public function testElValidadorNoSerializaNiModificaElEvento(): void
    {
        // RGeVeTr::toDOMElement() lanza con un motivo incompleto: el validador no debe llamarlo, sino informar los códigos.
        $sobre = self::con(E::transporteCambioVehiculo(), 'rGeVeTr', static function ($ev): void { unset($ev->dMarVeh, $ev->dTiVehTras); });
        $antes = serialize($sobre);
        $this->assertSame(['4331', '4332'], self::codigos(ValidadorEvento::validar($sobre, self::ahora())));
        $this->assertSame($antes, serialize($sobre));
    }
}
