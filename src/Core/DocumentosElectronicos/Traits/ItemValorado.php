<?php

namespace IonysDev\Pkuatia\Core\DocumentosElectronicos\Traits;

use BCMathExtended\BC;
use IonysDev\Pkuatia\Core\Constants\CamIVAAfecIVA;
use IonysDev\Pkuatia\Core\Constants\CamIVATasaIVA;
use IonysDev\Pkuatia\Core\Constants\OpeComCondTipCam;
use IonysDev\Pkuatia\Core\Constants\OpeComTipImp;
use IonysDev\Pkuatia\Core\Constants\TimbTiDE;
use IonysDev\Pkuatia\Core\Fields\DE\E\GCamItem;
use IonysDev\Pkuatia\Core\Fields\DE\E\GCamIVA;
use IonysDev\Pkuatia\Core\Fields\DE\E\GRasMerc;
use IonysDev\Pkuatia\Core\Fields\DE\E\GValorItem;
use IonysDev\Pkuatia\Core\Fields\DE\E\GValorRestaItem;
use IonysDev\Pkuatia\Core\Fields\DE\E\GVehNuevo;
use IonysDev\Pkuatia\Core\Fields\DE\F\GTotSub;
use DateTime;
use IonysDev\Pkuatia\Core\Exceptions\CampoInvalidoException;
use IonysDev\Pkuatia\Core\Exceptions\ValidacionException;

trait ItemValorado
{
    /**
     * E700 - Lista de ítems con valor del documento electrónico.
     */
    public $items = [];

    /**
     * F001 - Campos de subtotales y totales
     */
    public GTotSub $gTotSub;

    // Valores de los setters obsoletos de ítem (setNroLote(), setNroSerie(), etc.). Se siguen guardando, pero no llegan
    // al documento: cada dato se informa con el parámetro del mismo nombre de addItem(). Hasta 0.2.0 no estaban
    // declaradas y cada setter creaba una propiedad dinámica (aviso en PHP 8.2+, error en PHP 9; PK-34).
    /** @deprecated 0.2.1 Usar el parámetro $esTipoCambioPorItem de addItem(). */
    public ?bool $esTipoCambioPorItem = null;
    /** @deprecated 0.2.1 Usar el parámetro $tipoDeCambioItem de addItem(). */
    public ?string $tipoDeCambioItem = null;
    /** @deprecated 0.2.1 Usar el parámetro $nroLote de addItem(). */
    public ?string $nroLote = null;
    /** @deprecated 0.2.1 Usar el parámetro $fechaVencimiento de addItem(). */
    public ?DateTime $fechaVencimiento = null;
    /** @deprecated 0.2.1 Usar el parámetro $nroSerie de addItem(). */
    public ?string $nroSerie = null;
    /** @deprecated 0.2.1 Usar el parámetro $nroPedido de addItem(). */
    public ?string $nroPedido = null;
    /** @deprecated 0.2.1 Usar el parámetro $infoEmisor de addItem(). */
    public ?string $infoEmisor = null;
    /** @deprecated 0.2.1 Usar el parámetro $cdcFacturaAnticipo de addItem(). */
    public ?string $cdcFacturaAnticipo = null;
    /** @deprecated 0.2.1 Usar el parámetro $partidaArancelaria de addItem(). */
    public ?int $partidaArancelaria = null;
    /** @deprecated 0.2.1 Usar el parámetro $ncmMercosur de addItem(). */
    public ?int $ncmMercosur = null;
    /** @deprecated 0.2.1 Usar el parámetro $codPaisOrigen de addItem(). */
    public ?string $codPaisOrigen = null;
    /** @deprecated 0.2.1 Usar el parámetro $dncpCodigoGeneral de addItem(). */
    public ?string $dncpCodigoGeneral = null;
    /** @deprecated 0.2.1 Usar el parámetro $dncpCodigoEspecifico de addItem(). */
    public ?string $dncpCodigoEspecifico = null;
    /** @deprecated 0.2.1 Usar el parámetro $dncpCodigoGTINProducto de addItem(). */
    public ?string $dncpCodigoGTINProducto = null;
    /** @deprecated 0.2.1 Usar el parámetro $dncpCodigoGTINPaquete de addItem(). */
    public ?string $dncpCodigoGTINPaquete = null;
    /** @deprecated 0.2.1 Usar el parámetro $detalleVehiculoNuevo de addItem(). */
    public ?GVehNuevo $detalleVehiculoNuevo = null;

