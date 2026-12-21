<?php

namespace IonysDev\Pkuatia\Validacion;

use ArrayIterator;
use Countable;
use IonysDev\Pkuatia\Core\Exceptions\DocumentoInvalidoException;
use IteratorAggregate;
use Traversable;

/**
 * Resultado de una validación (Fase C): la lista de errores y de advertencias. Es válido cuando no hay errores; las
 * advertencias (reglas que el SIFEN aprueba con observaciones) no invalidan. Se cuenta y se recorre por los errores.
 *
 * Desde 0.3.2 (Fase E, E4) puede llevar además las reglas que aplican pero no se pueden comprobar sin red
 * (getNoVerificables(), las informa el validador de eventos): no son errores ni advertencias y no cambian esValido(),
 * count(), la iteración ni __toString().
 *
 * @implements IteratorAggregate<int, ErrorValidacion>
 */
final class ResultadoValidacion implements Countable, IteratorAggregate
{
    /** @var list<ErrorValidacion> */
    private array $errores = [];
    /** @var list<ErrorValidacion> */
    private array $advertencias = [];
    /** @var list<ReglaNoVerificable> */
    private array $noVerificables = [];

    public function agregar(ErrorValidacion $error): self
    {
        if ($error->esAdvertencia) {
            $this->advertencias[] = $error;
        } else {
            $this->errores[] = $error;
        }
        return $this;
    }

    /** Registra una regla que aplica pero no se puede comprobar sin red (no es un error). Nuevo en 0.3.2. */
    public function agregarNoVerificable(ReglaNoVerificable $regla): self
    {
        $this->noVerificables[] = $regla;
        return $this;
    }

    /**
     * Reglas del SIFEN que aplican al documento pero dependen de datos del SIFEN (ver ReglaNoVerificable), en el orden en
     * que se registraron. Vacío para el DE. Nuevo en 0.3.2.
     *
     * @return list<ReglaNoVerificable>
     */
    public function getNoVerificables(): array
    {
        return $this->noVerificables;
    }

    public function esValido(): bool
    {
        return $this->errores === [];
    }

    /** @return list<ErrorValidacion> */
    public function getErrores(): array
    {
        return $this->errores;
    }

    /** @return list<ErrorValidacion> */
    public function getAdvertencias(): array
    {
        return $this->advertencias;
    }

    /** Errores y advertencias, en el orden en que se detectaron. @return list<ErrorValidacion> */
    public function getTodos(): array
    {
        return array_merge($this->errores, $this->advertencias);
    }

    /** @return list<ErrorValidacion> */
    public function porCodigo(string $codigoSifen): array
    {
        return array_values(array_filter($this->getTodos(), static fn (ErrorValidacion $e): bool => $e->codigoSifen === $codigoSifen));
    }

    /** @return list<ErrorValidacion> */
    public function porCampo(string $campoMT): array
    {
        return array_values(array_filter($this->getTodos(), static fn (ErrorValidacion $e): bool => $e->campoMT === $campoMT));
    }

    /** @return list<ErrorValidacion> */
    public function porOrigen(OrigenError $origen): array
    {
        return array_values(array_filter($this->getTodos(), static fn (ErrorValidacion $e): bool => $e->origen === $origen));
    }

    /** Lanza DocumentoInvalidoException (una ValidacionException) si hay errores; con solo advertencias no lanza. */
    public function lanzarSiInvalido(string $mensaje = 'El documento no es válido'): void
    {
        if (!$this->esValido()) {
            throw DocumentoInvalidoException::desde($this, $mensaje);
        }
    }

    public function count(): int
    {
        return count($this->errores);
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->errores);
    }

    public function __toString(): string
    {
        $texto = $this->esValido() ? 'Válido' : count($this->errores) . ' error(es):' . "\n- " . implode("\n- ", array_map('strval', $this->errores));
        if ($this->advertencias !== []) {
            $texto .= ($this->esValido() ? ' con ' : "\n") . count($this->advertencias) . ' advertencia(s)' . ($this->esValido() ? '' : ":\n- " . implode("\n- ", array_map('strval', $this->advertencias)));
        }
        return $texto;
    }
}
