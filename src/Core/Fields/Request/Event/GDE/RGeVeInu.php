<?php

namespace IonysDev\Pkuatia\Core\Fields\Request\Event\GDE;

use DOMDocument;
use DOMElement;
use SimpleXMLElement;
use IonysDev\Pkuatia\Helpers\XmlHelper;
use IonysDev\Pkuatia\Core\Exceptions\ValidacionException;

/**
 * Nodo: GEI001 - rGeVeInu - Campos generales del DE
 * Padre: GDE007 - gGroupTiEvt - Grupo de campos del tipo de evento
 */
class RGeVeInu
{
    //RAIZ - DESCRIPCION- LONGITUD - OCURRENCIA
    public int $dNumTim;      // GEI002 - 8     - 1-1 - Número del Timbrado
    public string $dEst;      // GEI003 - 3     - 1-1 - Establecimiento
    public string $dPunExp;   // GEI004 - 3     - 1-1 - Punto de expedición
    public string $dNumIn;    // GEI005 - 7     - 1-1 - Número Inicio del rango del documento
    public string $dNumFin;   // GEI006 - 7     - 1-1 - Número Final del rango del documento
    public int $iTiDE;        // GEI007 - 1-2   - 1-1 - Tipo de Documento Electrónico
    public string $mOtEve;    // GEI008 - 5-500 - 1-1 - Motivo del Evento
    public string $dSerieNum; // GEI009 - 2     - 0-1 - Serie del número del documento

    ///////////////////////////////////////////////////////////////////////
    // Setters
    ///////////////////////////////////////////////////////////////////////

    /**
     * Establece el valor de dNumTim - Número del Timbrado
     *
     * @param int $dNumTim
     *
     * @return self
     */
    public function setDNumTim(int $dNumTim): self
    {
        $this->dNumTim = $dNumTim;
        return $this;
    }

    /**
     * Establece el valor de dEst - Establecimiento
     *
     * @param String $dEst
     *
     * @return self
     */
    public function setDEst(string $dEst): self
    {
        $this->dEst = $dEst;
        return $this;
    }

    /**
     * Establece el valor de dPunExp - Punto de expedición
     *
     * @param String $dPunExp
     *
     * @return self
     */
    public function setDPunExp(string $dPunExp): self
    {
        $this->dPunExp = $dPunExp;
        return $this;
    }

    /**
     * Establece el valor de dNumIn - Número Inicio del rango del documento
     *
     * @param String $dNumIn
     *
     * @return self
     */
    public function setDNumIn(string $dNumIn): self
    {
        $this->dNumIn = $dNumIn;
        return $this;
    }

    /**
     * Establece el valor de dNumFin - Número Final del rango del documento
     *
     * @param String $dNumFin
     *
     * @return self
     */
    public function setDNumFin(string $dNumFin): self
    {
        $this->dNumFin = $dNumFin;
        return $this;
    }

    /**
     * Establece el valor de iTiDE - Tipo de Documento Electrónico
     *
     * @param int $iTiDE
     *
     * @return self
     */
    public function setITiDE(int $iTiDE): self
    {
        $this->iTiDE = $iTiDE;
        return $this;
    }

    /**
     * Establece el valor de mOtEve - Motivo del Evento
     *
     * @param String $mOtEve
     *
     * @return self
     */
    public function setMotEve(string $mOtEve): self
    {
        $this->mOtEve = $mOtEve;
        return $this;
    }


    ///////////////////////////////////////////////////////////////////////
    // Getters
    ///////////////////////////////////////////////////////////////////////

    /**
     * Obtiene el valor de dNumTim - Número del Timbrado
     *
     * @return int
     */
    public function getDNumTim(): int
    {
        return $this->dNumTim;
    }

    /**
     * Obtiene el valor de dEst - Establecimiento
     *
     * @return String
     */
    public function getDEst(): string
    {
        return $this->dEst;
    }

    /**
     * Obtiene el valor de dPunExp - Punto de expedición
     *
     * @return String
     */
    public function getDPunExp(): string
    {
        return $this->dPunExp;
    }

    /**
     * Obtiene el valor de dNumIn - Número Inicio del rango del documento
     *
     * @return String
     */
    public function getDNumIn(): string
    {
        return $this->dNumIn;
    }

    /**
     * Obtiene el valor de dNumFin - Número Final del rango del documento
     *
     * @return String
     */
    public function getDNumFin(): string
    {
        return $this->dNumFin;
    }

