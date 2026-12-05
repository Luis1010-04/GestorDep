/*
 * Partidos y jugadores para convocar del equipo (FRONT-R7c, entrenador), en la página del equipo.
 * - Partidos: GET y POST /equipos/{equipo}/partidos (HU-12), con los filtros de temporada y estado y el orden por
 *   inicia_en. La fecha y la hora se escriben y se muestran en la zona de data-zona (comun/fechas.js, DAF-18); lugar,
 *   rival y torneo llegan con su nombre (FRONT-NOMBRES, PB-02) y los catálogos (comun/partidos.js) llenan el formulario
 *   y los filtros. La API decide la temporada por la fecha y si el torneo procede (422 sin_temporada,
 *   torneo_obligatorio, torneo_de_otra_temporada).
 * - Para convocar: GET /equipos/{equipo}/jugadores/para-convocar (HU-24), en el orden de la API (por desempeño, DA-106),
 *   con la disponibilidad y las cinco dimensiones de cada jugador (comun/convocar.js).
 */
(function () {
    'use strict';

    var textos = window.Api.textos();
    var tc = textos.competencia;
    var seccion = document.getElementById('equipo');
    var zona = seccion.dataset.zona;
    var ruta = '/equipos/' + encodeURIComponent(seccion.dataset.equipo);
    var formulario = document.getElementById('formulario-partido');
    var aviso = document.getElementById('aviso-partido');
    var filtros = document.getElementById('filtros-partidos');
    var catalogo = null;
    var lista = null;

    function crearLista() {
        lista = window.Tabla.crear(document.getElementById('tabla-partidos'), {
            ruta: ruta + '/partidos',
            archivo: 'partidos-del-equipo',
            titulo: function () { return document.getElementById('titulo-equipo').textContent; },
            filtros: function () {
                return {
                    'filtro[temporada_id]': filtros.elements['filtro[temporada_id]'].value,
                    'filtro[estado]': filtros.elements['filtro[estado]'].value
                };
            },
            columnas: [
                { data: 'inicia_en', orden: 'inicia_en', texto: function (instante) { return window.Fechas.mostrar(instante, zona); } },
                { data: 'rival_id', texto: function (id, partido) { return window.Partidos.texto('rival_id', partido, catalogo); } },
                { data: 'lugar_id', texto: function (id, partido) { return window.Partidos.texto('lugar_id', partido, catalogo); } },
                { data: 'torneo_id', texto: function (id, partido) { return window.Partidos.texto('torneo_id', partido, catalogo); } },
                { data: 'tipo', texto: function (tipo, partido) { return window.Partidos.texto('tipo', partido, catalogo); } },
                { data: 'condicion', texto: function (condicion, partido) { return window.Partidos.texto('condicion', partido, catalogo); } },
                { data: 'estado', texto: function (estado, partido) { return window.Partidos.texto('estado', partido, catalogo); } },
                { data: 'goles_favor', texto: function (goles, partido) { return window.Partidos.resultado(partido); } },
                {
                    data: 'id',
                    clase: 'no-exportar',
                    html: function (id) {
                        return '<a class="btn btn-sm btn-outline-primary" href="/partidos/' + encodeURIComponent(id) + '">'
                            + window.Tabla.escapar(tc.ver) + '</a>';
                    }
                }
            ]
        });
    }

    /** Los catálogos antes de la tabla, para no mostrar «no disponible» mientras llegan. */
    function prepararPartidos() {
        window.Partidos.catalogos().then(function (cargado) {
            catalogo = cargado;
            catalogo.llenar(formulario);
            catalogo.temporadas.forEach(function (temporada) {
                filtros.elements['filtro[temporada_id]'].add(new Option(temporada.nombre, temporada.id));
            });
            crearLista();
        }, function (error) {
            window.Avisos.error(error);
        });
    }

    formulario.addEventListener('submit', function (evento) {
        evento.preventDefault();
        var boton = formulario.querySelector('button[type="submit"]');
        if (boton.disabled) {
            return;
        }
        var datos = window.Formularios.datos(formulario);
        datos.inicia_en = window.Fechas.aInstante(datos.inicia_en, zona);
        window.Formularios.limpiar(formulario);
        window.Formularios.ocultarAviso(aviso);
        window.Formularios.ocupar(boton);
        window.Api.solicitar('POST', ruta + '/partidos', datos)
            .then(function (respuesta) {
                formulario.reset();
                window.Avisos.advertencias(respuesta.advertencias, tc.partido_programado);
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

    /** Los jugadores del equipo para convocar, en el orden de la API (por desempeño). */
    function prepararParaConvocar() {
        window.Convocar.preparar().then(function () {
            window.Tabla.crear(document.getElementById('tabla-para-convocar'), {
                ruta: ruta + '/jugadores/para-convocar',
                archivo: 'jugadores-para-convocar',
                titulo: function () { return document.getElementById('titulo-equipo').textContent; },
                columnas: window.Convocar.columnas(zona)
            });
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

    alAbrirPorPrimeraVez(document.getElementById('boton-partidos-equipo'), prepararPartidos);
    alAbrirPorPrimeraVez(document.getElementById('boton-convocar-equipo'), prepararParaConvocar);
})();
