<?php

namespace IonysDev\Pkuatia\Cli\Comandos;

use IonysDev\Pkuatia\Cli\Aplicacion;
use IonysDev\Pkuatia\Cli\Argumentos;
use IonysDev\Pkuatia\Cli\Comando;
use IonysDev\Pkuatia\Cli\ErrorDeUso;
use IonysDev\Pkuatia\Cli\Formato;
use IonysDev\Pkuatia\Cli\Salida;
use IonysDev\Pkuatia\Validacion\CatalogoCampos;
use IonysDev\Pkuatia\Validacion\InfoCampo;

/**
 * pkuatia campo <ID|elemento|texto>: un campo del MT en el catálogo de campos (CatalogoCampos, E3): elemento, XSD,
 * clase, propiedad, setter, longitud, ocurrencia y las validaciones que lo controlan. Busca por ID del MT ("E701"), por
 * nombre de elemento ("dCodInt", con --padre para elegir el grupo) o por texto ("codigo interno"). Nuevo en 0.3.2
 * (Fase E, E5).
 *
 * @internal Ver Comando.
 */
final class Campo implements Comando
{
    /** Forma de un ID del MT: letras mayúsculas, tres dígitos y, a veces, la letra de una variante (E701, GEC002, D208c). */
    private const PATRON_ID = '/^[A-Z]{1,6}\d{3}[a-z]?$/';

    public function nombre(): string
    {
        return 'campo';
    }

    public function uso(): string
    {
        return 'campo <ID del MT|elemento|texto> [--padre=<elemento>] [--json]';
    }

    public function resumen(): string
    {
        return 'Busca un campo del MT por ID, elemento o texto: XSD, clase, setter, longitud, ocurrencia y validaciones.';
    }

    public function descripcion(): string
    {
        return <<<'TXT'
            Busca en el catálogo de campos (DE_v150.xsd y el sobre de eventos):
              - por ID del MT: pkuatia campo E701
              - por elemento del XML: pkuatia campo dCodInt (si se repite en varios grupos, --padre elige uno)
              - por texto, sin distinguir mayúsculas ni acentos: pkuatia campo codigo interno
            Con un resultado muestra el detalle: elemento y padre, cita del XSD de producción, clase, propiedad, tipo,
            setter, getter, método del builder, longitud y ocurrencia documentadas (criterio conservador XSD↔MT, con la
            ocurrencia del XSD aparte) y las validaciones del MT que lo controlan. Con varios, la lista.

            Opciones:
              --padre=<elemento>  Elemento, tipo del XSD o clase que contiene al campo (gCamItem, tgCamItem, GCamItem).
              --json              Salida en JSON: consulta, tipoDeConsulta y campos.

            Código de salida: 0 si encontró algo, 2 si no encontró nada o uso incorrecto.

            Ejemplos:
              pkuatia campo E701
              pkuatia campo Id --padre=rGeVeCan
              pkuatia campo "codigo interno" --json
            TXT;
    }

    public function opciones(): array
    {
        return ['padre'];
    }

    public function ejecutar(Argumentos $argumentos, $entrada): Salida
    {
        $consulta = trim(implode(' ', $argumentos->posicionales()));
        if ($consulta === '') {
            throw new ErrorDeUso('Falta qué buscar: pkuatia ' . $this->uso());
        }
        $padre = $argumentos->opcion('padre');

        if (preg_match(self::PATRON_ID, $consulta) === 1) {
            if ($padre !== null) {
                throw new ErrorDeUso('La opción --padre se usa con un nombre de elemento, no con un ID del MT.');
            }
            $tipo = 'id';
            $campo = CatalogoCampos::porId($consulta);
            $campos = $campo !== null ? [$campo] : [];
        } elseif (CatalogoCampos::ocurrenciasElemento($consulta) !== []) {
            $tipo = 'elemento';
            $campos = CatalogoCampos::ocurrenciasElemento($consulta, $padre);
            if ($campos === []) {
                $padres = array_map(static fn (InfoCampo $c): string => $c->getElementoPadre(), CatalogoCampos::ocurrenciasElemento($consulta));
                throw new ErrorDeUso("El elemento $consulta no está dentro de $padre; está en: " . implode(', ', array_unique($padres)) . '.');
            }
        } else {
            if ($padre !== null) {
                throw new ErrorDeUso("La opción --padre se usa con un nombre de elemento y \"$consulta\" no es un elemento del XML.");
            }
            $tipo = 'texto';
            $campos = CatalogoCampos::buscar($consulta);
        }
        if ($campos === []) {
            throw new ErrorDeUso("No se encontró ningún campo para \"$consulta\" (se buscó por " . ($tipo === 'id' ? 'ID del MT' : 'texto') . ').');
        }

        $filas = array_map([Formato::class, 'campo'], $campos);
        $datos = ['comando' => $this->nombre(), 'consulta' => $consulta, 'padre' => $padre, 'tipoDeConsulta' => $tipo, 'campos' => $filas];
        $texto = count($filas) === 1 ? self::detalle($filas[0]) : self::lista($filas);
        return new Salida(Aplicacion::SIN_ERRORES, $datos, $texto);
    }

