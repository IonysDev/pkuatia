<?php

namespace IonysDev\Pkuatia\Core\Exceptions;

/**
 * Error al firmar un documento o un evento: firmador sin inicializar (falta Sifen::Init()), falla de xmlseclibs o una
 * combinación de PHP y xmlseclibs que no puede firmar (xmlseclibs 5 con PHP 8.3.0 a 8.3.12; desde 0.3.3).
 * La verificación de una firma recibida no lanza esta excepción: devuelve un ResultadoFirma (Sifen::VerificarFirma()).
 */
class FirmaException extends PkuatiaException
{
}
