<?php

namespace IonysDev\Pkuatia\Core\Fields\Request\Event\GDE;

use DOMDocument;
use DOMElement;
use SimpleXMLElement;
use IonysDev\Pkuatia\Helpers\XmlHelper;
use IonysDev\Pkuatia\Core\Exceptions\ValidacionException;

/**
 * Nodo: GEC001 - rGeVeCan - Campos generales del DE
 * Padre: GDE007 - gGroupTiEvt - Grupo de campos del tipo de evento
 */
class RGeVeCan
{
    // ID - Longitud - Ocurrencia - Descripción
    public string $Id;     // GEC002 - 44    - 1-1 - Identificador del DTE
    public string $mOtEve; // GEC003 - 5-500 - 1-1 - Motivo del Evento

    ///////////////////////////////////////////////////////////////////////
    // Setters
    ///////////////////////////////////////////////////////////////////////

    /**
     * Establece el valor Id - Identificador del DTE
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
     * Establece el valor mOtEve - Motivo del Evento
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
     * Obtiene el valor Id - Identificador del DTE
     *
     * @return String
     */
    public function getId(): string
    {
        return $this->Id;
    }

    /**
     * Obtiene el valor mOtEve - Motivo del Evento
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
        $res = $doc->createElement('rGeVeCan');
        $res->appendChild(XmlHelper::elemento($doc, 'Id', $this->Id));
        $res->appendChild(XmlHelper::elemento($doc, 'mOtEve', $this->mOtEve));
        return $res;
    }

    // /**
    //  * fromDOMElement
    //  *
    //  * @param  mixed $xml
    //  * @return RGeVeCan
    //  */
    // public static function fromDOMElement(DOMElement $xml): RGeVeCan
    // {
    //   if(strcmp($xml->tagName, 'rGeVeCan') == 0 && $xml->childElementCount == 2)
    //   {
    //     $res = new RGeVeCan();
    //     $res->setId($xml->getElementsByTagName('Id')->item(0)->nodeValue);
    //     $res->setMotEve($xml->getElementsByTagName('mOtEve')->item(0)->nodeValue);
    //     return $res;
    //   }
    //   else {
    //     throw new \Exception("Invalid XML Element: $xml->tagName");
    //     return null;
    //   }
    // }

    /**
     * FromSimpleXMLElement
     *
     * @param SimpleXMLElement $node
     * @return self
     */
    public static function FromSimpleXMLElement(SimpleXMLElement $node): self
    {
        if (strcmp($node->getName(), 'rGeVeCan') != 0) {
            throw new ValidacionException("Invalid XML Element:" . $node->getName());
        }

        $res = new self();

        if (isset($node->Id)) {
            $res->setId($node->Id);
        }

        if (isset($node->mOtEve)) {
            $res->setMotEve($node->mOtEve);
        }

        return $res;
    }
}
