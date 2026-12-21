<?php

namespace IonysDev\Pkuatia\Cli;

use IonysDev\Pkuatia\Cli\Comandos\Ayuda;
use IonysDev\Pkuatia\Cli\Comandos\Campo;
use IonysDev\Pkuatia\Cli\Comandos\Codigo;
use IonysDev\Pkuatia\Cli\Comandos\Inspeccionar;
use IonysDev\Pkuatia\Cli\Comandos\Validar;
use IonysDev\Pkuatia\Cli\Comandos\VerificarFirma;
use IonysDev\Pkuatia\Cli\Comandos\Version;
use Throwable;

/**
 * La herramienta de línea de comandos bin/pkuatia (vendor/bin/pkuatia en un proyecto que instala PKuatia): validar,
 * verificar-firma, inspeccionar, campo, codigo, version y ayuda, con salida en texto o en JSON (--json). No lee la
 * configuración, el certificado ni la red: los XSD se cargan de src/Resources/xsd con LIBXML_NONET. Nuevo en 0.3.2
 * (Fase E, E5).
 *
 * Códigos de salida: SIN_ERRORES (0), CON_ERRORES (1: errores de validación, rechazo o firma inválida) y USO_INCORRECTO
 * (2: argumentos, archivo ilegible o nada encontrado).
 *
 * El contrato es la línea de comandos y ejecutar(); las demás clases de IonysDev\Pkuatia\Cli son internas.
 */
final class Aplicacion
{
    public const SIN_ERRORES = 0;
    public const CON_ERRORES = 1;
    public const USO_INCORRECTO = 2;

    private const OPCIONES_JSON = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE;

    private readonly Ayuda $ayuda;

    public function __construct()
    {
        $comandos = [];
        foreach ([new Validar(), new VerificarFirma(), new Inspeccionar(), new Campo(), new Codigo(), new Version()] as $comando) {
            $comandos[$comando->nombre()] = $comando;
        }
        $this->ayuda = new Ayuda($comandos);
    }

    /**
     * Ejecuta un comando y escribe su salida: el resultado en $salida (texto o JSON) y los errores de uso en $errores.
     *
     * @param list<string>  $argumentos Los argumentos sin el nombre del programa ($argv sin el primero).
     * @param resource|null $entrada    De donde lee "-" (php://stdin si es null).
     * @param resource|null $salida     php://stdout si es null.
     * @param resource|null $errores    php://stderr si es null.
     *
     * @return int El código de salida: SIN_ERRORES, CON_ERRORES o USO_INCORRECTO.
     */
    public function ejecutar(array $argumentos, $entrada = null, $salida = null, $errores = null): int
    {
        $entrada ??= fopen('php://stdin', 'rb');
        $salida ??= fopen('php://stdout', 'wb');
        $errores ??= fopen('php://stderr', 'wb');
        $argumentos = array_values(array_map('strval', $argumentos));
        $json = in_array('--json', $argumentos, true);
        try {
            $leidos = Argumentos::desde($argumentos);
            $json = $leidos->json();
            $nombre = $leidos->comando();
            if ($nombre === null && in_array('--version', $argumentos, true)) {
                // "pkuatia --version" es "pkuatia version".
                $argumentos[array_search('--version', $argumentos, true)] = 'version';
                $leidos = Argumentos::desde($argumentos);
                $nombre = 'version';
            }
            if ($nombre === null) {
                if (!$leidos->pideAyuda()) {
                    throw new ErrorDeUso('Falta el comando: pkuatia <comando> [argumentos]. Los comandos se listan con pkuatia ayuda.');
                }
                $leidos->exigirOpciones('ayuda', []);
                $resultado = $this->ayuda->general();
            } else {
                $comando = $this->ayuda->comando($nombre);
                $leidos->exigirOpciones($nombre, $comando->opciones());
                $resultado = $leidos->pideAyuda() ? $this->ayuda->de($comando) : $comando->ejecutar($leidos, $entrada);
            }
        } catch (ErrorDeUso $e) {
            return $this->fallar($e->getMessage(), $json, $salida, $errores);
        } catch (Throwable $e) {
            return $this->fallar('error inesperado (' . get_class($e) . '): ' . $e->getMessage(), $json, $salida, $errores);
        }
        fwrite($salida, $json ? self::json($resultado->datos) : $resultado->texto);
        return $resultado->codigo;
    }

    /**
     * @param resource $salida
     * @param resource $errores
     */
    private function fallar(string $mensaje, bool $json, $salida, $errores): int
    {
        fwrite($errores, "pkuatia: $mensaje\n");
        if ($json) {
            fwrite($salida, self::json(['error' => ['mensaje' => $mensaje, 'codigoDeSalida' => self::USO_INCORRECTO]]));
        }
        return self::USO_INCORRECTO;
    }

    /** @param array<string, mixed> $datos */
    private static function json(array $datos): string
    {
        return (string) json_encode($datos, self::OPCIONES_JSON) . "\n";
    }
}
