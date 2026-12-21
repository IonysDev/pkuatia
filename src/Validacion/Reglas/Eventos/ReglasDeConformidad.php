<?php

namespace IonysDev\Pkuatia\Validacion\Reglas\Eventos;

use DateTime;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\REve;
use IonysDev\Pkuatia\Validacion\ResultadoValidacion;

/**
 * Conformidad (rGeVeConf, MT §11.6.4): 4151 CDC inválido y 4154 conformidad parcial (iTipConf = 2) sin fecha estimada
 * de recepción. No verificables: los eventos previos sobre el CDC, su existencia, el plazo (que depende del orden de los
 * eventos) y que el DTE no esté cancelado ni ajustado por NC. Fase E, E4.
 */
final class ReglasDeConformidad extends ConjuntoDeReglasDeEvento
{
    public const EVENTO = 'rGeVeConf';

    public const VERIFICABLES = ['4151', '4154'];

    public const NO_VERIFICABLES = [
      '4156' => 'Depende de los eventos previos del receptor sobre el CDC (desconocimiento).',
      '4150' => 'Depende de los eventos de conformidad ya registrados sobre el CDC.',
      '4152' => 'Depende de que el CDC exista en el SIFEN y de un plazo que se cuenta según los eventos previos (45 días desde la emisión o 15 desde una disconformidad).',
      '4155' => 'Depende de que el DTE no esté cancelado ni ajustado en su totalidad por NC en el SIFEN.',
    ];

    protected static function verificar(REve $rEve, object $evento, ResultadoValidacion $r, DateTime $ahora, string $rutaEve, string $rutaEvento): void
    {
        self::cdc($r, $evento, '4151', $rutaEvento);
        self::regla($r, self::entero($evento, 'iTipConf') === 2 && self::fecha($evento, 'dFecRecep') === null, '4154', 'dFecRecep', $rutaEvento, null, 'iTipConf = 2 (conformidad parcial).');
    }
}
