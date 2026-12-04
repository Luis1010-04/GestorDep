<?php

namespace Src\Academico\Aplicacion;

use Src\Compartido\Dominio\ReglaDeNegocioViolada;

/** El periodo vigente de DD-45 no se puede eliminar (excepción a HU-28 c4, DA-164): sin él se apaga la alerta académica. */
final class PeriodoVigenteNoEliminable extends ReglaDeNegocioViolada
{
    public function __construct()
    {
        parent::__construct('periodo_vigente');
    }
}
