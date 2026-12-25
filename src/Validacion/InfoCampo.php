<?php

namespace IonysDev\Pkuatia\Validacion;

/**
 * Un campo del DE o del sobre de eventos tal como lo modela PKuatia: el elemento (o atributo) del XSD, su ID del Manual
 * Técnico, y la clase de src/Core/Fields, la propiedad, el setter y el getter que lo representan. Lo devuelve
 * CatalogoCampos (src/Resources/codigos/campos.php). Inmutable. Nuevo en 0.3.2 (Fase E, paso E3).
 *
 * La longitud, la ocurrencia y la descripción salen del comentario de la propiedad, que el generador controla contra el
 * XSD de producción y el MT con sus Notas Técnicas (tools/generar-catalogo-campos.php). Longitud y ocurrencia siguen el
 * criterio conservador (regla de Abilio del 20/12/2026): si el XSD y el MT difieren, la restricción que cumple los dos a
 * la vez; por eso getLongitud(), getOcurrencia(), esObligatorio() y esLista() pueden ser más estrictos que el XSD. Lo que
 * declara el XSD, que es lo que acepta la validación, es getOcurrenciaXsd() (y la declaración de cita()).
 */
final class InfoCampo
{
    private function __construct(
        private readonly ?string $campoMT,
        private readonly ?string $fuenteCampoMT,
        private readonly string $elemento,
        private readonly ?string $padre,
        private readonly string $elementoPadre,
        private readonly string $documento,
        private readonly string $cita,
        private readonly string $ocurrenciaXsd,
        private readonly string $contenedor,
        private readonly string $clase,
        private readonly string $propiedad,
        private readonly ?string $tipo,
        private readonly ?string $setter,
        private readonly ?string $getter,
        private readonly ?string $agregador,
        private readonly ?string $enum,
        private readonly ?string $metodoBuilder,
        private readonly ?string $longitud,
        private readonly ?string $ocurrencia,
        private readonly ?string $descripcion,
        private readonly bool $sigueReglaDeNombres,
        private readonly ?string $excepcion,
    ) {
    }

    /**
     * Arma el campo desde una entrada de 'campos' de src/Resources/codigos/campos.php y, si la tiene, el detalle de su
     * entrada en 'excepciones'.
     *
     * @internal Lo usa CatalogoCampos; para obtener campos, usar CatalogoCampos.
     */
    public static function desdeCatalogo(array $entrada, ?string $excepcion = null): self
    {
        return new self(
            $entrada['campoMT'],
            $entrada['fuenteCampoMT'],
            $entrada['elemento'],
            $entrada['padre'],
            $entrada['elementoPadre'],
            $entrada['documento'],
            $entrada['xsd'],
            $entrada['ocurrenciaXsd'],
            $entrada['contenedor'],
            $entrada['clase'],
            $entrada['propiedad'],
            $entrada['tipo'],
            $entrada['setter'],
            $entrada['getter'],
            $entrada['agregador'],
            $entrada['enum'],
            $entrada['metodoBuilder'],
            $entrada['longitud'],
            $entrada['ocurrencia'],
            $entrada['descripcion'],
            $entrada['regla'],
            $excepcion,
        );
    }

    /** ID del Manual Técnico (p. ej. "E701"), o null si ninguna fuente lo da. */
    public function getCampoMT(): ?string
    {
        return $this->campoMT;
    }

    /**
     * De dónde sale el ID: "elementos-de" o "elementos-evento" (los catálogos del XSD), o "comentario" cuando ekuat-ia no
     * transcribe esa tabla del MT y el ID lo da el comentario de la propiedad.
     */
    public function getFuenteCampoMT(): ?string
    {
        return $this->fuenteCampoMT;
    }

    /** Nombre del elemento o del atributo en el XML (p. ej. "dCodInt", "Id"). */
    public function getElemento(): string
    {
        return $this->elemento;
    }

    /** Tipo complejo del XSD que declara el elemento (p. ej. "tgCamItem"), o el elemento padre si su tipo es en línea. */
    public function getPadre(): ?string
    {
        return $this->padre;
    }

    /** Elemento del XML que lo contiene (p. ej. "gCamItem", "rGeVeCan"). */
    public function getElementoPadre(): string
    {
        return $this->elementoPadre;
    }

    /** "de" (DE_v150.xsd) o "evento" (sobre de eventos, Evento_v150.xsd). */
    public function getDocumento(): string
    {
        return $this->documento;
    }

    /** Cita de la declaración en el XSD de producción: "DE_v150.xsd:868", "Evento_v150.xsd:59". */
    public function cita(): string
    {
        return $this->cita;
    }

