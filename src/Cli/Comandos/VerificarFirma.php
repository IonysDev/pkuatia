<?php

namespace IonysDev\Pkuatia\Cli\Comandos;

use DateTimeInterface;
use IonysDev\Pkuatia\Cli\Aplicacion;
use IonysDev\Pkuatia\Cli\Argumentos;
use IonysDev\Pkuatia\Cli\Comando;
use IonysDev\Pkuatia\Cli\DocumentoXml;
use IonysDev\Pkuatia\Cli\ErrorDeUso;
use IonysDev\Pkuatia\Cli\Formato;
use IonysDev\Pkuatia\Cli\Salida;
use IonysDev\Pkuatia\Cli\XmlMalFormado;
use IonysDev\Pkuatia\Validacion\CertificadoFirma;
use IonysDev\Pkuatia\Validacion\InfoFirma;
use IonysDev\Pkuatia\Validacion\VerificadorFirma;

/**
 * pkuatia verificar-firma <xml>: la firma XMLDSig de un rDE o de cada evento de un sobre (VerificadorFirma, MT §9 y
 * NT-016): digest, SignatureValue, algoritmos del estándar y certificado (vigencia a la fecha de firma). Solo con el
 * certificado que trae el XML: no consulta la cadena de confianza ni la revocación. Nuevo en 0.3.2 (Fase E, E5).
 *
 * @internal Ver Comando.
 */
final class VerificarFirma implements Comando
{
    public function nombre(): string
    {
        return 'verificar-firma';
    }

    public function uso(): string
    {
        return 'verificar-firma <xml> [--json]';
    }

    public function resumen(): string
    {
        return 'Verifica la firma de un rDE o de cada evento de un sobre: digest, firma, algoritmos y certificado.';
    }

    public function descripcion(): string
    {
        return <<<'TXT'
            Verifica la firma XMLDSig de un rDE o de cada evento de un sobre (también dentro del sobre SOAP de rEnviDe o
            rEnviEventoDe), sin red y solo con el certificado que trae el XML (KeyInfo):
              - el digest del contenido firmado y el SignatureValue;
              - los algoritmos del estándar del SIFEN (RSA-SHA256, SHA-256, C14N exclusiva; MT §9 y NT-016);
              - el certificado (sujeto, emisor, RUC, número de serie) y su vigencia a la fecha de firma (dFecFirma).
            No consulta la cadena de confianza ni la revocación del certificado.

            Opciones:
              --json  Salida en JSON: valida, firmas (una por Signature) y errores.

            Código de salida: 0 firma válida, 1 firma inválida o ausente, 2 uso incorrecto o archivo ilegible.

            Ejemplos:
              pkuatia verificar-firma factura-firmada.xml
              pkuatia verificar-firma sobre-eventos.xml --json
            TXT;
    }

    public function opciones(): array
    {
        return [];
    }

    public function ejecutar(Argumentos $argumentos, $entrada): Salida
    {
        $archivo = $argumentos->archivo($this->nombre());
        $xml = DocumentoXml::leer($archivo, $entrada);
        try {
            $documento = DocumentoXml::detectar($xml);
            if ($documento->tipo === DocumentoXml::RESPUESTA) {
                throw new ErrorDeUso('El XML es una ' . $documento->descripcion() . ', que no lleva firma: verificar-firma recibe un rDE o un sobre de eventos.');
            }
            $tipo = $documento->tipo;
            $detalle = $documento->descripcion();
            $resultado = VerificadorFirma::verificar($documento->xml);
        } catch (XmlMalFormado) {
            // VerificadorFirma informa el XML mal formado con el código del SIFEN.
            $tipo = null;
            $detalle = 'XML mal formado';
            $resultado = VerificadorFirma::verificar($xml);
        }

        $firmas = array_map([self::class, 'firma'], $resultado->getFirmas());
        $errores = array_map([Formato::class, 'error'], $resultado->getErrores());
        $valida = $resultado->esValida();
        $datos = [
          'comando' => $this->nombre(),
          'archivo' => $archivo,
          'tipo' => $tipo,
          'documento' => $detalle,
          'valida' => $valida,
          'firmas' => $firmas,
          'errores' => $errores,
        ];

        $texto = 'Archivo: ' . ($archivo === '-' ? '(entrada estándar)' : $archivo) . "\n"
          . "Documento: $detalle\n"
          . 'Firmas: ' . count($firmas) . "\n";
        foreach ($firmas as $i => $firma) {
            $texto .= self::textoFirma($i + 1, $firma);
        }
        $texto .= Formato::secciones($errores)
          . "\nResultado: " . ($valida ? 'firma válida' : 'firma inválida')
          . ($errores !== [] ? ' (' . Formato::cantidad(count($errores), 'error', 'errores') . ')' : '') . ".\n";
        return new Salida($valida ? Aplicacion::SIN_ERRORES : Aplicacion::CON_ERRORES, $datos, $texto);
    }

