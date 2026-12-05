/*
 * Un entrenamiento (FRONT-R7b, entrenador): GET y PATCH /entrenamientos/{entrenamiento} (HU-10), GET y POST
 * /entrenamientos/{entrenamiento}/asistencias y PATCH /asistencias-entrenamiento/{asistencia} (HU-11).
 * - Datos en la zona de data-zona (comun/fechas.js, DAF-18). El lugar y el responsable llegan con su nombre, aunque el
 *   lugar esté eliminado o el responsable desactivado (FRONT-NOMBRES, PB-02, PT-21); el equipo sale de GET
 *   /equipos/{equipo} (PB-04, PT-20). GET /lugares llena el selector del formulario, que no ofrece un lugar eliminado.
 * - Mientras está programado se modifica, y se marca realizado o cancelado: las dos transiciones son irreversibles y
 *   piden confirmación (cancelar, de peligro). La API decide si el cambio procede (409) y avisa del empalme de lugar.
 * - La asistencia se registra cuando está realizado, para los jugadores del equipo que aún no la tienen
 *   (jugadores_del_equipo); un jugador que ya no está en el equipo o está en baja se muestra «no disponible» (DA-19).
 *   Corregir pide confirmación con el valor anterior y el nuevo. La advertencia jugador_lesionado no impide guardar.
 */