    /**
     * Ocurrencia tal como la declara el XSD de producción (minOccurs-maxOccurs: "1-1", "0-1", "1-n"…), sin el criterio
     * conservador: lo que acepta la validación contra el XSD. La documentada es getOcurrencia().
     */
    public function getOcurrenciaXsd(): string
    {
        return $this->ocurrenciaXsd;
    }

    /** "sequence", "choice", "all" o "atributo". */
    public function getContenedor(): string
    {
        return $this->contenedor;
    }

    /** Clase de src/Core/Fields que lo representa (nombre completo). */
    public function getClase(): string
    {
        return $this->clase;
    }

    /** Nombre de la propiedad (puede diferir del elemento en mayúsculas: DE::$gOpeDe para gOpeDE). */
    public function getPropiedad(): string
    {
        return $this->propiedad;
    }

    /** Tipo PHP declarado de la propiedad (p. ej. "string", "?int", "array"), o null si no declara tipo. */
    public function getTipo(): ?string
    {
        return $this->tipo;
    }

    /** Método que asigna la propiedad (p. ej. "setDCodInt"), o null si no hay. */
    public function getSetter(): ?string
    {
        return $this->setter;
    }

    /** Método que devuelve el valor que se serializa (p. ej. "getDCodInt"), o null si no hay. */
    public function getGetter(): ?string
    {
        return $this->getter;
    }

    /** Método que agrega un elemento a una lista (p. ej. "addActEco" para gActEco), o null. */
    public function getAgregador(): ?string
    {
        return $this->agregador;
    }

    /** Enum de src/Core/Constants que acepta el setter (o el agregador), o null. */
    public function getEnum(): ?string
    {
        return $this->enum;
    }

    /** Método de los builders (Factura, NotaDeCredito…) que informa el campo, según campos-metodos.php, o null. */
    public function getMetodoBuilder(): ?string
    {
        return $this->metodoBuilder;
    }

    /**
     * Longitud documentada con el criterio conservador XSD↔MT (p. ej. "1-20", "1-15p(0-8)"): la intersección de la del
     * XSD y la del MT. Puede ser más estricta que el XSD (E713: 4-30 contra 4-50) y dejar afuera literales de una
     * enumeración del XSD (el catálogo los lista en 'literalesFueraDeLongitud'). Null en los grupos.
     */
    public function getLongitud(): ?string
    {
        return $this->longitud;
    }

    /**
     * Ocurrencia documentada con el criterio conservador XSD↔MT ("1-1", "0-11"…): obligatoria si el XSD o el MT la exige
     * y con el máximo menor de los dos (GET013: 1-1 aunque el XSD diga 0-1). En un xs:choice el mínimo es el del MT.
     * La del XSD, sin el criterio, es getOcurrenciaXsd().
     */
    public function getOcurrencia(): ?string
    {
        return $this->ocurrencia;
    }

    public function getDescripcion(): ?string
    {
        return $this->descripcion;
    }

    /**
     * True si propiedad, setter y getter siguen la regla de nombres sobre el elemento: dXxx → $dXxx, setDXxx(),
     * getDXxx(). Las excepciones las lista CatalogoCampos::excepcionesDeNombres().
     */
    public function sigueReglaDeNombres(): bool
    {
        return $this->sigueReglaDeNombres;
    }

    /** Por qué el campo no sigue la regla de nombres, o null si la sigue. */
    public function getExcepcion(): ?string
    {
        return $this->excepcion;
    }

    /**
     * True si la ocurrencia documentada (getOcurrencia(), criterio conservador; sin ella, la del XSD) lo exige dentro de
     * su grupo y no es una opción de un xs:choice. Puede ser true aunque el XSD lo admita ausente (GET013, GET025): para
     * lo que exige el XSD, getOcurrenciaXsd().
     */
    public function esObligatorio(): bool
    {
        return (int) ($this->ocurrencia ?? $this->ocurrenciaXsd) >= 1 && $this->contenedor !== 'choice';
    }

    /** True si la ocurrencia documentada (criterio conservador; sin ella, la del XSD) admite más de una. */
    public function esLista(): bool
    {
        $ocurrencia = $this->ocurrencia ?? $this->ocurrenciaXsd;
        $max = substr($ocurrencia, (int) strpos($ocurrencia, '-') + 1);
        return $max === 'n' || (int) $max > 1;
    }

    /** True si es un atributo del XSD (Id de DE, A002) y no un elemento. */
    public function esAtributo(): bool
    {
        return $this->contenedor === 'atributo';
    }
}
