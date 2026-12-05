<?php

use App\Http\Controllers\AlertaController;
use App\Http\Controllers\AlineacionYResultadoController;
use App\Http\Controllers\AsignaturaController;
use App\Http\Controllers\AsistenciaController;
use App\Http\Controllers\AsistenciaDeEntrenamientoController;
use App\Http\Controllers\AvisoDeLesionController;
use App\Http\Controllers\CalificacionController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ContrasenaController;
use App\Http\Controllers\ConvocatoriaController;
use App\Http\Controllers\DesempenoController;
use App\Http\Controllers\EntrenamientoController;
use App\Http\Controllers\EquipoController;
use App\Http\Controllers\EquipoJugadorController;
use App\Http\Controllers\EstadoDeDisponibilidadController;
use App\Http\Controllers\EstatusDeJugadoresController;
use App\Http\Controllers\GraficosController;
use App\Http\Controllers\HistorialAcademicoController;
use App\Http\Controllers\HistorialDeCondicionFisicaController;
use App\Http\Controllers\HistorialDeSaludController;
use App\Http\Controllers\InscripcionController;
use App\Http\Controllers\JugadorController;
use App\Http\Controllers\LesionController;
use App\Http\Controllers\LugarController;
use App\Http\Controllers\MateriaController;
use App\Http\Controllers\MedicionController;
use App\Http\Controllers\PartidoController;
use App\Http\Controllers\PeriodoEscolarController;
use App\Http\Controllers\PlantillaEvaluacionController;
use App\Http\Controllers\PosicionController;
use App\Http\Controllers\PruebaFisicaController;
use App\Http\Controllers\RendimientoController;
use App\Http\Controllers\RivalController;
use App\Http\Controllers\SaludController;
use App\Http\Controllers\SesionController;
use App\Http\Controllers\SituacionAcademicaController;
use App\Http\Controllers\TemporadaController;
use App\Http\Controllers\TipoDePruebaController;
use App\Http\Controllers\TorneoController;
use App\Http\Controllers\UmbralController;
use App\Http\Controllers\VistaParaConvocarController;
use Illuminate\Support\Facades\Route;

Route::get('/salud', SaludController::class);

Route::post('/sesion', [SesionController::class, 'iniciar']);

