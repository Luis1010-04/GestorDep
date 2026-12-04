<aside id="sidebar" class="sidebar" aria-label="{{ __('interfaz.navegacion') }}">
    <ul class="sidebar-nav" id="sidebar-nav">
        <li class="nav-item">
            <a class="nav-link{{ request()->is('panel') ? '' : ' collapsed' }}" href="/panel"@if (request()->is('panel')) aria-current="page"@endif>
                <i class="bi bi-grid"></i>
                <span>{{ __('interfaz.menu.panel') }}</span>
            </a>
        </li>
        <li class="nav-item" data-roles="docente entrenador" hidden>
            <a class="nav-link{{ request()->is('jugadores*') ? '' : ' collapsed' }}" href="/jugadores"@if (request()->is('jugadores*')) aria-current="page"@endif>
                <i class="bi bi-people"></i>
                <span>{{ __('interfaz.menu.jugadores') }}</span>
            </a>
        </li>
        <li class="nav-item" data-roles="docente entrenador" hidden>
            <a class="nav-link{{ request()->is('estatus*') ? '' : ' collapsed' }}" href="/estatus"@if (request()->is('estatus*')) aria-current="page"@endif>
                <i class="bi bi-activity"></i>
                <span>{{ __('interfaz.menu.estatus') }}</span>
            </a>
        </li>
        <li class="nav-heading" data-roles="entrenador" hidden>{{ __('interfaz.menu.plantel') }}</li>
        <li class="nav-item" data-roles="entrenador" hidden>
            <a class="nav-link{{ request()->is('plantel/categorias*') ? '' : ' collapsed' }}" href="/plantel/categorias"@if (request()->is('plantel/categorias*')) aria-current="page"@endif>
                <i class="bi bi-tags"></i>
                <span>{{ __('interfaz.menu.categorias') }}</span>
            </a>
        </li>
        <li class="nav-item" data-roles="entrenador" hidden>
            <a class="nav-link{{ request()->is('plantel/equipos*') ? '' : ' collapsed' }}" href="/plantel/equipos"@if (request()->is('plantel/equipos*')) aria-current="page"@endif>
                <i class="bi bi-shield"></i>
                <span>{{ __('interfaz.menu.equipos') }}</span>
            </a>
        </li>
        <li class="nav-heading" data-roles="entrenador" hidden>{{ __('interfaz.menu.competencia') }}</li>
        <li class="nav-item" data-roles="entrenador" hidden>
            <a class="nav-link{{ request()->is('competencia/lugares*') ? '' : ' collapsed' }}" href="/competencia/lugares"@if (request()->is('competencia/lugares*')) aria-current="page"@endif>
                <i class="bi bi-geo-alt"></i>
                <span>{{ __('interfaz.menu.lugares') }}</span>
            </a>
        </li>
        <li class="nav-item" data-roles="entrenador" hidden>
            <a class="nav-link{{ request()->is('competencia/rivales*') ? '' : ' collapsed' }}" href="/competencia/rivales"@if (request()->is('competencia/rivales*')) aria-current="page"@endif>
                <i class="bi bi-flag"></i>
                <span>{{ __('interfaz.menu.rivales') }}</span>
            </a>
        </li>
        <li class="nav-item" data-roles="entrenador" hidden>
            <a class="nav-link{{ request()->is('competencia/temporadas*') ? '' : ' collapsed' }}" href="/competencia/temporadas"@if (request()->is('competencia/temporadas*')) aria-current="page"@endif>
                <i class="bi bi-calendar-range"></i>
                <span>{{ __('interfaz.menu.temporadas') }}</span>
            </a>
        </li>
        <li class="nav-item" data-roles="entrenador" hidden>
            <a class="nav-link{{ request()->is('competencia/torneos*') ? '' : ' collapsed' }}" href="/competencia/torneos"@if (request()->is('competencia/torneos*')) aria-current="page"@endif>
                <i class="bi bi-trophy"></i>
                <span>{{ __('interfaz.menu.torneos') }}</span>
            </a>
        </li>
        <li class="nav-heading" data-roles="entrenador" hidden>{{ __('interfaz.menu.rendimiento') }}</li>
        <li class="nav-item" data-roles="entrenador" hidden>
            <a class="nav-link{{ request()->is('rendimiento/pendientes*') ? '' : ' collapsed' }}" href="/rendimiento/pendientes"@if (request()->is('rendimiento/pendientes*')) aria-current="page"@endif>
                <i class="bi bi-clipboard-check"></i>
                <span>{{ __('interfaz.menu.pendientes') }}</span>
            </a>
        </li>
        <li class="nav-item" data-roles="entrenador" hidden>
            <a class="nav-link{{ request()->is('rendimiento/plantillas*') ? '' : ' collapsed' }}" href="/rendimiento/plantillas"@if (request()->is('rendimiento/plantillas*')) aria-current="page"@endif>
                <i class="bi bi-sliders"></i>
                <span>{{ __('interfaz.menu.plantillas') }}</span>
            </a>
        </li>
        <li class="nav-heading" data-roles="docente" hidden>{{ __('interfaz.menu.academico') }}</li>
        <li class="nav-item" data-roles="docente" hidden>
            <a class="nav-link{{ request()->is('academico/periodos*') ? '' : ' collapsed' }}" href="/academico/periodos"@if (request()->is('academico/periodos*')) aria-current="page"@endif>
                <i class="bi bi-calendar3"></i>
                <span>{{ __('interfaz.menu.periodos') }}</span>
            </a>
        </li>
        <li class="nav-item" data-roles="docente" hidden>
            <a class="nav-link{{ request()->is('academico/asignaturas*') ? '' : ' collapsed' }}" href="/academico/asignaturas"@if (request()->is('academico/asignaturas*')) aria-current="page"@endif>
                <i class="bi bi-book"></i>
                <span>{{ __('interfaz.menu.asignaturas') }}</span>
            </a>
        </li>
        <li class="nav-item" data-roles="docente" hidden>
            <a class="nav-link{{ request()->is('academico/materias*') ? '' : ' collapsed' }}" href="/academico/materias"@if (request()->is('academico/materias*')) aria-current="page"@endif>
                <i class="bi bi-journal-text"></i>
                <span>{{ __('interfaz.menu.materias') }}</span>
            </a>
        </li>
    </ul>
</aside>
