<?php

namespace Src\Compartido\Aplicacion;

use Src\Compartido\Dominio\Identificador;

/**
 * Nombre de cada usuario, para contextos que no leen las tablas de Identidad (PT-21). El adaptador vive en Identidad e
 * incluye a los usuarios desactivados: el nombre de quien quedó registrado como responsable no se pierde.
 */
interface NombresDeUsuarios
{
    /**
     * @param  list<Identificador>  $usuarios
     * @return array<string, string> nombre por identificador; un usuario que no existe no aparece
     */
    public function de(array $usuarios): array;
}
