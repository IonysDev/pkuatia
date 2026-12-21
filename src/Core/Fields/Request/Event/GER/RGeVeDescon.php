<?php

namespace IonysDev\Pkuatia\Core\Fields\Request\Event\GER;

use DateTime;
use DOMDocument;
use DOMElement;
use SimpleXMLElement;
use IonysDev\Pkuatia\Helpers\XmlHelper;
use IonysDev\Pkuatia\Core\Exceptions\ValidacionException;

/**
 * ID:GED001 Raiz Gestión de Eventos Desconocimiento PADREGDE007
 */
class RGeVeDescon
{
    // ID - Longitud - Ocurrencia - Descripción
    public string $Id;          // GED002 - 44    - 1-1 - CDC del DE/DTE
    public DateTime $dFecEmi;   // GED003 - 19    - 1-1 - Fecha de emisión del DE
    public DateTime $dFecRecep; // GED004 - 19    - 1-1 - Fecha Recepción DE
    public int $iTipRec;        // GED005 - 1     - 1-1 - Tipo de Receptor
    public string $dNomRec;     // GED006 - 4-255 - 1-1 - Nombre o Razón Social del Receptor del DE/DTE
    public string $dRucRec;     // GED007 - 3-8   - 0-1 - Ruc del Receptor
    public int $dDVRec;         // GED008 - 1     - 0-1 - Dígito verificador del RUC del contribuyente receptor
    public int $dTipIDRec;      // GED009 - 1     - 0-1 - Tipo de documento de identidad del receptor
    public string $dNumID;      // GED010 - 1-20  - 0-1 - Número de documento de identidad
    public string $mOtEve;      // GED011 - 5-500 - 1-1 - Motivo del Evento

    ///////////////////////////////////////////////////////////////////////
    ///SETTERS
    ///////////////////////////////////////////////////////////////////////

    /**
     * Establece el valor de Id
     *
     * @param String $Id
     *
     * @return self
     */
    public function setId(string $Id): self
    {
        $this->Id = $Id;

        return $this;
    }


    /**
     * Establece el valor de dFecEmi
     *
     * @param DateTime $dFecEmi
     *
     * @return self
     */
    public function setDFecEmi(DateTime $dFecEmi): self
    {
        $this->dFecEmi = $dFecEmi;

        return $this;
    }


    /**
     * Establece el valor de dFecRecep
     *
     * @param DateTime $dFecRecep
     *
     * @return self
     */
    public function setDFecRecep(DateTime $dFecRecep): self
    {
        $this->dFecRecep = $dFecRecep;

        return $this;
    }


    /**
     * Establece el valor de iTipRec
     *
     * @param int $iTipRec
     *
     * @return self
     */
    public function setITipRec(int $iTipRec): self
    {
        $this->iTipRec = $iTipRec;

        return $this;
    }


    /**
     * Establece el valor de dNomRec
     *
     * @param String $dNomRec
     *
     * @return self
     */
    public function setDNomRec(string $dNomRec): self
    {
        $this->dNomRec = $dNomRec;

        return $this;
    }


    /**
     * Establece el valor de dRucRec
     *
     * @param String $dRucRec
     *
     * @return self
     */
    public function setDRucRec(string $dRucRec): self
    {
        $this->dRucRec = $dRucRec;

        return $this;
    }


    /**
     * Establece el valor de dDVRec
     *
     * @param int $dDVRec
     *
     * @return self
     */
    public function setDDVRec(int $dDVRec): self
    {
        $this->dDVRec = $dDVRec;

        return $this;
    }


    /**
     * Establece el valor de dTipIDRec
     *
     * @param int $dTipIDRec
     *
     * @return self
     */
    public function setDTipIDRec(int $dTipIDRec): self
    {
        // tiTipDoc admite solo 1 a 4 (DE_Types_v150.xsd:645-653; lo usa Evento_v150.xsd para dTipIDRec): en los eventos del
        // receptor no existen el innominado (5) ni "Otro" (9) del DE.
        if ($dTipIDRec < 1 || $dTipIDRec > 4) {
            throw new ValidacionException("[RGeVeDescon] dTipIDRec (tipo de documento de identidad del receptor) debe ser 1 Cédula paraguaya, 2 Pasaporte, 3 Cédula extranjera o 4 Carnet de residencia (tiTipDoc, DE_Types_v150.xsd:645-653); se recibió $dTipIDRec.");
        }
        $this->dTipIDRec = $dTipIDRec;

        return $this;
    }


    /**
     * Establece el valor de dNumID
     *
     * @param String $dNumID
     *
     * @return self
     */
    public function setDNumID(string $dNumID): self
    {
        $this->dNumID = $dNumID;

        return $this;
    }


    /**
     * Establece el valor de mOtEve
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
    ///GETTERS
    ///////////////////////////////////////////////////////////////////////


    /**
     * Obtiene el valor de Id
     *
     * @return String
     */
    public function getId(): string
    {
        return $this->Id;
    }

    /**
     * Obtiene el valor de dFecEmi
     *
     * @return DateTime
     */
    public function getDFecEmi(): DateTime
    {
        return $this->dFecEmi;
    }

    /**
     * Obtiene el valor de dFecRecep
     *
     * @return DateTime
     */
    public function getDFecRecep(): DateTime
    {
        return $this->dFecRecep;
    }

    /**
     * Obtiene el valor de iTipRec
     *
     * @return int
     */
    public function getITipRec(): int
    {
        return $this->iTipRec;
    }