(function () {
    'use strict';

    var textos = window.Api.textos();
    var tc = textos.competencia;
    var seccion = document.getElementById('entrenamiento');
    var zona = seccion.dataset.zona;
    var ruta = '/entrenamientos/' + encodeURIComponent(seccion.dataset.entrenamiento);
    var datos = document.getElementById('datos-entrenamiento');
    var accionesDeEstado = document.getElementById('acciones-de-estado');
    var tarjetaModificar = document.getElementById('tarjeta-modificar');
    var formularioModificar = document.getElementById('formulario-modificar');
    var avisoModificar = document.getElementById('aviso-modificar');
    var mensajeAsistencia = document.getElementById('mensaje-asistencia');
    var capturaAsistencia = document.getElementById('captura-asistencia');
    var formularioCaptura = document.getElementById('formulario-captura');
    var avisoCaptura = document.getElementById('aviso-captura');
    var jugadoresSinAsistencia = document.getElementById('jugadores-sin-asistencia');
    var registrosAsistencia = document.getElementById('registros-asistencia');
    var tarjetaCorreccion = document.getElementById('tarjeta-correccion');
    var formularioCorreccion = document.getElementById('formulario-correccion');
    var avisoCorreccion = document.getElementById('aviso-correccion');
    var entrenamiento = null;
    var nombresDeLugar = {};
    var nombresDeJugador = {};
    var tablaAsistencias = null;
    var asistenciaACorregir = null;

    function conNombre(nombres, id, sinNombre) {
        return Object.prototype.hasOwnProperty.call(nombres, id) ? nombres[id] : sinNombre;
    }

    function nombreDeJugador(id) {
        return conNombre(nombresDeJugador, id, tc.jugador_no_disponible);
    }

    function estadoDeAsistencia(estado) {
        return tc.estados_asistencia[estado] || estado;
    }

    function poner(campo, texto) {
        datos.querySelector('dd[data-campo="' + campo + '"]').textContent = texto;
    }

    function noDisponible() {
        var aviso = document.getElementById('aviso-no-disponible');
        aviso.textContent = tc.entrenamiento_no_disponible;
        aviso.classList.remove('d-none');
        document.getElementById('contenido-entrenamiento').hidden = true;
    }

    /** La advertencia jugador_lesionado señala el elemento de la lista (registros.N.jugador_id): se antepone su nombre. */
    function conJugador(advertencias, registros) {
        return (advertencias || []).map(function (advertencia) {
            var indice = /^registros\.(\d+)\./.exec(advertencia.campo || '');
            var registro = indice ? registros[Number(indice[1])] : null;
            return { mensaje: registro ? nombreDeJugador(registro.jugador_id) + ': ' + advertencia.mensaje : advertencia.mensaje };
        });
    }

    function pintar(respuesta) {
        entrenamiento = respuesta.datos;
        nombresDeJugador = {};
        (entrenamiento.jugadores_del_equipo || []).forEach(function (jugador) {
            nombresDeJugador[jugador.id] = jugador.apellidos + ', ' + jugador.nombres;
        });
        poner('inicia_en', window.Fechas.mostrar(entrenamiento.inicia_en, zona));
        poner('termina_en', window.Fechas.mostrar(entrenamiento.termina_en, zona));
        poner('lugar.nombre', entrenamiento.lugar.nombre);
        poner('responsable.nombre', entrenamiento.responsable.nombre);
        poner('estado', tc.estados_entrenamiento[entrenamiento.estado] || entrenamiento.estado);

        var programado = entrenamiento.estado === 'programado';
        accionesDeEstado.hidden = !programado;
        tarjetaModificar.hidden = !programado;
        if (programado) {
            formularioModificar.elements.inicia_en.value = window.Fechas.aEntrada(entrenamiento.inicia_en, zona);
            formularioModificar.elements.termina_en.value = window.Fechas.aEntrada(entrenamiento.termina_en, zona);
            formularioModificar.elements.lugar_id.value = Object.prototype.hasOwnProperty.call(nombresDeLugar, entrenamiento.lugar_id) ? entrenamiento.lugar_id : '';
        }
        pintarAsistencia();
    }

    function mostrarMensajeDeAsistencia(texto) {
        mensajeAsistencia.textContent = texto;
        mensajeAsistencia.hidden = texto === '';
    }

    function pintarAsistencia() {
        if (entrenamiento.estado !== 'realizado') {
            mostrarMensajeDeAsistencia(entrenamiento.estado === 'cancelado' ? tc.asistencia_cancelado : tc.asistencia_programado);
            capturaAsistencia.hidden = true;
            registrosAsistencia.hidden = true;
            return;
        }
        registrosAsistencia.hidden = false;
        if (tablaAsistencias) {
            tablaAsistencias.recargar();
        } else {
            crearTablaDeAsistencias();
        }
        prepararCaptura();
    }

    function crearTablaDeAsistencias() {
        tablaAsistencias = window.Tabla.crear(document.getElementById('tabla-asistencias-entrenamiento'), {
            ruta: ruta + '/asistencias',
            archivo: 'asistencia-del-entrenamiento',
            titulo: function () { return document.getElementById('titulo-entrenamiento').textContent; },
            columnas: [
                { data: 'jugador_id', texto: nombreDeJugador },
                { data: 'estado', texto: estadoDeAsistencia },
                { data: 'actualizado_en', texto: function (instante) { return window.Fechas.mostrar(instante, zona); } },
                {
                    data: 'id',
                    clase: 'no-exportar',
                    html: function () {
                        return '<button type="button" class="btn btn-sm btn-outline-secondary boton-corregir">' + window.Tabla.escapar(tc.corregir) + '</button>';
                    }
                }
            ]
        });
    }

    /** Una fila por jugador del equipo sin asistencia registrada, con su estado por elegir (sin valor por omisión). */
    function prepararCaptura() {
        window.Tabla.todas(ruta + '/asistencias', {}, Infinity).then(function (registros) {
            var conRegistro = {};
            registros.forEach(function (registro) { conRegistro[registro.jugador_id] = true; });
            var pendientes = (entrenamiento.jugadores_del_equipo || []).filter(function (jugador) { return !conRegistro[jugador.id]; });

            jugadoresSinAsistencia.textContent = '';
            pendientes.forEach(function (jugador) {
                var fila = document.createElement('tr');
                var nombre = document.createElement('td');
                var celda = document.createElement('td');
                var selector = document.createElement('select');
                nombre.textContent = nombreDeJugador(jugador.id);
                selector.className = 'form-select form-select-sm';
                selector.dataset.jugador = jugador.id;
                selector.setAttribute('aria-label', nombreDeJugador(jugador.id));
                selector.add(new Option(tc.elegir, ''));
                Object.keys(tc.estados_asistencia).forEach(function (estado) {
                    selector.add(new Option(tc.estados_asistencia[estado], estado));
                });
                celda.appendChild(selector);
                fila.appendChild(nombre);
                fila.appendChild(celda);
                jugadoresSinAsistencia.appendChild(fila);
            });

            capturaAsistencia.hidden = pendientes.length === 0;
            if ((entrenamiento.jugadores_del_equipo || []).length === 0) {
                mostrarMensajeDeAsistencia(tc.sin_jugadores);
            } else {
                mostrarMensajeDeAsistencia(pendientes.length === 0 ? tc.todos_registrados : '');
            }
        }, function (error) {
            window.Avisos.error(error);
        });
    }

    function cargar() {
        return window.Api.solicitar('GET', ruta).then(function (respuesta) {
            document.getElementById('contenido-entrenamiento').hidden = false;
            pintar(respuesta);
            return respuesta.datos;
        }, function (error) {
            noDisponible();
            if (error.status !== 404) {
                window.Avisos.error(error);
            }
            return null;
        });
    }

    /** El enlace y el título con el nombre del equipo; si no se puede consultar (404), quedan los genéricos. */
    function nombrarEquipo(equipoId) {
        var enlace = document.getElementById('enlace-equipo');
        enlace.href = '/plantel/equipos/' + encodeURIComponent(equipoId);
        window.Api.solicitar('GET', '/equipos/' + encodeURIComponent(equipoId)).then(function (respuesta) {
            enlace.textContent = respuesta.datos.nombre;
            document.getElementById('titulo-entrenamiento').textContent = window.Tabla.reemplazar(tc.titulo_entrenamiento, { equipo: respuesta.datos.nombre });
        }, function (error) {
            if (error.status !== 404) {
                window.Avisos.error(error);
            }
        });
    }

    /** Los lugares antes del entrenamiento: el selector del formulario solo ofrece los que siguen en el catálogo. */
    var lugares = window.Tabla.todas('/lugares', { orden: 'nombre' }, Infinity).then(function (elementos) {
        elementos.forEach(function (lugar) {
            formularioModificar.elements.lugar_id.add(new Option(lugar.nombre, lugar.id));
            nombresDeLugar[lugar.id] = lugar.nombre;
        });
    }, function (error) {
        window.Avisos.error(error);
    });

    lugares.then(cargar).then(function (cargado) {
        if (cargado) {
            nombrarEquipo(cargado.equipo_id);
        }
    });

    accionesDeEstado.addEventListener('click', function (evento) {
        var boton = evento.target.closest('button[data-estado]');
        if (!boton || boton.disabled) {
            return;
        }
        var estado = boton.dataset.estado;
        window.Avisos.confirmar({
            titulo: tc[estado + '_titulo'],
            texto: tc[estado + '_texto'],
            boton: tc[estado + '_boton'],
            peligro: estado === 'cancelado'
        }).then(function (confirmado) {
            if (!confirmado) {
                return;
            }
            window.Formularios.ocupar(boton);
            window.Api.solicitar('PATCH', ruta, { estado: estado }).then(function (respuesta) {
                pintar(respuesta);
                window.Avisos.advertencias(respuesta.advertencias, tc['entrenamiento_' + estado]);
            }, function (error) {
                window.Avisos.error(error);
            }).then(function () {
                window.Formularios.liberar(boton);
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
        cambios.inicia_en = window.Fechas.aInstante(cambios.inicia_en, zona);
        cambios.termina_en = window.Fechas.aInstante(cambios.termina_en, zona);
        window.Formularios.limpiar(formularioModificar);
        window.Formularios.ocultarAviso(avisoModificar);
        window.Formularios.ocupar(boton);
        window.Api.solicitar('PATCH', ruta, cambios)
            .then(function (respuesta) {
                pintar(respuesta);
                window.Avisos.advertencias(respuesta.advertencias, tc.entrenamiento_modificado);
            }, function (error) {
                return window.Formularios.mostrarError(formularioModificar, avisoModificar, error);
            })
            .then(function () {
                window.Formularios.liberar(boton);
            });
    });

    formularioCaptura.addEventListener('submit', function (evento) {
        evento.preventDefault();
        var boton = formularioCaptura.querySelector('button[type="submit"]');
        if (boton.disabled) {
            return;
        }
        var registros = [];
        jugadoresSinAsistencia.querySelectorAll('select[data-jugador]').forEach(function (selector) {
            if (selector.value !== '') {
                registros.push({ jugador_id: selector.dataset.jugador, estado: selector.value });
            }
        });
        window.Formularios.ocultarAviso(avisoCaptura);
        window.Formularios.ocupar(boton);
        window.Api.solicitar('POST', ruta + '/asistencias', { registros: registros })
            .then(function (respuesta) {
                window.Avisos.advertencias(conJugador(respuesta.advertencias, registros), tc.asistencia_registrada);
                tablaAsistencias.recargar();
                prepararCaptura();
            }, function (error) {
                return window.Formularios.mostrarError(formularioCaptura, avisoCaptura, error);
            })
            .then(function () {
                window.Formularios.liberar(boton);
            });
    });

    document.getElementById('tabla-asistencias-entrenamiento').addEventListener('click', function (evento) {
        var botonCorregir = evento.target.closest('.boton-corregir');
        if (!botonCorregir) {
            return;
        }
        asistenciaACorregir = tablaAsistencias.dt.row(botonCorregir.closest('tr')).data();
        window.Formularios.limpiar(formularioCorreccion);
        window.Formularios.ocultarAviso(avisoCorreccion);
        document.getElementById('asistencia-a-corregir').textContent = nombreDeJugador(asistenciaACorregir.jugador_id) + ' (' + estadoDeAsistencia(asistenciaACorregir.estado) + ')';
        formularioCorreccion.elements.estado.value = asistenciaACorregir.estado;
        window.Formularios.recordarAbridor(tarjetaCorreccion);
        tarjetaCorreccion.hidden = false;
        formularioCorreccion.elements.estado.focus();
    });

    document.getElementById('cancelar-correccion').addEventListener('click', function () {
        tarjetaCorreccion.hidden = true;
        window.Formularios.devolverFoco(tarjetaCorreccion);
        asistenciaACorregir = null;
    });

    formularioCorreccion.addEventListener('submit', function (evento) {
        evento.preventDefault();
        var boton = formularioCorreccion.querySelector('button[type="submit"]');
        if (boton.disabled || !asistenciaACorregir) {
            return;
        }
        var asistencia = asistenciaACorregir;
        var estadoNuevo = formularioCorreccion.elements.estado.value;
        window.Avisos.confirmar({
            titulo: window.Tabla.reemplazar(tc.corregir_titulo, { jugador: nombreDeJugador(asistencia.jugador_id) }),
            texto: window.Tabla.reemplazar(tc.corregir_texto, { antes: estadoDeAsistencia(asistencia.estado), despues: estadoDeAsistencia(estadoNuevo) }),
            boton: tc.corregir_boton
        }).then(function (confirmado) {
            if (!confirmado) {
                return;
            }
            window.Formularios.limpiar(formularioCorreccion);
            window.Formularios.ocultarAviso(avisoCorreccion);
            window.Formularios.ocupar(boton);
            window.Api.solicitar('PATCH', '/asistencias-entrenamiento/' + encodeURIComponent(asistencia.id), window.Formularios.datos(formularioCorreccion))
                .then(function () {
                    tarjetaCorreccion.hidden = true;
                    window.Formularios.devolverFoco(tarjetaCorreccion);
                    asistenciaACorregir = null;
                    window.Avisos.aviso(tc.asistencia_corregida);
                    tablaAsistencias.recargar();
                }, function (error) {
                    return window.Formularios.mostrarError(formularioCorreccion, avisoCorreccion, error);
                })
                .then(function () {
                    window.Formularios.liberar(boton);
                });
        });
    });
})();
