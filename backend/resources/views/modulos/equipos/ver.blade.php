@extends('layouts.app')

@section('titulo', __('interfaz.equipos.ficha_titulo'))

@push('estilos')
    <link href="/assets/vendor/sweetalert2/sweetalert2.min.css" rel="stylesheet">
    <link href="/assets/vendor/datatables/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="/assets/vendor/datatables/css/buttons.bootstrap5.min.css" rel="stylesheet">
    <link href="/assets/css/comun/tablas.css" rel="stylesheet">
    <link href="/assets/css/comun/pestanas.css" rel="stylesheet">
    <link href="/NiceAdmin/assets/vendor/apexcharts/apexcharts.css" rel="stylesheet">
@endpush

@php
    $posiciones = ['portero', 'defensa', 'medio', 'delantero'];
    // Gráfica => [título, campos de GraficosDelEquipo]: el equipo y, con filtro[jugador_id], el jugador (HU-25 c2).
    $graficasDelEquipo = [
        'rendimiento' => ['rendimiento_equipo', 'equipo.rendimiento_partidos jugador.rendimiento_partidos'],
        'asistencia' => ['asistencia_equipo', 'equipo.asistencia_entrenamientos jugador.asistencia_entrenamientos'],
    ];
    // Columna => campos de VistaParaConvocar (HU-24): el jugador, la disponibilidad y las cinco dimensiones.
    $columnasDeLaVista = [
        'jugador' => 'jugador.apellidos jugador.nombres',
        'matricula' => 'jugador.matricula',
        'disponibilidad' => 'disponibilidad.estado disponibilidad.fecha_estimada_regreso disponibilidad.aviso_pendiente disponibilidad.actualizado_en disponibilidad.posiblemente_desactualizado',
        'rendimiento_reciente' => 'rendimiento_reciente.promedio rendimiento_reciente.resultado rendimiento_reciente.actualizado_en rendimiento_reciente.posiblemente_desactualizado',
        'situacion_academica' => 'situacion_academica.periodo.nombre situacion_academica.promedio situacion_academica.porcentaje_asistencia situacion_academica.nivel_riesgo situacion_academica.materias_reprobadas situacion_academica.materias_sin_calificar situacion_academica.dato_incompleto situacion_academica.actualizado_en situacion_academica.posiblemente_desactualizado',
        'asistencia' => 'asistencia.equipo.porcentaje asistencia.equipo.actualizado_en asistencia.equipo.posiblemente_desactualizado asistencia.de_mis_capturas.porcentaje asistencia.de_mis_capturas.actualizado_en asistencia.de_mis_capturas.posiblemente_desactualizado',
        'estado_fisico' => 'estado_fisico.ultima_medicion.peso_kg estado_fisico.ultima_medicion.estatura_cm estado_fisico.ultima_medicion.imc estado_fisico.pruebas.tipo_prueba_id estado_fisico.pruebas.resultado estado_fisico.actualizado_en estado_fisico.posiblemente_desactualizado',
        'progreso' => 'progreso.primero.fecha progreso.primero.valor progreso.ultimo.fecha progreso.ultimo.valor progreso.actualizado_en progreso.posiblemente_desactualizado',
    ];
@endphp

