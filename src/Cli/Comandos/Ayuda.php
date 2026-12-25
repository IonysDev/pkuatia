<?php

namespace IonysDev\Pkuatia\Cli\Comandos;

use IonysDev\Pkuatia\Cli\Aplicacion;
use IonysDev\Pkuatia\Cli\Argumentos;
use IonysDev\Pkuatia\Cli\Comando;
use IonysDev\Pkuatia\Cli\ErrorDeUso;
use IonysDev\Pkuatia\Cli\Formato;
use IonysDev\Pkuatia\Cli\Salida;
use IonysDev\Pkuatia\Core\Constants;

/**
 * pkuatia ayuda [comando]: la ayuda general (comandos, opciones, códigos de salida) o la de un comando. También
 * "pkuatia <comando> --ayuda" (o -h, --help). Nuevo en 0.3.2 (Fase E, E5).
 *
 * @internal Ver Comando.
 */
final class Ayuda implements Comando
{
    public const CODIGOS_DE_SALIDA = [
      Aplicacion::SIN_ERRORES => 'sin errores (válido, firma válida, encontrado)',
      Aplicacion::CON_ERRORES => 'errores de validación, rechazo del SIFEN o firma inválida',
      Aplicacion::USO_INCORRECTO => 'uso incorrecto, archivo ilegible o nada encontrado',
    ];

    /** @var array<string, Comando> */
    private readonly array $comandos;

    /** @param array<string, Comando> $otros Los demás comandos, por nombre, en el orden en que se listan. */
    public function __construct(array $otros)
    {
        $this->comandos = $otros + [$this->nombre() => $this];
    }

    public function nombre(): string
    {
        return 'ayuda';
    }

    public function uso(): string
    {
        return 'ayuda [comando] [--json]';
    }

    public function resumen(): string
    {
        return 'Muestra esta ayuda o la de un comando (también: pkuatia <comando> --ayuda).';
    }

    public function descripcion(): string
    {
        return <<<'TXT'
            Sin argumentos, la ayuda general: comandos, opciones y códigos de salida. Con un comando, su ayuda; lo mismo
            que pkuatia <comando> --ayuda (o -h, --help).

            Opciones:
              --json  Salida en JSON.

            Código de salida: 0, o 2 si el comando no existe.
            TXT;
    }

    public function opciones(): array
    {
        return [];
    }

    public function ejecutar(Argumentos $argumentos, $entrada): Salida
    {
        $posicionales = $argumentos->posicionales();
        if (count($posicionales) > 1) {
            throw new ErrorDeUso('El comando ayuda recibe a lo sumo un comando.');
        }
        return $posicionales === [] ? $this->general() : $this->de($this->comando($posicionales[0]));
    }

    /**
     * @throws ErrorDeUso Si no existe.
     */
    public function comando(string $nombre): Comando
    {
        if (!isset($this->comandos[$nombre])) {
            throw new ErrorDeUso("El comando \"$nombre\" no existe. Comandos: " . implode(', ', array_keys($this->comandos)) . '.');
        }
        return $this->comandos[$nombre];
    }

    /** La ayuda de un comando. */
    public function de(Comando $comando): Salida
    {
        $datos = [
          'comando' => $this->nombre(),
          'tema' => $comando->nombre(),
          'uso' => 'pkuatia ' . $comando->uso(),
          'resumen' => $comando->resumen(),
          'descripcion' => self::lf($comando->descripcion()),
          'opciones' => array_merge($comando->opciones(), ['json', 'ayuda']),
        ];
        $texto = 'Uso: pkuatia ' . $comando->uso() . "\n\n" . $comando->resumen() . "\n\n" . rtrim($datos['descripcion']) . "\n";
        return new Salida(Aplicacion::SIN_ERRORES, $datos, $texto);
    }

    /**
     * Los textos de ayuda son heredocs: llevan el final de línea del archivo fuente (CRLF en una copia de trabajo de
     * Windows con core.autocrlf). La salida usa siempre LF.
     */
    private static function lf(string $texto): string
    {
        return str_replace("\r\n", "\n", $texto);
    }

    public function general(): Salida
    {
        $ancho = max(array_map('strlen', array_keys($this->comandos))) + 2;
        $lista = [];
        $texto = 'PKuatia ' . Constants::PKUATIA_VERSION . " — herramienta de línea de comandos para SIFEN (e-Kuatia)\n\n"
          . "Uso: pkuatia <comando> [argumentos] [opciones]\n\nComandos:\n";
        foreach ($this->comandos as $nombre => $comando) {
            $lista[] = ['nombre' => $nombre, 'uso' => 'pkuatia ' . $comando->uso(), 'resumen' => $comando->resumen()];
            $texto .= '  ' . Formato::rellenar($nombre, $ancho) . $comando->resumen() . "\n";
        }
        $texto .= self::lf(<<<'TXT'

            Opciones de todos los comandos:
              --json        Salida en JSON (para scripts y agentes); los errores de uso, como {"error": {...}}.
              -h, --ayuda   Ayuda del comando (también --help).

            En los comandos que leen un XML, "-" en lugar del archivo lee la entrada estándar. La herramienta no lee la
            configuración, el certificado ni la red: los XSD de producción se cargan de las copias locales de PKuatia.

            Códigos de salida:

            TXT);
        foreach (self::CODIGOS_DE_SALIDA as $codigo => $significado) {
            $texto .= "  $codigo  $significado\n";
        }
        $texto .= self::lf(<<<'TXT'

            Ejemplos:
              pkuatia validar factura-firmada.xml
              pkuatia verificar-firma factura-firmada.xml --json
              pkuatia codigo 1221
              pkuatia campo E701
              pkuatia ayuda validar

            TXT);
        $datos = [
          'comando' => $this->nombre(),
          'version' => Constants::PKUATIA_VERSION,
          'comandos' => $lista,
          'opciones' => ['json', 'ayuda'],
          'codigosDeSalida' => array_map(
              static fn (int $codigo, string $significado): array => ['codigo' => $codigo, 'significado' => $significado],
              array_keys(self::CODIGOS_DE_SALIDA),
              self::CODIGOS_DE_SALIDA,
          ),
        ];
        return new Salida(Aplicacion::SIN_ERRORES, $datos, $texto);
    }
}
