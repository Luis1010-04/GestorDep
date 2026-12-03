<?php

namespace Src\Competencia\Aplicacion;

use Src\Compartido\Dominio\ReglaDeNegocioViolada;

/**
 * La temporada que contiene el día de negocio no se puede eliminar (excepción a HU-28 c4, DA-164): sin ella dejan de contar
 * las tarjetas para las alertas deportivas.
 */
final class TemporadaVigenteNoEliminable extends ReglaDeNegocioViolada
{
    public function __construct()
    {
        parent::__construct('temporada_vigente');
    }
}
