<?php

namespace Src\Plantel\Aplicacion;

use Src\Compartido\Dominio\Identificador;

/** Lectura de una posición del catálogo de fábrica (PT-17). */
final class PosicionDelCatalogo
{
    public function __construct(
        public readonly Identificador $id,
        public readonly string $codigo,
        public readonly string $nombre,
    ) {}
}
