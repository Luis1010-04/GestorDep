/*
 * Un partido (FRONT-R7c, entrenador): GET y PATCH /partidos/{partido} (HU-12), PUT /partidos/{partido}/resultado (HU-13),
 * GET y POST /partidos/{partido}/convocatoria, DELETE /convocatorias/{convocatoria} y GET
 * /partidos/{partido}/convocatoria/vista (HU-12, HU-24). Sin alineación: PUT /partidos/{partido}/alineacion pide
 * posicion_id y ninguna ruta publica el catálogo de posiciones (PB-01).
 * - Datos en la zona de data-zona (comun/fechas.js, DAF-18); lugar, rival, torneo y temporada salen de sus catálogos
 *   (comun/partidos.js) y el equipo de GET /equipos (no hay GET /equipos/{id}, PB-04).
 * - Mientras está programado se modifica, se cancela (irreversible, de peligro), se registra el resultado (pasa a jugado y
 *   no se corrige) y se cambia la convocatoria; todo pide confirmación salvo modificar y convocar. La API decide si
 *   procede (409 partido_no_programado). Al modificar, «Sin torneo» envía torneo_id null, que lo quita.
 * - La convocatoria no trae datos del jugador (DA-29): los nombres salen de la vista de los convocados, y uno que no está
 *   en ella se muestra «no disponible». Para convocar se ofrecen los jugadores del equipo que aún no están convocados.
 *   La advertencia jugador_lesionado no impide convocar (RN-18): sale después de guardar, con el nombre del jugador.
 */