    /** @param array<string, mixed> $c Una fila de Formato::campo(). */
    private static function detalle(array $c): string
    {
        $texto = ($c['campoMT'] ?? 'sin ID del MT') . ' · ' . $c['elemento'] . ' (en ' . $c['elementoPadre'] . ")\n";
        $filas = [
          'Descripción' => $c['descripcion'],
          'Documento' => $c['documento'] === 'de' ? 'DE (DE_v150.xsd)' : 'sobre de eventos (Evento_v150.xsd)',
          'XSD' => $c['xsd'] . ($c['tipoPadre'] !== null ? ' (' . $c['tipoPadre'] . ')' : ''),
          'Clase' => $c['clase'],
          'Propiedad' => '$' . $c['propiedad'] . ($c['tipo'] !== null ? ' (' . $c['tipo'] . ')' : ''),
          'Setter' => $c['setter'] !== null ? $c['setter'] . '()' : null,
          'Getter' => $c['getter'] !== null ? $c['getter'] . '()' : null,
          'Agregador' => $c['agregador'] !== null ? $c['agregador'] . '()' : null,
          'Enum' => $c['enum'],
          'Builder' => $c['metodoBuilder'],
          'Longitud' => $c['longitud'],
          'Ocurrencia' => $c['ocurrencia'] !== null ? $c['ocurrencia'] . ($c['ocurrencia'] !== $c['ocurrenciaXsd'] ? ' (XSD: ' . $c['ocurrenciaXsd'] . ')' : '') : 'XSD: ' . $c['ocurrenciaXsd'],
          'Nombres' => $c['excepcionDeNombres'],
        ];
        foreach ($filas as $etiqueta => $valor) {
            if ($valor !== null) {
                $texto .= '  ' . Formato::rellenar($etiqueta . ':', 13) . Formato::texto($valor) . "\n";
            }
        }
        if ($c['longitud'] !== null || $c['ocurrencia'] !== null) {
            $texto .= "  (longitud y ocurrencia documentadas con el criterio conservador XSD↔MT; la validación acepta lo que acepta el XSD)\n";
        }
        $validaciones = $c['validaciones'];
        if ($validaciones === []) {
            $texto .= "  Validaciones: ninguna en el catálogo\n";
        } else {
            $texto .= '  Validaciones (' . count($validaciones) . "):\n";
            foreach ($validaciones as $v) {
                $texto .= '    - ' . $v['codigo'] . ' · ' . $v['id'] . ' (' . Codigo::estado($v['estado']) . ($v['vigente'] ? '' : ', no vigente') . '): '
                  . Formato::texto($v['mensaje']) . "\n";
            }
        }
        return $texto;
    }

    /** @param list<array<string, mixed>> $campos */
    private static function lista(array $campos): string
    {
        $texto = 'Campos encontrados: ' . count($campos) . "\n";
        foreach ($campos as $c) {
            $metodo = $c['setter'] ?? $c['agregador'] ?? $c['getter'];
            $texto .= '  ' . Formato::rellenar((string) ($c['campoMT'] ?? '—'), 8) . $c['elemento'] . ' (en ' . $c['elementoPadre'] . ')'
              . ($c['descripcion'] !== null ? ': ' . Formato::texto($c['descripcion']) : '')
              . ($metodo !== null ? ' — ' . Formato::claseCorta($c['clase']) . '::' . $metodo . '()' : '') . "\n";
        }
        return $texto . "\nPara ver el detalle: pkuatia campo <ID del MT>, o pkuatia campo <elemento> --padre=<elemento padre>.\n";
    }
}
