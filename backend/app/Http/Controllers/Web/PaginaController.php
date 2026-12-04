<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class PaginaController extends Controller
{
    public function ingreso(): View
    {
        return view('ingreso');
    }

    public function panel(): View
    {
        return view('panel');
    }

    public function contrasena(): View
    {
        return view('modulos.contrasena.editar');
    }

    public function jugadores(): View
    {
        return view('modulos.jugadores.index');
    }

    /** Solo entrega la página; los datos del jugador y su alcance los decide la API. */
    public function jugador(string $jugador): View
    {
        return view('modulos.jugadores.ver', ['jugador' => $jugador]);
    }

    public function crearJugador(): View
    {
        return view('modulos.jugadores.crear');
    }

    public function editarJugador(string $jugador): View
    {
        return view('modulos.jugadores.editar', ['jugador' => $jugador]);
    }

    public function estatus(): View
    {
        return view('modulos.estatus.index');
    }

    public function categorias(): View
    {
        return view('modulos.categorias.index');
    }

    public function equipos(): View
    {
        return view('modulos.equipos.index');
    }

    /** Solo entrega la página; el equipo y si el usuario lo entrena los decide la API. */
    public function equipo(string $equipo): View
    {
        return view('modulos.equipos.ver', ['equipo' => $equipo]);
    }

    public function periodos(): View
    {
        return view('modulos.periodos.index');
    }

    public function asignaturas(): View
    {
        return view('modulos.asignaturas.index');
    }

    public function materias(): View
    {
        return view('modulos.materias.index');
    }

    /** Solo entrega la página; la materia y si es del docente los decide la API (DD-50). */
    public function materia(string $materia): View
    {
        return view('modulos.materias.ver', ['materia' => $materia]);
    }

    public function lugares(): View
    {
        return view('modulos.lugares.index');
    }

    public function rivales(): View
    {
        return view('modulos.rivales.index');
    }

    public function temporadas(): View
    {
        return view('modulos.temporadas.index');
    }

    public function torneos(): View
    {
        return view('modulos.torneos.index');
    }

    /** Solo entrega la página; el entrenamiento y si el usuario entrena su equipo los decide la API. */
    public function entrenamiento(string $entrenamiento): View
    {
        return view('modulos.entrenamientos.ver', ['entrenamiento' => $entrenamiento]);
    }

    /** Solo entrega la página; el partido y si el usuario entrena su equipo los decide la API. */
    public function partido(string $partido): View
    {
        return view('modulos.partidos.ver', ['partido' => $partido]);
    }

    public function pendientes(): View
    {
        return view('modulos.pendientes.index');
    }

    public function plantillas(): View
    {
        return view('modulos.plantillas.index');
    }
}
