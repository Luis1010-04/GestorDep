/*
 * Plantillas y métricas (FRONT-R8a, entrenador): GET /plantillas-evaluacion (HU-15) y GET /metricas, solo consulta.
 * - Las plantillas: las de fábrica y las del usuario, en el orden de la API. Sin columna de posición ni formulario para
 *   crearlas: ambas necesitan el catálogo de posiciones, que ninguna ruta publica (PB-01).
 * - Las métricas: el catálogo, sin paginar, en modo cliente y sin descarga (plan de R8a); sus posiciones no se muestran
 *   por la misma razón.
 */
(function () {
    'use strict';

    var tr = window.Api.textos().rendimiento;
    var titulo = document.querySelector('.pagetitle h1').textContent;

    window.Tabla.crear(document.getElementById('tabla-plantillas'), {
        ruta: '/plantillas-evaluacion',
        archivo: 'plantillas-de-evaluacion',
        titulo: function () { return titulo; },
        columnas: [
            { data: 'nombre' },
            { data: 'calificacion_minima' },
            { data: 'ventana_partidos' },
            { data: 'es_de_fabrica', texto: function (deFabrica) { return deFabrica ? tr.si : tr.no; } }
        ]
    });

    window.Api.solicitar('GET', '/metricas').then(function (respuesta) {
        var metricas = respuesta.datos;
        window.Tabla.crear(document.getElementById('tabla-metricas'), {
            datos: metricas,
            descargas: false,
            columnas: [
                { data: 'nombre' },
                { data: 'tipo_dato', texto: function (tipo) { return tr.tipos_dato[tipo] || tipo; } },
                { data: 'minimo' },
                { data: 'maximo' }
            ]
        });
    }, function (error) {
        window.Avisos.error(error);
    });
})();
