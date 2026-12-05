@extends('layouts.app')

@section('titulo', __('interfaz.pendientes.titulo'))

@push('estilos')
    <link href="/assets/vendor/sweetalert2/sweetalert2.min.css" rel="stylesheet">
    <link href="/assets/vendor/datatables/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="/assets/vendor/datatables/css/buttons.bootstrap5.min.css" rel="stylesheet">
    <link href="/assets/css/comun/tablas.css" rel="stylesheet">
@endpush

@section('contenido')
    <div class="pagetitle">
        <h1>{{ __('interfaz.pendientes.titulo') }}</h1>
    </div>
    <section class="section" id="pendientes" data-zona="{{ config('app.zona_presentacion') }}">
        <div class="card">
            <div class="card-body pt-3">
                <p class="text-muted small">{{ __('interfaz.pendientes.ayuda') }}</p>
                <table id="tabla-pendientes" class="table table-striped table-hover text-nowrap w-100" data-endpoint="GET /partidos/pendientes-de-rendimiento">
                    <thead>
                        <tr>
                            <th data-campo="inicia_en">{{ __('interfaz.pendientes.inicia_en') }}</th>
                            <th data-campo="equipo_id">{{ __('interfaz.pendientes.equipo') }}</th>
                            <th data-campo="convocados_sin_rendimiento">{{ __('interfaz.pendientes.convocados') }}</th>
                            <th class="no-exportar" data-campo="partido_id">{{ __('interfaz.pendientes.acciones') }}</th>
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
    <script src="/assets/js/comun/fechas.js"></script>
    <script src="/assets/js/modulos/pendientes/index.js"></script>
@endpush
