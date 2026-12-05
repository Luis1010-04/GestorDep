<?php

use App\Http\Controllers\Web\PaginaController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/panel');
Route::get('/ingreso', [PaginaController::class, 'ingreso'])->middleware('guest:web');
Route::get('/panel', [PaginaController::class, 'panel'])->middleware('auth:web');
Route::get('/contrasena', [PaginaController::class, 'contrasena'])->middleware('auth:web');
Route::get('/jugadores', [PaginaController::class, 'jugadores'])->middleware('auth:web');
Route::get('/jugadores/crear', [PaginaController::class, 'crearJugador'])->middleware('auth:web');
Route::get('/jugadores/{jugador}', [PaginaController::class, 'jugador'])->middleware('auth:web')->whereUuid('jugador');
Route::get('/jugadores/{jugador}/editar', [PaginaController::class, 'editarJugador'])->middleware('auth:web')->whereUuid('jugador');
Route::get('/estatus', [PaginaController::class, 'estatus'])->middleware('auth:web');
Route::get('/plantel/categorias', [PaginaController::class, 'categorias'])->middleware('auth:web');
Route::get('/plantel/equipos', [PaginaController::class, 'equipos'])->middleware('auth:web');
Route::get('/plantel/equipos/{equipo}', [PaginaController::class, 'equipo'])->middleware('auth:web')->whereUuid('equipo');
Route::get('/academico/periodos', [PaginaController::class, 'periodos'])->middleware('auth:web');
Route::get('/academico/asignaturas', [PaginaController::class, 'asignaturas'])->middleware('auth:web');
Route::get('/academico/materias', [PaginaController::class, 'materias'])->middleware('auth:web');
Route::get('/academico/materias/{materia}', [PaginaController::class, 'materia'])->middleware('auth:web')->whereUuid('materia');
Route::get('/competencia/lugares', [PaginaController::class, 'lugares'])->middleware('auth:web');
Route::get('/competencia/rivales', [PaginaController::class, 'rivales'])->middleware('auth:web');
Route::get('/competencia/temporadas', [PaginaController::class, 'temporadas'])->middleware('auth:web');
Route::get('/competencia/torneos', [PaginaController::class, 'torneos'])->middleware('auth:web');
Route::get('/entrenamientos/{entrenamiento}', [PaginaController::class, 'entrenamiento'])->middleware('auth:web')->whereUuid('entrenamiento');
Route::get('/partidos/{partido}', [PaginaController::class, 'partido'])->middleware('auth:web')->whereUuid('partido');
Route::get('/rendimiento/pendientes', [PaginaController::class, 'pendientes'])->middleware('auth:web');
Route::get('/rendimiento/plantillas', [PaginaController::class, 'plantillas'])->middleware('auth:web');
