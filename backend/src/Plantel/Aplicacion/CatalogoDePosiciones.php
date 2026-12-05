<?php

namespace Src\Plantel\Aplicacion;

/** Puerto de lectura del catálogo de posiciones (PT-17). */
interface CatalogoDePosiciones
{
    /** @return list<PosicionDelCatalogo> las posiciones sin borrado lógico, por código ascendente */
    public function todas(): array;
}
