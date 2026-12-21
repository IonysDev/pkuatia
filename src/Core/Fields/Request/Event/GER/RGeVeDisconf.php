<?php

namespace IonysDev\Pkuatia\Core\Fields\Request\Event\GER;

use DOMDocument;
use DOMElement;
use SimpleXMLElement;
use IonysDev\Pkuatia\Helpers\XmlHelper;
use IonysDev\Pkuatia\Core\Exceptions\ValidacionException;

/**
 *  ID:GDI001 Raiz Gestión de Eventos Disconformidad PADRE:GDE007
 */
class RGeVeDisconf
{
    // ID - Longitud - Ocurrencia - Descripción
    public string $Id;     // GDI002 - 44    - 1-1 - CDC del DTE
    public string $mOtEve; // GDI004 - 5-500 - 1-1 - Motivo del Evento

    ///////////////////////////////////////////////////////////////////////
    //SETTERS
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
        $res = $doc->createElement('rGeVeDisconf');

        $res->appendChild(XmlHelper::elemento($doc, 'Id', $this->getId()));
        $res->appendChild(XmlHelper::elemento($doc, 'mOtEve', $this->getMotEve()));

        return $res;
    }

    // /**
    //  * fromDOMElement
    //  *
    //  * @param  mixed $xml
    //  * @return DOMElement
    //  */
    // public static function fromDOMElement(DOMElement $xml): RGeVeDisconf
    // {
    //   if (strcmp($xml->tagName, 'rGeVeDisconf') == 0 && $xml->childElementCount == 2) {
    //     $res = new RGeVeDisconf();
    //     $res->setId($xml->getElementsByTagName('Id')->item(0)->nodeValue);
    //     $res->setMotEve($xml->getElementsByTagName('mOtEve')->item(0)->nodeValue);
    //     return $res;
    //   } else {
    //     throw new \Exception("Invalid XML Element: $xml->tagName");
    //     return null;
    //   }
    // }

    public static function FromSimpleXMLElement(SimpleXMLElement $node): self
    {
        if ($node->getName() != 'rGeVeDisconf') {
            throw new ValidacionException("Invalid XML Element: $node->getName()");
        }

        $res = new RGeVeDisconf();
        $res->setId($node->Id);
        $res->setMotEve($node->mOtEve);

        return $res;
    }
}
