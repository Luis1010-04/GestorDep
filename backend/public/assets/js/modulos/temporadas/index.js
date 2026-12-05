/*
 * Temporadas (FRONT-R7a, entrenador): GET y POST /temporadas y DELETE /temporadas/{id} (HU-28). La API autoriza (solo
 * entrenador) y decide los duplicados (409 temporada_duplicada), el cruce de fechas con otra temporada, extremos incluidos
 * (409 temporada_solapada, DD-07), el rango (422 en fecha_fin) y que la temporada vigente no se elimina (409
 * temporada_vigente); aquí solo se muestran sus respuestas. Eliminar es un borrado lógico sin restauración desde la
 * aplicación, por eso pide confirmación de peligro (CA-FOR-003).
 */
(function () {
    'use strict';

    var tc = window.Api.textos().competencia;
    var formulario = document.getElementById('formulario-temporada');
    var boton = formulario.querySelector('button[type="submit"]');
    var aviso = document.getElementById('aviso-temporada');
    var tabla = document.getElementById('tabla-temporadas');
    var titulo = document.querySelector('.pagetitle h1').textContent;

    var lista = window.Tabla.crear(tabla, {
        ruta: '/temporadas',
        archivo: 'temporadas',
        titulo: function () { return titulo; },
        columnas: [
            { data: 'nombre' },
            { data: 'fecha_inicio', orden: 'fecha_inicio' },
            { data: 'fecha_fin' },
            {
                data: 'id',
                clase: 'no-exportar',
                html: function () {
                    return '<button type="button" class="btn btn-sm btn-outline-danger boton-eliminar">' + window.Tabla.escapar(tc.eliminar) + '</button>';
                }
            }
        ]
    });

    formulario.addEventListener('submit', function (evento) {
        evento.preventDefault();
        if (boton.disabled) {
            return;
        }
        window.Formularios.limpiar(formulario);
        window.Formularios.ocultarAviso(aviso);
        window.Formularios.ocupar(boton);
        window.Api.solicitar('POST', '/temporadas', window.Formularios.datos(formulario))
            .then(function () {
                formulario.reset();
                window.Avisos.aviso(tc.temporada_creada);
                lista.recargar();
            }, function (error) {
                return window.Formularios.mostrarError(formulario, aviso, error);
            })
            .then(function () {
                window.Formularios.liberar(boton);
            });
    });

    tabla.addEventListener('click', function (evento) {
        var botonEliminar = evento.target.closest('.boton-eliminar');
        if (!botonEliminar || botonEliminar.disabled) {
            return;
        }
        var fila = lista.dt.row(botonEliminar.closest('tr')).data();
        window.Avisos.confirmar({
            titulo: window.Tabla.reemplazar(tc.eliminar_temporada_titulo, { nombre: fila.nombre }),
            texto: tc.eliminar_texto,
            boton: tc.eliminar_boton,
            peligro: true
        }).then(function (confirmado) {
            if (!confirmado) {
                return;
            }
            botonEliminar.disabled = true;
            window.Api.solicitar('DELETE', '/temporadas/' + encodeURIComponent(fila.id)).then(function () {
                window.Avisos.aviso(tc.temporada_eliminada);
                lista.recargar();
            }, function (error) {
                botonEliminar.disabled = false;
                window.Avisos.error(error);
            });
        });
    });
})();