    /**
     * Obtiene el valor de dNomRec
     *
     * @return String
     */
    public function getDNomRec(): string
    {
        return $this->dNomRec;
    }

    /**
     * Obtiene el valor de dRucRec
     *
     * @return String
     */
    public function getDRucRec(): string
    {
        return $this->dRucRec;
    }

    /**
     * Obtiene el valor de dDVRec
     *
     * @return int
     */
    public function getDDVRec(): int
    {
        return $this->dDVRec;
    }

    /**
     * Obtiene el valor de dTipIDRec
     *
     * @return int
     */
    public function getDTipIDRec(): int
    {
        return $this->dTipIDRec;
    }

    /**
     * Obtiene el valor de dNumID
     *
     * @return String
     */
    public function getDNumID(): string
    {
        return $this->dNumID;
    }

    /**
     * Obtiene el valor de mOtEve
     *
     * @return String
     */
    public function getMotEve(): string
    {
        return $this->mOtEve;
    }

    ///////////////////////////////////////////////////////////////////////
    ///XML Element
    ///////////////////////////////////////////////////////////////////////

    /**
     * toDOMElement
     *
     * @return DOMElement
     */
    public function toDOMElement(DOMDocument $doc): DOMElement
    {
        $res = $doc->createElement('rGeVeDescon');
        $res->appendChild(XmlHelper::elemento($doc, 'Id', $this->getId()));
        $res->appendChild(XmlHelper::elemento($doc, 'dFecEmi', $this->getDFecEmi()->format('Y-m-d\TH:i:s')));
        $res->appendChild(XmlHelper::elemento($doc, 'dFecRecep', $this->getDFecRecep()->format('Y-m-d\TH:i:s')));
        $res->appendChild(XmlHelper::elemento($doc, 'iTipRec', $this->getITipRec()));
        $res->appendChild(XmlHelper::elemento($doc, 'dNomRec', $this->getDNomRec()));
        if ($this->iTipRec == 1) {
            $res->appendChild(XmlHelper::elemento($doc, 'dRucRec', $this->getDRucRec()));
            $res->appendChild(XmlHelper::elemento($doc, 'dDVRec', $this->getDDVRec()));
        }

        if ($this->iTipRec == 2) {
            $res->appendChild(XmlHelper::elemento($doc, 'dTipIDRec', $this->getDTipIDRec())); // GED009: antes emitía iTipRec
            $res->appendChild(XmlHelper::elemento($doc, 'dNumID', $this->getDNumID()));
        }

        $res->appendChild(XmlHelper::elemento($doc, 'mOtEve', $this->getMotEve()));
        return $res;
    }

    // /**
    //  * fromDOMElement
    //  *
    //  * @param  mixed $xml
    //  * @return RGeVeDescon
    //  */
    // public static function fromDOMElement(DOMElement $xml): RGeVeDescon
    // {
    //   if (strcmp($xml->tagName, 'rGeVeDescon') == 0 && $xml->childElementCount == 10) {
    //     $res = new RGeVeDescon();
    //     $res->setId($xml->getElementsByTagName('Id')->item(0)->nodeValue);
    //     $res->setDFecEmi(DateTime::createFromFormat('Y-m-d\TH:i:s', $xml->getElementsByTagName('dFecEmi')->item(0)->nodeValue));
    //     $res->setDFecRecep(DateTime::createFromFormat('Y-m-d\TH:i:s', $xml->getElementsByTagName('dFecRecep')->item(0)->nodeValue));
    //     $res->setITipRec(intval($xml->getElementsByTagName('iTipRec')->item(0)->nodeValue));
    //     $res->setDNomRec($xml->getElementsByTagName('dNomRec')->item(0)->nodeValue);
    //     $res->setDRucRec($xml->getElementsByTagName('dRucRec')->item(0)->nodeValue);
    //     $res->setDDVRec(intval($xml->getElementsByTagName('dDVRec')->item(0)->nodeValue));
    //     $res->setDTipIDRec(intval($xml->getElementsByTagName('dTipIDRec')->item(0)->nodeValue));
    //     $res->setDNumID($xml->getElementsByTagName('dNumID')->item(0)->nodeValue);
    //     $res->setMotEve($xml->getElementsByTagName('mOtEve')->item(0)->nodeValue);
    //     return $res;
    //   } else {
    //     throw new \Exception("Invalid XML Element: $xml->tagName");
    //     return null;
    //   }
    // }

    public static function FromSimpleXMLElement(SimpleXMLElement $node): self
    {
        if ($node->getName() != 'rGeVeDescon') {
            throw new ValidacionException("Invalid XML Element: $node->getName()");
        }


        $res = new RGeVeDescon();
        $res->setId($node->Id);
        $res->setDFecEmi(DateTime::createFromFormat('Y-m-d\TH:i:s', $node->dFecEmi));
        $res->setDFecRecep(DateTime::createFromFormat('Y-m-d\TH:i:s', $node->dFecRecep));
        // Hasta 0.2.0 los tres campos enteros recibían el SimpleXMLElement: TypeError al leer cualquier desconocimiento (PK-28).
        $res->setITipRec(intval((string) $node->iTipRec));
        $res->setDNomRec((string) $node->dNomRec);
        if (isset($node->dRucRec)) {
            $res->setDRucRec((string) $node->dRucRec);
            $res->setDDVRec(intval((string) $node->dDVRec));
        }
        if (isset($node->dTipIDRec)) {
            $res->setDTipIDRec(intval((string) $node->dTipIDRec));
            $res->setDNumID((string) $node->dNumID);
        }
        $res->setMotEve($node->mOtEve);

        return $res;
    }
}