    /**
     * Agrega un ítem con valor al documento electrónico.
     *
     * @param String $codigo Código interno del ítem.
     * @param String $descripcion Descripción del ítem.
     * @param int $codUnidadMedida Código de unidad de medida del ítem.
     * @param String|null $cantidad Cantidad del ítem en la unidad de medida especificada, expresado en cadena de texto decimal BCMath. Si no se especifica es obligatorio informar el precio unitario y el total bruto.
     * @param int|null $precisionMoneda Precisión de la moneda, expresada en número de decimales. Si no se especifica se asume que la precisión es 0 (PYG).
     * @param String|null $precioUnit Precio unitario del ítem, expresado en cadena de texto decimal BCMath. Si no se especifica es obligatorio informar la cantidad y el total bruto.
     * @param String|null $totalBruto Total bruto del ítem, expresado en cadena de texto decimal BCMath. Si no se especifica es obligatorio informar la cantidad y el precio unitario.
     * @param CamIVAAfecIVA|int|null $afectIVA Afectación de IVA del ítem (código o caso). Si no se especifica se asume que el ítem no es afectado por el IVA.
     * @param String|null $proporcionGravadaIVA Proporción gravada de IVA del ítem, expresado en cadena de texto decimal BCMath. Si no se especifica se asume que el ítem no es afectado por el IVA.
     * @param CamIVATasaIVA|int|null $tasaDeIVA Tasa de IVA del ítem (código o caso). Si no se especifica se asume que el ítem no es afectado por el IVA.
     * @param bool|null $esTipoCambioPorItem Indica si el tipo de cambio es por ítem. Si no se especifica se asume que el tipo de cambio es por documento.
     * @param String|null $tipoDeCambioItem Tipo de cambio del ítem, expresado en cadena de texto decimal BCMath. Si no se especifica se asume que el tipo de cambio es por documento.
     * @param String|null $descuentoUnitarioParticular Descuento unitario particular del ítem, expresado en cadena de texto decimal BCMath. Si no se especifica se asume que el ítem no tiene descuento particular.
     * @param String|null $descuentoUnitarioGlobal Descuento unitario global del ítem, expresado en cadena de texto decimal BCMath. Si no se especifica se asume que el ítem no tiene descuento global.
     * @param String|null $anticipoUnitarioParticular Anticipo unitario particular del ítem, expresado en cadena de texto decimal BCMath. Si no se especifica se asume que el ítem no tiene anticipo particular.
     * @param String|null $anticipoUnitarioGlobal Anticipo unitario global del ítem, expresado en cadena de texto decimal BCMath. Si no se especifica se asume que el ítem no tiene anticipo global.
     * @param String|null $nroLote Número de lote del ítem (opcional).
     * @param DateTime|null $fechaVencimiento Fecha de vencimiento del ítem (opcional).
     * @param String|null $nroSerie Número de serie del ítem (opcional).
     * @param String|null $nroPedido Número de pedido del ítem (opcional).
     * @param String|null $infoEmisor Información adicional del ítem de interés del emisor (opcional).
     * @param String|null $cdcFacturaAnticipo Código de la factura de anticipo. Es obligatorio cuando exista anticipo particular o global, o cuando el tipo de pago de la factura sea anticipo.
     * @param int|null $partidaArancelaria Código de la partida arancelaria aduanera del ítem (4 dígitos, opcional).
     * @param int|null $ncmMercosur Código del Nomenclador Común del Mercosur del ítem (6 a 8 dígitos, opcional).
     * @param String|null $codPaisOrigen Código ISO3166 del país de origen del ítem (opcional).
     * @param String|null $dncpCodigoGeneral Código general del ítem según el Catálogo de Bienes y Servicios de la DNCP (obligatorio solo cuando receptor es B2G).
     * @param String|null $dncpCodigoEspecifico Código específico del ítem según el Catálogo de Bienes y Servicios de la DNCP (obligatorio solo cuando receptor es B2G).
     * @param String|null $dncpCodigoGTINProducto Código GTIN (código comercial global) de producto registrado en DNCP (opcional cuando receptor es B2G).
     * @param String|null $dncpCodigoGTINPaquete Código GTIN del paquete registrado en DNCP (opcional cuando receptor es B2G).
     * @param GVehNuevo|null $detalleVehiculoNuevo Detalle del vehículo nuevo. Se informa solo en caso de venta de vehiculo automor nuevo.
     *
     * @return GCamItem El ítem agregado (no el documento: la cadena fluida sigue con el documento, no con este retorno).
     */
    public function addItem(
        string $codigo,
        string $descripcion,
        int $codUnidadMedida,
        ?string $cantidad,

        ?int $precisionMoneda,
        ?string $precioUnit,
        ?string $totalBruto,
        CamIVAAfecIVA|int|null $afectIVA,
        ?string $proporcionGravadaIVA,
        CamIVATasaIVA|int|null $tasaDeIVA,

        ?string $descuentoUnitarioParticular = null,
        ?string $descuentoUnitarioGlobal = null,
        ?string $anticipoUnitarioParticular = null,
        ?string $anticipoUnitarioGlobal = null,

        ?bool $esTipoCambioPorItem = null,
        ?string $tipoDeCambioItem = null,

        ?string $nroLote = null,
        ?DateTime $fechaVencimiento = null,
        ?string $nroSerie = null,
        ?string $nroPedido = null,

        ?string $infoEmisor = null,
        ?string $cdcFacturaAnticipo = null,
        ?int $partidaArancelaria = null,
        ?int $ncmMercosur = null,
        ?string $codPaisOrigen = null,
        ?string $dncpCodigoGeneral = null,
        ?string $dncpCodigoEspecifico = null,
        ?string $dncpCodigoGTINProducto = null,
        ?string $dncpCodigoGTINPaquete = null,
        ?GVehNuevo $detalleVehiculoNuevo = null,
    ): GCamItem {

        ////////////////////////////////////////////////////////////////////////////
        // Conversiones de enumeraciones y enteros
        if (is_int($afectIVA)) {
            $afectacionIVA = CamIVAAfecIVA::tryFrom($afectIVA);
        } else {
            $afectacionIVA = $afectIVA;
        }
        if (is_int($tasaDeIVA)) {
            $tasaIVA = CamIVATasaIVA::tryFrom($tasaDeIVA);
        } else {
            $tasaIVA = $tasaDeIVA;
        }
        ////////////////////////////////////////////////////////////////////////////
        // START - GValorItem
        // Calculo de cantidad, precio unitario y total del item según caso
        $cant = '0';
        $pu = '0';
        $totalB = '0';
        // 1. Si se informa cantidad, precio unitario, se calcula el total bruto.
        if ($cantidad && $precioUnit) {
            $cant = $cantidad;
            $pu = $precioUnit;
            $totalB = bcmul($cantidad, $precioUnit, 8);
        }
        // 2. Si se informa cantidad y total bruto, se calcula el precio unitario.
        elseif ($cantidad && $totalBruto) {
            $cant = $cantidad;
            $totalB = $totalBruto;
            $pu = bcdiv($totalBruto, $cantidad, 8);
        }
        // 3. Si se informa precio unitario y total bruto, se calcula la cantidad.
        elseif ($precioUnit && $totalBruto) {
            $pu = $precioUnit;
            $totalB = $totalBruto;
            $cant = bcdiv($totalBruto, $precioUnit, 4);
        }
        $gValorItem = new GValorItem();
        $gValorItem->setDPUniProSer($pu);
        if ($esTipoCambioPorItem) {
            $gValorItem->setDTiCamIt($tipoDeCambioItem);
        }
        $gValorItem->setDTotBruOpeItem($totalB);
        // END - GValorItem
        ////////////////////////////////////////////////////////////////////////////

        ////////////////////////////////////////////////////////////////////////////
        // START - GCamItem
        $gCamItem = new GCamItem();
        $gCamItem->setDCodInt($codigo);
        if ($partidaArancelaria) {
            $gCamItem->setDParAranc($partidaArancelaria);
        }
        if ($ncmMercosur) {
            $gCamItem->setDNCM($ncmMercosur);
        }
        if ($dncpCodigoGeneral) {
            $gCamItem->setDDncpG($dncpCodigoGeneral);
        }
        if ($dncpCodigoEspecifico) {
            $gCamItem->setDDncpE($dncpCodigoEspecifico);
        }
        if ($dncpCodigoGTINProducto) {
            $gCamItem->setDGtin($dncpCodigoGTINProducto);
        }
        if ($dncpCodigoGTINPaquete) {
            $gCamItem->setDGtinPq($dncpCodigoGTINPaquete);
        }
        $gCamItem->setDDesProSer($descripcion);
        $gCamItem->setCUniMed($codUnidadMedida);
        $gCamItem->setDCantProSer($cant);
        if ($codPaisOrigen) {
            $gCamItem->setCPaisOrig($codPaisOrigen);
        }
        if ($infoEmisor) {
            $gCamItem->setDInfItem($infoEmisor);
        }
        if ($cdcFacturaAnticipo) {
            $gCamItem->setDCDCAnticipo($cdcFacturaAnticipo);
        }
        // END - GCamItem
        ////////////////////////////////////////////////////////////////////////////

        ////////////////////////////////////////////////////////////////////////////
        // START - GValorRestaItem
        $totOpeItem = '0';
        $gValorRestaItem = new GValorRestaItem();
        if ($this->gOpeCom->getITImp() != OpeComTipImp::ISC->value && $this->gTimb->getITiDE() != TimbTiDE::Autofactura->value) {
            $puFinal = $pu;
            if ($descuentoUnitarioParticular) {
                $gValorRestaItem->setDDescItem($descuentoUnitarioParticular);
                $gValorRestaItem->setDPorcDesIt(bcdiv(bcmul($descuentoUnitarioParticular, '100', 8), $pu, 8));
                $puFinal = bcsub($puFinal, $descuentoUnitarioParticular, 8);
            }
            if ($descuentoUnitarioGlobal) {
                $gValorRestaItem->setDDescGloItem($descuentoUnitarioGlobal);
                $puFinal = bcsub($puFinal, $descuentoUnitarioGlobal, 8);
            }
            if ($anticipoUnitarioParticular) {
                $gValorRestaItem->setDAntPreUniIt($anticipoUnitarioParticular);
                $puFinal = bcsub($puFinal, $anticipoUnitarioParticular, 8);
            }
            if ($anticipoUnitarioGlobal) {
                $gValorRestaItem->setDAntGloPreUniIt($anticipoUnitarioGlobal);
                $puFinal = bcsub($puFinal, $anticipoUnitarioGlobal, 8);
            }
            $totOpeItem = BC::round(bcmul($puFinal, $cant, $precisionMoneda + 2), $precisionMoneda);
        } elseif ($this->gTimb->getITiDE() == TimbTiDE::Autofactura->value) {
            $totOpeItem = bcmul($pu, $cant, 8);
        }
        $gValorRestaItem->setDTotOpeItem($totOpeItem);
        // EA009 en guaraníes, redondeado al guaraní entero (Q-C8, 0.3.0): hasta 0.2.1 bcmul() sin escala lo truncaba y con
        // fracción cada ítem quedaba hasta 1 Gs por debajo del valor exacto (EA009 = EA008 × E725, validación 1858).
        if ($esTipoCambioPorItem) {
            $gValorRestaItem->setDTotOpeGs(BC::round(bcmul($totOpeItem, $tipoDeCambioItem, 8), 0));
        }
        $gValorItem->setGValorRestaItem($gValorRestaItem);
        $gCamItem->setGValorItem($gValorItem);
        // END - GValorRestaItem
        ////////////////////////////////////////////////////////////////////////////

        ////////////////////////////////////////////////////////////////////////////
        // START - GCamIVA
        if ($this->gOpeCom->getITImp() != OpeComTipImp::ISC->value && $this->gTimb->getITiDE() != TimbTiDE::Autofactura->value && $this->gTimb->getITiDE() != TimbTiDE::NotaDeRemision->value) {
            $gCamIVA = new GCamIVA();
            $gCamIVA->setIAfecIVA($afectacionIVA);
            $gCamIVA->setDPropIVA($proporcionGravadaIVA);
            $gCamIVA->setDTasaIVA($tasaIVA);
            // E735 y E736
            if ($afectacionIVA == CamIVAAfecIVA::Exento || $afectacionIVA == CamIVAAfecIVA::Exonerado) {
                $gCamIVA->setDBasGravIVA('0');
                $gCamIVA->setDLiqIVAItem('0');
            } else {
                $baseGravada = bcmul(bcmul(100, $totOpeItem, 10), $proporcionGravadaIVA, 10);
                $baseGravada = bcdiv($baseGravada, bcadd(10000, bcmul($tasaIVA->value, $proporcionGravadaIVA, 10), 10), 10);
                $gCamIVA->setDBasGravIVA(BC::round($baseGravada, 8));
                $gCamIVA->setDLiqIVAItem(BC::round(bcmul($baseGravada, bcdiv(strval($tasaIVA->value), 100, 10), 10), 8));
            }
            // E737 (ver NT13)
            if ($afectacionIVA == CamIVAAfecIVA::GravadoParcial) {
                $dBasExe = bcmul(bcmul(100, $totOpeItem, 10), bcsub(100, $proporcionGravadaIVA, 10), 10);
                $dBasExe = bcdiv($dBasExe, bcadd(10000, bcmul($tasaIVA->value, $proporcionGravadaIVA, 10), 10), 10);
                $gCamIVA->setDBasExe(BC::round($dBasExe, 8));

            } else {
                $gCamIVA->setDBasExe('0');
            }
            $gCamItem->setGCamIVA($gCamIVA);
        }
        // END - GCamIVA
        ////////////////////////////////////////////////////////////////////////////

        ////////////////////////////////////////////////////////////////////////////
        // START - GRasMerc
        if ($nroLote || $fechaVencimiento || $nroSerie || $nroPedido) {
            $gRasMerc = new GRasMerc();
            if ($nroLote) {
                $gRasMerc->setDNumLote($nroLote);
            }
            if ($fechaVencimiento) {
                $gRasMerc->setDVencMerc($fechaVencimiento);
            }
            if ($nroSerie) {
                $gRasMerc->setDNSerie($nroSerie);
            }
            if ($nroPedido) {
                $gRasMerc->setDNumPedi($nroPedido);
            }
            $gCamItem->setGRasMerc($gRasMerc);
        }
        // END - GRasMerc
        ////////////////////////////////////////////////////////////////////////////

        ////////////////////////////////////////////////////////////////////////////
        // START - GVehNuevo
        if ($detalleVehiculoNuevo) {
            $gCamItem->setGVehNuevo($detalleVehiculoNuevo);
        }
        // END - GVehNuevo
        ////////////////////////////////////////////////////////////////////////////

        $this->items[] = $gCamItem;
        return $this->items[count($this->items) - 1];
    }

