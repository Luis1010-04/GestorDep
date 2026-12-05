@extends('layouts.app')

@section('titulo', __('interfaz.materias.ficha_titulo'))

@push('estilos')
    <link href="/assets/vendor/sweetalert2/sweetalert2.min.css" rel="stylesheet">
    <link href="/assets/vendor/datatables/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="/assets/vendor/datatables/css/buttons.bootstrap5.min.css" rel="stylesheet">
    <link href="/assets/css/comun/tablas.css" rel="stylesheet">
    <link href="/assets/css/comun/paneles.css" rel="stylesheet">
@endpush

@php($tipos = ['parcial', 'final'])
@php($estados = ['presente', 'falta', 'falta_justificada'])

@section('contenido')
    <div class="pagetitle">
        <h1 id="titulo-materia">{{ __('interfaz.materias.ficha_titulo') }}</h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/academico/materias">{{ __('interfaz.materias.titulo') }}</a></li>
                <li class="breadcrumb-item active" id="periodo-materia">{{ __('interfaz.materias.ficha_titulo') }}</li>
            </ol>
        </nav>
    </div>
    <section class="section" id="materia" data-materia="{{ $materia }}">
        <div id="aviso-no-disponible" class="alert alert-warning d-none" role="alert"></div>
        <div id="contenido-materia">
            <div class="row">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-body pt-3" id="datos-materia" data-endpoint="GET /materias/{materia}">
                            <h2 class="card-title">{{ __('interfaz.materias.datos_titulo') }}</h2>
                            <dl class="row mb-0">
                                <dt class="col-sm-5">{{ __('interfaz.materias.clave') }}</dt>
                                <dd class="col-sm-7" data-campo="asignatura.clave"></dd>
                                <dt class="col-sm-5">{{ __('interfaz.materias.asignatura') }}</dt>
                                <dd class="col-sm-7" data-campo="asignatura.nombre"></dd>
                                <dt class="col-sm-5">{{ __('interfaz.materias.periodo') }}</dt>
                                <dd class="col-sm-7" data-campo="periodo.nombre"></dd>
                                <dt class="col-sm-5">{{ __('interfaz.materias.criterio_aplicado') }}</dt>
                                <dd class="col-sm-7" data-campo="criterio_aplicado.calificacion_minima criterio_aplicado.ambito"></dd>
                            </dl>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-body pt-3">
                            <h2 class="card-title">{{ __('interfaz.materias.criterio_titulo') }}</h2>
                            <p class="text-muted small">{{ __('interfaz.materias.criterio_ayuda') }}</p>
                            <div id="aviso-criterio" class="alert alert-danger d-none" role="alert"></div>
                            <form id="formulario-criterio" data-endpoint="PUT /materias/{materia}/criterio" class="row g-2" novalidate>
                                <div class="col-sm-8">
                                    <label for="calificacion_minima" class="form-label">{{ __('interfaz.materias.calificacion_minima') }}</label>
                                    <input type="text" class="form-control" id="calificacion_minima" name="calificacion_minima" inputmode="decimal" autocomplete="off">
                                    <div class="invalid-feedback" data-error-de="calificacion_minima"></div>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary" disabled>{{ __('interfaz.materias.definir') }}</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body pt-3">
                            <h2 class="card-title">{{ __('interfaz.materias.inscritos_titulo') }}</h2>
                            <table id="tabla-inscripciones" class="table table-striped table-hover text-nowrap w-100" data-endpoint="GET /materias/{materia}/inscripciones">
                                <thead>
                                    <tr>
                                        <th data-campo="jugador.apellidos jugador.nombres">{{ __('interfaz.materias.alumno') }}</th>
                                        <th data-campo="jugador.matricula">{{ __('interfaz.materias.matricula') }}</th>
                                        <th class="no-exportar" data-campo="id jugador.id">{{ __('interfaz.materias.acciones') }}</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-body pt-3">
                            <h2 class="card-title">{{ __('interfaz.materias.inscribir_titulo') }}</h2>
                            <p class="text-muted small">{{ __('interfaz.materias.inscribir_ayuda') }}</p>
                            <div id="aviso-inscripcion" class="alert alert-danger d-none" role="alert"></div>
                            <form id="formulario-inscripcion" data-endpoint="POST /materias/{materia}/inscripciones" class="row g-2" novalidate>
                                <div class="col-12">
                                    <label for="matricula" class="form-label">{{ __('interfaz.materias.matricula') }}</label>
                                    <input type="text" class="form-control" id="matricula" name="matricula" autocomplete="off">
                                    <div class="invalid-feedback" data-error-de="matricula"></div>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary" disabled>{{ __('interfaz.materias.inscribir') }}</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="offcanvas offcanvas-end panel-de-inscripcion" tabindex="-1" id="panel-inscripcion" aria-labelledby="titulo-panel">
        <div class="offcanvas-header border-bottom">
            <h2 class="offcanvas-title h5" id="titulo-panel">{{ __('interfaz.materias.panel_titulo') }}</h2>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('interfaz.materias.cerrar_panel') }}"></button>
        </div>
        <div class="offcanvas-body">
            <h3 class="card-title pt-0">{{ __('interfaz.materias.calificaciones_titulo') }}</h3>
            <div id="aviso-calificacion" class="alert alert-danger d-none" role="alert"></div>
            <form id="formulario-calificacion" data-endpoint="POST /inscripciones/{inscripcion}/calificaciones" class="row g-2" novalidate>
                <div class="col-sm-6 col-lg-3">
                    <label for="tipo-calificacion" class="form-label">{{ __('interfaz.materias.tipo') }}</label>
                    <select class="form-select" id="tipo-calificacion" name="tipo">
                        @foreach ($tipos as $tipo)
                            <option value="{{ $tipo }}">{{ __('interfaz.tipos_de_calificacion.'.$tipo) }}</option>
                        @endforeach
                    </select>
                    <div class="invalid-feedback" data-error-de="tipo"></div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label for="numero-parcial" class="form-label">{{ __('interfaz.materias.numero_parcial') }}</label>
                    <input type="number" class="form-control" id="numero-parcial" name="numero_parcial" step="1" data-opcional>
                    <div class="invalid-feedback" data-error-de="numero_parcial"></div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label for="valor-calificacion" class="form-label">{{ __('interfaz.materias.valor') }}</label>
                    <input type="text" class="form-control" id="valor-calificacion" name="valor" inputmode="decimal" autocomplete="off">
                    <div class="invalid-feedback" data-error-de="valor"></div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label for="fecha-calificacion" class="form-label">{{ __('interfaz.materias.fecha_opcional') }}</label>
                    <input type="date" class="form-control" id="fecha-calificacion" name="fecha" data-opcional>
                    <div class="invalid-feedback" data-error-de="fecha"></div>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('interfaz.materias.registrar_calificacion') }}</button>
                </div>
            </form>
            <div id="tarjeta-correccion-calificacion" class="border rounded p-2 mt-3" hidden>
                <p class="fw-semibold mb-2">{{ __('interfaz.materias.corregir_calificacion') }}: <span id="calificacion-a-corregir"></span></p>
                <div id="aviso-correccion-calificacion" class="alert alert-danger d-none" role="alert"></div>
                <form id="formulario-correccion-calificacion" data-endpoint="PATCH /calificaciones/{calificacion}" class="row g-2" novalidate>
                    <div class="col-sm-6">
                        <label for="valor-correccion" class="form-label">{{ __('interfaz.materias.valor_nuevo') }}</label>
                        <input type="text" class="form-control" id="valor-correccion" name="valor" inputmode="decimal" autocomplete="off">
                        <div class="invalid-feedback" data-error-de="valor"></div>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary btn-sm">{{ __('interfaz.materias.guardar_correccion') }}</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="cancelar-correccion-calificacion">{{ __('interfaz.formulario.cancelar') }}</button>
                    </div>
                </form>
            </div>
            <table id="tabla-calificaciones" class="table table-striped text-nowrap w-100 mt-2" data-endpoint="GET /inscripciones/{inscripcion}/calificaciones">
                <thead>
                    <tr>
                        <th data-campo="tipo numero_parcial">{{ __('interfaz.materias.calificacion') }}</th>
                        <th data-campo="valor">{{ __('interfaz.materias.valor') }}</th>
                        <th data-campo="criterio.calificacion_minima criterio.ambito">{{ __('interfaz.materias.criterio_al_capturar') }}</th>
                        <th data-campo="fecha">{{ __('interfaz.materias.fecha') }}</th>
                        <th class="no-exportar" data-campo="id">{{ __('interfaz.materias.acciones') }}</th>
                    </tr>
                </thead>
            </table>

            <h3 class="card-title">{{ __('interfaz.materias.asistencias_titulo') }}</h3>
            <div id="aviso-asistencia" class="alert alert-danger d-none" role="alert"></div>
            <form id="formulario-asistencia" data-endpoint="POST /inscripciones/{inscripcion}/asistencias" class="row g-2" novalidate>
                <div class="col-sm-6">
                    <label for="fecha-asistencia" class="form-label">{{ __('interfaz.materias.fecha_opcional') }}</label>
                    <input type="date" class="form-control" id="fecha-asistencia" name="fecha" data-opcional>
                    <div class="invalid-feedback" data-error-de="fecha"></div>
                </div>
                <div class="col-sm-6">
                    <label for="estado-asistencia" class="form-label">{{ __('interfaz.materias.estado') }}</label>
                    <select class="form-select" id="estado-asistencia" name="estado">
                        @foreach ($estados as $estado)
                            <option value="{{ $estado }}">{{ __('interfaz.estados_de_asistencia.'.$estado) }}</option>
                        @endforeach
                    </select>
                    <div class="invalid-feedback" data-error-de="estado"></div>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('interfaz.materias.registrar_asistencia') }}</button>
                </div>
            </form>
            <div id="tarjeta-correccion-asistencia" class="border rounded p-2 mt-3" hidden>
                <p class="fw-semibold mb-2">{{ __('interfaz.materias.corregir_asistencia') }}: <span id="asistencia-a-corregir"></span></p>
                <div id="aviso-correccion-asistencia" class="alert alert-danger d-none" role="alert"></div>
                <form id="formulario-correccion-asistencia" data-endpoint="PATCH /asistencias-clase/{asistencia}" class="row g-2" novalidate>
                    <div class="col-sm-6">
                        <label for="estado-correccion" class="form-label">{{ __('interfaz.materias.estado_nuevo') }}</label>
                        <select class="form-select" id="estado-correccion" name="estado">
                            @foreach ($estados as $estado)
                                <option value="{{ $estado }}">{{ __('interfaz.estados_de_asistencia.'.$estado) }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback" data-error-de="estado"></div>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary btn-sm">{{ __('interfaz.materias.guardar_correccion') }}</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="cancelar-correccion-asistencia">{{ __('interfaz.formulario.cancelar') }}</button>
                    </div>
                </form>
            </div>
            <table id="tabla-asistencias" class="table table-striped text-nowrap w-100 mt-2" data-endpoint="GET /inscripciones/{inscripcion}/asistencias">
                <thead>
                    <tr>
                        <th data-campo="fecha">{{ __('interfaz.materias.fecha') }}</th>
                        <th data-campo="estado">{{ __('interfaz.materias.estado') }}</th>
                        <th class="no-exportar" data-campo="id">{{ __('interfaz.materias.acciones') }}</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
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
    <script src="/assets/js/modulos/materias/ver.js"></script>
@endpush
