<?php

namespace IonysDev\Pkuatia\Cli;

use DateTime;
use DateTimeZone;
use IonysDev\Pkuatia\Core\Constants;
use Throwable;

/**
 * Argumentos de la línea de comandos ya separados: el comando, los argumentos posicionales y las opciones. Las opciones
 * van en cualquier lugar ("--json", "--ahora=<fecha>" o "--ahora <fecha>"); "-h" y "--help" son "--ayuda"; "-" es un
 * argumento (leer la entrada estándar) y "--" termina las opciones. Nuevo en 0.3.2 (Fase E, E5).
 *
 * @internal Ver Comando.
 */
final class Argumentos
{
    /** Opciones que llevan valor; las demás son banderas. */
    private const CON_VALOR = ['ahora', 'padre'];
    /** Opciones que admiten todos los comandos. */
    private const COMUNES = ['json', 'ayuda'];
    private const ALIAS = ['help' => 'ayuda'];

    /**
     * @param list<string>               $posicionales
     * @param array<string, string|true> $opciones
     */
    private function __construct(
        private readonly ?string $comando,
        private readonly array $posicionales,
        private readonly array $opciones,
    ) {
    }

    /**
     * @param list<string> $argv Argumentos sin el nombre del programa.
     *
     * @throws ErrorDeUso Si una opción con valor no lo trae o una opción corta no existe.
     */
    public static function desde(array $argv): self
    {
        $comando = null;
        $posicionales = [];
        $opciones = [];
        $soloPosicionales = false;
        $argv = array_values($argv);
        for ($i = 0; $i < count($argv); $i++) {
            $arg = (string) $argv[$i];
            if (!$soloPosicionales && $arg === '--') {
                $soloPosicionales = true;
                continue;
            }
            if (!$soloPosicionales && str_starts_with($arg, '--')) {
                $nombre = substr($arg, 2);
                $valor = true;
                if (str_contains($nombre, '=')) {
                    [$nombre, $valor] = explode('=', $nombre, 2);
                } elseif (in_array($nombre, self::CON_VALOR, true)) {
                    if (!isset($argv[$i + 1]) || str_starts_with((string) $argv[$i + 1], '--')) {
                        throw new ErrorDeUso("Falta el valor de la opción --$nombre.");
                    }
                    $valor = (string) $argv[++$i];
                }
                $opciones[self::ALIAS[$nombre] ?? $nombre] = $valor;
                continue;
            }
            if (!$soloPosicionales && $arg === '-h') {
                $opciones['ayuda'] = true;
                continue;
            }
            if (!$soloPosicionales && strlen($arg) > 1 && $arg[0] === '-') {
                throw new ErrorDeUso("La opción $arg no existe.");
            }
            if ($comando === null) {
                $comando = $arg;
            } else {
                $posicionales[] = $arg;
            }
        }
        return new self($comando, $posicionales, $opciones);
    }

    /** El comando (primer argumento que no es una opción), o null si no se indicó ninguno. */
    public function comando(): ?string
    {
        return $this->comando;
    }

    /** @return list<string> Los argumentos que siguen al comando. */
    public function posicionales(): array
    {
        return $this->posicionales;
    }

    public function json(): bool
    {
        return isset($this->opciones['json']);
    }

    public function pideAyuda(): bool
    {
        return isset($this->opciones['ayuda']);
    }

    /** Valor de una opción con valor, o null si no se pasó. */
    public function opcion(string $nombre): ?string
    {
        $valor = $this->opciones[$nombre] ?? null;
        return is_string($valor) ? $valor : null;
    }

    /**
     * Controla que las opciones sean las que admite el comando, que las banderas no traigan valor y que las demás sí.
     *
     * @param list<string> $admitidas Opciones del comando además de --json y --ayuda.
     *
     * @throws ErrorDeUso
     */
    public function exigirOpciones(string $comando, array $admitidas): void
    {
        foreach ($this->opciones as $nombre => $valor) {
            $nombre = (string) $nombre;
            if (!in_array($nombre, self::COMUNES, true) && !in_array($nombre, $admitidas, true)) {
                throw new ErrorDeUso("La opción --$nombre no existe para el comando $comando.");
            }
            $conValor = in_array($nombre, self::CON_VALOR, true);
            if ($conValor && ($valor === true || trim($valor) === '')) {
                throw new ErrorDeUso("Falta el valor de la opción --$nombre.");
            }
            if (!$conValor && $valor !== true) {
                throw new ErrorDeUso("La opción --$nombre no lleva valor.");
            }
        }
    }

    /**
     * El único argumento de los comandos que leen un XML: la ruta del archivo, o "-" para la entrada estándar.
     *
     * @throws ErrorDeUso Si falta o hay más de uno.
     */
    public function archivo(string $comando): string
    {
        if ($this->posicionales === []) {
            throw new ErrorDeUso("Falta el archivo XML: pkuatia $comando <xml> (o \"-\" para leer la entrada estándar).");
        }
        if (count($this->posicionales) > 1) {
            throw new ErrorDeUso("El comando $comando recibe un solo archivo y se pasaron " . count($this->posicionales) . '.');
        }
        return $this->posicionales[0];
    }

    /**
     * El momento de referencia de --ahora (p. ej. 2026-01-15T10:10:00, en la zona del SIFEN si no trae otra), o null si
     * no se pasó.
     *
     * @throws ErrorDeUso Si la fecha no se puede leer o no existe (2026-02-30).
     */
    public function ahora(): ?DateTime
    {
        $texto = $this->opcion('ahora');
        if ($texto === null) {
            return null;
        }
        try {
            $fecha = new DateTime(trim($texto), new DateTimeZone(Constants::SIFEN_TIMEZONE));
        } catch (Throwable) {
            $fecha = null;
        }
        $avisos = DateTime::getLastErrors();
        if ($fecha === null || (is_array($avisos) && ($avisos['warning_count'] > 0 || $avisos['error_count'] > 0))) {
            throw new ErrorDeUso("La fecha de --ahora no es válida: \"$texto\" (formato AAAA-MM-DDTHH:MM:SS, p. ej. 2026-01-15T10:10:00).");
        }
        return $fecha;
    }
}