    /**
     * Calcula los subtotales y totales del documento electrónico.
     *
     * @param bool $redondeoSedeco Indica si se debe redondear el total de operación según las reglas de redondeo de la SEDECO (opcional, por defecto FALSO).
     * @param String $comision Comisión (IVA 10% incluido) de la operación comercial, expresado en cadena de texto decimal BCMath (opcional, por defecto NULL).
     * @param String|null $redondeo Redondeo explícito de la operación (F013), expresado en cadena de texto decimal BCMath de hasta 4 decimales (opcional, por defecto NULL). Si se informa, se usa tal cual como F013, no se calculan F036/F037 y F014 = F008 - F013 + comisión con la precisión indicada. Excluyente con $redondeoSedeco.
     *
     * @return GTotSub
     *
     * @throws \InvalidArgumentException Si se informan $redondeo y $redondeoSedeco a la vez.
     */
    public function calcTotSub(int $precisionMoneda = 0, bool $redondeoSedeco = false, ?string $comision = null, ?string $redondeo = null): GTotSub
    {
        if ($redondeoSedeco && $redondeo !== null) {
            throw new ValidacionException('[ItemValorado] calcTotSub: los parámetros $redondeo y $redondeoSedeco son excluyentes.');
        }
        $sumaSubtBruto = '0';
        if (!isset($this->gTimb) || $this->gTimb->getITiDE() == TimbTiDE::NotaDeRemision->value) {
            // Hasta 0.3.0 asignaba null a GTotSub $gTotSub y terminaba en TypeError (Fase D, D10). Los totales F001
            // exigen el tipo de documento (C002) y una NR no lleva gTotSub.
            throw new ValidacionException('[ItemValorado] calcTotSub() requiere el timbrado del documento (setTimbrado()) y no aplica a una nota de remisión.');
        } else {
            $this->gTotSub = new GTotSub();

            foreach ($this->items as $item) {
                // F009
                $this->gTotSub->setDTotDesc(bcadd($this->gTotSub->getDTotDesc(), bcmul($item->getGValorItem()->getGValorRestaItem()->getDDescItem(), $item->getDCantProSer(), 8), 8));
                // F033
                $this->gTotSub->setDTotDescGlotem(bcadd($this->gTotSub->getDTotDescGlotem(), bcmul($item->getGValorItem()->getGValorRestaItem()->getDDescGloItem(), $item->getDCantProSer(), 8), 8));
                // F034
                $this->gTotSub->setDTotAntItem(bcadd($this->gTotSub->getDTotAntItem(), bcmul($item->getGValorItem()->getGValorRestaItem()->getDAntPreUniIt(), $item->getDCantProSer(), 8), 8));
                // F035
                $this->gTotSub->setDTotAnt(bcadd($this->gTotSub->getDTotAnt(), bcmul($item->getGValorItem()->getGValorRestaItem()->getDAntGloPreUniIt(), $item->getDCantProSer(), 8), 8));

                $sumaSubtBruto = bcadd($sumaSubtBruto, $item->getGValorItem()->getDTotBruOpeItem(), 8);
            }

            // F011
            $this->gTotSub->setDDescTotal(bcadd($this->gTotSub->getDTotDesc(), $this->gTotSub->getDTotDescGlotem(), 8));

            // F012
            $this->gTotSub->setDAnticipo(bcadd($this->gTotSub->getDTotAntItem(), $this->gTotSub->getDTotAnt(), 8));

            if ($this->gTimb->getITiDE() == TimbTiDE::Autofactura->value) {
                // F008: suma de EA008 de TODOS los ítems (hasta v0.1.5 se tomaba solo el último, PK-02)
                foreach ($this->items as $item) {
                    $this->gTotSub->setDTotOpe(bcadd($this->gTotSub->getDTotOpe(), $item->getGValorItem()->getGValorRestaItem()->getDTotOpeItem(), 8));
                }
            } else {
                $this->gTotSub->setDSubExe('0');
                $this->gTotSub->setDSubExo('0');
                foreach ($this->items as $item) {
                    // F002
                    if ($item->getGCamIVA()->getIAfecIVA() == CamIVAAfecIVA::Exento->value) {
                        $this->gTotSub->setDSubExe(bcadd($this->gTotSub->getDSubExe(), $item->getGValorItem()->getGValorRestaItem()->getDTotOpeItem(), 8));
                    }
                    // F003
                    if ($item->getGCamIVA()->getIAfecIVA() == CamIVAAfecIVA::Exonerado->value) {
                        $this->gTotSub->setDSubExo(bcadd($this->gTotSub->getDSubExo(), $item->getGValorItem()->getGValorRestaItem()->getDTotOpeItem(), 8));
                    }
                }

                if ($this->gOpeCom->getITImp() == OpeComTipImp::IVA->value || $this->gOpeCom->getITImp() == OpeComTipImp::IVARenta->value) {
                    $this->gTotSub->setDSub5('0');
                    $this->gTotSub->setDSub10('0');
                    $this->gTotSub->setDIVA5('0');
                    $this->gTotSub->setDIVA10('0');
                    $this->gTotSub->setDBaseGrav5('0');
                    $this->gTotSub->setDBaseGrav10('0');
                    foreach ($this->items as $item) {
                        if ($item->getGCamIVA()->getIAfecIVA() == CamIVAAfecIVA::Gravado->value || $item->getGCamIVA()->getIAfecIVA() == CamIVAAfecIVA::GravadoParcial->value) {

                            if ($item->getGCamIVA()->getDTasaIVA() == 5) {
                                // F004
                                $this->gTotSub->setDSub5(bcadd($this->gTotSub->getDSub5(), bcadd($item->getGCamIVA()->getDBasGravIVA(), $item->getGCamIVA()->getDLiqIVAItem(), 8), 8));
                                // F015
                                $this->gTotSub->setDIVA5(bcadd($this->gTotSub->getDIVA5(), $item->getGCamIVA()->getDLiqIVAItem(), 8));
                                // F018
                                $this->gTotSub->setDBaseGrav5(bcadd($this->gTotSub->getDBaseGrav5(), $item->getGCamIVA()->getDBasGravIVA(), 8));
                            }
                            if ($item->getGCamIVA()->getDTasaIVA() == 10) {
                                // F005
                                $this->gTotSub->setDSub10(bcadd($this->gTotSub->getDSub10(), bcadd($item->getGCamIVA()->getDBasGravIVA(), $item->getGCamIVA()->getDLiqIVAItem(), 8), 8));
                                // F016
                                $this->gTotSub->setDIVA10(bcadd($this->gTotSub->getDIVA10(), $item->getGCamIVA()->getDLiqIVAItem(), 8));
                                // F019
                                $this->gTotSub->setDBaseGrav10(bcadd($this->gTotSub->getDBaseGrav10(), $item->getGCamIVA()->getDBasGravIVA(), 8));
                            }
                            // F002
                            $this->gTotSub->setDSubExe(bcadd($this->gTotSub->getDSubExe(), $item->getGCamIVA()->getDBasExe(), 8));
                        }
                    }

                    // F020
                    $this->gTotSub->setDTBasGraIVA(bcadd($this->gTotSub->getDBaseGrav5(), $this->gTotSub->getDBaseGrav10(), 8));

                    // F008
                    $this->gTotSub->setDTotOpe(
                        bcadd(
                            bcadd($this->gTotSub->getDSubExe(), $this->gTotSub->getDSubExo(), 8),
                            bcadd($this->gTotSub->getDSub5() ?? '0', $this->gTotSub->getDSub10() ?? '0', 8),
                            8
                        )
                    );

                    // Con redondeo explícito no se informan F036/F037 (F017 = F015 + F016, validación 2371)
                    if ($redondeo === null && $this->gTotSub->getDRedon() && bccomp($this->gTotSub->getDRedon(), '0', 8) != 0) {
                        // Para el IVA sobre el redondeo se hará un reparto proporcional del valor del redondeo
                        $base = bcsub($this->gTotSub->getDTotOpe(), bcadd($this->gTotSub->getDIVA5() ?? '0', $this->gTotSub->getDIVA10() ?? '0', 8), 8);
                        $prop5 = bcdiv($this->gTotSub->getDBaseGrav5(), $base, 10);
                        $prop10 = bcdiv($this->gTotSub->getDBaseGrav10(), $base, 10);
                        // F036
                        $this->gTotSub->setDLiqTotIVA5(bcdiv(bcmul($this->gTotSub->getDRedon(), $prop5, 10), '21', 8));
                        // F037
                        $this->gTotSub->setDLiqTotIVA10(bcdiv(bcmul($this->gTotSub->getDRedon(), $prop10, 10), '11', 8));
                    }

                    // F025
                    if ($comision) {
                        $this->gTotSub->setDComi($comision);
                        // El iva de comisiones es 10%
                        $this->gTotSub->setDIVAComi(BC::round(bcdiv($comision, '11', 10), 8));
                    }

                    // F017
                    $this->gTotSub->setDTotIVA(
                        bcadd(
                            bcsub(
                                bcadd($this->gTotSub->getDIVA5() ?? '0', $this->gTotSub->getDIVA10() ?? '0', 8),
                                bcadd($this->gTotSub->getDLiqTotIVA5() ?? '0', $this->gTotSub->getDLiqTotIVA10() ?? '0', 8),
                                8
                            ),
                            $this->gTotSub->getDIVAComi() ?? '0',
                            8
                        )
                    );
                }
            }

            // F010: porcentaje del descuento global sobre la suma de E721. Sin base (todos los ítems con valor 0:
            // donaciones, muestras) el porcentaje es 0 en lugar de DivisionByZeroError.
            $this->gTotSub->setDPorcDescTotal(bccomp($sumaSubtBruto, '0', 8) === 0
                ? '0.00000000'
                : bcdiv(bcmul($this->gTotSub->getDTotDescGlotem(), '100', 8), $sumaSubtBruto, 8));

            // F013
            if ($redondeo !== null) {
                $this->gTotSub->setDRedon($redondeo);
            } elseif ($redondeoSedeco) {
                if (strcmp(strtoupper($this->gOpeCom->getCMoneOpe()), 'PYG') == 0) {
                    $this->gTotSub->setDRedon(bcmod($this->gTotSub->getDTotOpe(), '50', 4));
                } else {
                    $divVal = bcdiv($this->gTotSub->getDTotOpe(), '0.5', 1);
                    $roundedVal = bcmul($divVal, '0.5', 1);
                    $this->gTotSub->setDRedon(bcsub($this->gTotSub->getDTotOpe(), $roundedVal, 4));
                }
            } else {
                $this->gTotSub->setDRedon('0');
            }

            // F14
            $this->gTotSub->setDTotGralOpe(BC::round(bcadd(bcsub($this->gTotSub->getDTotOpe(), $this->gTotSub->getDRedon(), 8), $this->gTotSub->getDComi() ?? '0', $precisionMoneda + 2), $precisionMoneda));


            // F23
            if (strcmp(strtoupper($this->gOpeCom->getCMoneOpe()), 'PYG') != 0) {
                $this->gOpeCom->validarTipoDeCambio(); // D017/D018 obligatorios con moneda distinta de PYG (antes Error de propiedad sin inicializar)
                if ($this->gOpeCom->getDCondTiCam() == OpeComCondTipCam::Global->value) {
                    $this->gTotSub->setDTotalGs(bcmul($this->gTotSub->getDTotGralOpe(), $this->gOpeCom->getDTiCam(), 8));
                } else {
                    $this->gTotSub->setDTotalGs('0');
                    foreach ($this->items as $item) {
                        $this->gTotSub->setDTotalGs(bcadd($this->gTotSub->getDTotalGs(), $item->getGValorItem()->getGValorRestaItem()->getDTotOpeGs(), 8));
                    }
                }
            }
        }
        return $this->gTotSub;
    }

