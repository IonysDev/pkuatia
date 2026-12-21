<?php

namespace IonysDev\Pkuatia\Cli;

use RuntimeException;

/**
 * Uso incorrecto de la CLI: un comando o una opción que no existe, un argumento que falta o sobra, un archivo que no se
 * puede leer o una consulta sin resultados. Aplicacion::ejecutar() la convierte en el mensaje de error y el código de
 * salida 2. Nuevo en 0.3.2 (Fase E, E5).
 *
 * @internal Ver Comando.
 */
class ErrorDeUso extends RuntimeException
{
}