Route::middleware('auth:web')->group(function () {
    Route::get('/sesion', [SesionController::class, 'ver']);
    Route::delete('/sesion', [SesionController::class, 'cerrar']);
    Route::put('/contrasena', [ContrasenaController::class, 'cambiar']);

    Route::get('/jugadores', [JugadorController::class, 'listar']);
    Route::get('/jugadores/busqueda', [JugadorController::class, 'buscar']);
    Route::get('/jugadores/{jugador}', [JugadorController::class, 'ver'])->whereUuid('jugador');
    Route::get('/jugadores/{jugador}/situacion-academica', [SituacionAcademicaController::class, 'ver'])->whereUuid('jugador');
    Route::get('/jugadores/{jugador}/asistencia-entrenamientos', [AsistenciaDeEntrenamientoController::class, 'delJugador'])->whereUuid('jugador');

    Route::middleware('rol:entrenador,docente')->group(function () {
        Route::get('/jugadores/{jugador}/avisos-lesion', [AvisoDeLesionController::class, 'listar'])->whereUuid('jugador');
        Route::post('/jugadores/{jugador}/avisos-lesion', [AvisoDeLesionController::class, 'crear'])->whereUuid('jugador');
        Route::get('/jugadores/{jugador}/estado-disponibilidad', [EstadoDeDisponibilidadController::class, 'consultar'])->whereUuid('jugador');
        Route::get('/jugadores/{jugador}/alertas', [AlertaController::class, 'delJugador'])->whereUuid('jugador');
        Route::get('/estatus-de-jugadores', [EstatusDeJugadoresController::class, 'listar']);
        Route::get('/jugadores/{jugador}/historial/avisos-lesion', [HistorialDeSaludController::class, 'avisos'])->whereUuid('jugador');
        Route::get('/jugadores/{jugador}/historial/estados-disponibilidad', [HistorialDeSaludController::class, 'estados'])->whereUuid('jugador');
        Route::get('/jugadores/{jugador}/graficos', [GraficosController::class, 'delJugador'])->whereUuid('jugador');
    });

    Route::middleware('rol:docente')->group(function () {
        Route::get('/periodos-escolares', [PeriodoEscolarController::class, 'listar']);
        Route::post('/periodos-escolares', [PeriodoEscolarController::class, 'crear']);
        Route::delete('/periodos-escolares/{id}', [PeriodoEscolarController::class, 'eliminar'])->whereUuid('id');

        Route::get('/asignaturas', [AsignaturaController::class, 'listar']);
        Route::post('/asignaturas', [AsignaturaController::class, 'crear']);
        Route::delete('/asignaturas/{id}', [AsignaturaController::class, 'eliminar'])->whereUuid('id');

        Route::get('/materias', [MateriaController::class, 'listar']);
        Route::post('/materias', [MateriaController::class, 'crear']);
        Route::get('/materias/{materia}', [MateriaController::class, 'ver'])->whereUuid('materia');
        Route::put('/materias/{materia}/criterio', [MateriaController::class, 'definirCriterio'])->whereUuid('materia');
        Route::get('/materias/{materia}/inscripciones', [InscripcionController::class, 'listar'])->whereUuid('materia');
        Route::post('/materias/{materia}/inscripciones', [InscripcionController::class, 'crear'])->whereUuid('materia');

        Route::get('/inscripciones/{inscripcion}/calificaciones', [CalificacionController::class, 'listar'])->whereUuid('inscripcion');
        Route::post('/inscripciones/{inscripcion}/calificaciones', [CalificacionController::class, 'crear'])->whereUuid('inscripcion');
        Route::patch('/calificaciones/{calificacion}', [CalificacionController::class, 'corregir'])->whereUuid('calificacion');

        Route::get('/inscripciones/{inscripcion}/asistencias', [AsistenciaController::class, 'listar'])->whereUuid('inscripcion');
        Route::post('/inscripciones/{inscripcion}/asistencias', [AsistenciaController::class, 'crear'])->whereUuid('inscripcion');
        Route::patch('/asistencias-clase/{asistencia}', [AsistenciaController::class, 'corregir'])->whereUuid('asistencia');

        Route::get('/jugadores/{jugador}/historial/calificaciones', [HistorialAcademicoController::class, 'calificaciones'])->whereUuid('jugador');
        Route::get('/jugadores/{jugador}/historial/asistencias-clase', [HistorialAcademicoController::class, 'asistenciasClase'])->whereUuid('jugador');
    });

    Route::middleware('rol:entrenador')->group(function () {
        Route::get('/categorias', [CategoriaController::class, 'listar']);
        Route::post('/categorias', [CategoriaController::class, 'crear']);
        Route::delete('/categorias/{id}', [CategoriaController::class, 'eliminar'])->whereUuid('id');

        Route::get('/posiciones', [PosicionController::class, 'listar']);

        Route::get('/equipos', [EquipoController::class, 'listar']);
        Route::post('/equipos', [EquipoController::class, 'crear']);
        Route::get('/equipos/{equipo}', [EquipoController::class, 'ver'])->whereUuid('equipo');

        Route::post('/equipos/{equipo}/jugadores', [EquipoJugadorController::class, 'asignar'])->whereUuid('equipo');
        Route::patch('/equipos/{equipo}/jugadores/{jugador}', [EquipoJugadorController::class, 'cambiarPosicion'])->whereUuid(['equipo', 'jugador']);

        Route::post('/jugadores', [JugadorController::class, 'crear']);
        Route::patch('/jugadores/{jugador}', [JugadorController::class, 'actualizar'])->whereUuid('jugador');
        Route::post('/jugadores/{jugador}/baja', [JugadorController::class, 'darDeBaja'])->whereUuid('jugador');

        Route::get('/lugares', [LugarController::class, 'listar']);
        Route::post('/lugares', [LugarController::class, 'crear']);
        Route::delete('/lugares/{lugar}', [LugarController::class, 'eliminar'])->whereUuid('lugar');

        Route::get('/rivales', [RivalController::class, 'listar']);
        Route::post('/rivales', [RivalController::class, 'crear']);
        Route::delete('/rivales/{rival}', [RivalController::class, 'eliminar'])->whereUuid('rival');

        Route::get('/temporadas', [TemporadaController::class, 'listar']);
        Route::post('/temporadas', [TemporadaController::class, 'crear']);
        Route::delete('/temporadas/{temporada}', [TemporadaController::class, 'eliminar'])->whereUuid('temporada');

        Route::get('/torneos', [TorneoController::class, 'listar']);
        Route::post('/torneos', [TorneoController::class, 'crear']);
        Route::delete('/torneos/{torneo}', [TorneoController::class, 'eliminar'])->whereUuid('torneo');

        Route::get('/equipos/{equipo}/entrenamientos', [EntrenamientoController::class, 'listar'])->whereUuid('equipo');
        Route::post('/equipos/{equipo}/entrenamientos', [EntrenamientoController::class, 'crear'])->whereUuid('equipo');
        Route::get('/entrenamientos/{entrenamiento}', [EntrenamientoController::class, 'ver'])->whereUuid('entrenamiento');
        Route::patch('/entrenamientos/{entrenamiento}', [EntrenamientoController::class, 'modificar'])->whereUuid('entrenamiento');

        Route::get('/entrenamientos/{entrenamiento}/asistencias', [AsistenciaDeEntrenamientoController::class, 'listar'])->whereUuid('entrenamiento');
        Route::post('/entrenamientos/{entrenamiento}/asistencias', [AsistenciaDeEntrenamientoController::class, 'crear'])->whereUuid('entrenamiento');
        Route::patch('/asistencias-entrenamiento/{asistencia}', [AsistenciaDeEntrenamientoController::class, 'corregir'])->whereUuid('asistencia');
        Route::get('/equipos/{equipo}/asistencia-entrenamientos', [AsistenciaDeEntrenamientoController::class, 'delEquipo'])->whereUuid('equipo');

        Route::get('/equipos/{equipo}/partidos', [PartidoController::class, 'listar'])->whereUuid('equipo');
        Route::post('/equipos/{equipo}/partidos', [PartidoController::class, 'crear'])->whereUuid('equipo');
        Route::get('/partidos/{partido}', [PartidoController::class, 'ver'])->whereUuid('partido');
        Route::patch('/partidos/{partido}', [PartidoController::class, 'modificar'])->whereUuid('partido');

        Route::get('/partidos/{partido}/convocatoria', [ConvocatoriaController::class, 'listar'])->whereUuid('partido');
        Route::post('/partidos/{partido}/convocatoria', [ConvocatoriaController::class, 'crear'])->whereUuid('partido');
        Route::delete('/convocatorias/{convocatoria}', [ConvocatoriaController::class, 'eliminar'])->whereUuid('convocatoria');

        Route::put('/partidos/{partido}/alineacion', [AlineacionYResultadoController::class, 'alineacion'])->whereUuid('partido');
        Route::put('/partidos/{partido}/resultado', [AlineacionYResultadoController::class, 'resultado'])->whereUuid('partido');

        Route::get('/metricas', [RendimientoController::class, 'metricas']);
        Route::get('/partidos/pendientes-de-rendimiento', [RendimientoController::class, 'pendientes']);
        Route::get('/partidos/{partido}/rendimientos', [RendimientoController::class, 'listar'])->whereUuid('partido');
        Route::post('/partidos/{partido}/rendimientos', [RendimientoController::class, 'crear'])->whereUuid('partido');
        Route::patch('/rendimientos/{rendimiento}', [RendimientoController::class, 'corregir'])->whereUuid('rendimiento');
        Route::get('/plantillas-evaluacion', [PlantillaEvaluacionController::class, 'listar']);
        Route::post('/plantillas-evaluacion', [PlantillaEvaluacionController::class, 'crear']);
        Route::get('/equipos/{equipo}/jugadores/{jugador}/umbral', [UmbralController::class, 'consultar'])->whereUuid(['equipo', 'jugador']);
        Route::put('/equipos/{equipo}/jugadores/{jugador}/umbral', [UmbralController::class, 'fijar'])->whereUuid(['equipo', 'jugador']);
        Route::get('/equipos/{equipo}/jugadores/{jugador}/desempeno', [DesempenoController::class, 'consultar'])->whereUuid(['equipo', 'jugador']);
        Route::get('/equipos/{equipo}/graficos', [GraficosController::class, 'delEquipo'])->whereUuid('equipo');
        Route::get('/jugadores/{jugador}/vista-para-convocar', [VistaParaConvocarController::class, 'delJugador'])->whereUuid('jugador');
        Route::get('/equipos/{equipo}/jugadores/para-convocar', [VistaParaConvocarController::class, 'delEquipo'])->whereUuid('equipo');
        Route::get('/partidos/{partido}/convocatoria/vista', [VistaParaConvocarController::class, 'delPartido'])->whereUuid('partido');

        Route::post('/avisos-lesion/{aviso}/descarte', [AvisoDeLesionController::class, 'descartar'])->whereUuid('aviso');
        Route::post('/avisos-lesion/{aviso}/confirmacion', [AvisoDeLesionController::class, 'confirmar'])->whereUuid('aviso');
        Route::patch('/jugadores/{jugador}/estado-disponibilidad', [EstadoDeDisponibilidadController::class, 'cambiar'])->whereUuid('jugador');
        Route::post('/jugadores/{jugador}/estado-disponibilidad/alta', [EstadoDeDisponibilidadController::class, 'darDeAlta'])->whereUuid('jugador');
        Route::get('/jugadores/{jugador}/lesiones', [LesionController::class, 'listar'])->whereUuid('jugador');
        Route::get('/jugadores/{jugador}/historial/lesiones', [HistorialDeSaludController::class, 'lesiones'])->whereUuid('jugador');
        Route::get('/lesiones/{lesion}', [LesionController::class, 'ver'])->whereUuid('lesion');
        Route::patch('/lesiones/{lesion}', [LesionController::class, 'corregir'])->whereUuid('lesion');

        Route::get('/jugadores/{jugador}/mediciones', [MedicionController::class, 'listar'])->whereUuid('jugador');
        Route::post('/jugadores/{jugador}/mediciones', [MedicionController::class, 'registrar'])->whereUuid('jugador');
        Route::get('/jugadores/{jugador}/historial/mediciones', [HistorialDeCondicionFisicaController::class, 'mediciones'])->whereUuid('jugador');

        Route::get('/tipos-prueba', [TipoDePruebaController::class, 'listar']);
        Route::get('/jugadores/{jugador}/pruebas-fisicas', [PruebaFisicaController::class, 'listar'])->whereUuid('jugador');
        Route::post('/jugadores/{jugador}/pruebas-fisicas', [PruebaFisicaController::class, 'registrar'])->whereUuid('jugador');
        Route::get('/jugadores/{jugador}/historial/pruebas-fisicas', [HistorialDeCondicionFisicaController::class, 'pruebas'])->whereUuid('jugador');
    });
});
