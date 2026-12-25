<?php

namespace IonysDev\Pkuatia\Validacion\Reglas\Eventos;

use DateTime;
use IonysDev\Pkuatia\Core\Fields\Request\Event\GDE\REve;
use IonysDev\Pkuatia\DataMappings\DepartamentoMapping;
use IonysDev\Pkuatia\DataMappings\PyGeoCodesMapping;
use IonysDev\Pkuatia\Utils\RucUtils;
use IonysDev\Pkuatia\Validacion\ResultadoValidacion;

/**
 * Actualización de datos del transporte (rGeVeTr, MT §11.6.7): campos requeridos según el motivo (dMotEv: 1 local de
 * entrega, 2 chofer, 3 transportista, 4 vehículo), relación departamento-distrito-ciudad (4300, PyGeoCodes como 2203 del
 * DE), descripciones requeridas y que correspondan al código (4302-4308, 4322/4323, 4326/4327, 4329/4330), RUC, DV y
 * documento del transportista según su naturaleza (4314, 4317, 4318, 4320, 4321, 4324) y número del vehículo según el
 * tipo de identificación (4334, 4335).
 *
 * Descripciones: el objeto armado en código no las guarda (no hay setter) y toDOMElement() las deriva del código con
 * DepartamentoMapping, PyGeoCodesMapping y las tablas del XSD; el leído de un XML trae las del XML. La descripción que
 * se valida es la asignada, si la hay, y si no la derivada: un código sin descripción conocida da la de "requerida".
 *
 * Solapamiento con RGeVeTr::validar(), que toDOMElement() llama y que no cambia: lanza ValidacionException, sin código
 * del SIFEN, si falta un campo del motivo (4301, 4306, 4309-4314, 4319, 4320, 4324, 4325, 4328, 4331-4335 aquí; allá
 * solo dentro del motivo, y el documento del transportista por la naturaleza y no por el tipo informado), si el motivo
 * no es 1-4 o si la matrícula no tiene 6 caracteres (tdNroMatVeh, XSD), y exige además el DV del transportista
 * contribuyente, que el MT no pide con código propio (4318 solo controla que corresponda al RUC). Este validador informa
 * todos los códigos juntos y sin serializar. No verificables: el RUC del transportista en Marangatu (4315, 4316; solo si
 * hay RUC o el transportista es contribuyente) y que el CDC esté aprobado (4336). Fase E, E4.
 */
final class ReglasDeActualizacionDeTransporte extends ConjuntoDeReglasDeEvento
{
    public const EVENTO = 'rGeVeTr';

    public const VERIFICABLES = ['4300', '4301', '4302', '4303', '4304', '4305', '4306', '4307', '4308', '4309', '4310', '4311', '4312', '4313',
      '4314', '4317', '4318', '4319', '4320', '4321', '4322', '4323', '4324', '4325', '4326', '4327', '4328', '4329', '4330', '4331', '4332',
      '4333', '4334', '4335'];

    public const NO_VERIFICABLES = [
      '4315' => 'Depende del registro de contribuyentes del SIFEN (Marangatu): que el RUC del transportista exista.',
      '4316' => 'Depende del estado del RUC del transportista en Marangatu.',
      '4336' => 'Depende de que el CDC esté aprobado en el SIFEN.',
    ];

    /** tdDtipDoc (DE_Types_v150.xsd:684-696), las de RGeVeTr::getDDTipIDTrans(). */
    private const TIPOS_DE_DOCUMENTO = [1 => 'Cédula paraguaya', 2 => 'Pasaporte', 3 => 'Cédula extranjera', 4 => 'Carnet de residencia'];
    /** Las de RGeVeTr::getDDesTipTrans() (tdDesTipTrans solo fija la longitud, 6-7). */
    private const TIPOS_DE_TRANSPORTE = [1 => 'Propio', 2 => 'Tercero'];
    /** tdDesModTrans (DE_Types_v150.xsd:2081-2093), las de RGeVeTr::getDDesModTrans(). */
    private const MODALIDADES = [1 => 'Terrestre', 2 => 'Fluvial', 3 => 'Aéreo', 4 => 'Multimodal'];

