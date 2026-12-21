<?php

namespace IonysDev\Pkuatia\Validacion\Reglas\Eventos;

use DateTime;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\REve;
use IonysDev\Pkuatia\Validacion\ResultadoValidacion;

/**
 * Disconformidad (rGeVeDisconf, MT §11.6.5): 4201 CDC inválido. No verificables: los eventos previos sobre el CDC, su
 * existencia, el plazo y que el DTE no esté cancelado. Fase E, E4.
 */
final class ReglasDeDisconformidad extends ConjuntoDeReglasDeEvento
{
    public const EVENTO = 'rGeVeDisconf';

    public const VERIFICABLES = ['4201'];

    public const NO_VERIFICABLES = [
      '4205' => 'Depende de los eventos previos del receptor sobre el CDC (desconocimiento).',
      '4200' => 'Depende de los eventos de disconformidad ya registrados sobre el CDC.',
      '4202' => 'Depende de que el CDC exista en el SIFEN y de un plazo que se cuenta según los eventos previos.',
      '4204' => 'Depende de que el DTE no esté cancelado en el SIFEN.',
    ];

    protected static function verificar(REve $rEve, object $evento, ResultadoValidacion $r, DateTime $ahora, string $rutaEve, string $rutaEvento): void
    {
        self::cdc($r, $evento, '4201', $rutaEvento);
    }
}