    /**
     * Exige los totales (F001) antes de armar el RDE: facturaToRDE(), notaDeCreditoToRDE(), notaDeDebitoToRDE() y
     * autofacturaToRDE() lo llaman antes de tocar el documento. Hasta 0.3.1, sin calcTotSub() terminaban en
     * "Error: Typed property …::$gTotSub must not be accessed before initialization" (EVALUACION §10, prioridad DX 1;
     * Fase E, E1). Los totales no se calculan acá: la precisión y el redondeo (F013) los elige quien emite.
     *
     * @param string $metodo Método del builder que arma el RDE (para el mensaje).
     *
     * @throws CampoInvalidoException Si no se llamó a calcTotSub() (F001 gTotSub, validación 2350 del SIFEN).
     */
    private function exigirTotales(string $metodo): void
    {
        if (isset($this->gTotSub)) {
            return;
        }
        $clase = substr((string) strrchr('\\' . static::class, '\\'), 1);
        throw CampoInvalidoException::deCampo(
            "[$clase::$metodo] Faltan los totales del documento (F001, gTotSub; validación 2350 del SIFEN): llamar a "
            . "calcTotSub(<decimales>) después del último addItem() y antes de $metodo(), con los decimales de la moneda "
            . "(0 para PYG). Los totales no se calculan solos porque la precisión y el redondeo (F013) los elige el emisor.",
            'F001',
            'gTotSub',
            null,
            'calcTotSub(<decimales>) después del último addItem()',
            '2350'
        );
    }

