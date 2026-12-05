/*
 * Rivales (FRONT-R7a, entrenador): GET y POST /rivales y DELETE /rivales/{id} (HU-28). La API autoriza (solo entrenador) y decide los
 * duplicados (409 rival_duplicado, sin distinguir mayúsculas); aquí solo se muestran sus respuestas. Eliminar es un borrado
 * lógico sin restauración desde la aplicación, por eso pide confirmación de peligro (CA-FOR-003).
 */
(function () {
    'use strict';

    var tc = window.Api.textos().competencia;
    var formulario = document.getElementById('formulario-rival');
    var boton = formulario.querySelector('button[type="submit"]');
    var aviso = document.getElementById('aviso-rival');
    var tabla = document.getElementById('tabla-rivales');
    var titulo = document.querySelector('.pagetitle h1').textContent;

    var lista = window.Tabla.crear(tabla, {
        ruta: '/rivales',
        archivo: 'rivales',
        titulo: function () { return titulo; },
        columnas: [
            { data: 'nombre', orden: 'nombre' },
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
        window.Api.solicitar('POST', '/rivales', window.Formularios.datos(formulario))
            .then(function () {
                formulario.reset();
                window.Avisos.aviso(tc.rival_creado);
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
            titulo: window.Tabla.reemplazar(tc.eliminar_rival_titulo, { nombre: fila.nombre }),
            texto: tc.eliminar_texto,
            boton: tc.eliminar_boton,
            peligro: true
        }).then(function (confirmado) {
            if (!confirmado) {
                return;
            }
            botonEliminar.disabled = true;
            window.Api.solicitar('DELETE', '/rivales/' + encodeURIComponent(fila.id)).then(function () {
                window.Avisos.aviso(tc.rival_eliminado);
                lista.recargar();
            }, function (error) {
                botonEliminar.disabled = false;
                window.Avisos.error(error);
            });
        });
    });
})();
