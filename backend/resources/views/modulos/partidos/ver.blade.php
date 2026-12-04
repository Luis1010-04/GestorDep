@extends('layouts.app')

@section('titulo', __('interfaz.partidos.ficha_titulo'))

@push('estilos')
    <link href="/assets/vendor/sweetalert2/sweetalert2.min.css" rel="stylesheet">
    <link href="/assets/vendor/datatables/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="/assets/vendor/datatables/css/buttons.bootstrap5.min.css" rel="stylesheet">
    <link href="/assets/css/comun/tablas.css" rel="stylesheet">
@endpush

@php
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
        <h1 id="titulo-partido">{{ __('interfaz.partidos.ficha_titulo') }}</h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/plantel/equipos">{{ __('interfaz.equipos.titulo') }}</a></li>
                <li class="breadcrumb-item"><a id="enlace-equipo" href="/plantel/equipos">{{ __('interfaz.equipos.ficha_titulo') }}</a></li>
                <li class="breadcrumb-item active">{{ __('interfaz.partidos.ficha_titulo') }}</li>
            </ol>
        </nav>
    </div>
    <section class="section" id="partido" data-partido="{{ $partido }}" data-zona="{{ config('app.zona_presentacion') }}">
        <div id="aviso-no-disponible" class="alert alert-warning d-none" role="alert"></div>
        <div id="contenido-partido" hidden>
            <div class="card">
                <div class="card-body pt-3" id="datos-partido" data-endpoint="GET /partidos/{partido}">
                    <h2 class="card-title">{{ __('interfaz.partidos.datos') }}</h2>
                    <dl class="row">
                        <dt class="col-sm-4">{{ __('interfaz.partidos.inicia_en') }}</dt>
                        <dd class="col-sm-8" data-campo="inicia_en"></dd>
                        <dt class="col-sm-4">{{ __('interfaz.partidos.rival') }}</dt>
                        <dd class="col-sm-8" data-campo="rival_id"></dd>
                        <dt class="col-sm-4">{{ __('interfaz.partidos.lugar') }}</dt>
                        <dd class="col-sm-8" data-campo="lugar_id"></dd>
                        <dt class="col-sm-4">{{ __('interfaz.partidos.torneo') }}</dt>
                        <dd class="col-sm-8" data-campo="torneo_id"></dd>
                        <dt class="col-sm-4">{{ __('interfaz.partidos.temporada') }}</dt>
                        <dd class="col-sm-8" data-campo="temporada_id"></dd>
                        <dt class="col-sm-4">{{ __('interfaz.partidos.tipo') }}</dt>
                        <dd class="col-sm-8" data-campo="tipo"></dd>
                        <dt class="col-sm-4">{{ __('interfaz.partidos.condicion') }}</dt>
                        <dd class="col-sm-8" data-campo="condicion"></dd>
                        <dt class="col-sm-4">{{ __('interfaz.partidos.estado') }}</dt>
                        <dd class="col-sm-8" data-campo="estado"></dd>
                        <dt class="col-sm-4">{{ __('interfaz.partidos.resultado') }}</dt>
                        <dd class="col-sm-8" data-campo="goles_favor goles_contra"></dd>
                    </dl>
                    <div id="acciones-de-partido" hidden>
                        <button type="button" class="btn btn-outline-danger" id="boton-cancelar-partido">{{ __('interfaz.partidos.cancelar') }}</button>
                    </div>
                </div>
            </div>

            <div class="card" id="tarjeta-modificar-partido" hidden>
                <div class="card-body pt-3">
                    <h2 class="card-title">{{ __('interfaz.partidos.modificar') }}</h2>
                    <p class="text-muted small">{{ __('interfaz.entrenamientos.zona_ayuda', ['zona' => config('app.zona_presentacion')]) }} {{ __('interfaz.partidos.torneo_ayuda') }}</p>
                    <div id="aviso-modificar-partido" class="alert alert-danger d-none" role="alert"></div>
                    <form id="formulario-modificar-partido" data-endpoint="PATCH /partidos/{partido}" class="row g-2" novalidate>
                        <div class="col-sm-6 col-lg-4">
                            <label for="inicia-modificar" class="form-label">{{ __('interfaz.partidos.inicia_en') }}</label>
                            <input type="datetime-local" class="form-control" id="inicia-modificar" name="inicia_en">
                            <div class="invalid-feedback" data-error-de="inicia_en"></div>
                        </div>
                        <div class="col-sm-6 col-lg-4">
                            <label for="lugar-modificar" class="form-label">{{ __('interfaz.partidos.lugar') }}</label>
                            <select class="form-select" id="lugar-modificar" name="lugar_id">
                                <option value="">{{ __('interfaz.formulario.elegir') }}</option>
                            </select>
                            <div class="invalid-feedback" data-error-de="lugar_id"></div>
                        </div>
                        <div class="col-sm-6 col-lg-4">
                            <label for="rival-modificar" class="form-label">{{ __('interfaz.partidos.rival') }}</label>
                            <select class="form-select" id="rival-modificar" name="rival_id">
                                <option value="">{{ __('interfaz.formulario.elegir') }}</option>
                            </select>
                            <div class="invalid-feedback" data-error-de="rival_id"></div>
                        </div>
                        <div class="col-sm-6 col-lg-4">
                            <label for="torneo-modificar" class="form-label">{{ __('interfaz.partidos.torneo') }}</label>
                            <select class="form-select" id="torneo-modificar" name="torneo_id">
                                <option value="">{{ __('interfaz.partidos.sin_torneo') }}</option>
                            </select>
                            <div class="invalid-feedback" data-error-de="torneo_id"></div>
                        </div>
                        <div class="col-sm-6 col-lg-4">
                            <label for="tipo-modificar" class="form-label">{{ __('interfaz.partidos.tipo') }}</label>
                            <select class="form-select" id="tipo-modificar" name="tipo">
                                @foreach (['amistoso', 'oficial', 'interno', 'torneo'] as $tipo)
                                    <option value="{{ $tipo }}">{{ __('interfaz.tipos_de_partido.'.$tipo) }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" data-error-de="tipo"></div>
                        </div>
                        <div class="col-sm-6 col-lg-4">
                            <label for="condicion-modificar" class="form-label">{{ __('interfaz.partidos.condicion') }}</label>
                            <select class="form-select" id="condicion-modificar" name="condicion">
                                @foreach (['local', 'visitante'] as $condicion)
                                    <option value="{{ $condicion }}">{{ __('interfaz.condiciones_de_partido.'.$condicion) }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" data-error-de="condicion"></div>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">{{ __('interfaz.partidos.guardar_cambios') }}</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card" id="tarjeta-resultado" hidden>
                <div class="card-body pt-3">
                    <h2 class="card-title">{{ __('interfaz.partidos.resultado_titulo') }}</h2>
                    <p class="text-muted small">{{ __('interfaz.partidos.resultado_ayuda') }}</p>
                    <div id="aviso-resultado" class="alert alert-danger d-none" role="alert"></div>
                    <form id="formulario-resultado" data-endpoint="PUT /partidos/{partido}/resultado" class="row g-2" novalidate>
                        <div class="col-sm-6 col-lg-3">
                            <label for="goles-favor" class="form-label">{{ __('interfaz.partidos.goles_favor') }}</label>
                            <input type="number" class="form-control" id="goles-favor" name="goles_favor" min="0" max="99" step="1">
                            <div class="invalid-feedback" data-error-de="goles_favor"></div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <label for="goles-contra" class="form-label">{{ __('interfaz.partidos.goles_contra') }}</label>
                            <input type="number" class="form-control" id="goles-contra" name="goles_contra" min="0" max="99" step="1">
                            <div class="invalid-feedback" data-error-de="goles_contra"></div>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">{{ __('interfaz.partidos.registrar_resultado') }}</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-body pt-3">
                    <h2 class="card-title">{{ __('interfaz.partidos.convocatoria_titulo') }}</h2>
                    <p class="text-muted" id="mensaje-convocatoria" hidden>{{ __('interfaz.partidos.convocatoria_cerrada') }}</p>
                    <div id="aviso-convocar" class="alert alert-danger d-none" role="alert"></div>
                    <form id="formulario-convocar" data-endpoint="POST /partidos/{partido}/convocatoria" class="row g-2 mb-3" novalidate hidden>
                        <div class="col-sm-8 col-lg-6">
                            <label for="jugador-convocar" class="form-label">{{ __('interfaz.partidos.convocar') }}</label>
                            <select class="form-select" id="jugador-convocar" name="jugador_id">
                                <option value="">{{ __('interfaz.formulario.elegir') }}</option>
                            </select>
                            <div class="invalid-feedback" data-error-de="jugador_id"></div>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">{{ __('interfaz.partidos.convocar_boton') }}</button>
                        </div>
                    </form>

                    <h3 class="card-title pb-1">{{ __('interfaz.partidos.convocados_titulo') }}</h3>
                    <table id="tabla-convocatoria" class="table table-striped table-hover text-nowrap w-100" data-endpoint="GET /partidos/{partido}/convocatoria">
                        <thead>
                            <tr>
                                <th data-campo="jugador_id">{{ __('interfaz.partidos.jugador') }}</th>
                                <th data-campo="actualizado_en">{{ __('interfaz.partidos.actualizado_en') }}</th>
                                <th class="no-exportar" data-campo="id">{{ __('interfaz.partidos.acciones') }}</th>
                            </tr>
                        </thead>
                    </table>

                    <h3 class="card-title pb-1">{{ __('interfaz.partidos.vista_convocatoria_titulo') }}</h3>
                    <table id="tabla-vista-convocatoria" class="table table-striped table-hover w-100" data-endpoint="GET /partidos/{partido}/convocatoria/vista">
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
    <script src="/assets/js/comun/fechas.js"></script>
    <script src="/assets/js/comun/partidos.js"></script>
    <script src="/assets/js/comun/convocar.js"></script>
    <script src="/assets/js/modulos/partidos/ver.js"></script>
@endpush
