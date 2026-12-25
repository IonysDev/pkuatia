<?php

namespace IonysDev\Pkuatia\Validacion\Reglas\Eventos;

use DateTime;
use DateTimeInterface;
use DateTimeZone;
use IonysDev\Pkuatia\Core\Constants;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\REve;
use IonysDev\Pkuatia\Utils\RucUtils;
use IonysDev\Pkuatia\Validacion\CatalogoCampos;
use IonysDev\Pkuatia\Validacion\CatalogoValidaciones;
use IonysDev\Pkuatia\Validacion\ErrorValidacion;
use IonysDev\Pkuatia\Validacion\InfoValidacion;
use IonysDev\Pkuatia\Validacion\OrigenError;
use IonysDev\Pkuatia\Validacion\ReglaNoVerificable;
use IonysDev\Pkuatia\Validacion\ResultadoValidacion;
use IonysDev\Pkuatia\Validacion\VistaDocumento;

/**
 * Base de las reglas de un tipo de evento (Fase E, E4): las validaciones del MT §11.6 que se comprueban sin red, con
 * el mensaje del catálogo (validaciones-evento.php), el campo del MT del elemento en ese evento
 * (CatalogoValidaciones::campoMTEvento()) y el método de PKuatia que lo informa (CatalogoCampos). Las que dependen de
 * datos del SIFEN se declaran en NO_VERIFICABLES con su motivo y se informan como ReglaNoVerificable.
 *
 * Todas las lecturas pasan por v()/entero()/texto()/fecha(): propiedades públicas con isset, nunca getters ni
 * toDOMElement() (RGeVeTr::toDOMElement() lanza con un motivo incompleto), para no terminar en Error con un evento a
 * medio armar. Solo se aplican validaciones del SIFEN: el criterio conservador XSD↔MT es de la documentación.
 *
 * No extiende Reglas\ConjuntoDeReglas porque ese trabaja sobre la VistaDocumento del DE; comparte su forma.
 */
abstract class ConjuntoDeReglasDeEvento
{
    /** Elemento del evento dentro de gGroupTiEvt (p. ej. "rGeVeCan"). */
    public const EVENTO = '';

    /** @var list<string> Códigos que verificar() comprueba. */
    public const VERIFICABLES = [];

    /** @var array<int|string, string> Código => por qué no se puede comprobar sin red. */
    public const NO_VERIFICABLES = [];

    /**
     * Aplica las reglas al evento y registra las no verificables que le corresponden.
     *
     * @param REve   $rEve   Evento (rEve) que lo contiene: Id, dFecFirma, dVerFor.
     * @param object $evento Grupo del evento (RGeVeCan, RGeVeTr…).
     * @param string $ruta   Ruta del rEve dentro del sobre (p. ej. "gGroupGesEve.rGesEve[1].rEve").
     */
    final public static function aplicar(REve $rEve, object $evento, ResultadoValidacion $r, DateTime $ahora, string $ruta): void
    {
        $rutaEvento = $ruta . '.gGroupTiEvt.' . static::EVENTO;
        static::verificar($rEve, $evento, $r, $ahora, $ruta, $rutaEvento);
        foreach (static::NO_VERIFICABLES as $codigo => $motivo) {
            if (static::aplicaNoVerificable((string) $codigo, $evento)) {
                $info = self::info((string) $codigo);
                $r->agregarNoVerificable(new ReglaNoVerificable((string) $codigo, self::idBase($info), $info?->mensaje ?? "Validación $codigo del SIFEN para eventos.", $motivo, $rutaEvento));
            }
        }
    }

    /**
     * Comprueba las reglas verificables del evento.
     *
     * @param string $rutaEve    Ruta del rEve (para las reglas de rEve, p. ej. dVerFor).
     * @param string $rutaEvento Ruta del grupo del evento.
     */
    abstract protected static function verificar(REve $rEve, object $evento, ResultadoValidacion $r, DateTime $ahora, string $rutaEve, string $rutaEvento): void;

    /** Si una no verificable aplica a este evento en particular (p. ej. 4009 solo a la cancelación de una FE). */
    protected static function aplicaNoVerificable(string $codigo, object $evento): bool
    {
        return true;
    }

    /** La validación vigente del código entre las de eventos (MT §11.6). */
    public static function info(string $codigo): ?InfoValidacion
    {
        foreach (CatalogoValidaciones::describirTodos($codigo) as $info) {
            if ($info->origen === 'evento' && $info->vigente) {
                return $info;
            }
        }
        return null;
    }

