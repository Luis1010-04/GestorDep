/*
 * Plantillas y métricas (FRONT-R8a, entrenador): GET y POST /plantillas-evaluacion (HU-15) y GET /metricas.
 * - Crear una plantilla propia (FRONT-POSICIONES, PB-01): nombre, posición (catálogo de GET /posiciones,
 *   comun/posiciones.js), calificación mínima (texto con hasta dos decimales) y ventana. La API valida y avisa del nombre
 *   repetido en la posición (409 plantilla_duplicada, junto al nombre); al crear se recarga la tabla.
 * - Las plantillas: las de fábrica y las del usuario, en el orden de la API, con la posición por su nombre.
 * - Las métricas: el catálogo, sin paginar, en modo cliente y sin descarga (plan de R8a).
 */
(function () {
    'use strict';

    var tr = window.Api.textos().rendimiento;
    var titulo = document.querySelector('.pagetitle h1').textContent;
    var formulario = document.getElementById('formulario-plantilla');
    var aviso = document.getElementById('aviso-plantilla');
    var posiciones = null;
    var tablaPlantillas = null;

    window.Posiciones.cargar().then(function (cargadas) {
        posiciones = cargadas;
        posiciones.lista.forEach(function (posicion) {
            formulario.elements.posicion_id.add(new Option(posicion.nombre, posicion.id));
        });
        tablaPlantillas = window.Tabla.crear(document.getElementById('tabla-plantillas'), {
            ruta: '/plantillas-evaluacion',
            archivo: 'plantillas-de-evaluacion',
            titulo: function () { return titulo; },
            columnas: [
                { data: 'nombre' },
                { data: 'posicion_id', texto: function (id) { return posiciones.nombre(id); } },
                { data: 'calificacion_minima' },
                { data: 'ventana_partidos' },
                { data: 'es_de_fabrica', texto: function (deFabrica) { return deFabrica ? tr.si : tr.no; } }
            ]
        });
    }, function (error) {
        window.Avisos.error(error);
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

    formulario.addEventListener('submit', function (evento) {
        evento.preventDefault();
        var boton = formulario.querySelector('button[type="submit"]');
        if (boton.disabled || !tablaPlantillas) {
            return;
        }
        window.Formularios.limpiar(formulario);
        window.Formularios.ocultarAviso(aviso);
        window.Formularios.ocupar(boton);
        window.Api.solicitar('POST', '/plantillas-evaluacion', window.Formularios.datos(formulario))
            .then(function () {
                formulario.reset();
                tablaPlantillas.recargar();
                window.Avisos.aviso(tr.plantilla_creada);
            }, function (error) {
                return window.Formularios.mostrarError(formulario, aviso, error);
            })
            .then(function () {
                window.Formularios.liberar(boton);
            });
    });
})();
