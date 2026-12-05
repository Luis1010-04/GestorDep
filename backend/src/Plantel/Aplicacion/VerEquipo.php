<?php

namespace Src\Plantel\Aplicacion;

use LogicException;
use Src\Compartido\Aplicacion\UsuarioActual;
use Src\Compartido\Dominio\Identificador;
use Src\Plantel\Dominio\RepositorioDeEquipos;

/** Un equipo del entrenador que consulta, con su categoría (PT-20). Uno ajeno o inexistente es 404, nunca 403. */
final class VerEquipo
{
    public function __construct(
        private readonly RepositorioDeEquipos $equipos,
        private readonly UsuarioActual $usuarioActual,
    ) {}

    /** @throws EquipoNoEncontrado */
    public function ejecutar(Identificador $equipoId): EquipoConCategoria
    {
        $entrenador = $this->usuarioActual->identificador() ?? throw new LogicException('usuario_no_identificado');

        return $this->equipos->buscarDelEntrenador($equipoId, $entrenador) ?? throw new EquipoNoEncontrado;
    }
}
