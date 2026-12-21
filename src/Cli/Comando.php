<?php

namespace IonysDev\Pkuatia\Cli;

/**
 * Un comando de la línea de comandos de PKuatia (bin/pkuatia). Nuevo en 0.3.2 (Fase E, E5).
 *
 * @internal La API estable de la CLI es la línea de comandos (argumentos, salida y códigos de salida) y
 *           Aplicacion::ejecutar(); esta interfaz puede cambiar.
 */
interface Comando
{
    /** Nombre con el que se invoca (p. ej. "validar"). */
    public function nombre(): string;

    /** Sintaxis completa, sin el nombre del programa (p. ej. "validar <xml> [--ahora=<fecha>] [--json]"). */
    public function uso(): string;

    /** Una línea para la lista de comandos de la ayuda. */
    public function resumen(): string;

    /** Explicación del comando para "pkuatia ayuda <comando>": qué hace, sus opciones y ejemplos. */
    public function descripcion(): string;

    /**
     * Opciones que admite además de --json y --ayuda, sin los guiones (p. ej. ["ahora"]).
     *
     * @return list<string>
     */
    public function opciones(): array;

    /**
     * @param resource $entrada De dónde se lee el XML cuando el archivo es "-".
     *
     * @throws ErrorDeUso Si los argumentos no sirven o el archivo no se puede leer (código de salida 2).
     */
    public function ejecutar(Argumentos $argumentos, $entrada): Salida;
}
