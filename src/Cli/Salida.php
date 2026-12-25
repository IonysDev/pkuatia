<?php

namespace IonysDev\Pkuatia\Cli;

/**
 * Lo que produce un comando de la CLI: el código de salida, los datos que se imprimen con --json y el texto que se
 * imprime sin él. Nuevo en 0.3.2 (Fase E, E5).
 *
 * @internal Ver Comando.
 */
final class Salida
{
    /**
     * @param int                  $codigo Código de salida (Aplicacion::SIN_ERRORES, CON_ERRORES o USO_INCORRECTO).
     * @param array<string, mixed> $datos  Lo que se imprime con --json.
     * @param string               $texto  Lo que se imprime sin --json, con "\n" como final de línea.
     */
    public function __construct(
        public readonly int $codigo,
        public readonly array $datos,
        public readonly string $texto,
    ) {
    }
}
