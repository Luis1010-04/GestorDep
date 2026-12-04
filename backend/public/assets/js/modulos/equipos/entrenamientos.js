/*
 * Entrenamientos y asistencia del equipo (FRONT-R7b, entrenador), en la página del equipo.
 * - Entrenamientos: GET y POST /equipos/{equipo}/entrenamientos (HU-10), con los filtros desde y hasta (día local, DA-10)
 *   y el orden por inicia_en. Las fechas con hora se escriben y se muestran en la zona de data-zona (comun/fechas.js,
 *   DAF-18). Los lugares salen de GET /lugares; uno eliminado ya no se puede nombrar (PB-02) y se muestra «no disponible».
 *   El responsable es el propio usuario, porque no hay listado de entrenadores (PB-03). La API decide el horario, el
 *   lugar y el responsable (422) y avisa del empalme de lugar (advertencia empalme_de_lugar: guarda igual).
 * - Asistencia: GET /equipos/{equipo}/asistencia-entrenamientos (HU-11), con el resumen y el detalle por jugador tal como
 *   llegan.
 */
(function () {
    'use strict';

    var textos = window.Api.textos();
    var tc = textos.competencia;
    var tp = textos.plantel;
    var seccion = document.getElementById('equipo');
    var zona = seccion.dataset.zona;
    var ruta = '/equipos/' + encodeURIComponent(seccion.dataset.equipo);
    var formulario = document.getElementById('formulario-entrenamiento');
    var aviso = document.getElementById('aviso-entrenamiento');
    var filtros = document.getElementById('filtros-entrenamientos');
    var nombresDeLugar = {};
    var usuario = null;
    var lista = null;

    function conNombre(nombres, id, sinNombre) {
        return Object.prototype.hasOwnProperty.call(nombres, id) ? nombres[id] : sinNombre;
    }

    function crearLista() {
        lista = window.Tabla.crear(document.getElementById('tabla-entrenamientos'), {
            ruta: ruta + '/entrenamientos',
            archivo: 'entrenamientos-del-equipo',
            titulo: function () { return document.getElementById('titulo-equipo').textContent; },
            filtros: function () {
                return { 'filtro[desde]': filtros.elements['filtro[desde]'].value, 'filtro[hasta]': filtros.elements['filtro[hasta]'].value };
            },
            columnas: [
                { data: 'inicia_en', orden: 'inicia_en', texto: function (instante) { return window.Fechas.mostrar(instante, zona); } },
                { data: 'termina_en', texto: function (instante) { return window.Fechas.mostrar(instante, zona); } },
                { data: 'lugar_id', texto: function (id) { return conNombre(nombresDeLugar, id, tc.lugar_no_disponible); } },
                {
                    data: 'responsable_id',
                    texto: function (id) { return usuario && id === usuario.id ? usuario.nombre : tc.responsable_otro; }
                },
                { data: 'estado', texto: function (estado) { return tc.estados_entrenamiento[estado] || estado; } },
                {
                    data: 'id',
                    clase: 'no-exportar',
                    html: function (id) {
                        return '<a class="btn btn-sm btn-outline-primary" href="/entrenamientos/' + encodeURIComponent(id) + '">'
                            + window.Tabla.escapar(tc.ver) + '</a>';
                    }
                }
            ]
        });
    }

    /** Lugares y usuario antes de la tabla, para no mostrar «no disponible» mientras llegan. */
    function prepararEntrenamientos() {
        var lugares = window.Tabla.todas('/lugares', { orden: 'nombre' }, Infinity).then(function (elementos) {
            var selector = formulario.elements.lugar_id;
            elementos.forEach(function (lugar) {
                selector.add(new Option(lugar.nombre, lugar.id));
                nombresDeLugar[lugar.id] = lugar.nombre;
            });
        }, function (error) {
            window.Avisos.error(error);
        });
        var sesion = window.Sesion.usuario.then(function (datos) {
            usuario = datos;
            formulario.elements.responsable_id.value = datos.id;
            document.getElementById('responsable-nombre').textContent = datos.nombre;
        }, function () {
            return null;
        });
        Promise.all([lugares, sesion]).then(crearLista);
    }

    formulario.addEventListener('submit', function (evento) {
        evento.preventDefault();
        var boton = formulario.querySelector('button[type="submit"]');
        if (boton.disabled) {
            return;
        }
        var datos = window.Formularios.datos(formulario);
        datos.inicia_en = window.Fechas.aInstante(datos.inicia_en, zona);
        datos.termina_en = window.Fechas.aInstante(datos.termina_en, zona);
        window.Formularios.limpiar(formulario);
        window.Formularios.ocultarAviso(aviso);
        window.Formularios.ocupar(boton);
        window.Api.solicitar('POST', ruta + '/entrenamientos', datos)
            .then(function (respuesta) {
                formulario.elements.inicia_en.value = '';
                formulario.elements.termina_en.value = '';
                formulario.elements.lugar_id.value = '';
                window.Avisos.advertencias(respuesta.advertencias, tc.entrenamiento_programado);
                if (lista) {
                    lista.recargar();
                }
            }, function (error) {
                return window.Formularios.mostrarError(formulario, aviso, error);
            })
            .then(function () {
                window.Formularios.liberar(boton);
            });
    });

    filtros.addEventListener('submit', function (evento) {
        evento.preventDefault();
    });
    filtros.addEventListener('change', function () {
        if (lista) {
            lista.recargar();
        }
    });

    /** Asistencia del equipo: el resumen y la tabla por jugador (modo cliente, con descarga), tal como llegan de la API. */
    function cargarAsistencia() {
        var panel = document.getElementById('pestana-asistencia-equipo');
        var mensaje = panel.querySelector('[data-mensaje]');
        var contenido = panel.querySelector('[data-contenido]');
        window.Api.solicitar('GET', ruta + '/asistencia-entrenamientos').then(function (respuesta) {
            var asistencia = respuesta.datos;
            ['porcentaje', 'presentes', 'faltas', 'faltas_justificadas'].forEach(function (campo) {
                contenido.querySelector('dd[data-campo="' + campo + '"]').textContent = String(asistencia[campo]);
            });
            window.Tabla.crear(document.getElementById('tabla-asistencia-equipo'), {
                datos: asistencia.por_jugador,
                archivo: 'asistencia-del-equipo',
                titulo: function () { return document.getElementById('titulo-equipo').textContent; },
                columnas: [
                    { data: 'apellidos' },
                    { data: 'nombres' },
                    { data: 'porcentaje' },
                    { data: 'presentes' },
                    { data: 'faltas' },
                    { data: 'faltas_justificadas' }
                ]
            });
            mensaje.hidden = true;
            contenido.hidden = false;
        }, function (error) {
            mensaje.textContent = error.status === 404 ? tp.equipo_no_disponible : textos.error_generico;
            if (error.status !== 404) {
                window.Avisos.error(error);
            }
        });
    }

    function alAbrirPorPrimeraVez(boton, cargar) {
        var cargada = false;
        boton.addEventListener('shown.bs.tab', function () {
            if (!cargada) {
                cargada = true;
                cargar();
            }
        });
    }

    alAbrirPorPrimeraVez(document.getElementById('boton-entrenamientos-equipo'), prepararEntrenamientos);
    alAbrirPorPrimeraVez(document.getElementById('boton-asistencia-equipo'), cargarAsistencia);
})();