    protected static function verificar(REve $rEve, object $evento, ResultadoValidacion $r, DateTime $ahora, string $rutaEve, string $rutaEvento): void
    {
        $motivo = self::entero($evento, 'dMotEv');
        self::localDeEntrega($r, $evento, $motivo, $rutaEvento);

        // Chofer (motivo 2)
        self::regla($r, $motivo === 2 && self::texto($evento, 'dNomChof') === null, '4311', 'dNomChof', $rutaEvento, null, 'dMotEv = 2 (cambio del chofer).');
        self::regla($r, $motivo === 2 && self::texto($evento, 'dNumIDChof') === null, '4312', 'dNumIDChof', $rutaEvento, null, 'dMotEv = 2 (cambio del chofer).');

        self::transportista($r, $evento, $motivo, $rutaEvento);
        self::vehiculo($r, $evento, $motivo, $rutaEvento);
    }

    /** 4315 y 4316 (RUC del transportista en Marangatu) solo cuando hay RUC o el transportista es contribuyente. */
    protected static function aplicaNoVerificable(string $codigo, object $evento): bool
    {
        if ($codigo === '4315' || $codigo === '4316') {
            return self::texto($evento, 'dRucTrans') !== null || self::entero($evento, 'iNatTrans') === 1;
        }
        return true;
    }

    private static function localDeEntrega(ResultadoValidacion $r, object $evento, ?int $motivo, string $ruta): void
    {
        $departamento = self::entero($evento, 'cDepEnt');
        $distrito = self::entero($evento, 'cDisEnt');
        $ciudad = self::entero($evento, 'cCiuEnt');
        $porMotivo = 'dMotEv = 1 (cambio del local de la entrega).';
        self::regla($r, $departamento !== null && $ciudad !== null && !PyGeoCodesMapping::estanRelacionados($departamento, $distrito, $ciudad), '4300', 'cDepEnt', $ruta,
            "$departamento/" . ($distrito ?? '-') . "/$ciudad", 'Códigos de PyGeoCodes.xml (departamento, distrito y ciudad de una misma fila).');
        self::regla($r, $motivo === 1 && $departamento === null, '4301', 'cDepEnt', $ruta, null, $porMotivo);
        self::descripcion($r, $evento, $departamento, $departamento !== null ? DepartamentoMapping::getDepName((string) $departamento) : null, 'dDesDepEnt', '4302', '4303', $ruta);
        self::descripcion($r, $evento, $distrito, $distrito !== null ? PyGeoCodesMapping::getDistName((string) $distrito) : null, 'dDesDisEnt', '4304', '4305', $ruta);
        self::regla($r, $motivo === 1 && $ciudad === null, '4306', 'cCiuEnt', $ruta, null, $porMotivo);
        self::descripcion($r, $evento, $ciudad, $ciudad !== null ? PyGeoCodesMapping::getCiudName((string) $ciudad) : null, 'dDesCiuEnt', '4307', '4308', $ruta);
        self::regla($r, $motivo === 1 && self::texto($evento, 'dDirEnt') === null, '4309', 'dDirEnt', $ruta, null, $porMotivo);
        self::regla($r, $motivo === 1 && !self::informado($evento, 'dNumCas'), '4310', 'dNumCas', $ruta, null, $porMotivo);
    }

