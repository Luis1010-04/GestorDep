<?php

namespace Src\Competencia\Aplicacion;

use Src\Competencia\Dominio\Partido;

/** Lectura de un partido con el nombre de su lugar, su rival y su torneo (PT-21). */
final class PartidoConNombres
{
    public function __construct(
        public readonly Partido $partido,
        public readonly string $lugarNombre,
        public readonly string $rivalNombre,
        public readonly ?string $torneoNombre,
    ) {}
}
