@extends('layouts.app')

@section('titulo', __('interfaz.entrenamientos.ficha_titulo'))

@push('estilos')
    <link href="/assets/vendor/sweetalert2/sweetalert2.min.css" rel="stylesheet">
    <link href="/assets/vendor/datatables/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="/assets/vendor/datatables/css/buttons.bootstrap5.min.css" rel="stylesheet">
    <link href="/assets/css/comun/tablas.css" rel="stylesheet">
@endpush

@section('contenido')
    <div class="pagetitle">
        <h1 id="titulo-entrenamiento">{{ __('interfaz.entrenamientos.ficha_titulo') }}</h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/plantel/equipos">{{ __('interfaz.equipos.titulo') }}</a></li>
                <li class="breadcrumb-item"><a id="enlace-equipo" href="/plantel/equipos">{{ __('interfaz.equipos.ficha_titulo') }}</a></li>
                <li class="breadcrumb-item active">{{ __('interfaz.entrenamientos.ficha_titulo') }}</li>
            </ol>
        </nav>
    </div>
    <section class="section" id="entrenamiento" data-entrenamiento="{{ $entrenamiento }}" data-zona="{{ config('app.zona_presentacion') }}">
        <div id="aviso-no-disponible" class="alert alert-warning d-none" role="alert"></div>
        <div id="contenido-entrenamiento" hidden>
            <div class="card">
                <div class="card-body pt-3" id="datos-entrenamiento" data-endpoint="GET /entrenamientos/{entrenamiento}">
                    <h2 class="card-title">{{ __('interfaz.entrenamientos.datos') }}</h2>
                    <dl class="row">
                        <dt class="col-sm-4">{{ __('interfaz.entrenamientos.inicia_en') }}</dt>
                        <dd class="col-sm-8" data-campo="inicia_en"></dd>
                        <dt class="col-sm-4">{{ __('interfaz.entrenamientos.termina_en') }}</dt>
                        <dd class="col-sm-8" data-campo="termina_en"></dd>
                        <dt class="col-sm-4">{{ __('interfaz.entrenamientos.lugar') }}</dt>
                        <dd class="col-sm-8" data-campo="lugar.nombre"></dd>
                        <dt class="col-sm-4">{{ __('interfaz.entrenamientos.responsable') }}</dt>
                        <dd class="col-sm-8" data-campo="responsable.nombre"></dd>
                        <dt class="col-sm-4">{{ __('interfaz.entrenamientos.estado') }}</dt>
                        <dd class="col-sm-8" data-campo="estado"></dd>
                    </dl>
                    <div id="acciones-de-estado" hidden>
                        <button type="button" class="btn btn-success" data-estado="realizado">{{ __('interfaz.entrenamientos.marcar_realizado') }}</button>
                        <button type="button" class="btn btn-outline-danger" data-estado="cancelado">{{ __('interfaz.entrenamientos.cancelar') }}</button>
                    </div>
                </div>
            </div>

            <div class="card" id="tarjeta-modificar" hidden>
                <div class="card-body pt-3">
                    <h2 class="card-title">{{ __('interfaz.entrenamientos.modificar') }}</h2>
                    <p class="text-muted small">{{ __('interfaz.entrenamientos.zona_ayuda', ['zona' => config('app.zona_presentacion')]) }}</p>
                    <div id="aviso-modificar" class="alert alert-danger d-none" role="alert"></div>
                    <form id="formulario-modificar" data-endpoint="PATCH /entrenamientos/{entrenamiento}" class="row g-2" novalidate>
                        <div class="col-sm-6 col-lg-4">
                            <label for="inicia_en" class="form-label">{{ __('interfaz.entrenamientos.inicia_en') }}</label>
                            <input type="datetime-local" class="form-control" id="inicia_en" name="inicia_en">
                            <div class="invalid-feedback" data-error-de="inicia_en"></div>
                        </div>
                        <div class="col-sm-6 col-lg-4">
                            <label for="termina_en" class="form-label">{{ __('interfaz.entrenamientos.termina_en') }}</label>
                            <input type="datetime-local" class="form-control" id="termina_en" name="termina_en">
                            <div class="invalid-feedback" data-error-de="termina_en"></div>
                        </div>
                        <div class="col-sm-6 col-lg-4">
                            <label for="lugar_id" class="form-label">{{ __('interfaz.entrenamientos.lugar') }}</label>
                            <select class="form-select" id="lugar_id" name="lugar_id">
                                <option value="">{{ __('interfaz.formulario.elegir') }}</option>
                            </select>
                            <div class="invalid-feedback" data-error-de="lugar_id"></div>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">{{ __('interfaz.entrenamientos.guardar_cambios') }}</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-body pt-3">
                    <h2 class="card-title">{{ __('interfaz.entrenamientos.asistencia_titulo') }}</h2>
                    <p class="text-muted" id="mensaje-asistencia" hidden></p>

                    <div id="captura-asistencia" class="mb-4" hidden>
                        <h3 class="card-title pb-1">{{ __('interfaz.entrenamientos.registrar_asistencia') }}</h3>
                        <p class="text-muted small">{{ __('interfaz.entrenamientos.registrar_ayuda') }}</p>
                        <div id="aviso-captura" class="alert alert-danger d-none" role="alert"></div>
                        <form id="formulario-captura" data-endpoint="POST /entrenamientos/{entrenamiento}/asistencias" novalidate>
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('interfaz.entrenamientos.jugador') }}</th>
                                        <th>{{ __('interfaz.entrenamientos.estado') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="jugadores-sin-asistencia"></tbody>
                            </table>
                            <button type="submit" class="btn btn-primary">{{ __('interfaz.entrenamientos.registrar_asistencia') }}</button>
                        </form>
                    </div>

                    <div id="registros-asistencia" hidden>
                        <table id="tabla-asistencias-entrenamiento" class="table table-striped table-hover text-nowrap w-100" data-endpoint="GET /entrenamientos/{entrenamiento}/asistencias">
                            <thead>
                                <tr>
                                    <th data-campo="jugador_id">{{ __('interfaz.entrenamientos.jugador') }}</th>
                                    <th data-campo="estado">{{ __('interfaz.entrenamientos.estado') }}</th>
                                    <th data-campo="actualizado_en">{{ __('interfaz.entrenamientos.actualizado_en') }}</th>
                                    <th class="no-exportar" data-campo="id">{{ __('interfaz.entrenamientos.acciones') }}</th>
                                </tr>
                            </thead>
                        </table>

                        <div id="tarjeta-correccion" class="border rounded p-2 mt-3" hidden>
                            <p class="fw-semibold mb-2">{{ __('interfaz.entrenamientos.corregir_asistencia') }}: <span id="asistencia-a-corregir"></span></p>
                            <div id="aviso-correccion" class="alert alert-danger d-none" role="alert"></div>
                            <form id="formulario-correccion" data-endpoint="PATCH /asistencias-entrenamiento/{asistencia}" class="row g-2" novalidate>
                                <div class="col-sm-6 col-lg-4">
                                    <label for="estado-correccion" class="form-label">{{ __('interfaz.entrenamientos.estado_nuevo') }}</label>
                                    <select class="form-select" id="estado-correccion" name="estado">
                                        @foreach (['presente', 'falta', 'falta_justificada'] as $estado)
                                            <option value="{{ $estado }}">{{ __('interfaz.estados_de_asistencia.'.$estado) }}</option>
                                        @endforeach
                                    </select>
                                    <div class="invalid-feedback" data-error-de="estado"></div>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary btn-sm">{{ __('interfaz.entrenamientos.guardar_correccion') }}</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" id="cancelar-correccion">{{ __('interfaz.formulario.cancelar') }}</button>
                                </div>
                            </form>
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
    <script src="/assets/js/comun/fechas.js"></script>
    <script src="/assets/js/modulos/entrenamientos/ver.js"></script>
@endpush
