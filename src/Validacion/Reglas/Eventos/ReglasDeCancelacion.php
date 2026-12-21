<?php

namespace IonysDev\Pkuatia\Validacion\Reglas\Eventos;

use DateTime;
use IonysDev\Pkuatia\Core\Constants;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\REve;
use IonysDev\Pkuatia\Validacion\ResultadoValidacion;

/**
 * Cancelación (rGeVeCan, MT §11.6.1): 4000 versión del formato distinta de la vigente (dVerFor del rEve; el XSD admite
 * 141 y 150) y 4001 CDC inválido (estructura de tId y dígito verificador; el XSD cubre la forma, no el DV). El MT
 * lista 4000 solo para la cancelación y así se aplica. Sifen::CancelarDE() ya exige la forma del CDC (no el DV).
 * No verificables: existencia del CDC, evento duplicado y plazos de 48 h (FE) y 168 h (AF, NC, ND, NR) desde la
 * aprobación en el SIFEN. Fase E, E4.
 */
final class ReglasDeCancelacion extends ConjuntoDeReglasDeEvento
{
    public const EVENTO = 'rGeVeCan';

    public const VERIFICABLES = ['4000', '4001'];

    public const NO_VERIFICABLES = [
      '4002' => 'Depende de que el CDC esté aprobado en el SIFEN.',
      '4003' => 'Depende de los eventos ya registrados sobre el CDC en el SIFEN.',
      '4009' => 'El plazo de 48 h para cancelar una FE se cuenta desde la aprobación en el SIFEN, un dato que el evento no trae.',
      '4010' => 'El plazo de 168 h para cancelar una AF, NC, ND o NR se cuenta desde la aprobación en el SIFEN, un dato que el evento no trae.',
    ];

    protected static function verificar(REve $rEve, object $evento, ResultadoValidacion $r, DateTime $ahora, string $rutaEve, string $rutaEvento): void
    {
        $version = self::entero($rEve, 'dVerFor');
        self::regla($r, $version !== null && $version !== (int) Constants::SIFEN_VERSION, '4000', 'dVerFor', $rutaEve, $version,
            'La versión vigente es ' . Constants::SIFEN_VERSION . '.', 'rEve');
        self::cdc($r, $evento, '4001', $rutaEvento);
    }

    /** 4009 solo para la cancelación de una FE (CDC que empieza con 01); 4010 solo para AF, NC, ND y NR (04 a 07). */
    protected static function aplicaNoVerificable(string $codigo, object $evento): bool
    {
        $tipo = substr((string) self::texto($evento, 'Id'), 0, 2);
        return match ($codigo) {
            '4009' => $tipo === '01',
            '4010' => in_array($tipo, ['04', '05', '06', '07'], true),
            default => true,
        };
    }
}
