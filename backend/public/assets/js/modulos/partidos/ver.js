/*
 * Un partido (FRONT-R7c, entrenador): GET y PATCH /partidos/{partido} (HU-12), PUT /partidos/{partido}/resultado (HU-13),
 * GET y POST /partidos/{partido}/convocatoria, DELETE /convocatorias/{convocatoria}, GET
 * /partidos/{partido}/convocatoria/vista (HU-12, HU-24) y PUT /partidos/{partido}/alineacion (HU-13; FRONT-POSICIONES).
 * - Datos en la zona de data-zona (comun/fechas.js, DAF-18); lugar, rival y torneo llegan con su nombre (FRONT-NOMBRES,
 *   PB-02), la temporada sale de su catálogo (comun/partidos.js) y el equipo de GET /equipos/{equipo} (PB-04, PT-20).
 * - Mientras está programado se modifica, se cancela (irreversible, de peligro), se registra el resultado (pasa a jugado y
 *   no se corrige) y se cambia la convocatoria; todo pide confirmación salvo modificar y convocar. La API decide si
 *   procede (409 partido_no_programado). Al modificar, «Sin torneo» envía torneo_id null, que lo quita. El resultado de
 *   un partido que todavía no empieza (409 partido_futuro) se explica con su fecha y hora de inicio.
 * - La convocatoria no trae datos del jugador (DA-29): los nombres salen de la vista de los convocados, y uno que no está
 *   en ella se muestra «no disponible». Para convocar se ofrecen los jugadores del equipo que aún no están convocados.
 *   La advertencia jugador_lesionado no impide convocar (RN-18): sale después de guardar, con el nombre del jugador.
 * - Alineación (mientras está programado): una fila por convocado, con su posición (catálogo de GET /posiciones,
 *   comun/posiciones.js) y su rol. Se envían solo los convocados con posición o rol; quien queda sin ninguno sale de la
 *   alineación, como dice el contrato (lista completa). Si falta uno de los dos, la API lo indica en esa fila
 *   (alineacion.N). Tras guardar se pinta la convocatoria que responde la API.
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
    var tarjetaAlineacion = document.getElementById('tarjeta-alineacion');
    var formularioAlineacion = document.getElementById('formulario-alineacion');
    var avisoAlineacion = document.getElementById('aviso-alineacion');
    var filasAlineacion = document.getElementById('filas-alineacion');
    var sinConvocados = document.getElementById('alineacion-sin-convocados');
    var botonAlineacion = formularioAlineacion.querySelector('button[type="submit"]');
    var partido = null;
    var catalogo = null;
    var posiciones = null;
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
        poner('rival.nombre', window.Partidos.texto('rival_id', partido, catalogo));
        poner('lugar.nombre', window.Partidos.texto('lugar_id', partido, catalogo));
        poner('torneo.nombre', window.Partidos.texto('torneo_id', partido, catalogo));
        ['temporada_id', 'tipo', 'condicion', 'estado'].forEach(function (campo) {
            poner(campo, window.Partidos.texto(campo, partido, catalogo));
        });
        poner('goles_favor goles_contra', window.Partidos.resultado(partido));

        var programado = partido.estado === 'programado';
        accionesDePartido.hidden = !programado;
        tarjetaModificar.hidden = !programado;
        tarjetaResultado.hidden = !programado;
        formularioConvocar.hidden = !programado;
        mensajeConvocatoria.hidden = programado;
        tarjetaAlineacion.hidden = !programado;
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
            pintarAlineacion(listas[1]);
        }, function (error) {
            window.Avisos.error(error);
        });
    }

    /** Un selector de la fila de un convocado: vacío, o una opción [valor, texto] por elemento, con su valor actual. */
    function selectorDeAlineacion(convocatoria, campo, vacio, opciones) {
        var columna = document.createElement('div');
        var etiqueta = document.createElement('label');
        var selector = document.createElement('select');
        var error = document.createElement('div');
        columna.className = 'col-sm-6 col-md-4';
        etiqueta.className = 'visually-hidden';
        etiqueta.htmlFor = 'alineacion-' + campo + '-' + convocatoria.jugador_id;
        etiqueta.textContent = tc.campos_alineacion[campo] + ': ' + nombreDeConvocado(convocatoria.jugador_id);
        selector.className = 'form-select';
        selector.id = etiqueta.htmlFor;
        selector.dataset.campo = campo;
        selector.add(new Option(vacio, ''));
        opciones.forEach(function (opcion) {
            selector.add(new Option(opcion[1], opcion[0]));
        });
        selector.value = convocatoria[campo] || '';
        error.className = 'invalid-feedback';
        columna.append(etiqueta, selector, error);
        return columna;
    }

    /** La fila de un convocado: su nombre, la posición (del catálogo) y el rol (los del contrato). */
    function filaDeAlineacion(convocatoria) {
        var fila = document.createElement('div');
        var nombre = document.createElement('div');
        fila.className = 'row g-2 align-items-start mb-2';
        fila.dataset.jugador = convocatoria.jugador_id;
        nombre.className = 'col-md-4 pt-md-2';
        nombre.textContent = nombreDeConvocado(convocatoria.jugador_id);
        fila.append(
            nombre,
            selectorDeAlineacion(convocatoria, 'posicion_id', tc.sin_posicion, posiciones.lista.map(function (posicion) { return [posicion.id, posicion.nombre]; })),
            selectorDeAlineacion(convocatoria, 'rol_alineacion', tc.sin_rol, ['titular', 'suplente'].map(function (rol) { return [rol, tc.roles_alineacion[rol]]; }))
        );
        return fila;
    }

    /** Las filas de la alineación, una por convocado, con su posición y su rol actuales. */
    function pintarAlineacion(convocatoria) {
        filasAlineacion.textContent = '';
        convocatoria.forEach(function (convocado) {
            filasAlineacion.appendChild(filaDeAlineacion(convocado));
        });
        sinConvocados.hidden = convocatoria.length > 0;
        botonAlineacion.hidden = convocatoria.length === 0;
    }

    function campoDeFila(fila, campo) {
        return fila.querySelector('select[data-campo="' + campo + '"]');
    }

    /** Las filas con posición o rol entran en la alineación; las que no tienen ninguno quedan fuera de ella. */
    function filasConDatos() {
        return Array.prototype.filter.call(filasAlineacion.children, function (fila) {
            return campoDeFila(fila, 'posicion_id').value !== '' || campoDeFila(fila, 'rol_alineacion').value !== '';
        });
    }

    function entradaDeAlineacion(fila) {
        return { jugador_id: fila.dataset.jugador, posicion_id: campoDeFila(fila, 'posicion_id').value, rol_alineacion: campoDeFila(fila, 'rol_alineacion').value };
    }

    /** Errores alineacion.N en la fila que se envió en la posición N (el del jugador, junto a su posición); el resto, como siempre. */
    function mostrarErrorDeAlineacion(error, enviadas) {
        var restantes = [];
        if (error.status !== 422 && error.status !== 409) {
            return window.Formularios.mostrarError(formularioAlineacion, avisoAlineacion, error);
        }
        error.errores.forEach(function (detalle) {
            var indice = /^alineacion\.(\d+)\.(jugador_id|posicion_id|rol_alineacion)$/.exec(detalle.campo || '');
            var fila = indice ? enviadas[Number(indice[1])] : null;
            var control = fila ? campoDeFila(fila, indice[2] === 'rol_alineacion' ? 'rol_alineacion' : 'posicion_id') : null;
            if (control) {
                control.classList.add('is-invalid');
                control.nextElementSibling.textContent = detalle.mensaje;
            } else {
                restantes.push(detalle);
            }
        });
        if (error.errores.length > 0 && restantes.length === 0) {
            return null;
        }
        return window.Formularios.mostrarError(formularioAlineacion, avisoAlineacion, { status: error.status, mensaje: error.mensaje, errores: restantes });
    }

    function crearTablas() {
        tablaConvocatoria = window.Tabla.crear(document.getElementById('tabla-convocatoria'), {
            ruta: ruta + '/convocatoria',
            archivo: 'convocatoria',
            titulo: function () { return document.getElementById('titulo-partido').textContent; },
            columnas: [
                { data: 'jugador_id', texto: nombreDeConvocado },
                { data: 'posicion_id', texto: function (id) { return id === null ? tc.sin_alineacion : posiciones.nombre(id); } },
                { data: 'rol_alineacion', texto: function (rol) { return rol === null ? tc.sin_alineacion : tc.roles_alineacion[rol] || rol; } },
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

    /** El enlace y el título con el nombre del equipo; si no se puede consultar (404), quedan los genéricos. */
    function nombrarEquipo(equipoId) {
        var enlace = document.getElementById('enlace-equipo');
        enlace.href = '/plantel/equipos/' + encodeURIComponent(equipoId);
        window.Api.solicitar('GET', '/equipos/' + encodeURIComponent(equipoId)).then(function (respuesta) {
            enlace.textContent = respuesta.datos.nombre;
            document.getElementById('titulo-partido').textContent = window.Tabla.reemplazar(tc.titulo_partido, { equipo: respuesta.datos.nombre });
        }, function (error) {
            if (error.status !== 404) {
                window.Avisos.error(error);
            }
        });
    }

    var catalogos = window.Partidos.catalogos().then(function (cargado) {
        catalogo = cargado;
        catalogo.llenar(formularioModificar);
    }, function (error) {
        window.Avisos.error(error);
        return Promise.reject(error);
    });

    var catalogoDePosiciones = window.Posiciones.cargar().then(function (cargadas) {
        posiciones = cargadas;
    }, function (error) {
        window.Avisos.error(error);
        return Promise.reject(error);
    });

    Promise.all([catalogos, window.Convocar.preparar(), catalogoDePosiciones]).then(function () {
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
            texto: window.Tabla.reemplazar(tc.resultado_texto, {
                favor: formularioResultado.elements.goles_favor.value || textos.jugadores.sin_dato,
                contra: formularioResultado.elements.goles_contra.value || textos.jugadores.sin_dato
            }),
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
                    if (error.status === 409 && error.codigo === 'partido_futuro') {
                        avisoResultado.textContent = window.Tabla.reemplazar(tc.resultado_partido_futuro, { inicio: window.Fechas.mostrar(partido.inicia_en, zona) });
                        avisoResultado.classList.remove('d-none');
                        return null;
                    }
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

    formularioAlineacion.addEventListener('submit', function (evento) {
        evento.preventDefault();
        if (botonAlineacion.disabled) {
            return;
        }
        var enviadas = filasConDatos();
        window.Formularios.limpiar(formularioAlineacion);
        window.Formularios.ocultarAviso(avisoAlineacion);
        window.Formularios.ocupar(botonAlineacion);
        window.Api.solicitar('PUT', ruta + '/alineacion', { alineacion: enviadas.map(entradaDeAlineacion) })
            .then(function (respuesta) {
                pintarAlineacion(respuesta.datos);
                tablaConvocatoria.recargar();
                window.Avisos.aviso(tc.alineacion_guardada);
            }, function (error) {
                return mostrarErrorDeAlineacion(error, enviadas);
            })
            .then(function () {
                window.Formularios.liberar(botonAlineacion);
            });
    });

    document.getElementById('tabla-convocatoria').addEventListener('click', function (evento) {
        var boton = evento.target.closest('.boton-quitar');
        if (!boton || boton.disabled) {
            return;
        }
        var convocatoria = tablaConvocatoria.dt.row(boton.closest('tr')).data();
        window.Avisos.confirmar({
            titulo: window.Tabla.reemplazar(tc.quitar_titulo, { jugador: nombreDeConvocado(convocatoria.jugador_id) }),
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
