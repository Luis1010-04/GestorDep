<?php

namespace Src\Competencia\Aplicacion;

use Src\Competencia\Dominio\Entrenamiento;

/** Lectura de un entrenamiento (con o sin sus jugadores) con el nombre de su lugar y de su responsable (PT-21). */
final class EntrenamientoConNombres
{
    public function __construct(
        public readonly Entrenamiento|EntrenamientoConJugadores $entrenamiento,
        public readonly string $lugarNombre,
        public readonly string $responsableNombre,
    ) {}
}
