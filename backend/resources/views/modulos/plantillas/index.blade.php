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
                <h2 class="card-title">{{ __('interfaz.plantillas.plantillas_titulo') }}</h2>
                <p class="text-muted small">{{ __('interfaz.plantillas.plantillas_ayuda') }}</p>
                <table id="tabla-plantillas" class="table table-striped table-hover text-nowrap w-100" data-endpoint="GET /plantillas-evaluacion">
                    <thead>
                        <tr>
                            <th data-campo="nombre">{{ __('interfaz.plantillas.nombre') }}</th>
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
    <script src="/assets/vendor/datatables/js/dataTables.min.js"></script>
    <script src="/assets/vendor/datatables/js/dataTables.bootstrap5.min.js"></script>
    <script src="/assets/vendor/datatables/js/dataTables.buttons.min.js"></script>
    <script src="/assets/vendor/datatables/js/buttons.bootstrap5.min.js"></script>
    <script src="/assets/vendor/jszip/jszip.min.js"></script>
    <script src="/assets/vendor/pdfmake/pdfmake.min.js"></script>
    <script src="/assets/vendor/pdfmake/vfs_fonts.js"></script>
    <script src="/assets/js/comun/tabla.js"></script>
    <script src="/assets/js/modulos/plantillas/index.js"></script>
@endpush
