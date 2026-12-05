<?php

namespace Src\Competencia\Aplicacion;

use Src\Compartido\Dominio\Identificador;

/**
 * Nombre de los lugares, rivales y torneos que citan partidos y entrenamientos, aunque estén eliminados (PT-21): los
 * listados de catálogos los excluyen y el partido o el entrenamiento los sigue citando.
 */
interface NombresDeCatalogos
{
    /**
     * @param  list<Identificador>  $ids
     * @return array<string, string> nombre por identificador
     */
    public function lugares(array $ids): array;

    /**
     * @param  list<Identificador>  $ids
     * @return array<string, string> nombre por identificador
     */
    public function rivales(array $ids): array;

    /**
     * @param  list<Identificador>  $ids
     * @return array<string, string> nombre por identificador
     */
    public function torneos(array $ids): array;
}