    ///////////////////////////////////////////////////////////
    // Setters
    ///////////////////////////////////////////////////////////

    /**
     * Avisa (E_USER_DEPRECATED) que un setter de ítem está obsoleto y qué parámetro de addItem() lo reemplaza (PK-34).
     */
    private function avisarSetterObsoleto(string $setter, string $parametro): void
    {
        trigger_error(static::class . "::$setter() está obsoleto desde 0.2.1 y no tiene efecto en el documento: el valor se "
            . "informa con el parámetro \$$parametro de addItem().", E_USER_DEPRECATED);
    }

    /**
     * Establece el si el tipo de cambio es por ítem (true) o global (false).
     *
     * @param bool $esTipoCambioPorItem Indica si el tipo de cambio es por ítem.
     *
     * @return self
     *
     * @deprecated 0.2.1 No tiene efecto en el documento: si el tipo de cambio es por ítem se informa con el parámetro $esTipoCambioPorItem de addItem().
     */
    public function setEsTipoCambioPorItem(bool $esTipoCambioPorItem): self
    {
        $this->avisarSetterObsoleto(__FUNCTION__, 'esTipoCambioPorItem');
        $this->esTipoCambioPorItem = $esTipoCambioPorItem;
        return $this;
    }

    /**
     * Establece el tipo de cambio del ítem.
     *
     * @param String $tipoDeCambioItem valor numerico del tipo de cambio del documento electrónico, expresado en cadena de texto decimal BCMath.
     *
     * @return self
     *
     * @deprecated 0.2.1 No tiene efecto en el documento: el tipo de cambio del ítem se informa con el parámetro $tipoDeCambioItem de addItem().
     */
    public function setTipoDeCambioItem(string $tipoDeCambioItem): self
    {
        $this->avisarSetterObsoleto(__FUNCTION__, 'tipoDeCambioItem');
        $this->tipoDeCambioItem = $tipoDeCambioItem;
        return $this;
    }

