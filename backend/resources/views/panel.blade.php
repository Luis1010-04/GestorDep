@extends('layouts.app')

@section('titulo', __('interfaz.panel.titulo'))

@section('contenido')
    <div class="pagetitle">
        <h1>{{ __('interfaz.panel.titulo') }}</h1>
    </div>
    <section class="section">
        <p>{{ __('interfaz.panel.bienvenida') }}, <span id="bienvenida-nombre"></span>.</p>
        <p class="text-muted">{{ __('interfaz.panel.roles') }}: <span id="bienvenida-roles"></span></p>
        {{-- Los accesos del rol (FRONT-AUDITORIA, AF-02): los mismos del menú, con sus data-roles; sesion.js muestra los del usuario. --}}
        <nav id="accesos" aria-labelledby="accesos-titulo" data-roles="docente entrenador" hidden>
            <h2 id="accesos-titulo" class="h5">{{ __('interfaz.panel.accesos') }}</h2>
            <ul>
                <li data-roles="docente entrenador" hidden><a href="/jugadores">{{ __('interfaz.menu.jugadores') }}</a></li>
                <li data-roles="docente entrenador" hidden><a href="/estatus">{{ __('interfaz.menu.estatus') }}</a></li>
                <li data-roles="entrenador" hidden><a href="/plantel/categorias">{{ __('interfaz.menu.categorias') }}</a></li>
                <li data-roles="entrenador" hidden><a href="/plantel/equipos">{{ __('interfaz.menu.equipos') }}</a></li>
                <li data-roles="entrenador" hidden><a href="/competencia/lugares">{{ __('interfaz.menu.lugares') }}</a></li>
                <li data-roles="entrenador" hidden><a href="/competencia/rivales">{{ __('interfaz.menu.rivales') }}</a></li>
                <li data-roles="entrenador" hidden><a href="/competencia/temporadas">{{ __('interfaz.menu.temporadas') }}</a></li>
                <li data-roles="entrenador" hidden><a href="/competencia/torneos">{{ __('interfaz.menu.torneos') }}</a></li>
                <li data-roles="entrenador" hidden><a href="/rendimiento/pendientes">{{ __('interfaz.menu.pendientes') }}</a></li>
                <li data-roles="entrenador" hidden><a href="/rendimiento/plantillas">{{ __('interfaz.menu.plantillas') }}</a></li>
                <li data-roles="docente" hidden><a href="/academico/periodos">{{ __('interfaz.menu.periodos') }}</a></li>
                <li data-roles="docente" hidden><a href="/academico/asignaturas">{{ __('interfaz.menu.asignaturas') }}</a></li>
                <li data-roles="docente" hidden><a href="/academico/materias">{{ __('interfaz.menu.materias') }}</a></li>
            </ul>
        </nav>
    </section>
@endsection