    /** @return array<string, mixed> */
    private static function firma(InfoFirma $firma): array
    {
        return [
          'referencia' => $firma->referenciaUri,
          'valida' => $firma->esValida(),
          'digestValido' => $firma->digestValido,
          'firmaValida' => $firma->firmaValida,
          'cumpleEstandar' => $firma->cumpleEstandar,
          'fechaFirma' => Formato::valor($firma->fechaFirma),
          'certificadoVigenteAlFirmar' => $firma->certificadoVigenteAlFirmar,
          'certificado' => $firma->certificado !== null ? self::certificado($firma->certificado) : null,
          'algoritmos' => $firma->algoritmos,
          'observaciones' => $firma->observaciones,
        ];
    }

    /** @return array<string, mixed> */
    private static function certificado(CertificadoFirma $c): array
    {
        return [
          'sujeto' => $c->sujeto,
          'emisor' => $c->emisor,
          'ruc' => $c->ruc,
          'serialNumber' => $c->serialNumber,
          'numeroSerie' => $c->numeroSerie,
          'validoDesde' => $c->validoDesde->format(DateTimeInterface::ATOM),
          'validoHasta' => $c->validoHasta->format(DateTimeInterface::ATOM),
        ];
    }

    /** @param array<string, mixed> $f Una fila de firma(). */
    private static function textoFirma(int $numero, array $f): string
    {
        $bien = static fn (?bool $ok, string $si, string $no): string => $ok === null ? '—' : ($ok ? $si : $no);
        $texto = "\nFirma $numero (referencia {$f['referencia']}): " . ($f['valida'] ? 'válida' : 'inválida') . "\n"
          . '  Digest: ' . $bien($f['digestValido'], 'correcto', 'no coincide') . "\n"
          . '  SignatureValue: ' . $bien($f['firmaValida'], 'correcto', 'no verifica') . "\n"
          . '  Estándar del SIFEN: ' . $bien($f['cumpleEstandar'], 'cumple', 'no cumple') . "\n"
          . '  Fecha de firma: ' . Formato::texto($f['fechaFirma']) . "\n";
        $c = $f['certificado'];
        if (is_array($c)) {
            $texto .= '  Certificado: ' . $c['sujeto'] . "\n"
              . '    Emisor: ' . $c['emisor'] . "\n"
              . '    RUC: ' . Formato::texto($c['ruc']) . "\n"
              . '    Número de serie: ' . $c['numeroSerie'] . "\n"
              . '    Vigencia: ' . $c['validoDesde'] . ' a ' . $c['validoHasta'] . "\n"
              . '    Vigente al firmar: ' . Formato::texto($f['certificadoVigenteAlFirmar']) . "\n";
        } else {
            $texto .= "  Certificado: no se pudo leer\n";
        }
        $algoritmos = [];
        foreach (['firma' => 'firma', 'digest' => 'digest', 'canonicalizacion' => 'canonicalización', 'transforms' => 'transforms'] as $clave => $etiqueta) {
            $valor = $f['algoritmos'][$clave] ?? null;
            $uris = is_array($valor) ? $valor : ($valor !== null ? [$valor] : []);
            if ($uris !== []) {
                $algoritmos[] = $etiqueta . ' ' . implode(', ', array_map(static fn ($u): string => Formato::algoritmo((string) $u), $uris));
            }
        }
        if ($algoritmos !== []) {
            $texto .= '  Algoritmos: ' . implode(' · ', $algoritmos) . "\n";
        }
        foreach ($f['observaciones'] as $observacion) {
            $texto .= '  Observación: ' . Formato::texto($observacion) . "\n";
        }
        return $texto;
    }
}