    /**
     * Agrega el error del catálogo cuando la condición se cumple; si el MT lo marca AO, va como advertencia. El campo
     * del MT es el del elemento en este evento ($padre, por defecto EVENTO): para 4256, 4258 y 4262 el MT pone el ID de
     * otro campo (GEN007a, GEN008a, GED10a) y el campo real es el del desconocimiento.
     */
    protected static function regla(ResultadoValidacion $r, bool $condicion, string $codigo, string $elemento, string $ruta, mixed $valor = null, ?string $detalle = null, ?string $padre = null): void
    {
        if (!$condicion) {
            return;
        }
        $info = self::info($codigo);
        $campo = CatalogoValidaciones::campoMTEvento($elemento, $padre ?? static::EVENTO) ?? self::idBase($info);
        $metodo = $campo !== null ? self::metodo($campo) : null;
        $sugerencia = trim(($detalle !== null ? $detalle . ' ' : '') . ($metodo !== null ? "Ver $metodo." : ''));
        $r->agregar(new ErrorValidacion(OrigenError::Regla, $info?->mensaje ?? "Validación $codigo del SIFEN para eventos.", $codigo, $campo, $elemento, $ruta,
            $valor, $sugerencia !== '' ? $sugerencia : null, null, $info !== null && $info->estado === 'AO'));
    }

    /** ID de la validación sin la letra final (GEC002a → GEC002). */
    private static function idBase(?InfoValidacion $info): ?string
    {
        return $info?->id !== null ? (string) preg_replace('/[a-z]$/', '', $info->id) : null;
    }

    /** Método de PKuatia que informa el campo (setter; si no hay, el getter que lo deriva al serializar). */
    private static function metodo(string $campoMT): ?string
    {
        $campo = CatalogoCampos::porId($campoMT);
        if ($campo === null) {
            return null;
        }
        $partes = explode('\\', $campo->getClase());
        $clase = end($partes);
        if ($campo->getSetter() !== null) {
            return $clase . '::' . $campo->getSetter() . '()';
        }
        return $campo->getGetter() !== null ? $clase . '::' . $campo->getGetter() . '(), que lo deriva al serializar' : null;
    }

    /** Propiedad pública inicializada y no nula, o null (sin getters ni Error). */
    protected static function v(?object $objeto, string $propiedad): mixed
    {
        if ($objeto === null || !property_exists($objeto, $propiedad)) {
            return null;
        }
        return isset($objeto->{$propiedad}) ? $objeto->{$propiedad} : null;
    }

    protected static function entero(?object $objeto, string $propiedad): ?int
    {
        $x = self::v($objeto, $propiedad);
        if ($x === null || is_object($x) || is_array($x) || !is_numeric(trim((string) $x))) {
            return null;
        }
        return (int) $x;
    }

    protected static function texto(?object $objeto, string $propiedad): ?string
    {
        $x = self::v($objeto, $propiedad);
        if ($x === null || is_array($x) || (is_object($x) && !method_exists($x, '__toString'))) {
            return null;
        }
        $t = trim((string) $x);
        return $t === '' ? null : $t;
    }

    /** Fecha del evento como hora de pared en Asunción (ver VistaDocumento::enZonaSifen()). */
    protected static function fecha(?object $objeto, string $propiedad): ?DateTime
    {
        $x = self::v($objeto, $propiedad);
        return $x instanceof DateTimeInterface ? VistaDocumento::enZonaSifen($x) : null;
    }

    /** True si la propiedad está informada (aunque valga 0 o "0"); false si falta o es una cadena vacía. */
    protected static function informado(?object $objeto, string $propiedad): bool
    {
        $x = self::v($objeto, $propiedad);
        return $x !== null && !(is_string($x) && trim($x) === '');
    }

    /**
     * Días de calendario entre la fecha de $desde y la de $ahora, ambas en Asunción (4103/4253: "45 días contados a
     * partir de la fecha de emisión"). $desde ya viene en la zona del SIFEN (fecha()); $ahora es un instante.
     */
    protected static function diasDesde(DateTime $desde, DateTime $ahora): int
    {
        $zona = new DateTimeZone(Constants::SIFEN_TIMEZONE);
        $hoy = (clone $ahora)->setTimezone($zona);
        $inicio = new DateTime($desde->format('Y-m-d'), $zona);
        $fin = new DateTime($hoy->format('Y-m-d'), $zona);
        return (int) $inicio->diff($fin)->format('%r%a');
    }