    /**
     * Establece el número de lote del ítem.
     *
     * @param String $nroLote Número de lote del ítem.
     *
     * @return self
     *
     * @deprecated 0.2.1 No tiene efecto en el documento: el número de lote se informa con el parámetro $nroLote de addItem().
     */
    public function setNroLote(string $nroLote): self
    {
        $this->avisarSetterObsoleto(__FUNCTION__, 'nroLote');
        $this->nroLote = $nroLote;
        return $this;
    }

    /**
     * Establece la fecha de vencimiento del ítem.
     *
     * @param DateTime $fechaVencimiento Fecha de vencimiento del ítem.
     *
     * @return self
     *
     * @deprecated 0.2.1 No tiene efecto en el documento: la fecha de vencimiento se informa con el parámetro $fechaVencimiento de addItem().
     */
    public function setFechaVencimiento(DateTime $fechaVencimiento): self
    {
        $this->avisarSetterObsoleto(__FUNCTION__, 'fechaVencimiento');
        $this->fechaVencimiento = $fechaVencimiento;
        return $this;
    }

    /**
     * Establece el número de serie del ítem.
     *
     * @param String $nroSerie Número de serie del ítem.
     *
     * @return self
     *
     * @deprecated 0.2.1 No tiene efecto en el documento: el número de serie se informa con el parámetro $nroSerie de addItem().
     */
    public function setNroSerie(string $nroSerie): self
    {
        $this->avisarSetterObsoleto(__FUNCTION__, 'nroSerie');
        $this->nroSerie = $nroSerie;
        return $this;
    }

