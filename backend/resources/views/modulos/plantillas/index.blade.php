@extends('layouts.app')

@section('titulo', __('interfaz.plantillas.titulo'))

@push('estilos')
    <link href="/assets/vendor/sweetalert2/sweetalert2.min.css" rel="stylesheet">
    <link href="/assets/vendor/datatables/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="/assets/vendor/datatables/css/buttons.bootstrap5.min.css" rel="stylesheet">
    <link href="/assets/css/comun/tablas.css" rel="stylesheet">
@endpush

@section('contenido')
    <div class="pagetitle">
        <h1>{{ __('interfaz.plantillas.titulo') }}</h1>
    </div>
    <section class="section">
        <div class="card">
            <div class="card-body pt-3">
                <h2 class="card-title">{{ __('interfaz.plantillas.crear_titulo') }}</h2>
                <p class="text-muted small">{{ __('interfaz.plantillas.crear_ayuda') }}</p>
                <div id="aviso-plantilla" class="alert alert-danger d-none" role="alert"></div>
                <form id="formulario-plantilla" data-endpoint="POST /plantillas-evaluacion" class="row g-2" novalidate>
                    <div class="col-sm-6 col-lg-3">
                        <label for="nombre-plantilla" class="form-label">{{ __('interfaz.plantillas.nombre') }}</label>
                        <input type="text" class="form-control" id="nombre-plantilla" name="nombre" maxlength="100" autocomplete="off">
                        <div class="invalid-feedback" data-error-de="nombre"></div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label for="posicion-plantilla" class="form-label">{{ __('interfaz.plantillas.posicion') }}</label>
                        <select class="form-select" id="posicion-plantilla" name="posicion_id">
                            <option value="">{{ __('interfaz.formulario.elegir') }}</option>
                        </select>
                        <div class="invalid-feedback" data-error-de="posicion_id"></div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label for="calificacion-plantilla" class="form-label">{{ __('interfaz.plantillas.calificacion_minima') }}</label>
                        <input type="text" inputmode="decimal" class="form-control" id="calificacion-plantilla" name="calificacion_minima" autocomplete="off">
                        <div class="invalid-feedback" data-error-de="calificacion_minima"></div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label for="ventana-plantilla" class="form-label">{{ __('interfaz.plantillas.ventana_partidos') }}</label>
                        <input type="number" class="form-control" id="ventana-plantilla" name="ventana_partidos" min="1" step="1">
                        <div class="invalid-feedback" data-error-de="ventana_partidos"></div>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">{{ __('interfaz.plantillas.crear') }}</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body pt-3">
                <h2 class="card-title">{{ __('interfaz.plantillas.plantillas_titulo') }}</h2>
                <p class="text-muted small">{{ __('interfaz.plantillas.plantillas_ayuda') }}</p>
                <table id="tabla-plantillas" class="table table-striped table-hover text-nowrap w-100" data-endpoint="GET /plantillas-evaluacion">
                    <thead>
                        <tr>
                            <th data-campo="nombre">{{ __('interfaz.plantillas.nombre') }}</th>
                            <th data-campo="posicion_id">{{ __('interfaz.plantillas.posicion') }}</th>
                            <th data-campo="calificacion_minima">{{ __('interfaz.plantillas.calificacion_minima') }}</th>
                            <th data-campo="ventana_partidos">{{ __('interfaz.plantillas.ventana_partidos') }}</th>
                            <th data-campo="es_de_fabrica">{{ __('interfaz.plantillas.es_de_fabrica') }}</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-body pt-3">
                <h2 class="card-title">{{ __('interfaz.plantillas.metricas_titulo') }}</h2>
                <p class="text-muted small">{{ __('interfaz.plantillas.metricas_ayuda') }}</p>
                <table id="tabla-metricas" class="table table-striped table-hover text-nowrap w-100" data-endpoint="GET /metricas">
                    <thead>
                        <tr>
                            <th data-campo="nombre">{{ __('interfaz.plantillas.nombre') }}</th>
                            <th data-campo="tipo_dato">{{ __('interfaz.plantillas.tipo_dato') }}</th>
                            <th data-campo="minimo">{{ __('interfaz.plantillas.minimo') }}</th>
                            <th data-campo="maximo">{{ __('interfaz.plantillas.maximo') }}</th>
                        </tr>
                    </thead>
                </table>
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
    <script src="/assets/js/comun/fechas.js"></script>
    <script src="/assets/js/comun/tabla.js"></script>
    <script src="/assets/js/comun/posiciones.js"></script>
    <script src="/assets/js/modulos/plantillas/index.js"></script>
@endpush