    /** True si el CDC tiene la estructura de tId (44 caracteres; la posición 10 admite A-D) y su dígito verificador es correcto. */
    protected static function cdcValido(string $cdc): bool
    {
        return preg_match('/^[0-9]{2}[0-9]{7}[0-9A-D][0-9]{34}$/', $cdc) === 1 && (string) RucUtils::CalcDV(substr($cdc, 0, 43)) === $cdc[43];
    }

    /** Explicación para un CDC inválido: estructura o dígito verificador. */
    protected static function detalleCdc(string $cdc): string
    {
        if (preg_match('/^[0-9]{2}[0-9]{7}[0-9A-D][0-9]{34}$/', $cdc) !== 1) {
            return 'Debe tener 44 caracteres según tId (dígitos; la posición 10 admite A-D); tiene ' . strlen($cdc) . '.';
        }
        return 'El dígito verificador calculado (módulo 11 de los 43 primeros caracteres) es ' . RucUtils::CalcDV(substr($cdc, 0, 43)) . '.';
    }

    /** Regla de CDC inválido (4001, 4102, 4151, 4201, 4252) sobre el Id del evento, si está informado. */
    protected static function cdc(ResultadoValidacion $r, object $evento, string $codigo, string $ruta): void
    {
        $id = self::texto($evento, 'Id');
        if ($id !== null) {
            self::regla($r, !self::cdcValido($id), $codigo, 'Id', $ruta, $id, self::cdcValido($id) ? null : self::detalleCdc($id));
        }
    }

    /**
     * Reglas del receptor de la notificación y del desconocimiento (MT §11.6.3 y §11.6.6): RUC y DV si es contribuyente
     * (iTipRec = 1), tipo y número de documento si no lo es (iTipRec = 2). $codigos son, en orden: RUC requerido, RUC no
     * se debe informar, DV requerido, DV no se debe informar, tipo de documento requerido, tipo de documento no se debe
     * informar, número requerido, número no se debe informar.
     *
     * @param list<string> $codigos
     */
    protected static function receptor(ResultadoValidacion $r, object $evento, array $codigos, string $ruta): void
    {
        $tipo = self::entero($evento, 'iTipRec');
        if ($tipo !== 1 && $tipo !== 2) {
            return;
        }
        $contribuyente = $tipo === 1;
        $campos = ['dRucRec', 'dDVRec', 'dTipIDRec', 'dNumID'];
        foreach ($campos as $i => $propiedad) {
            $exigido = $i < 2 ? $contribuyente : !$contribuyente;
            $informado = self::informado($evento, $propiedad);
            self::regla($r, $exigido && !$informado, $codigos[2 * $i], $propiedad, $ruta, null, "iTipRec = $tipo.");
            self::regla($r, !$exigido && $informado, $codigos[2 * $i + 1], $propiedad, $ruta, self::v($evento, $propiedad), "iTipRec = $tipo.");
        }
    }

    /**
     * Plazo de 45 días desde la emisión (4103/4253, AO) y fecha de recepción no anterior a la emisión (4104/4254), para la
     * notificación y el desconocimiento. Se compara fecha y hora (los dos campos son fecHhmmss), en Asunción.
     */
    protected static function fechas(ResultadoValidacion $r, object $evento, string $codigoPlazo, string $codigoOrden, DateTime $ahora, string $ruta): void
    {
        $emision = self::fecha($evento, 'dFecEmi');
        $recepcion = self::fecha($evento, 'dFecRecep');
        if ($emision !== null) {
            $dias = self::diasDesde($emision, $ahora);
            self::regla($r, $dias > 45, $codigoPlazo, 'dFecEmi', $ruta, $emision->format('Y-m-d\TH:i:s'), "Pasaron $dias días desde la emisión (máximo 45).");
        }
        if ($emision !== null && $recepcion !== null) {
            self::regla($r, $emision > $recepcion, $codigoOrden, 'dFecRecep', $ruta, $recepcion->format('Y-m-d\TH:i:s'), 'La emisión es del ' . $emision->format('Y-m-d\TH:i:s') . '.');
        }
    }
}
