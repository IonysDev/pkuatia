<?php

namespace IonysDev\Pkuatia\Validacion\Reglas\Eventos;

use DateTime;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\REve;
use IonysDev\Pkuatia\Validacion\ResultadoValidacion;

/**
 * Inutilización (rGeVeInu, MT §11.6.2): 4067 rango de más de 1.000 números (GEI006 − GEI005 ≤ 1.000) y 4068 número
 * final menor que el inicial. El MT dice "debe ser mayor que"; inicial = final (inutilizar un solo número) no se
 * marca, como Sifen::InutilizarNumeros(), que lo admite desde siempre (a confirmar en sifen-test). Esa función ya
 * rechaza los dos casos antes de armar el evento. No verificables: todo lo que depende del registro de timbrados y de
 * los DTE e inutilizaciones del SIFEN. Fase E, E4.
 */
final class ReglasDeInutilizacion extends ConjuntoDeReglasDeEvento
{
    public const EVENTO = 'rGeVeInu';

    public const VERIFICABLES = ['4067', '4068'];

    public const NO_VERIFICABLES = [
      '4052' => 'Depende del registro de timbrados del SIFEN (timbrados del RUC del emisor).',
      '4053' => 'Depende del registro de timbrados del SIFEN (medio de generación del timbrado).',
      '4054' => 'Depende del registro de timbrados del SIFEN (establecimientos del timbrado).',
      '4055' => 'Depende del registro de timbrados del SIFEN (puntos de expedición del timbrado).',
      '4060' => 'Depende del registro de timbrados del SIFEN (tipos de documento autorizados).',
      '4065' => 'Depende de los DTE aprobados en el SIFEN dentro del rango.',
      '4066' => 'Depende de las inutilizaciones ya registradas en el SIFEN.',
    ];

    protected static function verificar(REve $rEve, object $evento, ResultadoValidacion $r, DateTime $ahora, string $rutaEve, string $rutaEvento): void
    {
        $inicial = self::entero($evento, 'dNumIn');
        $final = self::entero($evento, 'dNumFin');
        if ($inicial === null || $final === null) {
            return;
        }
        self::regla($r, $final - $inicial > 1000, '4067', 'dNumFin', $rutaEvento, self::v($evento, 'dNumFin'), 'El rango va de ' . $inicial . ' a ' . $final . ': ' . ($final - $inicial) . ' (máximo 1.000).');
        self::regla($r, $final < $inicial, '4068', 'dNumFin', $rutaEvento, self::v($evento, 'dNumFin'), "El número inicial es $inicial.");
    }
}
