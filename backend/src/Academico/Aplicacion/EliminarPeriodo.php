<?php

namespace Src\Academico\Aplicacion;

use Src\Academico\Dominio\RepositorioDePeriodos;
use Src\Compartido\Dominio\Identificador;

/**
 * Borrado lógico de un periodo (HU-28); las materias que lo usan siguen mostrándolo. El periodo vigente, con la definición
 * de DD-45 que usa la alerta académica, no se borra (DA-164).
 */
final class EliminarPeriodo
{
    public function __construct(
        private readonly RepositorioDePeriodos $periodos,
        private readonly PeriodoVigente $periodoVigente,
    ) {}

    /**
     * @return bool falso si el periodo no existe o ya estaba eliminado
     *
     * @throws PeriodoVigenteNoEliminable si es el periodo vigente
     */
    public function ejecutar(Identificador $id): bool
    {
        if ($this->periodoVigente->identificador()?->igualA($id) === true) {
            throw new PeriodoVigenteNoEliminable;
        }

        return $this->periodos->eliminar($id);
    }
}