    /**
     * Establece el número de pedido del ítem.
     *
     * @param String $nroPedido Número de pedido del ítem.
     *
     * @return self
     *
     * @deprecated 0.2.1 No tiene efecto en el documento: el número de pedido se informa con el parámetro $nroPedido de addItem().
     */
    public function setNroPedido(string $nroPedido): self
    {
        $this->avisarSetterObsoleto(__FUNCTION__, 'nroPedido');
        $this->nroPedido = $nroPedido;
        return $this;
    }

    /**
     * Establece información del emisor acerca del ítem.
     *
     * @param String $infoEmisor Información adicional del ítem de interés del emisor.
     *
     * @return self
     *
     * @deprecated 0.2.1 No tiene efecto en el documento: la información de interés del emisor se informa con el parámetro $infoEmisor de addItem().
     */
    public function setInfoEmisor(string $infoEmisor): self
    {
        $this->avisarSetterObsoleto(__FUNCTION__, 'infoEmisor');
        $this->infoEmisor = $infoEmisor;
        return $this;
    }

    /**
     * Establece el CDC de la factura donde se registra el anticipo particular o global que afecta al ítem.
     *
     * @param String $cdcFacturaAnticipo Código de la factura de anticipo. Es obligatorio cuando exista anticipo particular o global, o cuando el tipo de pago de la factura sea anticipo.
     *
     * @return self
     *
     * @deprecated 0.2.1 No tiene efecto en el documento: el CDC de la factura de anticipo se informa con el parámetro $cdcFacturaAnticipo de addItem().
     */
    public function setCDCFacturaAnticipo(string $cdcFacturaAnticipo): self
    {
        $this->avisarSetterObsoleto(__FUNCTION__, 'cdcFacturaAnticipo');
        $this->cdcFacturaAnticipo = $cdcFacturaAnticipo;
        return $this;
    }

