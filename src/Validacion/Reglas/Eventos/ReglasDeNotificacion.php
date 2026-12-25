<?php

namespace IonysDev\Pkuatia\Validacion\Reglas\Eventos;

use DateTime;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\REve;
use IonysDev\Pkuatia\Validacion\ResultadoValidacion;

/**
 * Notificación de recepción (rGeVeNotRec, MT §11.6.3): 4102 CDC inválido, 4103 más de 45 días de calendario desde la
 * fecha de emisión (AO: advertencia), 4104 emisión posterior a la recepción (fecha y hora) y 4105-4112 RUC, DV, tipo y
 * número de documento del receptor según iTipRec. Leída de un XML, la clase descarta dDVRec sin dRucRec y dNumID sin
 * dTipIDRec (RGeVeNotRec::FromSimpleXMLElement()), así que 4108 y 4112 solo se ven en esos casos sobre el objeto
 * armado. No verificables: los eventos previos del receptor sobre el CDC. Fase E, E4.
 */
final class ReglasDeNotificacion extends ConjuntoDeReglasDeEvento
{
    public const EVENTO = 'rGeVeNotRec';

    public const VERIFICABLES = ['4102', '4103', '4104', '4105', '4106', '4107', '4108', '4109', '4110', '4111', '4112'];

    public const NO_VERIFICABLES = [
      '4113' => 'Depende de los eventos previos del receptor sobre el CDC (conformidad, disconformidad o desconocimiento).',
      '4101' => 'Depende de los eventos ya registrados sobre el CDC en el SIFEN.',
    ];

    protected static function verificar(REve $rEve, object $evento, ResultadoValidacion $r, DateTime $ahora, string $rutaEve, string $rutaEvento): void
    {
        self::cdc($r, $evento, '4102', $rutaEvento);
        self::fechas($r, $evento, '4103', '4104', $ahora, $rutaEvento);
        self::receptor($r, $evento, ['4105', '4106', '4107', '4108', '4109', '4110', '4111', '4112'], $rutaEvento);
    }
}
