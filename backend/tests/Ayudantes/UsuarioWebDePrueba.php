<?php

/*
 * Sesión web de las pruebas de vistas, sin base de datos. Desde PB-10 cada página web exige el rol de sus datos; con los
 * dos roles, estas pruebas abren cualquier página, como antes. Las pruebas del acceso por rol (SeguridadWebTest) usan
 * usuarios guardados en la base con sus roles.
 */

use Src\Compartido\Dominio\Identificador;
use Src\Identidad\Infraestructura\Modelos\UsuarioModelo;
use Tests\TestCase;

function usuarioWebConLosDosRoles(TestCase $prueba): void
{
    $usuario = new class extends UsuarioModelo
    {
        /** @return list<string> */
        public function codigosDeRoles(): array
        {
            return ['docente', 'entrenador'];
        }
    };
    $usuario->id = Identificador::generar()->valor();
    $prueba->actingAs($usuario, 'web');
}