    /**
     * Obtiene el valor de iTiDE - Tipo de Documento Electrónico
     *
     * @return int
     */
    public function getITiDE(): int
    {
        return $this->iTiDE;
    }

    /**
     * Obtiene el valor de mOtEve - Motivo del Evento
     *
     * @return String
     */
    public function getMotEve(): string
    {
        return $this->mOtEve;
    }


    ///////////////////////////////////////////////////////////////////////
    // Conversiones XML
    ///////////////////////////////////////////////////////////////////////

    /**
     * toDOMElement
     *
     * @return DOMElement
     */
    public function toDOMElement(DOMDocument $doc): DOMElement
    {
        $res = $doc->createElement('rGeVeInu');
        $res->appendChild(XmlHelper::elemento($doc, 'dNumTim', $this->dNumTim));
        $res->appendChild(XmlHelper::elemento($doc, 'dEst', $this->dEst));
        $res->appendChild(XmlHelper::elemento($doc, 'dPunExp', $this->dPunExp));
        $res->appendChild(XmlHelper::elemento($doc, 'dNumIn', $this->dNumIn));
        $res->appendChild(XmlHelper::elemento($doc, 'dNumFin', $this->dNumFin));
        $res->appendChild(XmlHelper::elemento($doc, 'iTiDE', $this->iTiDE));
        $res->appendChild(XmlHelper::elemento($doc, 'mOtEve', $this->mOtEve));
        if (isset($this->dSerieNum)) {
            $res->appendChild(XmlHelper::elemento($doc, 'dSerieNum', $this->dSerieNum));
        }
        return $res;
    }

    // /**
    //  * fromDOMElement
    //  *
    //  * @param  mixed $xml
    //  * @return RGeVeInu
    //  */
    // public static function fromDOMElement(DOMElement $xml): RGeVeInu
    // {
    //   if (strcmp($xml->tagName, 'rGeVeInu') == 0 && $xml->childElementCount == 8) {
    //     $res = new RGeVeInu();
    //     $res->setDNumTim(intval($xml->getElementsByTagName('dNumTim')->item(0)->nodeValue));
    //     $res->setDEst($xml->getElementsByTagName('dEst')->item(0)->nodeValue);
    //     $res->setDPunExp($xml->getElementsByTagName('dPunExp')->item(0)->nodeValue);
    //     $res->setDNumIn($xml->getElementsByTagName('dNumIn')->item(0)->nodeValue);
    //     $res->setDNumFin($xml->getElementsByTagName('dNumFin')->item(0)->nodeValue);
    //     $res->setITiDE(intval($xml->getElementsByTagName('iTiDE')->item(0)->nodeValue));
    //     $res->setMotEve($xml->getElementsByTagName('mOtEve')->item(0)->nodeValue);

    //     return $res;
    //   } else {
    //     throw new \Exception("Invalid XML Element: $xml->tagName");
    //     return null;
    //   }
    // }

    ///////////////////////////////////////////////////////////////////////
    ////AGREGADO EN NOTA TECNICA
    ///////////////////////////////////////////////////////////////////////
    /**
     * Obtiene el valor de dSerieNum
     *
     * @return String
     */
    public function getDSerieNum(): string
    {
        return $this->dSerieNum;
    }

    /**
     * Establece el valor de dSerieNum
     *
     * @param String $dSerieNum
     *
     * @return self
     */
    public function setDSerieNum(string $dSerieNum): self
    {
        $this->dSerieNum = $dSerieNum;

        return $this;
    }

    /**
     * FromSimpleXMLElement
     *
     * @param SimpleXMLElement $node
     * @return self
     */
    public static function FromSimpleXMLElement(SimpleXMLElement $node): self
    {
        if (strcmp($node->getName(), 'rGeVeInu') != 0) {
            throw new ValidacionException("Invalid XML Element: ". $node->getName());
        }

        $res = new self();
        $res->setDNumTim(intval($node->dNumTim));
        $res->setDEst($node->dEst);
        $res->setDPunExp($node->dPunExp);
        $res->setDNumIn($node->dNumIn);
        $res->setDNumFin($node->dNumFin);
        $res->setITiDE(intval($node->iTiDE));
        $res->setMotEve($node->mOtEve);
        if (isset($node->dSerieNum)) {
            $res->setDSerieNum($node->dSerieNum);
        }

        return $res;
    }
}
