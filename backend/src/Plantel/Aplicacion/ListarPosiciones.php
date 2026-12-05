<?php

namespace Src\Plantel\Aplicacion;

/**
 * El catálogo de posiciones, por código ascendente y sin paginar (PT-17). Da el `posicion_id` que piden la alineación,
 * las plantillas de evaluación y el filtro de métricas.
 */
final class ListarPosiciones
{
    public function __construct(private readonly CatalogoDePosiciones $catalogo) {}

    /** @return list<PosicionDelCatalogo> */
    public function ejecutar(): array
    {
        return $this->catalogo->todas();
    }
}
