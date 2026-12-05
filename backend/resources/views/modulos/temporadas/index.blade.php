@extends('layouts.app')

@section('titulo', __('interfaz.temporadas.titulo'))

@push('estilos')
    <link href="/assets/vendor/sweetalert2/sweetalert2.min.css" rel="stylesheet">
    <link href="/assets/vendor/datatables/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="/assets/vendor/datatables/css/buttons.bootstrap5.min.css" rel="stylesheet">
    <link href="/assets/css/comun/tablas.css" rel="stylesheet">
@endpush

@section('contenido')
    <div class="pagetitle">
        <h1>{{ __('interfaz.temporadas.titulo') }}</h1>
    </div>
    <section class="section">
        <div class="card">
            <div class="card-body pt-3">
                <h2 class="card-title">{{ __('interfaz.temporadas.nueva') }}</h2>
                <p class="text-muted small">{{ __('interfaz.temporadas.ayuda') }}</p>
                <div id="aviso-temporada" class="alert alert-danger d-none" role="alert"></div>
                <form id="formulario-temporada" data-endpoint="POST /temporadas" class="row g-2" novalidate>
                    <div class="col-sm-12 col-lg-4">
                        <label for="nombre" class="form-label">{{ __('interfaz.temporadas.nombre') }}</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" autocomplete="off">
                        <div class="invalid-feedback" data-error-de="nombre"></div>
                    </div>
                    <div class="col-sm-6 col-lg-4">
                        <label for="fecha_inicio" class="form-label">{{ __('interfaz.temporadas.fecha_inicio') }}</label>
                        <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio">
                        <div class="invalid-feedback" data-error-de="fecha_inicio"></div>
                    </div>
                    <div class="col-sm-6 col-lg-4">
                        <label for="fecha_fin" class="form-label">{{ __('interfaz.temporadas.fecha_fin') }}</label>
                        <input type="date" class="form-control" id="fecha_fin" name="fecha_fin">
                        <div class="invalid-feedback" data-error-de="fecha_fin"></div>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">{{ __('interfaz.temporadas.guardar') }}</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body pt-3">
                <h2 class="card-title">{{ __('interfaz.temporadas.registradas') }}</h2>
                <table id="tabla-temporadas" class="table table-striped table-hover text-nowrap w-100" data-endpoint="GET /temporadas">
                    <thead>
                        <tr>
                            <th data-campo="nombre">{{ __('interfaz.temporadas.nombre') }}</th>
                            <th data-campo="fecha_inicio" data-orden="fecha_inicio">{{ __('interfaz.temporadas.fecha_inicio') }}</th>
                            <th data-campo="fecha_fin">{{ __('interfaz.temporadas.fecha_fin') }}</th>
                            <th class="no-exportar" data-campo="id">{{ __('interfaz.temporadas.acciones') }}</th>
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
    <script src="/assets/js/modulos/temporadas/index.js"></script>
@endpush
