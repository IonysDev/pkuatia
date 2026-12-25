<?php

namespace IonysDev\Pkuatia\Validacion\Reglas\Eventos;

use DateTime;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\REve;
use IonysDev\Pkuatia\Validacion\ResultadoValidacion;

/**
 * Desconocimiento (rGeVeDescon, MT §11.6.6): 4252 CDC inválido, 4253 más de 45 días desde la emisión (AO), 4254
 * emisión posterior a la recepción y 4255-4262 receptor según iTipRec, como en la notificación. El MT les pone a 4256,
 * 4258 y 4262 los IDs GEN007a, GEN008a y GED10a; el campo informado es el del desconocimiento (GED007, GED008, GED010).
 * No verificable: el evento ya registrado sobre el CDC. Fase E, E4.
 */
final class ReglasDeDesconocimiento extends ConjuntoDeReglasDeEvento
{
    public const EVENTO = 'rGeVeDescon';

    public const VERIFICABLES = ['4252', '4253', '4254', '4255', '4256', '4257', '4258', '4259', '4260', '4261', '4262'];

    public const NO_VERIFICABLES = [
      '4251' => 'Depende de los eventos ya registrados sobre el CDC en el SIFEN.',
    ];

    protected static function verificar(REve $rEve, object $evento, ResultadoValidacion $r, DateTime $ahora, string $rutaEve, string $rutaEvento): void
    {
        self::cdc($r, $evento, '4252', $rutaEvento);
        self::fechas($r, $evento, '4253', '4254', $ahora, $rutaEvento);
        self::receptor($r, $evento, ['4255', '4256', '4257', '4258', '4259', '4260', '4261', '4262'], $rutaEvento);
    }
}
