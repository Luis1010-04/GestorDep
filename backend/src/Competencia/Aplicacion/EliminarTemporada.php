<?php

namespace Src\Competencia\Aplicacion;

use Src\Compartido\Aplicacion\TemporadaDeFecha;
use Src\Compartido\Dominio\HoyDeNegocio;
use Src\Compartido\Dominio\Identificador;
use Src\Competencia\Dominio\RepositorioDeTemporadas;

/**
 * Borrado lógico de la temporada (HU-28): lo que ya la usa sigue mostrándola, y el historial guarda la baja. La temporada
 * vigente, la que contiene el día de negocio como en las alertas deportivas, no se borra (DA-164).
 */
final class EliminarTemporada
{
    public function __construct(
        private readonly RepositorioDeTemporadas $temporadas,
        private readonly TemporadaDeFecha $temporadaDeFecha,
        private readonly HoyDeNegocio $hoyDeNegocio,
    ) {}

    /**
     * @return bool falso si no existe o ya estaba eliminada
     *
     * @throws TemporadaVigenteNoEliminable si es la temporada vigente
     */
    public function ejecutar(Identificador $id): bool
    {
        if ($this->temporadaDeFecha->de($this->hoyDeNegocio->hoy())?->igualA($id) === true) {
            throw new TemporadaVigenteNoEliminable;
        }

        return $this->temporadas->eliminar($id);
    }
}
