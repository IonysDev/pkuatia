<?php

namespace IonysDev\Pkuatia\Cli\Comandos;

use IonysDev\Pkuatia\Cli\Aplicacion;
use IonysDev\Pkuatia\Cli\Argumentos;
use IonysDev\Pkuatia\Cli\Comando;
use IonysDev\Pkuatia\Cli\ErrorDeUso;
use IonysDev\Pkuatia\Cli\Salida;
use IonysDev\Pkuatia\Core\Constants;

/**
 * pkuatia version: la versión de PKuatia (Constants::PKUATIA_VERSION) y la de PHP. Nuevo en 0.3.2 (Fase E, E5).
 *
 * @internal Ver Comando.
 */
final class Version implements Comando
{
    public function nombre(): string
    {
        return 'version';
    }

    public function uso(): string
    {
        return 'version [--json]';
    }

    public function resumen(): string
    {
        return 'Muestra la versión de PKuatia y la de PHP.';
    }

    public function descripcion(): string
    {
        return <<<'TXT'
            Muestra la versión de PKuatia (Constants::PKUATIA_VERSION) y la de PHP. También: pkuatia --version.

            Opciones:
              --json  Salida en JSON: version y php.

            Código de salida: 0.
            TXT;
    }

    public function opciones(): array
    {
        return [];
    }

    public function ejecutar(Argumentos $argumentos, $entrada): Salida
    {
        if ($argumentos->posicionales() !== []) {
            throw new ErrorDeUso('El comando version no recibe argumentos.');
        }
        $datos = ['comando' => $this->nombre(), 'version' => Constants::PKUATIA_VERSION, 'php' => PHP_VERSION];
        return new Salida(Aplicacion::SIN_ERRORES, $datos, 'PKuatia ' . Constants::PKUATIA_VERSION . ' (PHP ' . PHP_VERSION . ")\n");
    }
}