(function () {
    'use strict';

    var textos = window.Api.textos();
    var tc = textos.competencia;
    var seccion = document.getElementById('partido');
    var zona = seccion.dataset.zona;
    var ruta = '/partidos/' + encodeURIComponent(seccion.dataset.partido);
    var datos = document.getElementById('datos-partido');
    var accionesDePartido = document.getElementById('acciones-de-partido');
    var botonCancelar = document.getElementById('boton-cancelar-partido');
    var tarjetaModificar = document.getElementById('tarjeta-modificar-partido');
    var formularioModificar = document.getElementById('formulario-modificar-partido');
    var avisoModificar = document.getElementById('aviso-modificar-partido');
    var tarjetaResultado = document.getElementById('tarjeta-resultado');
    var formularioResultado = document.getElementById('formulario-resultado');
    var avisoResultado = document.getElementById('aviso-resultado');
    var formularioConvocar = document.getElementById('formulario-convocar');
    var avisoConvocar = document.getElementById('aviso-convocar');
    var mensajeConvocatoria = document.getElementById('mensaje-convocatoria');
    var partido = null;
    var catalogo = null;
    var nombresDeConvocado = {};
    var tablaConvocatoria = null;
    var tablaVista = null;

    function conNombre(nombres, id, sinNombre) {
        return Object.prototype.hasOwnProperty.call(nombres, id) ? nombres[id] : sinNombre;
    }

    function nombreDeConvocado(id) {
        return conNombre(nombresDeConvocado, id, tc.jugador_no_disponible);
    }

    function poner(campo, texto) {
        datos.querySelector('dd[data-campo="' + campo + '"]').textContent = texto;
    }

    function noDisponible() {
        var aviso = document.getElementById('aviso-no-disponible');
        aviso.textContent = tc.partido_no_disponible;
        aviso.classList.remove('d-none');
        document.getElementById('contenido-partido').hidden = true;
    }

    /** La advertencia jugador_lesionado llega con un mensaje genérico: se le antepone el nombre del jugador convocado. */
    function conJugador(advertencias, nombre) {
        return (advertencias || []).map(function (advertencia) {
            return { mensaje: nombre + ': ' + advertencia.mensaje };
        });
    }

    function pintar(datosDelPartido) {
        partido = datosDelPartido;
        poner('inicia_en', window.Fechas.mostrar(partido.inicia_en, zona));
        ['rival_id', 'lugar_id', 'torneo_id', 'temporada_id', 'tipo', 'condicion', 'estado'].forEach(function (campo) {
            poner(campo, window.Partidos.texto(campo, partido, catalogo));
        });
        poner('goles_favor goles_contra', window.Partidos.resultado(partido));

        var programado = partido.estado === 'programado';
        accionesDePartido.hidden = !programado;
        tarjetaModificar.hidden = !programado;
        tarjetaResultado.hidden = !programado;
        formularioConvocar.hidden = !programado;
        mensajeConvocatoria.hidden = programado;
        if (programado) {
            formularioModificar.elements.inicia_en.value = window.Fechas.aEntrada(partido.inicia_en, zona);
            ['lugar_id', 'rival_id', 'torneo_id'].forEach(function (campo) {
                formularioModificar.elements[campo].value = partido[campo] !== null && catalogo.existe(campo, partido[campo]) ? partido[campo] : '';
            });
            formularioModificar.elements.tipo.value = partido.tipo;
            formularioModificar.elements.condicion.value = partido.condicion;
        }
        if (tablaConvocatoria) {
            tablaConvocatoria.recargar();
        }
    }

    /** Los nombres de los convocados, de la vista de la convocatoria (DA-29). */
    function cargarNombres() {
        return window.Tabla.todas(ruta + '/convocatoria/vista', {}, Infinity).then(function (vistas) {
            nombresDeConvocado = {};
            vistas.forEach(function (vista) {
                nombresDeConvocado[vista.jugador.id] = window.Convocar.nombre(vista.jugador);
            });
        }, function (error) {
            window.Avisos.error(error);
        });
    }

    /** Los jugadores del equipo que aún no están convocados. */
    function cargarCandidatos() {
        if (partido.estado !== 'programado') {
            return Promise.resolve();
        }
        return Promise.all([
            window.Tabla.todas('/jugadores', { 'filtro[equipo_id]': partido.equipo_id, orden: 'apellidos' }, Infinity),
            window.Tabla.todas(ruta + '/convocatoria', {}, Infinity)
        ]).then(function (listas) {
            var convocados = {};
            listas[1].forEach(function (convocatoria) {
                convocados[convocatoria.jugador_id] = true;
            });
            var selector = formularioConvocar.elements.jugador_id;
            while (selector.options.length > 1) {
                selector.remove(1);
            }
            listas[0].filter(function (jugador) {
                return !convocados[jugador.id];
            }).forEach(function (jugador) {
                selector.add(new Option(jugador.apellidos + ', ' + jugador.nombres + ' (' + jugador.matricula + ')', jugador.id));
            });
        }, function (error) {
            window.Avisos.error(error);
        });
    }

    function crearTablas() {
        tablaConvocatoria = window.Tabla.crear(document.getElementById('tabla-convocatoria'), {
            ruta: ruta + '/convocatoria',
            archivo: 'convocatoria',
            titulo: function () { return document.getElementById('titulo-partido').textContent; },
            columnas: [
                { data: 'jugador_id', texto: nombreDeConvocado },
                { data: 'actualizado_en', texto: function (instante) { return window.Fechas.mostrar(instante, zona); } },
                {
                    data: 'id',
                    clase: 'no-exportar',
                    html: function () {
                        return partido.estado === 'programado'
                            ? '<button type="button" class="btn btn-sm btn-outline-danger boton-quitar">' + window.Tabla.escapar(tc.quitar) + '</button>'
                            : '';
                    }
                }
            ]
        });
        tablaVista = window.Tabla.crear(document.getElementById('tabla-vista-convocatoria'), {
            ruta: ruta + '/convocatoria/vista',
            archivo: 'vista-de-los-convocados',
            titulo: function () { return document.getElementById('titulo-partido').textContent; },
            columnas: window.Convocar.columnas(zona)
        });
    }

    /** Tras convocar o quitar: los nombres primero, y luego las dos tablas y los jugadores que se pueden convocar. */
    function refrescarConvocatoria() {
        cargarNombres().then(function () {
            tablaConvocatoria.recargar();
            tablaVista.recargar();
            cargarCandidatos();
        });
    }

    function nombrarEquipo(equipoId) {
        window.Tabla.todas('/equipos', { orden: 'nombre' }, Infinity).then(function (equipos) {
            var equipo = equipos.find(function (candidato) { return candidato.id === equipoId; });
            var enlace = document.getElementById('enlace-equipo');
            enlace.href = '/plantel/equipos/' + encodeURIComponent(equipoId);
            if (equipo) {
                enlace.textContent = equipo.nombre;
                document.getElementById('titulo-partido').textContent = tc.titulo_partido.replace(':equipo', equipo.nombre);
            }
        }, function (error) {
            window.Avisos.error(error);
        });
    }

    var catalogos = window.Partidos.catalogos().then(function (cargado) {
        catalogo = cargado;
        catalogo.llenar(formularioModificar);
    }, function (error) {
        window.Avisos.error(error);
        return Promise.reject(error);
    });

    Promise.all([catalogos, window.Convocar.preparar()]).then(function () {
        return window.Api.solicitar('GET', ruta).then(function (respuesta) {
            document.getElementById('contenido-partido').hidden = false;
            pintar(respuesta.datos);
            nombrarEquipo(partido.equipo_id);
            cargarNombres().then(function () {
                crearTablas();
                cargarCandidatos();
            });
        }, function (error) {
            noDisponible();
            if (error.status !== 404) {
                window.Avisos.error(error);
            }
        });
    }, function () {
        noDisponible();
    });

    botonCancelar.addEventListener('click', function () {
        if (botonCancelar.disabled) {
            return;
        }
        window.Avisos.confirmar({
            titulo: tc.cancelar_partido_titulo,
            texto: tc.cancelar_partido_texto,
            boton: tc.cancelar_partido_boton,
            peligro: true
        }).then(function (confirmado) {
            if (!confirmado) {
                return;
            }
            window.Formularios.ocupar(botonCancelar);
            window.Api.solicitar('PATCH', ruta, { estado: 'cancelado' }).then(function (respuesta) {
                pintar(respuesta.datos);
                window.Avisos.advertencias(respuesta.advertencias, tc.partido_cancelado);
            }, function (error) {
                window.Avisos.error(error);
            }).then(function () {
                window.Formularios.liberar(botonCancelar);
            });
        });
    });

    formularioModificar.addEventListener('submit', function (evento) {
        evento.preventDefault();
        var boton = formularioModificar.querySelector('button[type="submit"]');
        if (boton.disabled) {
            return;
        }
        var cambios = window.Formularios.datos(formularioModificar);
        cambios.torneo_id = cambios.torneo_id || null;
        cambios.inicia_en = window.Fechas.aInstante(cambios.inicia_en, zona);
        window.Formularios.limpiar(formularioModificar);
        window.Formularios.ocultarAviso(avisoModificar);
        window.Formularios.ocupar(boton);
        window.Api.solicitar('PATCH', ruta, cambios)
            .then(function (respuesta) {
                pintar(respuesta.datos);
                window.Avisos.advertencias(respuesta.advertencias, tc.partido_modificado);
            }, function (error) {
                return window.Formularios.mostrarError(formularioModificar, avisoModificar, error);
            })
            .then(function () {
                window.Formularios.liberar(boton);
            });
    });

    formularioResultado.addEventListener('submit', function (evento) {
        evento.preventDefault();
        var boton = formularioResultado.querySelector('button[type="submit"]');
        if (boton.disabled) {
            return;
        }
        var goles = window.Formularios.datos(formularioResultado);
        window.Avisos.confirmar({
            titulo: tc.resultado_titulo,
            texto: tc.resultado_texto
                .replace(':favor', formularioResultado.elements.goles_favor.value || textos.jugadores.sin_dato)
                .replace(':contra', formularioResultado.elements.goles_contra.value || textos.jugadores.sin_dato),
            boton: tc.resultado_boton
        }).then(function (confirmado) {
            if (!confirmado) {
                return;
            }
            window.Formularios.limpiar(formularioResultado);
            window.Formularios.ocultarAviso(avisoResultado);
            window.Formularios.ocupar(boton);
            window.Api.solicitar('PUT', ruta + '/resultado', goles)
                .then(function (respuesta) {
                    formularioResultado.reset();
                    pintar(respuesta.datos);
                    window.Avisos.advertencias(respuesta.advertencias, tc.resultado_registrado);
                }, function (error) {
                    return window.Formularios.mostrarError(formularioResultado, avisoResultado, error);
                })
                .then(function () {
                    window.Formularios.liberar(boton);
                });
        });
    });

    formularioConvocar.addEventListener('submit', function (evento) {
        evento.preventDefault();
        var boton = formularioConvocar.querySelector('button[type="submit"]');
        if (boton.disabled) {
            return;
        }
        var datosDeConvocatoria = window.Formularios.datos(formularioConvocar);
        var elegido = formularioConvocar.elements.jugador_id.selectedOptions[0];
        var nombre = elegido ? elegido.text : '';
        window.Formularios.limpiar(formularioConvocar);
        window.Formularios.ocultarAviso(avisoConvocar);
        window.Formularios.ocupar(boton);
        window.Api.solicitar('POST', ruta + '/convocatoria', datosDeConvocatoria)
            .then(function (respuesta) {
                window.Avisos.advertencias(conJugador(respuesta.advertencias, nombre), tc.jugador_convocado);
                refrescarConvocatoria();
            }, function (error) {
                return window.Formularios.mostrarError(formularioConvocar, avisoConvocar, error);
            })
            .then(function () {
                window.Formularios.liberar(boton);
            });
    });

    document.getElementById('tabla-convocatoria').addEventListener('click', function (evento) {
        var boton = evento.target.closest('.boton-quitar');
        if (!boton || boton.disabled) {
            return;
        }
        var convocatoria = tablaConvocatoria.dt.row(boton.closest('tr')).data();
        window.Avisos.confirmar({
            titulo: tc.quitar_titulo.replace(':jugador', nombreDeConvocado(convocatoria.jugador_id)),
            texto: tc.quitar_texto,
            boton: tc.quitar_boton,
            peligro: true
        }).then(function (confirmado) {
            if (!confirmado) {
                return;
            }
            window.Formularios.ocupar(boton);
            window.Api.solicitar('DELETE', '/convocatorias/' + encodeURIComponent(convocatoria.id)).then(function () {
                window.Avisos.aviso(tc.jugador_quitado);
                refrescarConvocatoria();
            }, function (error) {
                window.Avisos.error(error);
                window.Formularios.liberar(boton);
            });
        });
    });
})();
