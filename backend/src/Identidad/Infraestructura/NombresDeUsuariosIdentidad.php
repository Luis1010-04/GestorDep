<?php

namespace Src\Identidad\Infraestructura;

use Illuminate\Database\ConnectionInterface;
use Src\Compartido\Aplicacion\NombresDeUsuarios;
use Src\Compartido\Dominio\Identificador;

/** Adaptador del puerto de Compartido: lee `usuarios` sin filtrar `activo` (PT-21). */
final class NombresDeUsuariosIdentidad implements NombresDeUsuarios
{
    public function __construct(private readonly ConnectionInterface $conexion) {}

    public function de(array $usuarios): array
    {
        if ($usuarios === []) {
            return [];
        }

        /** @var array<string, string> $nombres */
        $nombres = $this->conexion->table('usuarios')
            ->whereIn('id', array_map(fn (Identificador $usuario) => $usuario->valor(), $usuarios))
            ->pluck('nombre', 'id')
            ->all();

        return $nombres;
    }
}
