<?php

namespace Src\Plantel\Infraestructura;

use Illuminate\Database\ConnectionInterface;
use Src\Compartido\Dominio\Identificador;
use Src\Plantel\Aplicacion\CatalogoDePosiciones;
use Src\Plantel\Aplicacion\PosicionDelCatalogo;
use stdClass;

/** Lee `posiciones` en cada consulta: el nombre cambiado en la base se ve sin tocar el código (PT-17). */
final class CatalogoDePosicionesSql implements CatalogoDePosiciones
{
    public function __construct(private readonly ConnectionInterface $conexion) {}

    public function todas(): array
    {
        return array_values($this->conexion->table('posiciones')
            ->whereNull('eliminado_en')
            ->orderBy('codigo')
            ->get(['id', 'codigo', 'nombre'])
            ->map(fn (stdClass $fila) => new PosicionDelCatalogo(Identificador::desdeTexto($fila->id), $fila->codigo, $fila->nombre))
            ->all());
    }
}