    private static function transportista(ResultadoValidacion $r, object $evento, ?int $motivo, string $ruta): void
    {
        $naturaleza = self::entero($evento, 'iNatTrans');
        $ruc = self::texto($evento, 'dRucTrans');
        $dv = self::entero($evento, 'dDVTrans');
        $tipoDocumento = self::entero($evento, 'iTipIDTrans');
        $porMotivo = 'dMotEv = 3 (cambio del transportista).';
        self::regla($r, $motivo === 3 && $naturaleza === null, '4313', 'iNatTrans', $ruta, null, $porMotivo);
        self::regla($r, $naturaleza === 1 && $ruc === null, '4314', 'dRucTrans', $ruta, null, 'iNatTrans = 1 (contribuyente).');
        self::regla($r, $naturaleza !== null && $naturaleza !== 1 && $ruc !== null, '4317', 'dRucTrans', $ruta, $ruc, "iNatTrans = $naturaleza (no contribuyente).");
        if ($ruc !== null && $dv !== null) {
            $calculado = RucUtils::CalcDV($ruc);
            self::regla($r, $calculado !== $dv, '4318', 'dDVTrans', $ruta, $dv, "El dígito verificador calculado para $ruc es $calculado.");
        }
        self::regla($r, $motivo === 3 && self::texto($evento, 'dNomTrans') === null, '4319', 'dNomTrans', $ruta, null, $porMotivo);
        self::regla($r, $naturaleza === 2 && $tipoDocumento === null, '4320', 'iTipIDTrans', $ruta, null, 'iNatTrans = 2 (no contribuyente).');
        self::regla($r, $naturaleza === 1 && $tipoDocumento !== null, '4321', 'iTipIDTrans', $ruta, $tipoDocumento, 'iNatTrans = 1 (contribuyente): se identifica con el RUC.');
        self::descripcion($r, $evento, $tipoDocumento, $tipoDocumento !== null ? (self::TIPOS_DE_DOCUMENTO[$tipoDocumento] ?? null) : null, 'dDTipIDTrans', '4322', '4323', $ruta);
        self::regla($r, $tipoDocumento !== null && self::texto($evento, 'dNumIDTrans') === null, '4324', 'dNumIDTrans', $ruta, null, "iTipIDTrans = $tipoDocumento.");
    }

    private static function vehiculo(ResultadoValidacion $r, object $evento, ?int $motivo, string $ruta): void
    {
        $tipo = self::entero($evento, 'iTipTrans');
        $modalidad = self::entero($evento, 'iModTrans');
        $identificacion = self::entero($evento, 'dTipIdenVeh');
        $porMotivo = 'dMotEv = 4 (cambio de vehículo).';
        self::regla($r, $motivo === 4 && $tipo === null, '4325', 'iTipTrans', $ruta, null, $porMotivo);
        self::descripcion($r, $evento, $tipo, $tipo !== null ? (self::TIPOS_DE_TRANSPORTE[$tipo] ?? null) : null, 'dDesTipTrans', '4326', '4327', $ruta);
        self::regla($r, $motivo === 4 && $modalidad === null, '4328', 'iModTrans', $ruta, null, $porMotivo);
        self::descripcion($r, $evento, $modalidad, $modalidad !== null ? (self::MODALIDADES[$modalidad] ?? null) : null, 'dDesModTrans', '4329', '4330', $ruta);
        self::regla($r, $motivo === 4 && self::texto($evento, 'dTiVehTras') === null, '4331', 'dTiVehTras', $ruta, null, $porMotivo);
        self::regla($r, $motivo === 4 && self::texto($evento, 'dMarVeh') === null, '4332', 'dMarVeh', $ruta, null, $porMotivo);
        self::regla($r, $motivo === 4 && $identificacion === null, '4333', 'dTipIdenVeh', $ruta, null, $porMotivo);
        self::regla($r, $identificacion === 1 && self::texto($evento, 'dNroIDVeh') === null, '4334', 'dNroIDVeh', $ruta, null, 'dTipIdenVeh = 1 (número de identificación).');
        self::regla($r, $identificacion === 2 && self::texto($evento, 'dNroMatVeh') === null, '4335', 'dNroMatVeh', $ruta, null, 'dTipIdenVeh = 2 (matrícula).');
    }

    /**
     * Descripción de un código: requerida cuando hay código, y que corresponda a él. La que se valida es la asignada en
     * la propiedad (evento leído de un XML) o, si no hay, la que PKuatia deriva al serializar ($esperada).
     */
    private static function descripcion(ResultadoValidacion $r, object $evento, ?int $codigo, ?string $esperada, string $propiedad, string $codigoRequerida, string $codigoNoCorresponde, string $ruta): void
    {
        if ($codigo === null) {
            return;
        }
        $informada = self::texto($evento, $propiedad);
        $efectiva = self::v($evento, $propiedad) !== null ? $informada : $esperada;
        $cual = $esperada !== null ? "Para el código $codigo es \"$esperada\"." : "El código $codigo no tiene descripción conocida.";
        self::regla($r, $efectiva === null, $codigoRequerida, $propiedad, $ruta, null, $cual);
        self::regla($r, $informada !== null && $esperada !== null && $informada !== $esperada, $codigoNoCorresponde, $propiedad, $ruta, $informada, $cual);
    }
}