@section('contenido')
    <div class="pagetitle">
        <h1 id="titulo-equipo">{{ __('interfaz.equipos.ficha_titulo') }}</h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/plantel/equipos">{{ __('interfaz.equipos.titulo') }}</a></li>
                <li class="breadcrumb-item active" id="categoria-equipo">{{ __('interfaz.equipos.ficha_titulo') }}</li>
            </ol>
        </nav>
    </div>
    <section class="section" id="equipo" data-equipo="{{ $equipo }}" data-zona="{{ config('app.zona_presentacion') }}">
        <div id="aviso-no-disponible" class="alert alert-warning d-none" role="alert"></div>
        <div id="contenido-equipo">
            <ul class="nav nav-tabs nav-tabs-bordered mb-3 pestanas-desplazables" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="boton-jugadores-equipo" data-bs-toggle="tab" data-bs-target="#pestana-jugadores-equipo" type="button" role="tab">{{ __('interfaz.equipos.pestanas.jugadores') }}</button>
                </li>
                <li class="nav-item" role="presentation" data-roles="entrenador" hidden>
                    <button class="nav-link" id="boton-entrenamientos-equipo" data-bs-toggle="tab" data-bs-target="#pestana-entrenamientos-equipo" type="button" role="tab">{{ __('interfaz.equipos.pestanas.entrenamientos') }}</button>
                </li>
                <li class="nav-item" role="presentation" data-roles="entrenador" hidden>
                    <button class="nav-link" id="boton-asistencia-equipo" data-bs-toggle="tab" data-bs-target="#pestana-asistencia-equipo" type="button" role="tab">{{ __('interfaz.equipos.pestanas.asistencia') }}</button>
                </li>
                <li class="nav-item" role="presentation" data-roles="entrenador" hidden>
                    <button class="nav-link" id="boton-partidos-equipo" data-bs-toggle="tab" data-bs-target="#pestana-partidos-equipo" type="button" role="tab">{{ __('interfaz.equipos.pestanas.partidos') }}</button>
                </li>
                <li class="nav-item" role="presentation" data-roles="entrenador" hidden>
                    <button class="nav-link" id="boton-convocar-equipo" data-bs-toggle="tab" data-bs-target="#pestana-convocar-equipo" type="button" role="tab">{{ __('interfaz.equipos.pestanas.convocar') }}</button>
                </li>
                <li class="nav-item" role="presentation" data-roles="entrenador" hidden>
                    <button class="nav-link" id="boton-graficos-equipo" data-bs-toggle="tab" data-bs-target="#pestana-graficos-equipo" type="button" role="tab">{{ __('interfaz.equipos.pestanas.graficos') }}</button>
                </li>
            </ul>
            <div class="tab-content">
                <div class="tab-pane fade show active" id="pestana-jugadores-equipo" role="tabpanel">
                    <div class="card">
                        <div class="card-body pt-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center">
                                <h2 class="card-title">{{ __('interfaz.equipos.jugadores_titulo') }}</h2>
                                <a class="btn btn-primary btn-sm" href="/jugadores/crear?equipo={{ $equipo }}">{{ __('interfaz.equipos.registrar_jugador') }}</a>
                            </div>
                            <table id="tabla-jugadores-equipo" class="table table-striped table-hover text-nowrap w-100" data-endpoint="GET /jugadores">
                                <thead>
                                    <tr>
                                        <th data-campo="apellidos" data-orden="apellidos">{{ __('interfaz.jugadores.campos.apellidos') }}</th>
                                        <th data-campo="nombres" data-orden="nombres">{{ __('interfaz.jugadores.campos.nombres') }}</th>
                                        <th data-campo="matricula">{{ __('interfaz.jugadores.campos.matricula') }}</th>
                                        <th data-campo="equipos.equipo_id equipos.posicion">{{ __('interfaz.equipos.posicion_en_el_equipo') }}</th>
                                        <th class="no-exportar" data-campo="id">{{ __('interfaz.equipos.acciones') }}</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>

                    <div class="card" id="tarjeta-posicion" hidden>
                        <div class="card-body pt-3">
                            <h2 class="card-title">{{ __('interfaz.equipos.posicion_titulo') }}: <span id="jugador-de-la-posicion"></span></h2>
                            <div id="aviso-posicion" class="alert alert-danger d-none" role="alert"></div>
                            <form id="formulario-posicion" data-endpoint="PATCH /equipos/{equipo}/jugadores/{jugador}" class="row g-2" novalidate>
                                <div class="col-sm-6 col-lg-4">
                                    <label for="posicion-nueva" class="form-label">{{ __('interfaz.equipos.posicion') }}</label>
                                    <select class="form-select" id="posicion-nueva" name="posicion">
                                        @foreach ($posiciones as $posicion)
                                            <option value="{{ $posicion }}">{{ __('interfaz.posiciones.'.$posicion) }}</option>
                                        @endforeach
                                    </select>
                                    <div class="invalid-feedback" data-error-de="posicion"></div>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">{{ __('interfaz.formulario.guardar') }}</button>
                                    <button type="button" class="btn btn-outline-secondary" id="cancelar-posicion">{{ __('interfaz.formulario.cancelar') }}</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="card" id="tarjeta-rendimiento-jugador" hidden>
                        <div class="card-body pt-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center">
                                <h2 class="card-title">{{ __('interfaz.equipos.rendimiento_titulo') }}: <span id="jugador-del-rendimiento"></span></h2>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="cerrar-rendimiento">{{ __('interfaz.equipos.cerrar') }}</button>
                            </div>
                            <div class="row">
                                <div class="col-lg-6">
                                    <h3 class="card-title pb-1">{{ __('interfaz.equipos.desempeno_titulo') }}</h3>
                                    <div id="aviso-desempeno" class="alert alert-warning d-none" role="alert"></div>
                                    <dl class="row" id="desempeno-jugador" data-endpoint="GET /equipos/{equipo}/jugadores/{jugador}/desempeno" hidden>
                                        <dt class="col-sm-6">{{ __('interfaz.equipos.resultado') }}</dt>
                                        <dd class="col-sm-6" data-campo="resultado"></dd>
                                        <dt class="col-sm-6">{{ __('interfaz.equipos.promedio') }}</dt>
                                        <dd class="col-sm-6" data-campo="promedio"></dd>
                                        <dt class="col-sm-6">{{ __('interfaz.equipos.calificacion_minima') }}</dt>
                                        <dd class="col-sm-6" data-campo="calificacion_minima"></dd>
                                        <dt class="col-sm-6">{{ __('interfaz.equipos.ventana_partidos') }}</dt>
                                        <dd class="col-sm-6" data-campo="ventana_partidos"></dd>
                                        <dt class="col-sm-6">{{ __('interfaz.equipos.partidos_considerados') }}</dt>
                                        <dd class="col-sm-6" data-campo="partidos_considerados"></dd>
                                        <dt class="col-sm-6">{{ __('interfaz.equipos.calculado_en') }}</dt>
                                        <dd class="col-sm-6" data-campo="calculado_en"></dd>
                                    </dl>
                                </div>
                                <div class="col-lg-6">
                                    <h3 class="card-title pb-1">{{ __('interfaz.equipos.umbral_titulo') }}</h3>
                                    <div id="aviso-umbral-actual" class="alert alert-warning d-none" role="alert"></div>
                                    <dl class="row" id="umbral-jugador" data-endpoint="GET /equipos/{equipo}/jugadores/{jugador}/umbral" hidden>
                                        <dt class="col-sm-6">{{ __('interfaz.equipos.origen') }}</dt>
                                        <dd class="col-sm-6" data-campo="origen"></dd>
                                        <dt class="col-sm-6">{{ __('interfaz.equipos.plantilla') }}</dt>
                                        <dd class="col-sm-6" data-campo="plantilla_id"></dd>
                                        <dt class="col-sm-6">{{ __('interfaz.equipos.calificacion_minima') }}</dt>
                                        <dd class="col-sm-6" data-campo="calificacion_minima"></dd>
                                        <dt class="col-sm-6">{{ __('interfaz.equipos.ventana_partidos') }}</dt>
                                        <dd class="col-sm-6" data-campo="ventana_partidos"></dd>
                                        <dt class="col-sm-6">{{ __('interfaz.equipos.vigente_desde') }}</dt>
                                        <dd class="col-sm-6" data-campo="vigente_desde"></dd>
                                    </dl>
                                </div>
                            </div>
                            <h3 class="card-title pb-1">{{ __('interfaz.equipos.fijar_titulo') }}</h3>
                            <p class="text-muted small">{{ __('interfaz.equipos.umbral_ayuda') }}</p>
                            <div id="aviso-umbral" class="alert alert-danger d-none" role="alert"></div>
                            <form id="formulario-umbral" data-endpoint="PUT /equipos/{equipo}/jugadores/{jugador}/umbral" class="row g-2" novalidate>
                                <div class="col-sm-6 col-lg-4">
                                    <label for="modo-umbral" class="form-label">{{ __('interfaz.equipos.modo') }}</label>
                                    <select class="form-select" id="modo-umbral">
                                        <option value="plantilla">{{ __('interfaz.equipos.modo_plantilla') }}</option>
                                        <option value="propio">{{ __('interfaz.equipos.modo_propio') }}</option>
                                    </select>
                                </div>
                                <div class="col-sm-6 col-lg-4" data-plantilla>
                                    <label for="plantilla-umbral" class="form-label">{{ __('interfaz.equipos.plantilla_umbral') }}</label>
                                    <select class="form-select" id="plantilla-umbral" name="plantilla_id" data-opcional>
                                        <option value="">{{ __('interfaz.equipos.plantilla_de_fabrica') }}</option>
                                    </select>
                                    <div class="invalid-feedback" data-error-de="plantilla_id"></div>
                                </div>
                                <div class="col-sm-6 col-lg-4" data-valor-propio hidden>
                                    <label for="calificacion-minima-umbral" class="form-label">{{ __('interfaz.equipos.calificacion_minima') }}</label>
                                    <input type="text" inputmode="decimal" class="form-control" id="calificacion-minima-umbral" name="calificacion_minima" autocomplete="off" disabled>
                                    <div class="invalid-feedback" data-error-de="calificacion_minima"></div>
                                </div>
                                <div class="col-sm-6 col-lg-4" data-valor-propio hidden>
                                    <label for="ventana-umbral" class="form-label">{{ __('interfaz.equipos.ventana_partidos') }}</label>
                                    <input type="number" class="form-control" id="ventana-umbral" name="ventana_partidos" min="1" step="1" disabled>
                                    <div class="invalid-feedback" data-error-de="ventana_partidos"></div>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">{{ __('interfaz.equipos.fijar') }}</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body pt-3">
                            <h2 class="card-title">{{ __('interfaz.equipos.asignar_titulo') }}</h2>
                            <p class="text-muted small">{{ __('interfaz.equipos.asignar_ayuda') }}</p>
                            <div id="aviso-asignar" class="alert alert-danger d-none" role="alert"></div>
                            <form id="formulario-asignar" data-endpoint="POST /equipos/{equipo}/jugadores" class="row g-2" novalidate>
                                <div class="col-sm-6 col-lg-4">
                                    <label for="matricula" class="form-label">{{ __('interfaz.equipos.matricula') }}</label>
                                    <input type="text" class="form-control" id="matricula" name="matricula" autocomplete="off">
                                    <div class="invalid-feedback" data-error-de="matricula"></div>
                                </div>
                                <div class="col-sm-6 col-lg-4">
                                    <label for="posicion" class="form-label">{{ __('interfaz.equipos.posicion') }}</label>
                                    <select class="form-select" id="posicion" name="posicion">
                                        <option value="">{{ __('interfaz.formulario.elegir') }}</option>
                                        @foreach ($posiciones as $posicion)
                                            <option value="{{ $posicion }}">{{ __('interfaz.posiciones.'.$posicion) }}</option>
                                        @endforeach
                                    </select>
                                    <div class="invalid-feedback" data-error-de="posicion"></div>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">{{ __('interfaz.equipos.asignar') }}</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="tab-pane fade" id="pestana-entrenamientos-equipo" role="tabpanel">
                    <div class="card">
                        <div class="card-body pt-3">
                            <h2 class="card-title">{{ __('interfaz.entrenamientos.programar') }}</h2>
                            <p class="text-muted small">{{ __('interfaz.entrenamientos.zona_ayuda', ['zona' => config('app.zona_presentacion')]) }}</p>
                            <div id="aviso-entrenamiento" class="alert alert-danger d-none" role="alert"></div>
                            <form id="formulario-entrenamiento" data-endpoint="POST /equipos/{equipo}/entrenamientos" class="row g-2" novalidate>
                                <div class="col-sm-6 col-lg-3">
                                    <label for="inicia_en" class="form-label">{{ __('interfaz.entrenamientos.inicia_en') }}</label>
                                    <input type="datetime-local" class="form-control" id="inicia_en" name="inicia_en">
                                    <div class="invalid-feedback" data-error-de="inicia_en"></div>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <label for="termina_en" class="form-label">{{ __('interfaz.entrenamientos.termina_en') }}</label>
                                    <input type="datetime-local" class="form-control" id="termina_en" name="termina_en">
                                    <div class="invalid-feedback" data-error-de="termina_en"></div>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <label for="lugar_id" class="form-label">{{ __('interfaz.entrenamientos.lugar') }}</label>
                                    <select class="form-select" id="lugar_id" name="lugar_id">
                                        <option value="">{{ __('interfaz.formulario.elegir') }}</option>
                                    </select>
                                    <div class="invalid-feedback" data-error-de="lugar_id"></div>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <span class="form-label d-block">{{ __('interfaz.entrenamientos.responsable') }}</span>
                                    <p class="form-control-plaintext py-1 mb-0" id="responsable-nombre"></p>
                                    <input type="hidden" id="responsable_id" name="responsable_id">
                                    <div class="invalid-feedback d-block" data-error-de="responsable_id"></div>
                                </div>
                                <p class="text-muted small col-12 mb-0">{{ __('interfaz.entrenamientos.responsable_ayuda') }}</p>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">{{ __('interfaz.entrenamientos.guardar') }}</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body pt-3">
                            <h2 class="card-title">{{ __('interfaz.entrenamientos.titulo') }}</h2>
                            <form id="filtros-entrenamientos" data-endpoint="GET /equipos/{equipo}/entrenamientos" class="row g-2 mb-3" novalidate>
                                <div class="col-sm-6 col-lg-3">
                                    <label for="filtro-desde" class="form-label">{{ __('interfaz.entrenamientos.desde') }}</label>
                                    <input type="date" class="form-control" id="filtro-desde" name="filtro[desde]">
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <label for="filtro-hasta" class="form-label">{{ __('interfaz.entrenamientos.hasta') }}</label>
                                    <input type="date" class="form-control" id="filtro-hasta" name="filtro[hasta]">
                                </div>
                            </form>
                            <table id="tabla-entrenamientos" class="table table-striped table-hover text-nowrap w-100" data-endpoint="GET /equipos/{equipo}/entrenamientos">
                                <thead>
                                    <tr>
                                        <th data-campo="inicia_en" data-orden="inicia_en">{{ __('interfaz.entrenamientos.inicia_en') }}</th>
                                        <th data-campo="termina_en">{{ __('interfaz.entrenamientos.termina_en') }}</th>
                                        <th data-campo="lugar.nombre">{{ __('interfaz.entrenamientos.lugar') }}</th>
                                        <th data-campo="responsable.nombre">{{ __('interfaz.entrenamientos.responsable') }}</th>
                                        <th data-campo="estado">{{ __('interfaz.entrenamientos.estado') }}</th>
                                        <th class="no-exportar" data-campo="id">{{ __('interfaz.entrenamientos.acciones') }}</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="tab-pane fade" id="pestana-asistencia-equipo" role="tabpanel" data-endpoint="GET /equipos/{equipo}/asistencia-entrenamientos">
                    <div class="card">
                        <div class="card-body pt-3">
                            <h2 class="card-title">{{ __('interfaz.entrenamientos.asistencia_equipo_titulo') }}</h2>
                            <p class="text-muted" data-mensaje>{{ __('interfaz.jugadores.cargando') }}</p>
                            <div data-contenido hidden>
                                <dl class="row">
                                    <dt class="col-sm-4">{{ __('interfaz.jugadores.campos.porcentaje') }}</dt>
                                    <dd class="col-sm-8" data-campo="porcentaje"></dd>
                                    <dt class="col-sm-4">{{ __('interfaz.jugadores.campos.presentes') }}</dt>
                                    <dd class="col-sm-8" data-campo="presentes"></dd>
                                    <dt class="col-sm-4">{{ __('interfaz.jugadores.campos.faltas') }}</dt>
                                    <dd class="col-sm-8" data-campo="faltas"></dd>
                                    <dt class="col-sm-4">{{ __('interfaz.jugadores.campos.faltas_justificadas') }}</dt>
                                    <dd class="col-sm-8" data-campo="faltas_justificadas"></dd>
                                </dl>
                                <h3 class="card-title pb-1">{{ __('interfaz.entrenamientos.por_jugador') }}</h3>
                                <table id="tabla-asistencia-equipo" class="table table-striped table-hover text-nowrap w-100">
                                    <thead>
                                        <tr>
                                            <th data-campo="por_jugador.apellidos">{{ __('interfaz.jugadores.campos.apellidos') }}</th>
                                            <th data-campo="por_jugador.nombres">{{ __('interfaz.jugadores.campos.nombres') }}</th>
                                            <th data-campo="por_jugador.porcentaje">{{ __('interfaz.jugadores.campos.porcentaje') }}</th>
                                            <th data-campo="por_jugador.presentes">{{ __('interfaz.jugadores.campos.presentes') }}</th>
                                            <th data-campo="por_jugador.faltas">{{ __('interfaz.jugadores.campos.faltas') }}</th>
                                            <th data-campo="por_jugador.faltas_justificadas">{{ __('interfaz.jugadores.campos.faltas_justificadas') }}</th>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="tab-pane fade" id="pestana-partidos-equipo" role="tabpanel">
                    <div class="card">
                        <div class="card-body pt-3">
                            <h2 class="card-title">{{ __('interfaz.partidos.programar') }}</h2>
                            <p class="text-muted small">{{ __('interfaz.entrenamientos.zona_ayuda', ['zona' => config('app.zona_presentacion')]) }} {{ __('interfaz.partidos.torneo_ayuda') }}</p>
                            <div id="aviso-partido" class="alert alert-danger d-none" role="alert"></div>
                            <form id="formulario-partido" data-endpoint="POST /equipos/{equipo}/partidos" class="row g-2" novalidate>
                                <div class="col-sm-6 col-lg-4">
                                    <label for="inicia-partido" class="form-label">{{ __('interfaz.partidos.inicia_en') }}</label>
                                    <input type="datetime-local" class="form-control" id="inicia-partido" name="inicia_en">
                                    <div class="invalid-feedback" data-error-de="inicia_en"></div>
                                </div>
                                <div class="col-sm-6 col-lg-4">
                                    <label for="lugar-partido" class="form-label">{{ __('interfaz.partidos.lugar') }}</label>
                                    <select class="form-select" id="lugar-partido" name="lugar_id">
                                        <option value="">{{ __('interfaz.formulario.elegir') }}</option>
                                    </select>
                                    <div class="invalid-feedback" data-error-de="lugar_id"></div>
                                </div>
                                <div class="col-sm-6 col-lg-4">
                                    <label for="rival-partido" class="form-label">{{ __('interfaz.partidos.rival') }}</label>
                                    <select class="form-select" id="rival-partido" name="rival_id">
                                        <option value="">{{ __('interfaz.formulario.elegir') }}</option>
                                    </select>
                                    <div class="invalid-feedback" data-error-de="rival_id"></div>
                                </div>
                                <div class="col-sm-6 col-lg-4">
                                    <label for="torneo-partido" class="form-label">{{ __('interfaz.partidos.torneo') }}</label>
                                    <select class="form-select" id="torneo-partido" name="torneo_id" data-opcional>
                                        <option value="">{{ __('interfaz.partidos.sin_torneo') }}</option>
                                    </select>
                                    <div class="invalid-feedback" data-error-de="torneo_id"></div>
                                </div>
                                <div class="col-sm-6 col-lg-4">
                                    <label for="tipo-partido" class="form-label">{{ __('interfaz.partidos.tipo') }}</label>
                                    <select class="form-select" id="tipo-partido" name="tipo">
                                        <option value="">{{ __('interfaz.formulario.elegir') }}</option>
                                        @foreach (['amistoso', 'oficial', 'interno', 'torneo'] as $tipo)
                                            <option value="{{ $tipo }}">{{ __('interfaz.tipos_de_partido.'.$tipo) }}</option>
                                        @endforeach
                                    </select>
                                    <div class="invalid-feedback" data-error-de="tipo"></div>
                                </div>
                                <div class="col-sm-6 col-lg-4">
                                    <label for="condicion-partido" class="form-label">{{ __('interfaz.partidos.condicion') }}</label>
                                    <select class="form-select" id="condicion-partido" name="condicion">
                                        <option value="">{{ __('interfaz.formulario.elegir') }}</option>
                                        @foreach (['local', 'visitante'] as $condicion)
                                            <option value="{{ $condicion }}">{{ __('interfaz.condiciones_de_partido.'.$condicion) }}</option>
                                        @endforeach
                                    </select>
                                    <div class="invalid-feedback" data-error-de="condicion"></div>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">{{ __('interfaz.partidos.guardar') }}</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body pt-3">
                            <h2 class="card-title">{{ __('interfaz.partidos.titulo') }}</h2>
                            <form id="filtros-partidos" data-endpoint="GET /equipos/{equipo}/partidos" class="row g-2 mb-3" novalidate>
                                <div class="col-sm-6 col-lg-3">
                                    <label for="filtro-temporada-partidos" class="form-label">{{ __('interfaz.partidos.temporada') }}</label>
                                    <select class="form-select" id="filtro-temporada-partidos" name="filtro[temporada_id]">
                                        <option value="">{{ __('interfaz.partidos.todas') }}</option>
                                    </select>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <label for="filtro-estado-partidos" class="form-label">{{ __('interfaz.partidos.estado') }}</label>
                                    <select class="form-select" id="filtro-estado-partidos" name="filtro[estado]">
                                        <option value="">{{ __('interfaz.partidos.todos') }}</option>
                                        @foreach (['programado', 'jugado', 'cancelado'] as $estado)
                                            <option value="{{ $estado }}">{{ __('interfaz.estados_de_partido.'.$estado) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </form>
                            <table id="tabla-partidos" class="table table-striped table-hover text-nowrap w-100" data-endpoint="GET /equipos/{equipo}/partidos">
                                <thead>
                                    <tr>
                                        <th data-campo="inicia_en" data-orden="inicia_en">{{ __('interfaz.partidos.inicia_en') }}</th>
                                        <th data-campo="rival.nombre">{{ __('interfaz.partidos.rival') }}</th>
                                        <th data-campo="lugar.nombre">{{ __('interfaz.partidos.lugar') }}</th>
                                        <th data-campo="torneo.nombre">{{ __('interfaz.partidos.torneo') }}</th>
                                        <th data-campo="tipo">{{ __('interfaz.partidos.tipo') }}</th>
                                        <th data-campo="condicion">{{ __('interfaz.partidos.condicion') }}</th>
                                        <th data-campo="estado">{{ __('interfaz.partidos.estado') }}</th>
                                        <th data-campo="goles_favor goles_contra">{{ __('interfaz.partidos.resultado') }}</th>
                                        <th class="no-exportar" data-campo="id">{{ __('interfaz.partidos.acciones') }}</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="tab-pane fade" id="pestana-convocar-equipo" role="tabpanel">
                    <div class="card">
                        <div class="card-body pt-3">
                            <h2 class="card-title">{{ __('interfaz.partidos.para_convocar_titulo') }}</h2>
                            <p class="text-muted small">{{ __('interfaz.partidos.para_convocar_ayuda') }}</p>
                            <table id="tabla-para-convocar" class="table table-striped table-hover w-100" data-endpoint="GET /equipos/{equipo}/jugadores/para-convocar">
                                <thead>
                                    <tr>
                                        @foreach ($columnasDeLaVista as $columna => $campos)
                                            <th data-campo="{{ $campos }}">{{ __('interfaz.convocar.'.$columna) }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="tab-pane fade" id="pestana-graficos-equipo" role="tabpanel" data-endpoint="GET /equipos/{equipo}/graficos">
                    <div class="card">
                        <div class="card-body pt-3">
                            <p class="text-muted small">{{ __('interfaz.equipos.graficos_ayuda') }}</p>
                            <form id="formulario-graficos-equipo" data-endpoint="GET /equipos/{equipo}/graficos" class="row g-2 mb-3" novalidate>
                                <div class="col-sm-6 col-lg-4">
                                    <label for="jugador-de-los-graficos" class="form-label">{{ __('interfaz.equipos.graficos_jugador') }}</label>
                                    <select class="form-select" id="jugador-de-los-graficos" name="filtro[jugador_id]">
                                        <option value="">{{ __('interfaz.equipos.graficos_solo_equipo') }}</option>
                                    </select>
                                </div>
                            </form>
                            <div id="aviso-graficos-equipo" class="alert alert-warning d-none" role="alert"></div>
                            <div class="row g-3">
                                @foreach ($graficasDelEquipo as $grafica => [$titulo, $campos])
                                    <div class="col-lg-6" id="grafica-{{ $grafica }}-equipo" data-campo="{{ $campos }}" hidden>
                                        <div class="border rounded p-3 h-100">
                                            <h3 class="card-title pt-0 pb-1">{{ __('interfaz.graficos.titulos.'.$titulo) }}</h3>
                                            <ul class="list-unstyled small text-muted mb-2" data-estado></ul>
                                            <p class="text-muted" data-vacio hidden></p>
                                            <div data-lienzo></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="/assets/vendor/sweetalert2/sweetalert2.min.js"></script>
    <script src="/assets/js/comun/avisos.js"></script>
    <script src="/assets/js/comun/formularios.js"></script>
    <script src="/assets/vendor/datatables/js/dataTables.min.js"></script>
    <script src="/assets/vendor/datatables/js/dataTables.bootstrap5.min.js"></script>
    <script src="/assets/vendor/datatables/js/dataTables.buttons.min.js"></script>
    <script src="/assets/vendor/datatables/js/buttons.bootstrap5.min.js"></script>
    <script src="/assets/vendor/jszip/jszip.min.js"></script>
    <script src="/assets/vendor/pdfmake/pdfmake.min.js"></script>
    <script src="/assets/vendor/pdfmake/vfs_fonts.js"></script>
    <script src="/assets/js/comun/tabla.js"></script>
    <script src="/NiceAdmin/assets/vendor/apexcharts/apexcharts.min.js"></script>
    <script src="/assets/js/comun/graficas.js"></script>
    <script src="/assets/js/comun/fechas.js"></script>
    <script src="/assets/js/comun/partidos.js"></script>
    <script src="/assets/js/comun/estatus.js"></script>
    <script src="/assets/js/comun/convocar.js"></script>
    <script src="/assets/js/comun/posiciones.js"></script>
    <script src="/assets/js/modulos/equipos/ver.js"></script>
    <script src="/assets/js/modulos/equipos/entrenamientos.js"></script>
    <script src="/assets/js/modulos/equipos/partidos.js"></script>
    <script src="/assets/js/modulos/equipos/rendimiento.js"></script>
@endpush
