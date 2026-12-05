<?php

namespace Src\Competencia\Infraestructura;

use Illuminate\Database\ConnectionInterface;
use Src\Compartido\Dominio\Identificador;
use Src\Competencia\Aplicacion\NombresDeCatalogos;

/** Lee los nombres sin filtrar `eliminado_en`: un partido o un entrenamiento nombra lo que cita aunque se haya eliminado (PT-21). */
final class NombresDeCatalogosSql implements NombresDeCatalogos
{
    public function __construct(private readonly ConnectionInterface $conexion) {}

    public function lugares(array $ids): array
    {
        return $this->nombres('lugares', $ids);
    }

    public function rivales(array $ids): array
    {
        return $this->nombres('rivales', $ids);
    }

    public function torneos(array $ids): array
    {
        return $this->nombres('torneos', $ids);
    }

    /**
     * @param  list<Identificador>  $ids
     * @return array<string, string>
     */
    private function nombres(string $tabla, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        /** @var array<string, string> $nombres */
        $nombres = $this->conexion->table($tabla)
            ->whereIn('id', array_map(fn (Identificador $id) => $id->valor(), $ids))
            ->pluck('nombre', 'id')
            ->all();

        return $nombres;
    }
}
