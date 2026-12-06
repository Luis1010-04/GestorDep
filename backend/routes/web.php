<?php

use App\Http\Controllers\Web\PaginaController;
use Illuminate\Support\Facades\Route;

// PB-10: cada página exige el rol que la API exige para sus datos; con otro rol responde 403 (resources/views/errors/403).
// Plantel, competencia y rendimiento, el entrenador; académico, el docente; panel, contraseña, jugadores, ficha y estatus, los dos.
Route::redirect('/', '/panel');
Route::get('/ingreso', [PaginaController::class, 'ingreso'])->middleware('guest:web');
Route::get('/panel', [PaginaController::class, 'panel'])->middleware('auth:web');
Route::get('/contrasena', [PaginaController::class, 'contrasena'])->middleware('auth:web');
Route::get('/jugadores', [PaginaController::class, 'jugadores'])->middleware('auth:web');
Route::get('/jugadores/crear', [PaginaController::class, 'crearJugador'])->middleware(['auth:web', 'rol:entrenador']);
Route::get('/jugadores/{jugador}', [PaginaController::class, 'jugador'])->middleware('auth:web')->whereUuid('jugador');
Route::get('/jugadores/{jugador}/editar', [PaginaController::class, 'editarJugador'])->middleware(['auth:web', 'rol:entrenador'])->whereUuid('jugador');
Route::get('/estatus', [PaginaController::class, 'estatus'])->middleware('auth:web');
Route::get('/plantel/categorias', [PaginaController::class, 'categorias'])->middleware(['auth:web', 'rol:entrenador']);
Route::get('/plantel/equipos', [PaginaController::class, 'equipos'])->middleware(['auth:web', 'rol:entrenador']);
Route::get('/plantel/equipos/{equipo}', [PaginaController::class, 'equipo'])->middleware(['auth:web', 'rol:entrenador'])->whereUuid('equipo');
Route::get('/academico/periodos', [PaginaController::class, 'periodos'])->middleware(['auth:web', 'rol:docente']);
Route::get('/academico/asignaturas', [PaginaController::class, 'asignaturas'])->middleware(['auth:web', 'rol:docente']);
Route::get('/academico/materias', [PaginaController::class, 'materias'])->middleware(['auth:web', 'rol:docente']);
Route::get('/academico/materias/{materia}', [PaginaController::class, 'materia'])->middleware(['auth:web', 'rol:docente'])->whereUuid('materia');
Route::get('/competencia/lugares', [PaginaController::class, 'lugares'])->middleware(['auth:web', 'rol:entrenador']);
Route::get('/competencia/rivales', [PaginaController::class, 'rivales'])->middleware(['auth:web', 'rol:entrenador']);
Route::get('/competencia/temporadas', [PaginaController::class, 'temporadas'])->middleware(['auth:web', 'rol:entrenador']);
Route::get('/competencia/torneos', [PaginaController::class, 'torneos'])->middleware(['auth:web', 'rol:entrenador']);
Route::get('/entrenamientos/{entrenamiento}', [PaginaController::class, 'entrenamiento'])->middleware(['auth:web', 'rol:entrenador'])->whereUuid('entrenamiento');
Route::get('/partidos/{partido}', [PaginaController::class, 'partido'])->middleware(['auth:web', 'rol:entrenador'])->whereUuid('partido');
Route::get('/rendimiento/pendientes', [PaginaController::class, 'pendientes'])->middleware(['auth:web', 'rol:entrenador']);
Route::get('/rendimiento/plantillas', [PaginaController::class, 'plantillas'])->middleware(['auth:web', 'rol:entrenador']);