    /**
     * Establece el número de partida arancelaria aduanera del ítem.
     *
     * @param int $partidaArancelaria Código de la partida arancelaria aduanera del ítem (4 dígitos).
     *
     * @return self
     *
     * @deprecated 0.2.1 No tiene efecto en el documento: la partida arancelaria se informa con el parámetro $partidaArancelaria de addItem().
     */
    public function setPartidaArancelaria(int $partidaArancelaria): self
    {
        $this->avisarSetterObsoleto(__FUNCTION__, 'partidaArancelaria');
        $this->partidaArancelaria = $partidaArancelaria;
        return $this;
    }

    /**
     * Establece el código NCM Mercosur del ítem.
     *
     * @param int $ncmMercosur Código del Nomenclador Común del Mercosur del ítem (6 a 8 dígitos).
     *
     * @return self
     *
     * @deprecated 0.2.1 No tiene efecto en el documento: el código NCM se informa con el parámetro $ncmMercosur de addItem().
     */
    public function setNcmMercosur(int $ncmMercosur): self
    {
        $this->avisarSetterObsoleto(__FUNCTION__, 'ncmMercosur');
        $this->ncmMercosur = $ncmMercosur;
        return $this;
    }

    /**
     * Establece el código ISO3166 del país de origen del ítem.
     *
     * @param String $codPaisOrigen Código ISO3166 del país de origen del ítem.
     *
     * @return self
     *
     * @deprecated 0.2.1 No tiene efecto en el documento: el país de origen se informa con el parámetro $codPaisOrigen de addItem().
     */
    public function setCodPaisOrigen(string $codPaisOrigen): self
    {
        $this->avisarSetterObsoleto(__FUNCTION__, 'codPaisOrigen');
        $this->codPaisOrigen = $codPaisOrigen;
        return $this;
    }

    /**
     * Establece el código general del ítem según el Catálogo de Bienes y Servicios de la DNCP.
     *
     * @param String $dncpCodigoGeneral Código general del ítem según el Catálogo de Bienes y Servicios de la DNCP (obligatorio solo cuando receptor es B2G).
     *
     * @return self
     *
     * @deprecated 0.2.1 No tiene efecto en el documento: el código general DNCP se informa con el parámetro $dncpCodigoGeneral de addItem().
     */
    public function setDncpCodigoGeneral(string $dncpCodigoGeneral): self
    {
        $this->avisarSetterObsoleto(__FUNCTION__, 'dncpCodigoGeneral');
        $this->dncpCodigoGeneral = $dncpCodigoGeneral;
        return $this;
    }

    /**
     * Establece el código específico del ítem según el Catálogo de Bienes y Servicios de la DNCP.
     *
     * @param String $dncpCodigoEspecifico Código específico del ítem según el Catálogo de Bienes y Servicios de la DNCP (obligatorio solo cuando receptor es B2G).
     *
     * @return self
     *
     * @deprecated 0.2.1 No tiene efecto en el documento: el código específico DNCP se informa con el parámetro $dncpCodigoEspecifico de addItem().
     */
    public function setDncpCodigoEspecifico(string $dncpCodigoEspecifico): self
    {
        $this->avisarSetterObsoleto(__FUNCTION__, 'dncpCodigoEspecifico');
        $this->dncpCodigoEspecifico = $dncpCodigoEspecifico;
        return $this;
    }

    /**
     * Establece el código GTIN (código comercial global) de producto registrado en DNCP.
     *
     * @param String $dncpCodigoGTINProducto Código GTIN (código comercial global) de producto registrado en DNCP (opcional cuando receptor es B2G).
     *
     * @return self
     *
     * @deprecated 0.2.1 No tiene efecto en el documento: el GTIN del producto se informa con el parámetro $dncpCodigoGTINProducto de addItem().
     */
    public function setDncpCodigoGTINProducto(string $dncpCodigoGTINProducto): self
    {
        $this->avisarSetterObsoleto(__FUNCTION__, 'dncpCodigoGTINProducto');
        $this->dncpCodigoGTINProducto = $dncpCodigoGTINProducto;
        return $this;
    }

    /**
     * Establece el código GTIN del paquete registrado en DNCP.
     *
     * @param String $dncpCodigoGTINPaquete Código GTIN del paquete registrado en DNCP (opcional cuando receptor es B2G).
     *
     * @return self
     *
     * @deprecated 0.2.1 No tiene efecto en el documento: el GTIN del paquete se informa con el parámetro $dncpCodigoGTINPaquete de addItem().
     */
    public function setDncpCodigoGTINPaquete(string $dncpCodigoGTINPaquete): self
    {
        $this->avisarSetterObsoleto(__FUNCTION__, 'dncpCodigoGTINPaquete');
        $this->dncpCodigoGTINPaquete = $dncpCodigoGTINPaquete;
        return $this;
    }

    /**
     * Establece el detalle del vehículo nuevo. Se informa solo en caso de venta de vehiculo automor nuevo.
     *
     * @param GVehNuevo $detalleVehiculoNuevo Detalle del vehículo nuevo.
     *
     * @return self
     *
     * @deprecated 0.2.1 No tiene efecto en el documento: el detalle del vehículo nuevo se informa con el parámetro $detalleVehiculoNuevo de addItem().
     */
    public function setDetalleVehiculoNuevo(GVehNuevo $detalleVehiculoNuevo): self
    {
        $this->avisarSetterObsoleto(__FUNCTION__, 'detalleVehiculoNuevo');
        $this->detalleVehiculoNuevo = $detalleVehiculoNuevo;
        return $this;
    }

}
