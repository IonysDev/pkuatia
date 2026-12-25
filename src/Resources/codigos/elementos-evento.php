<?php

// ekuat-ia 00-fuentes/xsd/Evento_v150.xsd (copia fiel, líneas citables; solo lo alcanzable desde gGroupGesEve de siRecepEvento_v150.xsd) + Evento_Types_v150.xsd (tipos simples sin uso) + 08-errores-y-respuestas/eventos-respuesta.md (ID del MT por evento, tablas de campos)
// ekuat-ia @ 536d01d
// Generado por tools/generar-catalogos.php. NO EDITAR A MANO.

return [
  'origen' => 'ekuat-ia 00-fuentes/xsd/Evento_v150.xsd (copia fiel, líneas citables; solo lo alcanzable desde gGroupGesEve de siRecepEvento_v150.xsd) + Evento_Types_v150.xsd (tipos simples sin uso) + 08-errores-y-respuestas/eventos-respuesta.md (ID del MT por evento, tablas de campos)',
  'tipos' => [
    'trGeVeCan' => [
      'linea' => 17,
      'hijos' => ['Id', 'mOtEve'],
    ],
    'trGeVeInu' => [
      'linea' => 29,
      'hijos' => ['dNumTim', 'dEst', 'dPunExp', 'dNumIn', 'dNumFin', 'iTiDE', 'mOtEve', 'dSerieNum'],
    ],
    'trGeVeNotRec' => [
      'linea' => 47,
      'hijos' => ['Id', 'dFecEmi', 'dFecRecep', 'iTipRec', 'dNomRec', 'dRucRec', 'dDVRec', 'dTipIDRec', 'dNumID', 'dTotalGs'],
    ],
    'trGeVeConf' => [
      'linea' => 67,
      'hijos' => ['Id', 'iTipConf', 'dFecRecep'],
    ],
    'trGeVeDisconf' => [
      'linea' => 80,
      'hijos' => ['Id', 'mOtEve'],
    ],
    'trGeVeDescon' => [
      'linea' => 92,
      'hijos' => ['Id', 'dFecEmi', 'dFecRecep', 'iTipRec', 'dNomRec', 'dRucRec', 'dDVRec', 'dTipIDRec', 'dNumID', 'mOtEve'],
    ],
    'trGeVeEnd' => [
      'linea' => 231,
      'hijos' => ['Id', 'iTipRec', 'dNomRec', 'dRucRec', 'dDVRec', 'dTipIDRec', 'dNumIDRec', 'dRucEmi', 'dDVEmi', 'dNomEmi', 'dTipEnd', 'iTipFac', 'dNomFac', 'dRucFac', 'dDVFac', 'dNumCon', 'dNumRegPubCon', 'dTotalGs', 'dPorDes', 'dMonDesMonExt', 'dTipCamDesMonExt', 'dMonDesGs', 'dTotOpeEndGs'],
    ],
    'trGeVeTr' => [
      'linea' => 264,
      'hijos' => ['Id', 'dMotEv', 'cDepEnt', 'dDesDepEnt', 'cDisEnt', 'dDesDisEnt', 'cCiuEnt', 'dDesCiuEnt', 'dDirEnt', 'dNumCas', 'dCompDir1', 'dNomChof', 'dNumIDChof', 'iNatTrans', 'dRucTrans', 'dDVTrans', 'dNomTrans', 'iTipIDTrans', 'dDTipIDTrans', 'dNumIDTrans', 'iTipTrans', 'dDesTipTrans', 'iModTrans', 'dDesModTrans', 'dTiVehTras', 'dMarVeh', 'dTipIdenVeh', 'dNroIDVeh', 'dNroMatVeh'],
    ],
    'tgGroupEvt' => [
      'linea' => 363,
      'hijos' => ['rGeVeCan', 'rGeVeInu', 'rGeVeNotRec', 'rGeVeConf', 'rGeVeDisconf', 'rGeVeDescon', 'rGeVeEnd', 'rGeVeTr', 'rGEveNom'],
    ],
    'trGEveNom' => [
      'linea' => 382,
      'hijos' => ['Id', 'mOtEve', 'iNatRec', 'iTiOpe', 'cPaisRec', 'dDesPaisRe', 'iTiContRec', 'dRucRec', 'dDVRec', 'iTipIDRec', 'dDTipIDRec', 'dNumIDRec', 'dNomRec', 'dNomFanRec', 'dDirRec', 'dNumCasRec', 'cDepRec', 'dDesDepRec', 'cDisRec', 'dDesDisRec', 'cCiuRec', 'dDesCiuRec', 'dTelRec', 'dCelRec', 'dEmailRec', 'dCodCliente'],
    ],
    'trEve' => [
      'linea' => 480,
      'hijos' => ['dFecFirma', 'dVerFor', 'gGroupTiEvt'],
    ],
    'trGesEve' => [
      'linea' => 546,
      'hijos' => ['rEve', 'Signature'],
    ],
    'tgGroupGesEve' => [
      'linea' => 561,
      'hijos' => ['rGesEve'],
    ],
  ],
  'elementos' => [
    'gGroupGesEve' => [
      ['nombre' => 'gGroupGesEve', 'nombreOriginal' => 'gGroupGesEve', 'tipo' => 'tgGroupGesEve', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => NULL, 'contenedor' => 'sequence', 'linea' => 9, 'campoMT' => 'GDE000', 'esGrupo' => true, 'xsd' => 'siRecepEvento_v150.xsd'],
    ],
    'Id' => [
      ['nombre' => 'Id', 'nombreOriginal' => 'Id', 'tipo' => 'tId', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeCan', 'contenedor' => 'sequence', 'linea' => 24, 'campoMT' => 'GEC002', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'Id', 'nombreOriginal' => 'Id', 'tipo' => 'tId', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeNotRec', 'contenedor' => 'sequence', 'linea' => 54, 'campoMT' => 'GEN002', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'Id', 'nombreOriginal' => 'Id', 'tipo' => 'tId', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeConf', 'contenedor' => 'sequence', 'linea' => 74, 'campoMT' => 'GCO002', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'Id', 'nombreOriginal' => 'Id', 'tipo' => 'tId', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeDisconf', 'contenedor' => 'sequence', 'linea' => 87, 'campoMT' => 'GDI002', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'Id', 'nombreOriginal' => 'Id', 'tipo' => 'tId', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeDescon', 'contenedor' => 'sequence', 'linea' => 99, 'campoMT' => 'GED002', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'Id', 'nombreOriginal' => 'Id', 'tipo' => 'tId', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 238, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'Id', 'nombreOriginal' => 'Id', 'tipo' => 'tId', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 271, 'campoMT' => 'GET002', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'Id', 'nombreOriginal' => 'Id', 'tipo' => 'tId', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 389, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'mOtEve' => [
      ['nombre' => 'mOtEve', 'nombreOriginal' => 'mOtEve', 'tipo' => 'tmotEve', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeCan', 'contenedor' => 'sequence', 'linea' => 25, 'campoMT' => 'GEC003', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'mOtEve', 'nombreOriginal' => 'mOtEve', 'tipo' => 'tmotEve', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeInu', 'contenedor' => 'sequence', 'linea' => 42, 'campoMT' => 'GEI008', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'mOtEve', 'nombreOriginal' => 'mOtEve', 'tipo' => 'tmotEve', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeDisconf', 'contenedor' => 'sequence', 'linea' => 88, 'campoMT' => 'GDI004', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'mOtEve', 'nombreOriginal' => 'mOtEve', 'tipo' => 'tmotEve', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeDescon', 'contenedor' => 'sequence', 'linea' => 108, 'campoMT' => 'GED011', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'mOtEve', 'nombreOriginal' => 'mOtEve', 'tipo' => 'tmotEve', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 390, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dNumTim' => [
      ['nombre' => 'dNumTim', 'nombreOriginal' => 'dNumTim', 'tipo' => 'tdNumTim', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeInu', 'contenedor' => 'sequence', 'linea' => 36, 'campoMT' => 'GEI002', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dEst' => [
      ['nombre' => 'dEst', 'nombreOriginal' => 'dEst', 'tipo' => 'tdEst', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeInu', 'contenedor' => 'sequence', 'linea' => 37, 'campoMT' => 'GEI003', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dPunExp' => [
      ['nombre' => 'dPunExp', 'nombreOriginal' => 'dPunExp', 'tipo' => 'tdPunExp', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeInu', 'contenedor' => 'sequence', 'linea' => 38, 'campoMT' => 'GEI004', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dNumIn' => [
      ['nombre' => 'dNumIn', 'nombreOriginal' => 'dNumIn', 'tipo' => 'tdNumDE', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeInu', 'contenedor' => 'sequence', 'linea' => 39, 'campoMT' => 'GEI005', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dNumFin' => [
      ['nombre' => 'dNumFin', 'nombreOriginal' => 'dNumFin', 'tipo' => 'tdNumDE', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeInu', 'contenedor' => 'sequence', 'linea' => 40, 'campoMT' => 'GEI006', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'iTiDE' => [
      ['nombre' => 'iTiDE', 'nombreOriginal' => 'iTiDE', 'tipo' => 'tiTiDEEv', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeInu', 'contenedor' => 'sequence', 'linea' => 41, 'campoMT' => 'GEI007', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dSerieNum' => [
      ['nombre' => 'dSerieNum', 'nombreOriginal' => 'dSerieNum', 'tipo' => 'tserieNum', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeInu', 'contenedor' => 'sequence', 'linea' => 43, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dFecEmi' => [
      ['nombre' => 'dFecEmi', 'nombreOriginal' => 'dFecEmi', 'tipo' => 'fecHhmmss', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeNotRec', 'contenedor' => 'sequence', 'linea' => 55, 'campoMT' => 'GEN003', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'dFecEmi', 'nombreOriginal' => 'dFecEmi', 'tipo' => 'fecHhmmss', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeDescon', 'contenedor' => 'sequence', 'linea' => 100, 'campoMT' => 'GED003', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dFecRecep' => [
      ['nombre' => 'dFecRecep', 'nombreOriginal' => 'dFecRecep', 'tipo' => 'fecHhmmss', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeNotRec', 'contenedor' => 'sequence', 'linea' => 56, 'campoMT' => 'GEN004', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'dFecRecep', 'nombreOriginal' => 'dFecRecep', 'tipo' => 'fecHhmmss', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeConf', 'contenedor' => 'sequence', 'linea' => 76, 'campoMT' => 'GCO004', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'dFecRecep', 'nombreOriginal' => 'dFecRecep', 'tipo' => 'fecHhmmss', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeDescon', 'contenedor' => 'sequence', 'linea' => 101, 'campoMT' => 'GED004', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'iTipRec' => [
      ['nombre' => 'iTipRec', 'nombreOriginal' => 'iTipRec', 'tipo' => 'tiTipEve', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeNotRec', 'contenedor' => 'sequence', 'linea' => 57, 'campoMT' => 'GEN005', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'iTipRec', 'nombreOriginal' => 'iTipRec', 'tipo' => 'tiTipEve', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeDescon', 'contenedor' => 'sequence', 'linea' => 102, 'campoMT' => 'GED005', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'iTipRec', 'nombreOriginal' => 'iTipRec', 'tipo' => 'tiTipEve', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 239, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dNomRec' => [
      ['nombre' => 'dNomRec', 'nombreOriginal' => 'dNomRec', 'tipo' => 'tdNomRec', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeNotRec', 'contenedor' => 'sequence', 'linea' => 58, 'campoMT' => 'GEN006', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'dNomRec', 'nombreOriginal' => 'dNomRec', 'tipo' => 'tdNomRec', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeDescon', 'contenedor' => 'sequence', 'linea' => 103, 'campoMT' => 'GED006', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'dNomRec', 'nombreOriginal' => 'dNomRec', 'tipo' => 'tdNom', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 240, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'dNomRec', 'nombreOriginal' => 'dNomRec', 'tipo' => 'tdNomRec', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 401, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dRucRec' => [
      ['nombre' => 'dRucRec', 'nombreOriginal' => 'dRucRec', 'tipo' => 'tRuc', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeNotRec', 'contenedor' => 'sequence', 'linea' => 59, 'campoMT' => 'GEN007', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'dRucRec', 'nombreOriginal' => 'dRucRec', 'tipo' => 'tRuc', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeDescon', 'contenedor' => 'sequence', 'linea' => 104, 'campoMT' => 'GED007', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'dRucRec', 'nombreOriginal' => 'dRucRec', 'tipo' => 'tRuc', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 241, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'dRucRec', 'nombreOriginal' => 'dRucRec', 'tipo' => 'tRuc', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 396, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dDVRec' => [
      ['nombre' => 'dDVRec', 'nombreOriginal' => 'dDVRec', 'tipo' => 'tDVer', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeNotRec', 'contenedor' => 'sequence', 'linea' => 60, 'campoMT' => 'GEN008', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'dDVRec', 'nombreOriginal' => 'dDVRec', 'tipo' => 'tDVer', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeDescon', 'contenedor' => 'sequence', 'linea' => 105, 'campoMT' => 'GED008', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'dDVRec', 'nombreOriginal' => 'dDVRec', 'tipo' => 'tDVer', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 242, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'dDVRec', 'nombreOriginal' => 'dDVRec', 'tipo' => 'tDVer', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 397, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dTipIDRec' => [
      ['nombre' => 'dTipIDRec', 'nombreOriginal' => 'dTipIDRec', 'tipo' => 'tiTipDocRec', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeNotRec', 'contenedor' => 'sequence', 'linea' => 61, 'campoMT' => 'GEN009', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'dTipIDRec', 'nombreOriginal' => 'dTipIDRec', 'tipo' => 'tiTipDoc', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeDescon', 'contenedor' => 'sequence', 'linea' => 106, 'campoMT' => 'GED009', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'dTipIDRec', 'nombreOriginal' => 'dTipIDRec', 'tipo' => 'tiTipDoc', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 243, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dNumID' => [
      ['nombre' => 'dNumID', 'nombreOriginal' => 'dNumID', 'tipo' => 'tdNumDocId', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeNotRec', 'contenedor' => 'sequence', 'linea' => 62, 'campoMT' => 'GEN010', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'dNumID', 'nombreOriginal' => 'dNumID', 'tipo' => 'tdNumDocId', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeDescon', 'contenedor' => 'sequence', 'linea' => 107, 'campoMT' => 'GED010', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dTotalGs' => [
      ['nombre' => 'dTotalGs', 'nombreOriginal' => 'dTotalGs', 'tipo' => 'tMontoBase', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeNotRec', 'contenedor' => 'sequence', 'linea' => 63, 'campoMT' => 'GEN011', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'dTotalGs', 'nombreOriginal' => 'dTotalGs', 'tipo' => 'tMontoBase', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 255, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'iTipConf' => [
      ['nombre' => 'iTipConf', 'nombreOriginal' => 'iTipConf', 'tipo' => 'tiTipEve', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeConf', 'contenedor' => 'sequence', 'linea' => 75, 'campoMT' => 'GCO003', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dNumIDRec' => [
      ['nombre' => 'dNumIDRec', 'nombreOriginal' => 'dNumIDRec', 'tipo' => 'tdNumDocId', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 244, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
      ['nombre' => 'dNumIDRec', 'nombreOriginal' => 'dNumIDRec', 'tipo' => 'tdNumDocId', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 400, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dRucEmi' => [
      ['nombre' => 'dRucEmi', 'nombreOriginal' => 'dRucEmi', 'tipo' => 'tRuc', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 245, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dDVEmi' => [
      ['nombre' => 'dDVEmi', 'nombreOriginal' => 'dDVEmi', 'tipo' => 'tDVer', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 246, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dNomEmi' => [
      ['nombre' => 'dNomEmi', 'nombreOriginal' => 'dNomEmi', 'tipo' => 'tdNom', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 247, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dTipEnd' => [
      ['nombre' => 'dTipEnd', 'nombreOriginal' => 'dTipEnd', 'tipo' => 'tdTipEnd', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 248, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'iTipFac' => [
      ['nombre' => 'iTipFac', 'nombreOriginal' => 'iTipFac', 'tipo' => 'tiTipFac', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 249, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dNomFac' => [
      ['nombre' => 'dNomFac', 'nombreOriginal' => 'dNomFac', 'tipo' => 'tdNom', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 250, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dRucFac' => [
      ['nombre' => 'dRucFac', 'nombreOriginal' => 'dRucFac', 'tipo' => 'tRuc', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 251, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dDVFac' => [
      ['nombre' => 'dDVFac', 'nombreOriginal' => 'dDVFac', 'tipo' => 'tDVer', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 252, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dNumCon' => [
      ['nombre' => 'dNumCon', 'nombreOriginal' => 'dNumCon', 'tipo' => 'tdContr', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 253, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dNumRegPubCon' => [
      ['nombre' => 'dNumRegPubCon', 'nombreOriginal' => 'dNumRegPubCon', 'tipo' => 'tdContr', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 254, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dPorDes' => [
      ['nombre' => 'dPorDes', 'nombreOriginal' => 'dPorDes', 'tipo' => 'tMontoBasePorc', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 256, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dMonDesMonExt' => [
      ['nombre' => 'dMonDesMonExt', 'nombreOriginal' => 'dMonDesMonExt', 'tipo' => 'tMontoBase', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 257, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dTipCamDesMonExt' => [
      ['nombre' => 'dTipCamDesMonExt', 'nombreOriginal' => 'dTipCamDesMonExt', 'tipo' => 'tMontoBase', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 258, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dMonDesGs' => [
      ['nombre' => 'dMonDesGs', 'nombreOriginal' => 'dMonDesGs', 'tipo' => 'tMontoBase', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 259, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dTotOpeEndGs' => [
      ['nombre' => 'dTotOpeEndGs', 'nombreOriginal' => 'dTotOpeEndGs', 'tipo' => 'tMontoBase', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeEnd', 'contenedor' => 'sequence', 'linea' => 260, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dMotEv' => [
      ['nombre' => 'dMotEv', 'nombreOriginal' => 'dMotEv', 'tipo' => 'tdMotEv', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 272, 'campoMT' => 'GET003', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'cDepEnt' => [
      ['nombre' => 'cDepEnt', 'nombreOriginal' => 'cDepEnt', 'tipo' => 'tcDepEnt', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 273, 'campoMT' => 'GET004', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dDesDepEnt' => [
      ['nombre' => 'dDesDepEnt', 'nombreOriginal' => 'dDesDepEnt', 'tipo' => 'tdDesDepEnt', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 274, 'campoMT' => 'GET005', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'cDisEnt' => [
      ['nombre' => 'cDisEnt', 'nombreOriginal' => 'cDisEnt', 'tipo' => 'tcDisEnt', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 275, 'campoMT' => 'GET006', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dDesDisEnt' => [
      ['nombre' => 'dDesDisEnt', 'nombreOriginal' => 'dDesDisEnt', 'tipo' => 'tdDesDisEnt', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 276, 'campoMT' => 'GET007', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'cCiuEnt' => [
      ['nombre' => 'cCiuEnt', 'nombreOriginal' => 'cCiuEnt', 'tipo' => 'tcCiuEnt', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 277, 'campoMT' => 'GET008', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dDesCiuEnt' => [
      ['nombre' => 'dDesCiuEnt', 'nombreOriginal' => 'dDesCiuEnt', 'tipo' => 'tdDesCiuEnt', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 278, 'campoMT' => 'GET009', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dDirEnt' => [
      ['nombre' => 'dDirEnt', 'nombreOriginal' => 'dDirEnt', 'tipo' => 'tdDirEnt', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 279, 'campoMT' => 'GET010', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dNumCas' => [
      ['nombre' => 'dNumCas', 'nombreOriginal' => 'dNumCas', 'tipo' => 'tdNumCasTr', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 280, 'campoMT' => 'GET011', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dCompDir1' => [
      ['nombre' => 'dCompDir1', 'nombreOriginal' => 'dCompDir1', 'tipo' => 'tdDirEnt', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 281, 'campoMT' => 'GET012', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dNomChof' => [
      ['nombre' => 'dNomChof', 'nombreOriginal' => 'dNomChof', 'tipo' => 'tdNomRec', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 282, 'campoMT' => 'GET013', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dNumIDChof' => [
      ['nombre' => 'dNumIDChof', 'nombreOriginal' => 'dNumIDChof', 'tipo' => 'tdNumDocId', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 283, 'campoMT' => 'GET014', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'iNatTrans' => [
      ['nombre' => 'iNatTrans', 'nombreOriginal' => 'iNatTrans', 'tipo' => 'tiTipEve', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 284, 'campoMT' => 'GET015', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dRucTrans' => [
      ['nombre' => 'dRucTrans', 'nombreOriginal' => 'dRucTrans', 'tipo' => 'tRuc', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 285, 'campoMT' => 'GET016', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dDVTrans' => [
      ['nombre' => 'dDVTrans', 'nombreOriginal' => 'dDVTrans', 'tipo' => 'tDVer', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 286, 'campoMT' => 'GET017', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dNomTrans' => [
      ['nombre' => 'dNomTrans', 'nombreOriginal' => 'dNomTrans', 'tipo' => 'tdNomRec', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 287, 'campoMT' => 'GET018', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'iTipIDTrans' => [
      ['nombre' => 'iTipIDTrans', 'nombreOriginal' => 'iTipIDTrans', 'tipo' => 'tiTipDoc', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 288, 'campoMT' => 'GET019', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dDTipIDTrans' => [
      ['nombre' => 'dDTipIDTrans', 'nombreOriginal' => 'dDTipIDTrans', 'tipo' => 'tdDtipDoc', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 289, 'campoMT' => 'GET020', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dNumIDTrans' => [
      ['nombre' => 'dNumIDTrans', 'nombreOriginal' => 'dNumIDTrans', 'tipo' => 'tdNumDocId', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 290, 'campoMT' => 'GET021', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'iTipTrans' => [
      ['nombre' => 'iTipTrans', 'nombreOriginal' => 'iTipTrans', 'tipo' => 'tiTipTrans', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 291, 'campoMT' => 'GET022', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dDesTipTrans' => [
      ['nombre' => 'dDesTipTrans', 'nombreOriginal' => 'dDesTipTrans', 'tipo' => 'tdDesTipTrans', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 292, 'campoMT' => 'GET023', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'iModTrans' => [
      ['nombre' => 'iModTrans', 'nombreOriginal' => 'iModTrans', 'tipo' => 'tdMotEv', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 293, 'campoMT' => 'GET024', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dDesModTrans' => [
      ['nombre' => 'dDesModTrans', 'nombreOriginal' => 'dDesModTrans', 'tipo' => 'tdDesModTrans', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 294, 'campoMT' => 'GET025', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dTiVehTras' => [
      ['nombre' => 'dTiVehTras', 'nombreOriginal' => 'dTiVehTras', 'tipo' => 'tdTiVehTras', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 295, 'campoMT' => 'GET026', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dMarVeh' => [
      ['nombre' => 'dMarVeh', 'nombreOriginal' => 'dMarVeh', 'tipo' => 'tdMarVeh', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 296, 'campoMT' => 'GET027', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dTipIdenVeh' => [
      ['nombre' => 'dTipIdenVeh', 'nombreOriginal' => 'dTipIdenVeh', 'tipo' => 'tdTipIdenVeh', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 297, 'campoMT' => 'GET028', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dNroIDVeh' => [
      ['nombre' => 'dNroIDVeh', 'nombreOriginal' => 'dNroIDVeh', 'tipo' => 'tdNroIDVeh', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 298, 'campoMT' => 'GET029', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dNroMatVeh' => [
      ['nombre' => 'dNroMatVeh', 'nombreOriginal' => 'dNroMatVeh', 'tipo' => 'tdNroMatVeh', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGeVeTr', 'contenedor' => 'sequence', 'linea' => 299, 'campoMT' => 'GET030', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'rGeVeCan' => [
      ['nombre' => 'rGeVeCan', 'nombreOriginal' => 'rGeVeCan', 'tipo' => 'trGeVeCan', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'tgGroupEvt', 'contenedor' => 'choice', 'linea' => 370, 'campoMT' => 'GEC001', 'esGrupo' => true, 'xsd' => 'Evento_v150.xsd'],
    ],
    'rGeVeInu' => [
      ['nombre' => 'rGeVeInu', 'nombreOriginal' => 'rGeVeInu', 'tipo' => 'trGeVeInu', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'tgGroupEvt', 'contenedor' => 'choice', 'linea' => 371, 'campoMT' => 'GEI001', 'esGrupo' => true, 'xsd' => 'Evento_v150.xsd'],
    ],
    'rGeVeNotRec' => [
      ['nombre' => 'rGeVeNotRec', 'nombreOriginal' => 'rGeVeNotRec', 'tipo' => 'trGeVeNotRec', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'tgGroupEvt', 'contenedor' => 'choice', 'linea' => 372, 'campoMT' => 'GEN001', 'esGrupo' => true, 'xsd' => 'Evento_v150.xsd'],
    ],
    'rGeVeConf' => [
      ['nombre' => 'rGeVeConf', 'nombreOriginal' => 'rGeVeConf', 'tipo' => 'trGeVeConf', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'tgGroupEvt', 'contenedor' => 'choice', 'linea' => 373, 'campoMT' => 'GCO001', 'esGrupo' => true, 'xsd' => 'Evento_v150.xsd'],
    ],
    'rGeVeDisconf' => [
      ['nombre' => 'rGeVeDisconf', 'nombreOriginal' => 'rGeVeDisconf', 'tipo' => 'trGeVeDisconf', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'tgGroupEvt', 'contenedor' => 'choice', 'linea' => 374, 'campoMT' => 'GDI001', 'esGrupo' => true, 'xsd' => 'Evento_v150.xsd'],
    ],
    'rGeVeDescon' => [
      ['nombre' => 'rGeVeDescon', 'nombreOriginal' => 'rGeVeDescon', 'tipo' => 'trGeVeDescon', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'tgGroupEvt', 'contenedor' => 'choice', 'linea' => 375, 'campoMT' => 'GED001', 'esGrupo' => true, 'xsd' => 'Evento_v150.xsd'],
    ],
    'rGeVeEnd' => [
      ['nombre' => 'rGeVeEnd', 'nombreOriginal' => 'rGeVeEnd', 'tipo' => 'trGeVeEnd', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'tgGroupEvt', 'contenedor' => 'choice', 'linea' => 376, 'campoMT' => NULL, 'esGrupo' => true, 'xsd' => 'Evento_v150.xsd'],
    ],
    'rGeVeTr' => [
      ['nombre' => 'rGeVeTr', 'nombreOriginal' => 'rGeVeTr', 'tipo' => 'trGeVeTr', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'tgGroupEvt', 'contenedor' => 'choice', 'linea' => 377, 'campoMT' => 'GET001', 'esGrupo' => true, 'xsd' => 'Evento_v150.xsd'],
    ],
    'rGEveNom' => [
      ['nombre' => 'rGEveNom', 'nombreOriginal' => 'rGEveNom', 'tipo' => 'trGEveNom', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'tgGroupEvt', 'contenedor' => 'choice', 'linea' => 378, 'campoMT' => NULL, 'esGrupo' => true, 'xsd' => 'Evento_v150.xsd'],
    ],
    'iNatRec' => [
      ['nombre' => 'iNatRec', 'nombreOriginal' => 'iNatRec', 'tipo' => 'tiTipEve', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 391, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'iTiOpe' => [
      ['nombre' => 'iTiOpe', 'nombreOriginal' => 'iTiOpe', 'tipo' => 'tiTiOpeEv', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 392, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'cPaisRec' => [
      ['nombre' => 'cPaisRec', 'nombreOriginal' => 'cPaisRec', 'tipo' => 'paisType', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 393, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dDesPaisRe' => [
      ['nombre' => 'dDesPaisRe', 'nombreOriginal' => 'dDesPaisRe', 'tipo' => 'tDesPais', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 394, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'iTiContRec' => [
      ['nombre' => 'iTiContRec', 'nombreOriginal' => 'iTiContRec', 'tipo' => 'tiTipCont', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 395, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'iTipIDRec' => [
      ['nombre' => 'iTipIDRec', 'nombreOriginal' => 'iTipIDRec', 'tipo' => 'tiTipDocRec', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 398, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dDTipIDRec' => [
      ['nombre' => 'dDTipIDRec', 'nombreOriginal' => 'dDTipIDRec', 'tipo' => 'tdDtipDocRec', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 399, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dNomFanRec' => [
      ['nombre' => 'dNomFanRec', 'nombreOriginal' => 'dNomFanRec', 'tipo' => 'tdNomRec', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 402, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dDirRec' => [
      ['nombre' => 'dDirRec', 'nombreOriginal' => 'dDirRec', 'tipo' => 'tdDirEnt', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 403, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dNumCasRec' => [
      ['nombre' => 'dNumCasRec', 'nombreOriginal' => 'dNumCasRec', 'tipo' => 'tdNumCas', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 404, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'cDepRec' => [
      ['nombre' => 'cDepRec', 'nombreOriginal' => 'cDepRec', 'tipo' => 'tcDepEnt', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 405, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dDesDepRec' => [
      ['nombre' => 'dDesDepRec', 'nombreOriginal' => 'dDesDepRec', 'tipo' => 'tdDesDepEnt', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 406, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'cDisRec' => [
      ['nombre' => 'cDisRec', 'nombreOriginal' => 'cDisRec', 'tipo' => 'tcDisEnt', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 407, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dDesDisRec' => [
      ['nombre' => 'dDesDisRec', 'nombreOriginal' => 'dDesDisRec', 'tipo' => 'tdDesDisEnt', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 408, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'cCiuRec' => [
      ['nombre' => 'cCiuRec', 'nombreOriginal' => 'cCiuRec', 'tipo' => 'tcCiuEnt', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 409, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dDesCiuRec' => [
      ['nombre' => 'dDesCiuRec', 'nombreOriginal' => 'dDesCiuRec', 'tipo' => 'tdDesCiuEnt', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 410, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dTelRec' => [
      ['nombre' => 'dTelRec', 'nombreOriginal' => 'dTelRec', 'tipo' => 'tdTel', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 411, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dCelRec' => [
      ['nombre' => 'dCelRec', 'nombreOriginal' => 'dCelRec', 'tipo' => 'tdCel', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 412, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dEmailRec' => [
      ['nombre' => 'dEmailRec', 'nombreOriginal' => 'dEmailRec', 'tipo' => 'tEmail', 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 413, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dCodCliente' => [
      ['nombre' => 'dCodCliente', 'nombreOriginal' => 'dCodCliente', 'tipo' => NULL, 'minOccurs' => 0, 'maxOccurs' => 1, 'padre' => 'trGEveNom', 'contenedor' => 'sequence', 'linea' => 414, 'campoMT' => NULL, 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dFecFirma' => [
      ['nombre' => 'dFecFirma', 'nombreOriginal' => 'dFecFirma', 'tipo' => 'fecHhmmss', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trEve', 'contenedor' => 'sequence', 'linea' => 482, 'campoMT' => 'GDE004', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'dVerFor' => [
      ['nombre' => 'dVerFor', 'nombreOriginal' => 'dVerFor', 'tipo' => 'tVerFor', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trEve', 'contenedor' => 'sequence', 'linea' => 483, 'campoMT' => 'GDE005', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'gGroupTiEvt' => [
      ['nombre' => 'gGroupTiEvt', 'nombreOriginal' => 'gGroupTiEvt', 'tipo' => 'tgGroupEvt', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trEve', 'contenedor' => 'sequence', 'linea' => 484, 'campoMT' => 'GDE007', 'esGrupo' => true, 'xsd' => 'Evento_v150.xsd'],
    ],
    'rEve' => [
      ['nombre' => 'rEve', 'nombreOriginal' => 'rEve', 'tipo' => 'trEve', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGesEve', 'contenedor' => 'sequence', 'linea' => 548, 'campoMT' => 'GDE002', 'esGrupo' => true, 'xsd' => 'Evento_v150.xsd'],
    ],
    'Signature' => [
      ['nombre' => 'Signature', 'nombreOriginal' => 'ds:Signature', 'tipo' => 'ds:Signature', 'minOccurs' => 1, 'maxOccurs' => 1, 'padre' => 'trGesEve', 'contenedor' => 'sequence', 'linea' => 549, 'campoMT' => 'GDE008', 'esGrupo' => false, 'xsd' => 'Evento_v150.xsd'],
    ],
    'rGesEve' => [
      ['nombre' => 'rGesEve', 'nombreOriginal' => 'rGesEve', 'tipo' => 'trGesEve', 'minOccurs' => 1, 'maxOccurs' => 15, 'padre' => 'tgGroupGesEve', 'contenedor' => 'sequence', 'linea' => 563, 'campoMT' => 'GDE001', 'esGrupo' => true, 'xsd' => 'Evento_v150.xsd'],
    ],
  ],
  'huerfanos' => [
    'trGeVeRetAce' => ['xsd' => 'Evento_v150.xsd', 'linea' => 112],
    'trGeVeRetAnu' => ['xsd' => 'Evento_v150.xsd', 'linea' => 131],
    'trGeVeCCFF' => ['xsd' => 'Evento_v150.xsd', 'linea' => 151],
    'rGeEvenAntRem' => ['xsd' => 'Evento_v150.xsd', 'linea' => 164],
    'trGeDevCCFF' => ['xsd' => 'Evento_v150.xsd', 'linea' => 175],
    'trGeDeVTr' => ['xsd' => 'Evento_v150.xsd', 'linea' => 192],
    'trGeVeOA' => ['xsd' => 'Evento_v150.xsd', 'linea' => 303],
    'trGeVePC' => ['xsd' => 'Evento_v150.xsd', 'linea' => 318],
    'trGeVeImp' => ['xsd' => 'Evento_v150.xsd', 'linea' => 333],
    'trGeVeDet' => ['xsd' => 'Evento_v150.xsd', 'linea' => 348],
    'tgGroupEvtRecep' => ['xsd' => 'Evento_v150.xsd', 'linea' => 432],
    'tgGroupEvtEmi' => ['xsd' => 'Evento_v150.xsd', 'linea' => 446],
    'tgGroupEvtSet' => ['xsd' => 'Evento_v150.xsd', 'linea' => 464],
    'trEveRecep' => ['xsd' => 'Evento_v150.xsd', 'linea' => 492],
    'trEveEmi' => ['xsd' => 'Evento_v150.xsd', 'linea' => 502],
    'trEveSet' => ['xsd' => 'Evento_v150.xsd', 'linea' => 512],
    'trGesEveRecep' => ['xsd' => 'Evento_v150.xsd', 'linea' => 522],
    'trGesEveEmi' => ['xsd' => 'Evento_v150.xsd', 'linea' => 530],
    'trGesEveSet' => ['xsd' => 'Evento_v150.xsd', 'linea' => 538],
    'dVerFormType' => ['xsd' => 'Evento_Types_v150.xsd', 'linea' => 9],
    'iAmbType' => ['xsd' => 'Evento_Types_v150.xsd', 'linea' => 21],
    'tDateTimeUTC' => ['xsd' => 'Evento_Types_v150.xsd', 'linea' => 99],
    'tdTiGDE' => ['xsd' => 'Evento_Types_v150.xsd', 'linea' => 134],
    'tdRecepFut' => ['xsd' => 'Evento_Types_v150.xsd', 'linea' => 212],
    'tdCodConRet' => ['xsd' => 'Evento_Types_v150.xsd', 'linea' => 226],
    'tdNumTra' => ['xsd' => 'Evento_Types_v150.xsd', 'linea' => 239],
    'tdNomChof' => ['xsd' => 'Evento_Types_v150.xsd', 'linea' => 439],
    'formatFecha' => ['xsd' => 'Evento_Types_v150.xsd', 'linea' => 535],
    'tdObs' => ['xsd' => 'Evento_Types_v150.xsd', 'linea' => 548],
    'tcMotOA' => ['xsd' => 'Evento_Types_v150.xsd', 'linea' => 555],
    'tdMotDesOA' => ['xsd' => 'Evento_Types_v150.xsd', 'linea' => 572],
    'tcMotPC' => ['xsd' => 'Evento_Types_v150.xsd', 'linea' => 591],
    'tdMotDesPC' => ['xsd' => 'Evento_Types_v150.xsd', 'linea' => 607],
    'tcMotImp' => ['xsd' => 'Evento_Types_v150.xsd', 'linea' => 625],
    'tdMotDesImp' => ['xsd' => 'Evento_Types_v150.xsd', 'linea' => 642],
    'tcMotDet' => ['xsd' => 'Evento_Types_v150.xsd', 'linea' => 659],
    'tdMotDesDet' => ['xsd' => 'Evento_Types_v150.xsd', 'linea' => 677],
  ],
  'diferencias' => [
    ['tipo' => 'atributo', 'id' => 'GDE003', 'elemento' => 'Id', 'padre' => 'trEve', 'mt' => 'eventos-respuesta.md:50', 'xsd' => 'Evento_v150.xsd:487', 'detalle' => 'Es un atributo de rEve (trEve), no un elemento: el catálogo lista elementos y libxml nombra a rEve en sus errores.'],
    ['tipo' => 'eliminado', 'id' => 'GDE006', 'elemento' => 'dTiGDE', 'padre' => NULL, 'mt' => 'eventos-respuesta.md:53', 'xsd' => NULL, 'detalle' => 'Tachado en el MT (eliminado en v150) y sin declaración en el XSD.'],
    ['tipo' => 'fuera-del-sobre', 'id' => 'GER001', 'elemento' => 'rGeVeRetAce', 'padre' => 'tgGroupEvtEmi', 'mt' => 'eventos-respuesta.md:143', 'xsd' => 'Evento_v150.xsd:453', 'detalle' => 'rGeVeRetAce se declara en tgGroupEvtEmi (Evento_v150.xsd:453), que no se alcanza desde gGroupGesEve: no forma parte del sobre de siRecepEvento.'],
    ['tipo' => 'fuera-del-sobre', 'id' => 'GER002', 'elemento' => 'Id', 'padre' => 'trGeVeRetAce', 'mt' => 'eventos-respuesta.md:144', 'xsd' => 'Evento_v150.xsd:119', 'detalle' => 'rGeVeRetAce se declara en tgGroupEvtEmi (Evento_v150.xsd:453), que no se alcanza desde gGroupGesEve: no forma parte del sobre de siRecepEvento.'],
    ['tipo' => 'fuera-del-sobre', 'id' => 'GER003', 'elemento' => 'dNumTimRet', 'padre' => 'trGeVeRetAce', 'mt' => 'eventos-respuesta.md:145', 'xsd' => 'Evento_v150.xsd:121', 'detalle' => 'rGeVeRetAce se declara en tgGroupEvtEmi (Evento_v150.xsd:453), que no se alcanza desde gGroupGesEve: no forma parte del sobre de siRecepEvento.'],
    ['tipo' => 'fuera-del-sobre', 'id' => 'GER004', 'elemento' => 'dEstRet', 'padre' => 'trGeVeRetAce', 'mt' => 'eventos-respuesta.md:146', 'xsd' => 'Evento_v150.xsd:122', 'detalle' => 'rGeVeRetAce se declara en tgGroupEvtEmi (Evento_v150.xsd:453), que no se alcanza desde gGroupGesEve: no forma parte del sobre de siRecepEvento.'],
    ['tipo' => 'fuera-del-sobre', 'id' => 'GER005', 'elemento' => 'dPunExpRet', 'padre' => 'trGeVeRetAce', 'mt' => 'eventos-respuesta.md:147', 'xsd' => 'Evento_v150.xsd:123', 'detalle' => 'rGeVeRetAce se declara en tgGroupEvtEmi (Evento_v150.xsd:453), que no se alcanza desde gGroupGesEve: no forma parte del sobre de siRecepEvento.'],
    ['tipo' => 'fuera-del-sobre', 'id' => 'GER006', 'elemento' => 'dNumDocRet', 'padre' => 'trGeVeRetAce', 'mt' => 'eventos-respuesta.md:148', 'xsd' => 'Evento_v150.xsd:124', 'detalle' => 'rGeVeRetAce se declara en tgGroupEvtEmi (Evento_v150.xsd:453), que no se alcanza desde gGroupGesEve: no forma parte del sobre de siRecepEvento.'],
    ['tipo' => 'fuera-del-sobre', 'id' => 'GER007', 'elemento' => 'dCodConRet', 'padre' => 'trGeVeRetAce', 'mt' => 'eventos-respuesta.md:149', 'xsd' => 'Evento_v150.xsd:125', 'detalle' => 'rGeVeRetAce se declara en tgGroupEvtEmi (Evento_v150.xsd:453), que no se alcanza desde gGroupGesEve: no forma parte del sobre de siRecepEvento.'],
    ['tipo' => 'fuera-del-sobre', 'id' => 'GER008', 'elemento' => 'dFeEmiRet', 'padre' => 'trGeVeRetAce', 'mt' => 'eventos-respuesta.md:150', 'xsd' => 'Evento_v150.xsd:126', 'detalle' => 'rGeVeRetAce se declara en tgGroupEvtEmi (Evento_v150.xsd:453), que no se alcanza desde gGroupGesEve: no forma parte del sobre de siRecepEvento.'],
    ['tipo' => 'fuera-del-sobre', 'id' => 'GERA001', 'elemento' => 'rGeVeRetAnu', 'padre' => 'tgGroupEvtEmi', 'mt' => 'eventos-respuesta.md:156', 'xsd' => 'Evento_v150.xsd:454', 'detalle' => 'rGeVeRetAnu se declara en tgGroupEvtEmi (Evento_v150.xsd:454), que no se alcanza desde gGroupGesEve: no forma parte del sobre de siRecepEvento.'],
    ['tipo' => 'fuera-del-sobre', 'id' => 'GERA002', 'elemento' => 'Id', 'padre' => 'trGeVeRetAnu', 'mt' => 'eventos-respuesta.md:157', 'xsd' => 'Evento_v150.xsd:138', 'detalle' => 'rGeVeRetAnu se declara en tgGroupEvtEmi (Evento_v150.xsd:454), que no se alcanza desde gGroupGesEve: no forma parte del sobre de siRecepEvento.'],
    ['tipo' => 'fuera-del-sobre', 'id' => 'GERA003', 'elemento' => 'dNumTimRet', 'padre' => 'trGeVeRetAnu', 'mt' => 'eventos-respuesta.md:158', 'xsd' => 'Evento_v150.xsd:140', 'detalle' => 'rGeVeRetAnu se declara en tgGroupEvtEmi (Evento_v150.xsd:454), que no se alcanza desde gGroupGesEve: no forma parte del sobre de siRecepEvento.'],
    ['tipo' => 'fuera-del-sobre', 'id' => 'GERA004', 'elemento' => 'dEstRet', 'padre' => 'trGeVeRetAnu', 'mt' => 'eventos-respuesta.md:159', 'xsd' => 'Evento_v150.xsd:141', 'detalle' => 'rGeVeRetAnu se declara en tgGroupEvtEmi (Evento_v150.xsd:454), que no se alcanza desde gGroupGesEve: no forma parte del sobre de siRecepEvento.'],
    ['tipo' => 'fuera-del-sobre', 'id' => 'GERA005', 'elemento' => 'dPunExpRet', 'padre' => 'trGeVeRetAnu', 'mt' => 'eventos-respuesta.md:160', 'xsd' => 'Evento_v150.xsd:142', 'detalle' => 'rGeVeRetAnu se declara en tgGroupEvtEmi (Evento_v150.xsd:454), que no se alcanza desde gGroupGesEve: no forma parte del sobre de siRecepEvento.'],
    ['tipo' => 'fuera-del-sobre', 'id' => 'GERA006', 'elemento' => 'dNumDocRet', 'padre' => 'trGeVeRetAnu', 'mt' => 'eventos-respuesta.md:161', 'xsd' => 'Evento_v150.xsd:143', 'detalle' => 'rGeVeRetAnu se declara en tgGroupEvtEmi (Evento_v150.xsd:454), que no se alcanza desde gGroupGesEve: no forma parte del sobre de siRecepEvento.'],
    ['tipo' => 'fuera-del-sobre', 'id' => 'GERA007', 'elemento' => 'dCodConRet', 'padre' => 'trGeVeRetAnu', 'mt' => 'eventos-respuesta.md:162', 'xsd' => 'Evento_v150.xsd:144', 'detalle' => 'rGeVeRetAnu se declara en tgGroupEvtEmi (Evento_v150.xsd:454), que no se alcanza desde gGroupGesEve: no forma parte del sobre de siRecepEvento.'],
    ['tipo' => 'fuera-del-sobre', 'id' => 'GERA008', 'elemento' => 'dFeEmiRet', 'padre' => 'trGeVeRetAnu', 'mt' => 'eventos-respuesta.md:163', 'xsd' => 'Evento_v150.xsd:145', 'detalle' => 'rGeVeRetAnu se declara en tgGroupEvtEmi (Evento_v150.xsd:454), que no se alcanza desde gGroupGesEve: no forma parte del sobre de siRecepEvento.'],
    ['tipo' => 'fuera-del-sobre', 'id' => 'GERA009', 'elemento' => 'dFecAnRet', 'padre' => 'trGeVeRetAnu', 'mt' => 'eventos-respuesta.md:164', 'xsd' => 'Evento_v150.xsd:146', 'detalle' => 'rGeVeRetAnu se declara en tgGroupEvtEmi (Evento_v150.xsd:454), que no se alcanza desde gGroupGesEve: no forma parte del sobre de siRecepEvento.'],
    ['tipo' => 'fuera-del-sobre', 'id' => 'GEA001', 'elemento' => 'rGeVeAnt', 'padre' => 'tgGroupEvtEmi', 'mt' => 'eventos-respuesta.md:170', 'xsd' => 'Evento_v150.xsd:458', 'detalle' => 'rGeVeAnt se declara en tgGroupEvtEmi (Evento_v150.xsd:458), que no se alcanza desde gGroupGesEve: no forma parte del sobre de siRecepEvento.'],
    ['tipo' => 'fuera-del-sobre', 'id' => 'GEA002', 'elemento' => 'Id', 'padre' => 'rGeEvenAntRem', 'mt' => 'eventos-respuesta.md:171', 'xsd' => 'Evento_v150.xsd:171', 'detalle' => 'rGeVeAnt se declara en tgGroupEvtEmi (Evento_v150.xsd:458), que no se alcanza desde gGroupGesEve: no forma parte del sobre de siRecepEvento.'],
    ['tipo' => 'fuera-del-sobre', 'id' => 'GERE001', 'elemento' => 'rGeVeRem', 'padre' => 'tgGroupEvtEmi', 'mt' => 'eventos-respuesta.md:177', 'xsd' => 'Evento_v150.xsd:459', 'detalle' => 'rGeVeRem se declara en tgGroupEvtEmi (Evento_v150.xsd:459), que no se alcanza desde gGroupGesEve: no forma parte del sobre de siRecepEvento.'],
    ['tipo' => 'fuera-del-sobre', 'id' => 'GERE002', 'elemento' => 'Id', 'padre' => 'rGeEvenAntRem', 'mt' => 'eventos-respuesta.md:178', 'xsd' => 'Evento_v150.xsd:171', 'detalle' => 'rGeVeRem se declara en tgGroupEvtEmi (Evento_v150.xsd:459), que no se alcanza desde gGroupGesEve: no forma parte del sobre de siRecepEvento.'],
    ['tipo' => 'ocurrencia', 'id' => 'GET013', 'elemento' => 'dNomChof', 'padre' => 'trGeVeTr', 'mt' => 'eventos-respuesta.md:198', 'xsd' => 'Evento_v150.xsd:282', 'detalle' => 'Ocurrencia 1-1 en el MT y 0-1 en el XSD (minOccurs/maxOccurs de la declaración): se documenta 1-1 (la del MT) por el criterio conservador XSD↔MT; la validación sigue al XSD.'],
    ['tipo' => 'ocurrencia', 'id' => 'GET025', 'elemento' => 'dDesModTrans', 'padre' => 'trGeVeTr', 'mt' => 'eventos-respuesta.md:210', 'xsd' => 'Evento_v150.xsd:294', 'detalle' => 'Ocurrencia 1-1 en el MT y 0-1 en el XSD (minOccurs/maxOccurs de la declaración): se documenta 1-1 (la del MT) por el criterio conservador XSD↔MT; la validación sigue al XSD.'],
    ['tipo' => 'solo-en-xsd', 'id' => NULL, 'elemento' => 'dSerieNum', 'padre' => 'trGeVeInu', 'mt' => NULL, 'xsd' => 'Evento_v150.xsd:43', 'detalle' => 'Se declara en trGeVeInu (rGeVeInu, GEI001) y no tiene fila en las tablas de campos del MT.'],
    ['tipo' => 'solo-en-xsd', 'id' => NULL, 'elemento' => 'rGeVeEnd', 'padre' => 'tgGroupEvt', 'mt' => NULL, 'xsd' => 'Evento_v150.xsd:376', 'detalle' => 'Se declara en tgGroupEvt (gGroupTiEvt, GDE007) y no tiene fila en las tablas de campos del MT: grupo sin tabla de campos en eventos-respuesta.md; sus 23 elementos quedan sin ID del MT.'],
    ['tipo' => 'solo-en-xsd', 'id' => NULL, 'elemento' => 'rGEveNom', 'padre' => 'tgGroupEvt', 'mt' => NULL, 'xsd' => 'Evento_v150.xsd:378', 'detalle' => 'Se declara en tgGroupEvt (gGroupTiEvt, GDE007) y no tiene fila en las tablas de campos del MT: grupo sin tabla de campos en eventos-respuesta.md; sus 26 elementos quedan sin ID del MT.'],
  ],
];
