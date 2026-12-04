@extends('layouts.app')

@section('titulo', __('interfaz.jugadores.ficha_titulo'))

@push('estilos')
    <link href="/assets/vendor/sweetalert2/sweetalert2.min.css" rel="stylesheet">
    <link href="/assets/vendor/datatables/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="/assets/vendor/datatables/css/buttons.bootstrap5.min.css" rel="stylesheet">
    <link href="/assets/css/comun/tablas.css" rel="stylesheet">
    <link href="/assets/css/comun/pestanas.css" rel="stylesheet">
    <link href="/NiceAdmin/assets/vendor/apexcharts/apexcharts.css" rel="stylesheet">
@endpush

@section('contenido')
    <div class="pagetitle">
        <h1 id="titulo-ficha">{{ __('interfaz.jugadores.ficha_titulo') }}</h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/jugadores">{{ __('interfaz.jugadores.titulo') }}</a></li>
                <li class="breadcrumb-item active">{{ __('interfaz.jugadores.ficha_titulo') }}</li>
            </ol>
        </nav>
    </div>
    <section class="section" id="ficha" data-jugador="{{ $jugador }}" data-zona="{{ config('app.zona_presentacion') }}">
        <div id="aviso-ficha" class="alert alert-warning d-none" role="alert"></div>
        <div id="acciones-del-entrenador" class="mb-3" data-roles="entrenador" hidden>
            <a id="enlace-editar" class="btn btn-outline-primary btn-sm" href="/jugadores/{{ $jugador }}/editar">{{ __('interfaz.jugadores.editar_datos') }}</a>
            <button type="button" id="boton-baja" class="btn btn-outline-danger btn-sm">{{ __('interfaz.jugadores.registrar_baja') }}</button>
        </div>
        <div class="card" id="tarjeta-baja" hidden>
            <div class="card-body pt-3">
                <h2 class="card-title">{{ __('interfaz.jugadores.baja_titulo') }}</h2>
                <p class="text-muted small">{{ __('interfaz.jugadores.baja_ayuda') }}</p>
                <div id="aviso-baja" class="alert alert-danger d-none" role="alert"></div>
                <form id="formulario-baja" data-endpoint="POST /jugadores/{jugador}/baja" class="row g-3" novalidate hidden>
                    <div class="col-12">
                        <label for="motivo" class="form-label">{{ __('interfaz.jugadores.motivo') }}</label>
                        <textarea class="form-control" id="motivo" name="motivo" rows="2"></textarea>
                        <div class="invalid-feedback" data-error-de="motivo"></div>
                    </div>
                    <div class="col-sm-6">
                        <label for="fecha" class="form-label">{{ __('interfaz.jugadores.fecha_baja') }}</label>
                        <input type="date" class="form-control" id="fecha" name="fecha">
                        <div class="invalid-feedback" data-error-de="fecha"></div>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-danger">{{ __('interfaz.jugadores.registrar_baja') }}</button>
                        <button type="button" class="btn btn-outline-secondary" id="cancelar-baja">{{ __('interfaz.formulario.cancelar') }}</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="card" id="tarjeta-ficha">
            <div class="card-body pt-3">
                <ul class="nav nav-tabs nav-tabs-bordered pestanas-desplazables" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="boton-datos" data-bs-toggle="tab" data-bs-target="#pestana-datos" type="button" role="tab">{{ __('interfaz.jugadores.pestanas.datos') }}</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="boton-academica" data-bs-toggle="tab" data-bs-target="#pestana-academica" type="button" role="tab">{{ __('interfaz.jugadores.pestanas.academica') }}</button>
                    </li>
                    <li class="nav-item" role="presentation" data-roles="entrenador" hidden>
                        <button class="nav-link" id="boton-asistencia" data-bs-toggle="tab" data-bs-target="#pestana-asistencia" type="button" role="tab">{{ __('interfaz.jugadores.pestanas.asistencia') }}</button>
                    </li>
                    <li class="nav-item" role="presentation" data-roles="docente entrenador" hidden>
                        <button class="nav-link" id="boton-alertas" data-bs-toggle="tab" data-bs-target="#pestana-alertas" type="button" role="tab">{{ __('interfaz.jugadores.pestanas.alertas') }}</button>
                    </li>
                    <li class="nav-item" role="presentation" data-roles="docente entrenador" hidden>
                        <button class="nav-link" id="boton-disponibilidad" data-bs-toggle="tab" data-bs-target="#pestana-disponibilidad" type="button" role="tab">{{ __('interfaz.jugadores.pestanas.disponibilidad') }}</button>
                    </li>
                    <li class="nav-item" role="presentation" data-roles="docente entrenador" hidden>
                        <button class="nav-link" id="boton-avisos" data-bs-toggle="tab" data-bs-target="#pestana-avisos" type="button" role="tab">{{ __('interfaz.jugadores.pestanas.avisos') }}</button>
                    </li>
                    <li class="nav-item" role="presentation" data-roles="entrenador" hidden>
                        <button class="nav-link" id="boton-lesiones" data-bs-toggle="tab" data-bs-target="#pestana-lesiones" type="button" role="tab">{{ __('interfaz.jugadores.pestanas.lesiones') }}</button>
                    </li>
                    <li class="nav-item" role="presentation" data-roles="entrenador" hidden>
                        <button class="nav-link" id="boton-mediciones" data-bs-toggle="tab" data-bs-target="#pestana-mediciones" type="button" role="tab">{{ __('interfaz.jugadores.pestanas.mediciones') }}</button>
                    </li>
                    <li class="nav-item" role="presentation" data-roles="entrenador" hidden>
                        <button class="nav-link" id="boton-pruebas" data-bs-toggle="tab" data-bs-target="#pestana-pruebas" type="button" role="tab">{{ __('interfaz.jugadores.pestanas.pruebas') }}</button>
                    </li>
                    <li class="nav-item" role="presentation" data-roles="entrenador" hidden>
                        <button class="nav-link" id="boton-convocar" data-bs-toggle="tab" data-bs-target="#pestana-convocar" type="button" role="tab">{{ __('interfaz.jugadores.pestanas.convocar') }}</button>
                    </li>
                    <li class="nav-item" role="presentation" data-roles="docente" hidden>
                        <button class="nav-link" id="boton-historial" data-bs-toggle="tab" data-bs-target="#pestana-historial" type="button" role="tab">{{ __('interfaz.jugadores.pestanas.historial') }}</button>
                    </li>
                    <li class="nav-item" role="presentation" data-roles="docente entrenador" hidden>
                        <button class="nav-link" id="boton-graficos" data-bs-toggle="tab" data-bs-target="#pestana-graficos" type="button" role="tab">{{ __('interfaz.jugadores.pestanas.graficos') }}</button>
                    </li>
                </ul>
                <div class="tab-content pt-3">
                    <div class="tab-pane fade show active" id="pestana-datos" role="tabpanel" data-endpoint="GET /jugadores/{jugador}">
                        <p class="text-muted" data-mensaje>{{ __('interfaz.jugadores.cargando') }}</p>
                        <div data-contenido hidden>
                            <dl class="row">
                                <dt class="col-sm-4">{{ __('interfaz.jugadores.campos.apellidos') }}</dt>
                                <dd class="col-sm-8" data-campo="apellidos"></dd>
                                <dt class="col-sm-4">{{ __('interfaz.jugadores.campos.nombres') }}</dt>
                                <dd class="col-sm-8" data-campo="nombres"></dd>
                                <dt class="col-sm-4">{{ __('interfaz.jugadores.campos.matricula') }}</dt>
                                <dd class="col-sm-8" data-campo="matricula"></dd>
                                <dt class="col-sm-4">{{ __('interfaz.jugadores.campos.fecha_nacimiento') }}</dt>
                                <dd class="col-sm-8" data-campo="fecha_nacimiento"></dd>
                                <dt class="col-sm-4">{{ __('interfaz.jugadores.campos.estatus_academico') }}</dt>
                                <dd class="col-sm-8" data-campo="estatus_academico"></dd>
                                <dt class="col-sm-4">{{ __('interfaz.jugadores.campos.estatus_deportivo') }}</dt>
                                <dd class="col-sm-8" data-campo="estatus_deportivo"></dd>
                            </dl>
                            <h2 class="card-title">{{ __('interfaz.jugadores.equipos_titulo') }}</h2>
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th data-campo="equipos.nombre">{{ __('interfaz.jugadores.campos.equipo') }}</th>
                                        <th data-campo="equipos.categoria.nombre">{{ __('interfaz.jugadores.campos.categoria') }}</th>
                                        <th data-campo="equipos.posicion">{{ __('interfaz.jugadores.campos.posicion') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="equipos-del-jugador"></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="pestana-academica" role="tabpanel" data-endpoint="GET /jugadores/{jugador}/situacion-academica">
                        <p class="text-muted" data-mensaje>{{ __('interfaz.jugadores.cargando') }}</p>
                        <div data-contenido hidden>
                            <dl class="row">
                                <dt class="col-sm-4">{{ __('interfaz.jugadores.campos.periodo') }}</dt>
                                <dd class="col-sm-8" data-campo="periodo.nombre"></dd>
                                <dt class="col-sm-4">{{ __('interfaz.jugadores.campos.promedio') }}</dt>
                                <dd class="col-sm-8" data-campo="promedio"></dd>
                                <dt class="col-sm-4">{{ __('interfaz.jugadores.campos.materias_reprobadas') }}</dt>
                                <dd class="col-sm-8" data-campo="materias_reprobadas"></dd>
                                <dt class="col-sm-4">{{ __('interfaz.jugadores.campos.materias_sin_calificar') }}</dt>
                                <dd class="col-sm-8" data-campo="materias_sin_calificar"></dd>
                                <dt class="col-sm-4">{{ __('interfaz.jugadores.campos.porcentaje_asistencia') }}</dt>
                                <dd class="col-sm-8" data-campo="porcentaje_asistencia"></dd>
                                <dt class="col-sm-4">{{ __('interfaz.jugadores.campos.nivel_riesgo') }}</dt>
                                <dd class="col-sm-8" data-campo="nivel_riesgo"></dd>
                                <dt class="col-sm-4">{{ __('interfaz.jugadores.campos.dato_incompleto') }}</dt>
                                <dd class="col-sm-8" data-campo="dato_incompleto"></dd>
                                <dt class="col-sm-4">{{ __('interfaz.jugadores.campos.calculado_en') }}</dt>
                                <dd class="col-sm-8" data-campo="calculado_en"></dd>
                            </dl>
                            <div id="bloque-materias" hidden>
                                <h2 class="card-title">{{ __('interfaz.jugadores.materias_titulo') }}</h2>
                                <table id="tabla-materias" class="table table-striped text-nowrap w-100">
                                    <thead>
                                        <tr>
                                            <th data-campo="materias.asignatura.clave">{{ __('interfaz.jugadores.campos.clave') }}</th>
                                            <th data-campo="materias.asignatura.nombre">{{ __('interfaz.jugadores.campos.asignatura') }}</th>
                                            <th data-campo="materias.calificacion">{{ __('interfaz.jugadores.campos.calificacion') }}</th>
                                            <th data-campo="materias.criterio.calificacion_minima">{{ __('interfaz.jugadores.campos.calificacion_minima') }}</th>
                                            <th data-campo="materias.aprobada">{{ __('interfaz.jugadores.campos.aprobada') }}</th>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="pestana-asistencia" role="tabpanel" data-endpoint="GET /jugadores/{jugador}/asistencia-entrenamientos">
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
                        </div>
                    </div>
                    <div class="tab-pane fade" id="pestana-alertas" role="tabpanel" data-endpoint="GET /jugadores/{jugador}/alertas">
                        <p class="text-muted" data-mensaje>{{ __('interfaz.jugadores.cargando') }}</p>
                        <div data-contenido hidden>
                            <h2 class="card-title">{{ __('interfaz.alertas.titulo') }}</h2>
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th data-campo="tipo">{{ __('interfaz.alertas.columnas.tipo') }}</th>
                                        <th data-campo="causa">{{ __('interfaz.alertas.columnas.causa') }}</th>
                                        <th data-campo="equipo_id">{{ __('interfaz.alertas.columnas.equipo') }}</th>
                                        <th data-campo="activada_en">{{ __('interfaz.alertas.columnas.activada_en') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="alertas-del-jugador"></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="pestana-disponibilidad" role="tabpanel" data-endpoint="GET /jugadores/{jugador}/estado-disponibilidad">
                        <p class="text-muted" data-mensaje>{{ __('interfaz.jugadores.cargando') }}</p>
                        <div data-contenido hidden>
                            <dl class="row">
                                <dt class="col-sm-4">{{ __('interfaz.disponibilidad.estado') }}</dt>
                                <dd class="col-sm-8" data-campo="estado"></dd>
                                <dt class="col-sm-4">{{ __('interfaz.disponibilidad.fecha_estimada_regreso') }}</dt>
                                <dd class="col-sm-8" data-campo="fecha_estimada_regreso"></dd>
                                <dt class="col-sm-4">{{ __('interfaz.disponibilidad.vigente_desde') }}</dt>
                                <dd class="col-sm-8" data-campo="vigente_desde"></dd>
                                <dt class="col-sm-4">{{ __('interfaz.disponibilidad.es_implicito') }}</dt>
                                <dd class="col-sm-8" data-campo="es_implicito"></dd>
                                <dt class="col-sm-4">{{ __('interfaz.disponibilidad.requiere_actualizacion') }}</dt>
                                <dd class="col-sm-8" data-campo="requiere_actualizacion"></dd>
                            </dl>
                            <div id="acciones-de-disponibilidad" data-roles="entrenador" hidden>
                                <div id="cambios-de-estado" class="d-none">
                                    <h2 class="card-title">{{ __('interfaz.disponibilidad.cambiar_titulo') }}</h2>
                                    <p class="text-muted small">{{ __('interfaz.disponibilidad.cambiar_ayuda') }}</p>
                                    <div id="aviso-estado" class="alert alert-danger d-none" role="alert"></div>
                                    <form id="formulario-estado" data-endpoint="PATCH /jugadores/{jugador}/estado-disponibilidad" class="row g-3" novalidate>
                                        <div class="col-sm-6">
                                            <label for="estado-oficial" class="form-label">{{ __('interfaz.avisos.estado') }}</label>
                                            <select class="form-select" id="estado-oficial" name="estado">
                                                @foreach (['con_molestia', 'lesionado'] as $estado)
                                                    <option value="{{ $estado }}">{{ __('interfaz.js.estatus.estados.'.$estado) }}</option>
                                                @endforeach
                                            </select>
                                            <div class="invalid-feedback" data-error-de="estado"></div>
                                        </div>
                                        <div class="col-sm-6">
                                            <label for="regreso-estado" class="form-label">{{ __('interfaz.disponibilidad.fecha_estimada_regreso') }}</label>
                                            <input type="date" class="form-control" id="regreso-estado" name="fecha_estimada_regreso">
                                            <div class="invalid-feedback" data-error-de="fecha_estimada_regreso"></div>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-primary">{{ __('interfaz.disponibilidad.guardar_estado') }}</button>
                                        </div>
                                    </form>
                                    <h2 class="card-title mt-3">{{ __('interfaz.disponibilidad.alta_titulo') }}</h2>
                                    <p class="text-muted small">{{ __('interfaz.disponibilidad.alta_ayuda') }}</p>
                                    <div id="aviso-alta" class="alert alert-danger d-none" role="alert"></div>
                                    <form id="formulario-alta" data-endpoint="POST /jugadores/{jugador}/estado-disponibilidad/alta" class="row g-3" novalidate>
                                        <div class="col-sm-6">
                                            <label for="fecha-alta" class="form-label">{{ __('interfaz.disponibilidad.fecha_alta') }}</label>
                                            <input type="date" class="form-control" id="fecha-alta" name="fecha_alta" data-opcional>
                                            <div class="invalid-feedback" data-error-de="fecha_alta"></div>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-success">{{ __('interfaz.disponibilidad.guardar_alta') }}</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <h2 class="card-title mt-3">{{ __('interfaz.disponibilidad.historial_titulo') }}</h2>
                            <table id="tabla-historial-estados" class="table table-striped w-100" data-endpoint="GET /jugadores/{jugador}/historial/estados-disponibilidad">
                                <thead>
                                    <tr>
                                        <th data-campo="ocurrido_en">{{ __('interfaz.historial.columnas.ocurrido_en') }}</th>
                                        <th data-campo="operacion">{{ __('interfaz.historial.columnas.operacion') }}</th>
                                        <th data-campo="datos_anteriores datos_nuevos">{{ __('interfaz.historial.columnas.cambios') }}</th>
                                        <th data-campo="motivo">{{ __('interfaz.historial.columnas.motivo') }}</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="pestana-avisos" role="tabpanel">
                        <h2 class="card-title">{{ __('interfaz.avisos.nuevo') }}</h2>
                        <p class="text-muted small">{{ __('interfaz.avisos.ayuda') }}</p>
                        <div id="aviso-de-lesion" class="alert alert-danger d-none" role="alert"></div>
                        <form id="formulario-aviso" data-endpoint="POST /jugadores/{jugador}/avisos-lesion" class="row g-3" novalidate>
                            <div class="col-12">
                                <label for="nota-aviso" class="form-label">{{ __('interfaz.avisos.nota') }}</label>
                                <textarea class="form-control" id="nota-aviso" name="nota" rows="2"></textarea>
                                <div class="invalid-feedback" data-error-de="nota"></div>
                            </div>
                            <div class="col-sm-6">
                                <label for="fecha-aviso" class="form-label">{{ __('interfaz.avisos.fecha') }}</label>
                                <input type="date" class="form-control" id="fecha-aviso" name="fecha">
                                <div class="invalid-feedback" data-error-de="fecha"></div>
                            </div>
                            <div class="col-sm-6 d-flex align-items-end">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="reportado-por-jugador" name="reportado_por_jugador">
                                    <label for="reportado-por-jugador" class="form-check-label">{{ __('interfaz.avisos.reportado_por_jugador') }}</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">{{ __('interfaz.avisos.guardar') }}</button>
                            </div>
                        </form>
                        <h2 class="card-title mt-3">{{ __('interfaz.avisos.titulo') }}</h2>
                        <table id="tabla-avisos" class="table table-striped w-100" data-endpoint="GET /jugadores/{jugador}/avisos-lesion">
                            <thead>
                                <tr>
                                    <th data-campo="fecha_aviso">{{ __('interfaz.avisos.columnas.fecha_aviso') }}</th>
                                    <th data-campo="estado">{{ __('interfaz.avisos.columnas.estado') }}</th>
                                    <th data-campo="reportado_por_jugador">{{ __('interfaz.avisos.columnas.reportado_por_jugador') }}</th>
                                    <th data-campo="nota">{{ __('interfaz.avisos.columnas.nota') }}</th>
                                    <th data-campo="es_propio">{{ __('interfaz.avisos.columnas.es_propio') }}</th>
                                    <th class="no-exportar" data-campo="id">{{ __('interfaz.avisos.columnas.acciones') }}</th>
                                </tr>
                            </thead>
                        </table>
                        <div id="tarjeta-confirmar-aviso" class="border rounded p-3 mt-3" hidden>
                            <h2 class="card-title pt-0">{{ __('interfaz.avisos.confirmar_titulo') }}</h2>
                            <p class="text-muted small">{{ __('interfaz.avisos.confirmar_ayuda') }}</p>
                            <div id="aviso-confirmar-aviso" class="alert alert-danger d-none" role="alert"></div>
                            <form id="formulario-confirmar-aviso" data-endpoint="POST /avisos-lesion/{aviso}/confirmacion" class="row g-3" novalidate>
                                <div class="col-sm-6 col-lg-4">
                                    <label for="estado-confirmado" class="form-label">{{ __('interfaz.avisos.estado') }}</label>
                                    <select class="form-select" id="estado-confirmado" name="estado">
                                        <option value="">{{ __('interfaz.formulario.elegir') }}</option>
                                        @foreach (['apto', 'con_molestia', 'lesionado'] as $estado)
                                            <option value="{{ $estado }}">{{ __('interfaz.js.estatus.estados.'.$estado) }}</option>
                                        @endforeach
                                    </select>
                                    <div class="invalid-feedback" data-error-de="estado"></div>
                                </div>
                                <div class="col-12 row g-3 m-0 p-0" id="detalle-de-confirmacion">
                                    <div class="col-sm-6 col-lg-4">
                                        <label for="tipo-confirmado" class="form-label">{{ __('interfaz.avisos.tipo') }}</label>
                                        <input type="text" class="form-control" id="tipo-confirmado" name="tipo">
                                        <div class="invalid-feedback" data-error-de="tipo"></div>
                                    </div>
                                    <div class="col-sm-6 col-lg-4">
                                        <label for="zona-confirmada" class="form-label">{{ __('interfaz.avisos.zona') }}</label>
                                        <input type="text" class="form-control" id="zona-confirmada" name="zona">
                                        <div class="invalid-feedback" data-error-de="zona"></div>
                                    </div>
                                    <div class="col-sm-6 col-lg-4">
                                        <label for="causa-confirmada" class="form-label">{{ __('interfaz.avisos.causa') }}</label>
                                        <select class="form-select" id="causa-confirmada" name="causa">
                                            <option value="">{{ __('interfaz.formulario.elegir') }}</option>
                                            @foreach (['entrenamiento', 'partido', 'otra'] as $causa)
                                                <option value="{{ $causa }}">{{ __('interfaz.js.estatus.causas.'.$causa) }}</option>
                                            @endforeach
                                        </select>
                                        <div class="invalid-feedback" data-error-de="causa"></div>
                                    </div>
                                    <div class="col-sm-6 col-lg-4">
                                        <label for="regreso-confirmado" class="form-label">{{ __('interfaz.avisos.fecha_estimada_regreso') }}</label>
                                        <input type="date" class="form-control" id="regreso-confirmado" name="fecha_estimada_regreso">
                                        <div class="invalid-feedback" data-error-de="fecha_estimada_regreso"></div>
                                    </div>
                                    <div class="col-12">
                                        <label for="nota-confirmada" class="form-label">{{ __('interfaz.avisos.nota_opcional') }}</label>
                                        <textarea class="form-control" id="nota-confirmada" name="nota" rows="2" data-opcional></textarea>
                                        <div class="invalid-feedback" data-error-de="nota"></div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">{{ __('interfaz.avisos.guardar_confirmacion') }}</button>
                                    <button type="button" class="btn btn-outline-secondary" data-cerrar="tarjeta-confirmar-aviso">{{ __('interfaz.formulario.cancelar') }}</button>
                                </div>
                            </form>
                        </div>
                        <div id="tarjeta-descartar-aviso" class="border rounded p-3 mt-3" hidden>
                            <h2 class="card-title pt-0">{{ __('interfaz.avisos.descartar_titulo') }}</h2>
                            <p class="text-muted small">{{ __('interfaz.avisos.descartar_ayuda') }}</p>
                            <div id="aviso-descartar-aviso" class="alert alert-danger d-none" role="alert"></div>
                            <form id="formulario-descartar-aviso" data-endpoint="POST /avisos-lesion/{aviso}/descarte" class="row g-3" novalidate>
                                <div class="col-12">
                                    <label for="nota-descarte" class="form-label">{{ __('interfaz.avisos.nota_descarte') }}</label>
                                    <textarea class="form-control" id="nota-descarte" name="nota_descarte" rows="2"></textarea>
                                    <div class="invalid-feedback" data-error-de="nota_descarte"></div>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-danger">{{ __('interfaz.avisos.guardar_descarte') }}</button>
                                    <button type="button" class="btn btn-outline-secondary" data-cerrar="tarjeta-descartar-aviso">{{ __('interfaz.formulario.cancelar') }}</button>
                                </div>
                            </form>
                        </div>
                        <h2 class="card-title mt-3">{{ __('interfaz.avisos.historial_titulo') }}</h2>
                        <table id="tabla-historial-avisos" class="table table-striped w-100" data-endpoint="GET /jugadores/{jugador}/historial/avisos-lesion">
                            <thead>
                                <tr>
                                    <th data-campo="ocurrido_en">{{ __('interfaz.historial.columnas.ocurrido_en') }}</th>
                                    <th data-campo="operacion">{{ __('interfaz.historial.columnas.operacion') }}</th>
                                    <th data-campo="datos_anteriores datos_nuevos">{{ __('interfaz.historial.columnas.cambios') }}</th>
                                    <th data-campo="motivo">{{ __('interfaz.historial.columnas.motivo') }}</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                    <div class="tab-pane fade" id="pestana-lesiones" role="tabpanel">
                        <h2 class="card-title">{{ __('interfaz.lesiones.titulo') }}</h2>
                        <p class="text-muted small">{{ __('interfaz.lesiones.ayuda') }}</p>
                        <table id="tabla-lesiones" class="table table-striped w-100" data-endpoint="GET /jugadores/{jugador}/lesiones">
                            <thead>
                                <tr>
                                    <th data-campo="tipo">{{ __('interfaz.lesiones.columnas.tipo') }}</th>
                                    <th data-campo="zona">{{ __('interfaz.lesiones.columnas.zona') }}</th>
                                    <th data-campo="causa">{{ __('interfaz.lesiones.columnas.causa') }}</th>
                                    <th data-campo="fecha_inicio">{{ __('interfaz.lesiones.columnas.fecha_inicio') }}</th>
                                    <th data-campo="fecha_estimada_regreso">{{ __('interfaz.lesiones.columnas.fecha_estimada_regreso') }}</th>
                                    <th data-campo="fecha_alta">{{ __('interfaz.lesiones.columnas.fecha_alta') }}</th>
                                    <th class="no-exportar" data-campo="id">{{ __('interfaz.lesiones.columnas.acciones') }}</th>
                                </tr>
                            </thead>
                        </table>
                        <div id="tarjeta-lesion" class="border rounded p-3 mt-3" hidden>
                            <div id="datos-lesion" data-endpoint="GET /lesiones/{lesion}">
                                <h2 class="card-title pt-0">{{ __('interfaz.lesiones.detalle_titulo') }}</h2>
                                <dl class="row">
                                    <dt class="col-sm-4">{{ __('interfaz.lesiones.columnas.tipo') }}</dt>
                                    <dd class="col-sm-8" data-campo="tipo"></dd>
                                    <dt class="col-sm-4">{{ __('interfaz.lesiones.columnas.zona') }}</dt>
                                    <dd class="col-sm-8" data-campo="zona"></dd>
                                    <dt class="col-sm-4">{{ __('interfaz.lesiones.columnas.causa') }}</dt>
                                    <dd class="col-sm-8" data-campo="causa"></dd>
                                    <dt class="col-sm-4">{{ __('interfaz.lesiones.columnas.fecha_inicio') }}</dt>
                                    <dd class="col-sm-8" data-campo="fecha_inicio"></dd>
                                    <dt class="col-sm-4">{{ __('interfaz.lesiones.columnas.fecha_estimada_regreso') }}</dt>
                                    <dd class="col-sm-8" data-campo="fecha_estimada_regreso"></dd>
                                    <dt class="col-sm-4">{{ __('interfaz.lesiones.columnas.fecha_alta') }}</dt>
                                    <dd class="col-sm-8" data-campo="fecha_alta"></dd>
                                    <dt class="col-sm-4">{{ __('interfaz.lesiones.nota') }}</dt>
                                    <dd class="col-sm-8" data-campo="nota"></dd>
                                    <dt class="col-sm-4">{{ __('interfaz.lesiones.actualizado_en') }}</dt>
                                    <dd class="col-sm-8" data-campo="actualizado_en"></dd>
                                </dl>
                            </div>
                            <h3 class="card-title">{{ __('interfaz.lesiones.corregir_titulo') }}</h3>
                            <p class="text-muted small">{{ __('interfaz.lesiones.corregir_ayuda') }}</p>
                            <div id="aviso-correccion-lesion" class="alert alert-danger d-none" role="alert"></div>
                            <form id="formulario-lesion" data-endpoint="PATCH /lesiones/{lesion}" class="row g-3" novalidate>
                                <div class="col-sm-6 col-lg-4">
                                    <label for="tipo-lesion" class="form-label">{{ __('interfaz.avisos.tipo') }}</label>
                                    <input type="text" class="form-control" id="tipo-lesion" name="tipo">
                                    <div class="invalid-feedback" data-error-de="tipo"></div>
                                </div>
                                <div class="col-sm-6 col-lg-4">
                                    <label for="zona-lesion" class="form-label">{{ __('interfaz.avisos.zona') }}</label>
                                    <input type="text" class="form-control" id="zona-lesion" name="zona">
                                    <div class="invalid-feedback" data-error-de="zona"></div>
                                </div>
                                <div class="col-sm-6 col-lg-4">
                                    <label for="causa-lesion" class="form-label">{{ __('interfaz.avisos.causa') }}</label>
                                    <select class="form-select" id="causa-lesion" name="causa">
                                        @foreach (['entrenamiento', 'partido', 'otra'] as $causa)
                                            <option value="{{ $causa }}">{{ __('interfaz.js.estatus.causas.'.$causa) }}</option>
                                        @endforeach
                                    </select>
                                    <div class="invalid-feedback" data-error-de="causa"></div>
                                </div>
                                <div class="col-12">
                                    <label for="nota-lesion" class="form-label">{{ __('interfaz.lesiones.nota_opcional') }}</label>
                                    <textarea class="form-control" id="nota-lesion" name="nota" rows="2" data-opcional></textarea>
                                    <div class="invalid-feedback" data-error-de="nota"></div>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">{{ __('interfaz.lesiones.guardar') }}</button>
                                    <button type="button" class="btn btn-outline-secondary" data-cerrar="tarjeta-lesion">{{ __('interfaz.lesiones.cerrar') }}</button>
                                </div>
                            </form>
                        </div>
                        <h2 class="card-title mt-3">{{ __('interfaz.lesiones.historial_titulo') }}</h2>
                        <table id="tabla-historial-lesiones" class="table table-striped w-100" data-endpoint="GET /jugadores/{jugador}/historial/lesiones">
                            <thead>
                                <tr>
                                    <th data-campo="ocurrido_en">{{ __('interfaz.historial.columnas.ocurrido_en') }}</th>
                                    <th data-campo="operacion">{{ __('interfaz.historial.columnas.operacion') }}</th>
                                    <th data-campo="datos_anteriores datos_nuevos">{{ __('interfaz.historial.columnas.cambios') }}</th>
                                    <th data-campo="motivo">{{ __('interfaz.historial.columnas.motivo') }}</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                    <div class="tab-pane fade" id="pestana-mediciones" role="tabpanel">
                        <h2 class="card-title">{{ __('interfaz.condicion.nueva_medicion') }}</h2>
                        <p class="text-muted small">{{ __('interfaz.condicion.medicion_ayuda') }}</p>
                        <div id="aviso-medicion" class="alert alert-danger d-none" role="alert"></div>
                        <form id="formulario-medicion" data-endpoint="POST /jugadores/{jugador}/mediciones" class="row g-3" novalidate>
                            <div class="col-sm-6 col-lg-3">
                                <label for="equipo-medicion" class="form-label">{{ __('interfaz.condicion.equipo') }}</label>
                                <select class="form-select" id="equipo-medicion" name="equipo_id">
                                    <option value="">{{ __('interfaz.formulario.elegir') }}</option>
                                </select>
                                <div class="invalid-feedback" data-error-de="equipo_id"></div>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <label for="peso-medicion" class="form-label">{{ __('interfaz.condicion.peso_kg') }}</label>
                                <input type="text" class="form-control" id="peso-medicion" name="peso_kg" inputmode="decimal" autocomplete="off">
                                <div class="invalid-feedback" data-error-de="peso_kg"></div>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <label for="estatura-medicion" class="form-label">{{ __('interfaz.condicion.estatura_cm') }}</label>
                                <input type="text" class="form-control" id="estatura-medicion" name="estatura_cm" inputmode="decimal" autocomplete="off">
                                <div class="invalid-feedback" data-error-de="estatura_cm"></div>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <label for="fecha-medicion" class="form-label">{{ __('interfaz.condicion.fecha_opcional') }}</label>
                                <input type="date" class="form-control" id="fecha-medicion" name="fecha" data-opcional>
                                <div class="invalid-feedback" data-error-de="fecha"></div>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">{{ __('interfaz.condicion.guardar_medicion') }}</button>
                            </div>
                        </form>
                        <h2 class="card-title mt-3">{{ __('interfaz.condicion.mediciones_titulo') }}</h2>
                        <table id="tabla-mediciones" class="table table-striped w-100" data-endpoint="GET /jugadores/{jugador}/mediciones">
                            <thead>
                                <tr>
                                    <th data-campo="periodo">{{ __('interfaz.condicion.columnas.periodo') }}</th>
                                    <th data-campo="fecha">{{ __('interfaz.condicion.columnas.fecha') }}</th>
                                    <th data-campo="peso_kg">{{ __('interfaz.condicion.columnas.peso_kg') }}</th>
                                    <th data-campo="estatura_cm">{{ __('interfaz.condicion.columnas.estatura_cm') }}</th>
                                    <th data-campo="imc">{{ __('interfaz.condicion.columnas.imc') }}</th>
                                    <th data-campo="equipo_id">{{ __('interfaz.condicion.columnas.equipo') }}</th>
                                </tr>
                            </thead>
                        </table>
                        <h2 class="card-title mt-3">{{ __('interfaz.condicion.historial_mediciones_titulo') }}</h2>
                        <table id="tabla-historial-mediciones" class="table table-striped w-100" data-endpoint="GET /jugadores/{jugador}/historial/mediciones">
                            <thead>
                                <tr>
                                    <th data-campo="ocurrido_en">{{ __('interfaz.historial.columnas.ocurrido_en') }}</th>
                                    <th data-campo="operacion">{{ __('interfaz.historial.columnas.operacion') }}</th>
                                    <th data-campo="datos_anteriores datos_nuevos">{{ __('interfaz.historial.columnas.cambios') }}</th>
                                    <th data-campo="motivo">{{ __('interfaz.historial.columnas.motivo') }}</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                    <div class="tab-pane fade" id="pestana-pruebas" role="tabpanel">
                        <h2 class="card-title">{{ __('interfaz.condicion.nueva_prueba') }}</h2>
                        <p class="text-muted small">{{ __('interfaz.condicion.prueba_ayuda') }}</p>
                        <div id="aviso-prueba" class="alert alert-danger d-none" role="alert"></div>
                        <form id="formulario-prueba" data-endpoint="POST /jugadores/{jugador}/pruebas-fisicas" class="row g-3" novalidate>
                            <div class="col-sm-6 col-lg-3">
                                <label for="equipo-prueba" class="form-label">{{ __('interfaz.condicion.equipo') }}</label>
                                <select class="form-select" id="equipo-prueba" name="equipo_id">
                                    <option value="">{{ __('interfaz.formulario.elegir') }}</option>
                                </select>
                                <div class="invalid-feedback" data-error-de="equipo_id"></div>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <label for="tipo-prueba" class="form-label">{{ __('interfaz.condicion.tipo_prueba') }}</label>
                                <select class="form-select" id="tipo-prueba" name="tipo_prueba_id">
                                    <option value="">{{ __('interfaz.formulario.elegir') }}</option>
                                </select>
                                <div class="invalid-feedback" data-error-de="tipo_prueba_id"></div>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <label for="resultado-prueba" class="form-label">{{ __('interfaz.condicion.resultado') }}</label>
                                <input type="text" class="form-control" id="resultado-prueba" name="resultado" inputmode="decimal" autocomplete="off">
                                <div class="invalid-feedback" data-error-de="resultado"></div>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <label for="fecha-prueba" class="form-label">{{ __('interfaz.condicion.fecha_opcional') }}</label>
                                <input type="date" class="form-control" id="fecha-prueba" name="fecha" data-opcional>
                                <div class="invalid-feedback" data-error-de="fecha"></div>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">{{ __('interfaz.condicion.guardar_prueba') }}</button>
                            </div>
                        </form>
                        <h2 class="card-title mt-3">{{ __('interfaz.condicion.pruebas_titulo') }}</h2>
                        <form id="filtros-pruebas" data-endpoint="GET /jugadores/{jugador}/pruebas-fisicas" class="row g-2 mb-3" novalidate>
                            <div class="col-sm-6 col-lg-3">
                                <label for="filtro-tipo-prueba" class="form-label">{{ __('interfaz.condicion.tipo_prueba') }}</label>
                                <select class="form-select" id="filtro-tipo-prueba" name="filtro[tipo_prueba_id]">
                                    <option value="">{{ __('interfaz.condicion.todas') }}</option>
                                </select>
                            </div>
                            <div class="col-sm-6 col-lg-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-outline-primary">{{ __('interfaz.condicion.filtrar') }}</button>
                            </div>
                        </form>
                        <table id="tabla-pruebas" class="table table-striped w-100" data-endpoint="GET /jugadores/{jugador}/pruebas-fisicas">
                            <thead>
                                <tr>
                                    <th data-campo="periodo">{{ __('interfaz.condicion.columnas.periodo') }}</th>
                                    <th data-campo="fecha">{{ __('interfaz.condicion.columnas.fecha') }}</th>
                                    <th data-campo="tipo_prueba_id">{{ __('interfaz.condicion.columnas.tipo_prueba') }}</th>
                                    <th data-campo="resultado">{{ __('interfaz.condicion.columnas.resultado') }}</th>
                                    <th data-campo="equipo_id">{{ __('interfaz.condicion.columnas.equipo') }}</th>
                                </tr>
                            </thead>
                        </table>
                        <h2 class="card-title mt-3">{{ __('interfaz.condicion.periodo_titulo') }}</h2>
                        <p class="text-muted small">{{ __('interfaz.condicion.periodo_ayuda') }}</p>
                        <form id="formulario-periodo" data-endpoint="GET /jugadores/{jugador}/pruebas-fisicas" class="row g-2 mb-3" novalidate>
                            <div class="col-sm-6 col-lg-3">
                                <label for="periodo-pruebas" class="form-label">{{ __('interfaz.condicion.periodo') }}</label>
                                <input type="month" class="form-control" id="periodo-pruebas" name="filtro[periodo]">
                            </div>
                            <div class="col-sm-6 col-lg-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-outline-primary">{{ __('interfaz.condicion.ver_periodo') }}</button>
                            </div>
                        </form>
                        <table id="tabla-periodo" class="table table-striped w-100" data-endpoint="GET /jugadores/{jugador}/pruebas-fisicas">
                            <thead>
                                <tr>
                                    <th data-campo="tipo_prueba_id">{{ __('interfaz.condicion.columnas.tipo_prueba') }}</th>
                                    <th data-campo="prueba.resultado">{{ __('interfaz.condicion.columnas.resultado') }}</th>
                                    <th data-campo="prueba.fecha">{{ __('interfaz.condicion.columnas.fecha') }}</th>
                                </tr>
                            </thead>
                        </table>
                        <h2 class="card-title mt-3">{{ __('interfaz.condicion.historial_pruebas_titulo') }}</h2>
                        <table id="tabla-historial-pruebas" class="table table-striped w-100" data-endpoint="GET /jugadores/{jugador}/historial/pruebas-fisicas">
                            <thead>
                                <tr>
                                    <th data-campo="ocurrido_en">{{ __('interfaz.historial.columnas.ocurrido_en') }}</th>
                                    <th data-campo="operacion">{{ __('interfaz.historial.columnas.operacion') }}</th>
                                    <th data-campo="datos_anteriores datos_nuevos">{{ __('interfaz.historial.columnas.cambios') }}</th>
                                    <th data-campo="motivo">{{ __('interfaz.historial.columnas.motivo') }}</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                    @php
                        // Dimensión => campos de VistaParaConvocar (HU-24): la disponibilidad y las cinco dimensiones.
                        $dimensionesDeConvocar = [
                            'disponibilidad' => 'disponibilidad.estado disponibilidad.fecha_estimada_regreso disponibilidad.aviso_pendiente disponibilidad.actualizado_en disponibilidad.posiblemente_desactualizado',
                            'rendimiento_reciente' => 'rendimiento_reciente.promedio rendimiento_reciente.resultado rendimiento_reciente.actualizado_en rendimiento_reciente.posiblemente_desactualizado',
                            'situacion_academica' => 'situacion_academica.periodo.nombre situacion_academica.promedio situacion_academica.porcentaje_asistencia situacion_academica.nivel_riesgo situacion_academica.materias_reprobadas situacion_academica.materias_sin_calificar situacion_academica.dato_incompleto situacion_academica.actualizado_en situacion_academica.posiblemente_desactualizado',
                            'asistencia' => 'asistencia.equipo.porcentaje asistencia.equipo.actualizado_en asistencia.equipo.posiblemente_desactualizado asistencia.de_mis_capturas.porcentaje asistencia.de_mis_capturas.actualizado_en asistencia.de_mis_capturas.posiblemente_desactualizado',
                            'estado_fisico' => 'estado_fisico.ultima_medicion.peso_kg estado_fisico.ultima_medicion.estatura_cm estado_fisico.ultima_medicion.imc estado_fisico.pruebas.tipo_prueba_id estado_fisico.pruebas.resultado estado_fisico.actualizado_en estado_fisico.posiblemente_desactualizado',
                            'progreso' => 'progreso.primero.fecha progreso.primero.valor progreso.ultimo.fecha progreso.ultimo.valor progreso.actualizado_en progreso.posiblemente_desactualizado',
                        ];
                    @endphp
                    <div class="tab-pane fade" id="pestana-convocar" role="tabpanel" data-endpoint="GET /jugadores/{jugador}/vista-para-convocar">
                        <p class="text-muted small">{{ __('interfaz.convocar.ayuda') }}</p>
                        <form id="formulario-vista-convocar" data-endpoint="GET /jugadores/{jugador}/vista-para-convocar" class="row g-2 mb-3" novalidate>
                            <div class="col-sm-6 col-lg-4">
                                <label for="equipo-vista-convocar" class="form-label">{{ __('interfaz.convocar.equipo') }}</label>
                                <select class="form-select" id="equipo-vista-convocar" name="filtro[equipo_id]">
                                    <option value="">{{ __('interfaz.convocar.equipo_ayuda') }}</option>
                                </select>
                            </div>
                        </form>
                        <p class="text-muted" data-mensaje>{{ __('interfaz.jugadores.cargando') }}</p>
                        <dl class="row" data-contenido hidden>
                            @foreach ($dimensionesDeConvocar as $dimension => $campos)
                                <dt class="col-sm-3">{{ __('interfaz.convocar.'.$dimension) }}</dt>
                                <dd class="col-sm-9" data-dimension="{{ $dimension }}" data-campo="{{ $campos }}"></dd>
                            @endforeach
                        </dl>
                    </div>
                    <div class="tab-pane fade" id="pestana-historial" role="tabpanel">
                        <p class="text-muted small">{{ __('interfaz.historial.ayuda') }}</p>
                        <h2 class="card-title">{{ __('interfaz.historial.calificaciones_titulo') }}</h2>
                        <table id="tabla-historial-calificaciones" class="table table-striped w-100" data-endpoint="GET /jugadores/{jugador}/historial/calificaciones">
                            <thead>
                                <tr>
                                    <th data-campo="ocurrido_en">{{ __('interfaz.historial.columnas.ocurrido_en') }}</th>
                                    <th data-campo="operacion">{{ __('interfaz.historial.columnas.operacion') }}</th>
                                    <th data-campo="autor.nombre">{{ __('interfaz.historial.columnas.autor') }}</th>
                                    <th data-campo="datos_anteriores datos_nuevos">{{ __('interfaz.historial.columnas.cambios') }}</th>
                                    <th data-campo="motivo">{{ __('interfaz.historial.columnas.motivo') }}</th>
                                </tr>
                            </thead>
                        </table>
                        <h2 class="card-title mt-3">{{ __('interfaz.historial.asistencias_titulo') }}</h2>
                        <table id="tabla-historial-asistencias" class="table table-striped w-100" data-endpoint="GET /jugadores/{jugador}/historial/asistencias-clase">
                            <thead>
                                <tr>
                                    <th data-campo="ocurrido_en">{{ __('interfaz.historial.columnas.ocurrido_en') }}</th>
                                    <th data-campo="operacion">{{ __('interfaz.historial.columnas.operacion') }}</th>
                                    <th data-campo="autor.nombre">{{ __('interfaz.historial.columnas.autor') }}</th>
                                    <th data-campo="datos_anteriores datos_nuevos">{{ __('interfaz.historial.columnas.cambios') }}</th>
                                    <th data-campo="motivo">{{ __('interfaz.historial.columnas.motivo') }}</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                    @php
                        // Campo de GraficosDelJugador => [título, columnas]. Cada bloque se muestra solo si su campo llega (DA-105).
                        $graficasDelJugador = [
                            'rendimiento_partidos' => ['rendimiento_partidos', 'col-lg-6'],
                            'asistencia_entrenamientos' => ['asistencia_entrenamientos', 'col-lg-6'],
                            'mediciones.peso_kg' => ['peso_kg', 'col-lg-4'],
                            'mediciones.estatura_cm' => ['estatura_cm', 'col-lg-4'],
                            'mediciones.imc' => ['imc', 'col-lg-4'],
                            'resumen_academico' => ['resumen_academico', 'col-lg-6'],
                            'calificaciones' => ['calificaciones', 'col-lg-6'],
                            'asistencia_clases' => ['asistencia_clases', 'col-lg-6'],
                        ];
                    @endphp
                    <div class="tab-pane fade" id="pestana-graficos" role="tabpanel" data-endpoint="GET /jugadores/{jugador}/graficos">
                        <p class="text-muted" data-mensaje>{{ __('interfaz.jugadores.cargando') }}</p>
                        <div data-contenido hidden>
                            <p class="text-muted small">{{ __('interfaz.graficos.ayuda') }}</p>
                            <div class="row g-3">
                                @foreach ($graficasDelJugador as $campo => [$titulo, $columnas])
                                    <div class="{{ $columnas }}" data-campo="{{ $campo }}" hidden>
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
    <script src="/assets/js/comun/estatus.js"></script>
    <script src="/NiceAdmin/assets/vendor/apexcharts/apexcharts.min.js"></script>
    <script src="/assets/js/comun/graficas.js"></script>
    <script src="/assets/js/comun/fechas.js"></script>
    <script src="/assets/js/comun/convocar.js"></script>
    <script src="/assets/js/modulos/jugadores/ver.js"></script>
@endpush
