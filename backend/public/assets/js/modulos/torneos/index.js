/*
 * Torneos (FRONT-R7a, entrenador): GET y POST /torneos y DELETE /torneos/{id} (HU-28). La lista de temporadas del
 * formulario y el nombre de la temporada de cada torneo salen de GET /temporadas; la de una temporada eliminada ya no se
 * puede resolver y se muestra «no disponible». La API autoriza (solo entrenador) y decide los duplicados dentro de la
 * temporada (409 torneo_duplicado) y si la temporada existe (422 temporada_inexistente); aquí solo se muestran sus
 * respuestas. Eliminar es un borrado lógico sin restauración desde la aplicación, por eso pide confirmación de peligro
 * (CA-FOR-003).
 */
(function () {
    'use strict';

    var tc = window.Api.textos().competencia;
    var formulario = document.getElementById('formulario-torneo');
    var boton = formulario.querySelector('button[type="submit"]');
    var aviso = document.getElementById('aviso-torneo');
    var temporadas = document.getElementById('temporada_id');
    var tabla = document.getElementById('tabla-torneos');
    var titulo = document.querySelector('.pagetitle h1').textContent;
    var nombresDeTemporada = {};
    var lista = null;

    /** La tabla se crea cuando ya se conocen las temporadas, para no mostrar «no disponible» mientras llegan. */
    function crearLista() {
        lista = window.Tabla.crear(tabla, {
            ruta: '/torneos',
            archivo: 'torneos',
            titulo: function () { return titulo; },
            columnas: [
                { data: 'nombre', orden: 'nombre' },
                {
                    data: 'temporada_id',
                    texto: function (id) {
                        return Object.prototype.hasOwnProperty.call(nombresDeTemporada, id) ? nombresDeTemporada[id] : tc.temporada_no_disponible;
                    }
                },
                {
                    data: 'id',
                    clase: 'no-exportar',
                    html: function () {
                        return '<button type="button" class="btn btn-sm btn-outline-danger boton-eliminar">' + window.Tabla.escapar(tc.eliminar) + '</button>';
                    }
                }
            ]
        });
    }

    window.Tabla.todas('/temporadas', { orden: '-fecha_inicio' }, Infinity).then(function (elementos) {
        elementos.forEach(function (temporada) {
            var texto = temporada.nombre + ' (' + temporada.fecha_inicio + ' – ' + temporada.fecha_fin + ')';
            var opcion = document.createElement('option');
            opcion.value = temporada.id;
            opcion.textContent = texto;
            temporadas.appendChild(opcion);
            nombresDeTemporada[temporada.id] = texto;
        });
    }, function (error) {
        window.Avisos.error(error);
    }).then(crearLista);

    formulario.addEventListener('submit', function (evento) {
        evento.preventDefault();
        if (boton.disabled) {
            return;
        }
        window.Formularios.limpiar(formulario);
        window.Formularios.ocultarAviso(aviso);
        window.Formularios.ocupar(boton);
        window.Api.solicitar('POST', '/torneos', window.Formularios.datos(formulario))
            .then(function () {
                formulario.reset();
                window.Avisos.aviso(tc.torneo_creado);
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
            titulo: window.Tabla.reemplazar(tc.eliminar_torneo_titulo, { nombre: fila.nombre }),
            texto: tc.eliminar_texto,
            boton: tc.eliminar_boton,
            peligro: true
        }).then(function (confirmado) {
            if (!confirmado) {
                return;
            }
            botonEliminar.disabled = true;
            window.Api.solicitar('DELETE', '/torneos/' + encodeURIComponent(fila.id)).then(function () {
                window.Avisos.aviso(tc.torneo_eliminado);
                lista.recargar();
            }, function (error) {
                botonEliminar.disabled = false;
                window.Avisos.error(error);
            });
        });
    });
})();
