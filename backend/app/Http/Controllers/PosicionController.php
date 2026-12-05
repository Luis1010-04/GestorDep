<?php

namespace App\Http\Controllers;

use App\Http\Resources\PosicionRecurso;
use App\Http\Respuestas\Respuesta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Src\Plantel\Aplicacion\ListarPosiciones;
use Src\Plantel\Aplicacion\PosicionDelCatalogo;

class PosicionController extends Controller
{
    /** Sin paginar: no lee `pagina` ni `por_pagina`, como el catálogo de tipos de prueba (PT-17). */
    public function listar(Request $solicitud, ListarPosiciones $listarPosiciones): JsonResponse
    {
        return Respuesta::conDatos(array_map(
            fn (PosicionDelCatalogo $posicion) => (new PosicionRecurso($posicion))->resolve($solicitud),
            $listarPosiciones->ejecutar(),
        ));
    }
}
