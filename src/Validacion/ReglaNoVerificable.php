<?php

namespace IonysDev\Pkuatia\Validacion;

/**
 * Una validación del SIFEN que aplica al documento pero que no se puede comprobar sin red: depende de datos que solo
 * tiene el SIFEN (que el CDC esté aprobado, los eventos ya registrados, el registro de timbrados, el estado de un RUC en
 * Marangatu, la hora de aprobación). El validador de eventos la informa aparte, en
 * ResultadoValidacion::getNoVerificables(), para que se sepa qué puede rechazar el SIFEN aunque el resultado sea
 * válido; no es un error ni una advertencia y no cambia esValido(), count() ni el texto del resultado. Nuevo en 0.3.2
 * (Fase E, E4).
 */
final class ReglaNoVerificable
{
    /**
     * @param string      $codigo  Código del SIFEN (p. ej. "4002").
     * @param string|null $campoMT Campo del MT al que se refiere (el ID de la validación sin la letra final, p. ej. "GEC002").
     * @param string      $mensaje Mensaje de la validación según el MT.
     * @param string      $motivo  Por qué no se puede comprobar sin red.
     * @param string|null $ruta    Evento al que aplica dentro del sobre (p. ej. "gGroupGesEve.rGesEve[1].rEve.gGroupTiEvt.rGeVeCan").
     */
    public function __construct(
        public readonly string $codigo,
        public readonly ?string $campoMT,
        public readonly string $mensaje,
        public readonly string $motivo,
        public readonly ?string $ruta = null,
    ) {
    }

    /** Descripción del código según el catálogo de validaciones (la de eventos, MT §11.6). */
    public function getInfoValidacion(): ?InfoValidacion
    {
        foreach (CatalogoValidaciones::describirTodos($this->codigo) as $info) {
            if ($info->origen === 'evento' && $info->vigente) {
                return $info;
            }
        }
        return CatalogoValidaciones::describir($this->codigo);
    }

    public function __toString(): string
    {
        return '[NO VERIFICABLE ' . $this->codigo . ($this->campoMT !== null ? ' ' . $this->campoMT : '') . '] ' . $this->mensaje
          . ($this->ruta !== null ? " (en {$this->ruta})" : '') . '. ' . $this->motivo;
    }
}
