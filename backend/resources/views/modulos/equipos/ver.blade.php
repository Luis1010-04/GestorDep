@extends('layouts.app')

@section('titulo', __('interfaz.equipos.ficha_titulo'))

@push('estilos')
    <link href="/assets/vendor/sweetalert2/sweetalert2.min.css" rel="stylesheet">
    <link href="/assets/vendor/datatables/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="/assets/vendor/datatables/css/buttons.bootstrap5.min.css" rel="stylesheet">
    <link href="/assets/css/comun/tablas.css" rel="stylesheet">
    <link href="/NiceAdmin/assets/vendor/apexcharts/apexcharts.css" rel="stylesheet">
@endpush

@php
    $posiciones = ['portero', 'defensa', 'medio', 'delantero'];
    // Gráfica => [título, campos de GraficosDelEquipo]: el equipo y, con filtro[jugador_id], el jugador (HU-25 c2).
    $graficasDelEquipo = [
        'rendimiento' => ['rendimiento_equipo', 'equipo.rendimiento_partidos jugador.rendimiento_partidos'],
        'asistencia' => ['asistencia_equipo', 'equipo.asistencia_entrenamientos jugador.asistencia_entrenamientos'],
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
            <ul class="nav nav-tabs nav-tabs-bordered mb-3" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="boton-jugadores-equipo" data-bs-toggle="tab" data-bs-target="#pestana-jugadores-equipo" type="button" role="tab">{{ __('interfaz.equipos.pestanas.jugadores') }}</button>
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
    <script src="/assets/js/modulos/equipos/ver.js"></script>
@endpush
