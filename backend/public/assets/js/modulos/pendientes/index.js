/*
 * Pendientes de captura (FRONT-R8a, entrenador): GET /partidos/pendientes-de-rendimiento (HU-14 c3). La API decide qué
 * partidos están pendientes para el usuario y los entrega del más reciente al más antiguo; la ruta no admite orden, así
 * que la tabla no ofrece ordenar. El nombre del equipo sale de GET /equipos, una sola petición para todas las filas (no
 * una de GET /equipos/{equipo} por fila), y la fecha se muestra en la zona de data-zona (comun/fechas.js, DAF-18). Cada
 * fila lleva a la pestaña Rendimientos del partido.
 */
(function () {
    'use strict';

    var tr = window.Api.textos().rendimiento;
    var zona = document.getElementById('pendientes').dataset.zona;
    var titulo = document.querySelector('.pagetitle h1').textContent;
    var nombresDeEquipo = {};

    /** La tabla se crea cuando ya se conocen los equipos, para no mostrar «no disponible» mientras llegan. */
    function crearLista() {
        window.Tabla.crear(document.getElementById('tabla-pendientes'), {
            ruta: '/partidos/pendientes-de-rendimiento',
            archivo: 'pendientes-de-captura',
            titulo: function () { return titulo; },
            columnas: [
                { data: 'inicia_en', texto: function (instante) { return window.Fechas.mostrar(instante, zona); } },
                {
                    data: 'equipo_id',
                    texto: function (id) {
                        return Object.prototype.hasOwnProperty.call(nombresDeEquipo, id) ? nombresDeEquipo[id] : tr.equipo_no_disponible;
                    }
                },
                { data: 'convocados_sin_rendimiento' },
                {
                    data: 'partido_id',
                    clase: 'no-exportar',
                    html: function (partido) {
                        var enlace = '/partidos/' + encodeURIComponent(partido) + '#rendimientos';
                        return '<a class="btn btn-sm btn-outline-primary" href="' + enlace + '">' + window.Tabla.escapar(tr.capturar) + '</a>';
                    }
                }
            ]
        });
    }

    window.Tabla.todas('/equipos', { orden: 'nombre' }, Infinity).then(function (equipos) {
        equipos.forEach(function (equipo) {
            nombresDeEquipo[equipo.id] = equipo.nombre;
        });
    }, function (error) {
        window.Avisos.error(error);
    }).then(crearLista);
})();
