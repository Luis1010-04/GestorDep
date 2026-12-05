/*
 * Rendimientos de un partido (FRONT-R8a, entrenador), en la pestaña Rendimientos de la página del partido: GET /metricas,
 * GET y POST /partidos/{partido}/rendimientos y PATCH /rendimientos/{rendimiento} (HU-14). La API autoriza y valida.
 * - Solo se captura en un partido jugado (409 partido_no_jugado): el estado se consulta cada vez que se abre la pestaña,
 *   porque el resultado se puede registrar en la pestaña Partido.
 * - Se ofrecen los convocados a los que el usuario aún no les capturó; sus nombres salen de la vista de la convocatoria,
 *   porque la convocatoria y el rendimiento no traen datos del jugador (DA-29).
 * - Métricas (FRONT-POSICIONES, PB-01): se ven solo las de la posición del jugador en el equipo del partido, en el orden
 *   de esa posición; es la posición con que la API valida la captura (DD-05). Esa posición sale de Jugador.equipos[] (GET
 *   /jugadores del equipo) y se traduce a posicion_id con el catálogo (comun/posiciones.js). La corrección usa la
 *   posición con que se capturó (posicion_id del rendimiento). Sin jugador elegido no se ve ninguna; si no se conoce su
 *   posición, todas, y la API decide (metrica_no_aplica_a_posicion). Las que se ocultan se vacían, así que solo se
 *   envían las visibles con valor. Los errores metricas.N van junto a la métrica que se envió en la posición N.
 * - Corregir pide confirmación, no envía jugador_id y reemplaza la lista completa de métricas. La categoría la calcula la
 *   API (RN-06): aquí solo se muestra.
 */
(function () {
    'use strict';

    var tr = window.Api.textos().rendimiento;
    var seccion = document.getElementById('partido');
    var zona = seccion.dataset.zona;
    var ruta = '/partidos/' + encodeURIComponent(seccion.dataset.partido);
    var botonRendimientos = document.getElementById('boton-rendimientos');
    var formularioRendimiento = document.getElementById('formulario-rendimiento');
    var avisoRendimiento = document.getElementById('aviso-rendimiento');
    var mensajeRendimiento = document.getElementById('mensaje-rendimiento');
    var todosCapturados = document.getElementById('todos-capturados');
    var bloqueDeMetricas = document.getElementById('metricas-rendimiento');
    var metricasSinJugador = document.getElementById('metricas-sin-jugador');
    var errorDeMetricas = formularioRendimiento.querySelector('[data-error-de="metricas"]');
    var tituloCaptura = document.getElementById('titulo-captura');
    var botonGuardar = formularioRendimiento.querySelector('button[type="submit"]');
    var botonCancelarCorreccion = document.getElementById('cancelar-correccion');
    var textoDeCaptura = tituloCaptura.textContent;
    var textoDeGuardar = botonGuardar.textContent;
    var controlesDeMetrica = [];
    var campos = [];
    var posicionDeJugador = {};
    var nombresDeMetrica = {};
    var nombresDeJugador = {};
    var capturados = {};
    var enCorreccion = null;
    var opcionDeCorreccion = null;
    var metricasCargadas = null;
    var tabla = null;

    function conNombre(nombres, id, sinNombre) {
        return Object.prototype.hasOwnProperty.call(nombres, id) ? nombres[id] : sinNombre;
    }

    function nombreDeJugador(id) {
        return conNombre(nombresDeJugador, id, tr.jugador_no_disponible);
    }

    function textoDeMetricas(metricas) {
        if (!metricas || metricas.length === 0) {
            return tr.sin_metricas;
        }
        return metricas.map(function (metrica) {
            return window.Tabla.reemplazar(tr.metrica_valor, {
                metrica: conNombre(nombresDeMetrica, metrica.metrica_id, tr.metrica_no_disponible),
                valor: metrica.valor
            });
        }).join(' · ');
    }

    /** Un campo numérico por métrica del catálogo, sin name: se envían en la lista metricas, no como campos del cuerpo. */
    function prepararMetricas() {
        if (!metricasCargadas) {
            metricasCargadas = window.Api.solicitar('GET', '/metricas').then(function (respuesta) {
                respuesta.datos.forEach(function (metrica) {
                    var columna = document.createElement('div');
                    var etiqueta = document.createElement('label');
                    var control = document.createElement('input');
                    var error = document.createElement('div');
                    var rango = document.createElement('div');
                    columna.className = 'col-sm-6 col-lg-3';
                    etiqueta.className = 'form-label';
                    etiqueta.htmlFor = 'metrica-' + metrica.id;
                    etiqueta.textContent = metrica.nombre;
                    control.type = 'number';
                    control.className = 'form-control';
                    control.id = 'metrica-' + metrica.id;
                    control.min = metrica.minimo;
                    control.max = metrica.maximo;
                    control.step = '1';
                    control.dataset.metrica = metrica.id;
                    error.className = 'invalid-feedback';
                    rango.className = 'form-text';
                    rango.textContent = window.Tabla.reemplazar(tr.rango, { minimo: metrica.minimo, maximo: metrica.maximo });
                    columna.append(etiqueta, control, error, rango);
                    columna.hidden = true;
                    bloqueDeMetricas.appendChild(columna);
                    controlesDeMetrica.push(control);
                    campos.push({ control: control, columna: columna, posiciones: metrica.posiciones });
                    nombresDeMetrica[metrica.id] = metrica.nombre;
                });
            }, function (error) {
                metricasCargadas = null;
                window.Avisos.error(error);
            });
        }
        return metricasCargadas;
    }

    /**
     * Solo las métricas de la posición, en su orden (metricas_posicion.orden); las demás se ocultan y se vacían. Sin
     * jugador elegido no se ve ninguna; con un jugador de posición desconocida (null), todas, en el orden del catálogo.
     */
    function mostrarMetricasDe(posicionId) {
        var sinJugador = formularioRendimiento.elements.jugador_id.value === '';
        var visibles = [];
        metricasSinJugador.hidden = !sinJugador;
        campos.forEach(function (campo) {
            var enLaPosicion = campo.posiciones.find(function (posicion) {
                return posicion.posicion_id === posicionId;
            });
            var visible = !sinJugador && (posicionId === null || enLaPosicion !== undefined);
            campo.columna.hidden = !visible;
            if (!visible) {
                campo.control.value = '';
            } else {
                visibles.push({ columna: campo.columna, orden: enLaPosicion ? enLaPosicion.orden : 0 });
            }
        });
        visibles.sort(function (a, b) {
            return a.orden - b.orden;
        }).forEach(function (visible) {
            bloqueDeMetricas.appendChild(visible.columna);
        });
    }

    /** El posicion_id del jugador elegido en el equipo del partido, o null si no se conoce. */
    function posicionDelElegido() {
        var elegido = formularioRendimiento.elements.jugador_id.value;
        return Object.prototype.hasOwnProperty.call(posicionDeJugador, elegido) ? posicionDeJugador[elegido] : null;
    }

    /** La posición de cada jugador del equipo del partido (Jugador.equipos[]), como posicion_id. */
    function cargarPosicionesDelEquipo(equipoId) {
        return Promise.all([
            window.Posiciones.cargar(),
            window.Tabla.todas('/jugadores', { 'filtro[equipo_id]': equipoId }, Infinity)
        ]).then(function (resultados) {
            posicionDeJugador = {};
            resultados[1].forEach(function (jugadorDelEquipo) {
                posicionDeJugador[jugadorDelEquipo.id] = resultados[0].idDeCodigo(window.Posiciones.codigoEnEquipo(jugadorDelEquipo, equipoId));
            });
        }, function (error) {
            window.Avisos.error(error);
        });
    }

    function metricasConValor() {
        return controlesDeMetrica.filter(function (control) {
            return control.value !== '';
        });
    }

    /** Los convocados con su nombre y, para capturar, los que aún no tienen un rendimiento del usuario. */
    function cargarConvocados() {
        return Promise.all([
            window.Tabla.todas(ruta + '/convocatoria/vista', {}, Infinity),
            window.Tabla.todas(ruta + '/rendimientos', {}, Infinity)
        ]).then(function (listas) {
            var selector = formularioRendimiento.elements.jugador_id;
            var porCapturar;
            nombresDeJugador = {};
            listas[0].forEach(function (convocado) {
                nombresDeJugador[convocado.jugador.id] = window.Convocar.nombre(convocado.jugador);
            });
            capturados = {};
            listas[1].forEach(function (rendimiento) {
                capturados[rendimiento.jugador_id] = true;
            });
            while (selector.options.length > 1) {
                selector.remove(1);
            }
            porCapturar = listas[0].filter(function (convocado) {
                return !capturados[convocado.jugador.id];
            });
            porCapturar.forEach(function (convocado) {
                selector.add(new Option(window.Convocar.nombre(convocado.jugador) + ' (' + convocado.jugador.matricula + ')', convocado.jugador.id));
            });
            todosCapturados.hidden = porCapturar.length > 0;
            if (opcionDeCorreccion) {
                selector.add(opcionDeCorreccion);
                selector.value = enCorreccion.jugador_id;
            }
        }, function (error) {
            window.Avisos.error(error);
        });
    }

    function cargarCaptura() {
        return window.Api.solicitar('GET', ruta).then(function (respuesta) {
            var partido = respuesta.datos;
            var jugado = partido.estado === 'jugado';
            formularioRendimiento.hidden = !jugado;
            mensajeRendimiento.hidden = jugado;
            return jugado ? Promise.all([cargarConvocados(), cargarPosicionesDelEquipo(partido.equipo_id)]) : null;
        }, function (error) {
            // El 404 ya lo avisa la pestaña Partido (modulos/partidos/ver.js): el partido no está disponible.
            if (error.status !== 404) {
                window.Avisos.error(error);
            }
            return Promise.reject(error);
        });
    }

    function crearTabla() {
        tabla = window.Tabla.crear(document.getElementById('tabla-rendimientos'), {
            ruta: ruta + '/rendimientos',
            archivo: 'rendimientos',
            titulo: function () { return document.getElementById('titulo-partido').textContent; },
            columnas: [
                { data: 'jugador_id', texto: nombreDeJugador },
                { data: 'minutos' },
                { data: 'fue_titular', texto: function (titular) { return titular ? tr.si : tr.no; } },
                { data: 'tarjetas_amarillas' },
                { data: 'tarjetas_rojas' },
                { data: 'calificacion_general' },
                { data: 'categoria_calificacion', texto: function (categoria) { return tr.categorias[categoria] || categoria; } },
                { data: 'observacion', texto: function (observacion) { return observacion || ''; } },
                { data: 'metricas', texto: textoDeMetricas },
                { data: 'actualizado_en', texto: function (instante) { return window.Fechas.mostrar(instante, zona); } },
                {
                    data: 'id',
                    clase: 'no-exportar',
                    html: function () {
                        return '<button type="button" class="btn btn-sm btn-outline-secondary boton-corregir">' + window.Tabla.escapar(tr.corregir) + '</button>';
                    }
                }
            ]
        });
    }

    /**
     * Cada vez que se abre la pestaña: el estado del partido, los convocados y la tabla, con los nombres ya conocidos. Si el
     * partido no se pudo consultar, la tabla no se crea.
     */
    function alAbrir() {
        Promise.all([prepararMetricas(), cargarCaptura()]).then(function () {
            mostrarMetricasDe(enCorreccion ? enCorreccion.posicion_id : posicionDelElegido());
            if (tabla) {
                tabla.recargar();
            } else {
                crearTabla();
            }
        }, function () {
            return null;
        });
    }

    function terminarCorreccion() {
        enCorreccion = null;
        if (opcionDeCorreccion) {
            opcionDeCorreccion.remove();
            opcionDeCorreccion = null;
        }
        formularioRendimiento.elements.jugador_id.disabled = false;
        tituloCaptura.textContent = textoDeCaptura;
        botonGuardar.textContent = textoDeGuardar;
        botonCancelarCorreccion.hidden = true;
    }

    function reiniciar() {
        terminarCorreccion();
        formularioRendimiento.reset();
        mostrarMetricasDe(null);
        window.Formularios.limpiar(formularioRendimiento);
        window.Formularios.ocultarAviso(avisoRendimiento);
    }

    /** Lleva el rendimiento al formulario; el jugador no se cambia (el PATCH no admite jugador_id). */
    function empezarCorreccion(rendimiento) {
        var selector = formularioRendimiento.elements.jugador_id;
        var valores = {};
        reiniciar();
        enCorreccion = rendimiento;
        opcionDeCorreccion = new Option(nombreDeJugador(rendimiento.jugador_id), rendimiento.jugador_id);
        selector.add(opcionDeCorreccion);
        selector.value = rendimiento.jugador_id;
        formularioRendimiento.elements.jugador_id.disabled = true;
        ['minutos', 'tarjetas_amarillas', 'tarjetas_rojas', 'calificacion_general'].forEach(function (campo) {
            formularioRendimiento.elements[campo].value = rendimiento[campo];
        });
        formularioRendimiento.elements.fue_titular.checked = rendimiento.fue_titular;
        formularioRendimiento.elements.observacion.value = rendimiento.observacion || '';
        rendimiento.metricas.forEach(function (metrica) {
            valores[metrica.metrica_id] = metrica.valor;
        });
        mostrarMetricasDe(rendimiento.posicion_id);
        controlesDeMetrica.forEach(function (control) {
            control.value = conNombre(valores, control.dataset.metrica, '');
        });
        tituloCaptura.textContent = window.Tabla.reemplazar(tr.correccion_titulo, { jugador: nombreDeJugador(rendimiento.jugador_id) });
        botonGuardar.textContent = tr.guardar_correccion;
        botonCancelarCorreccion.hidden = false;
        window.Formularios.recordarAbridor(formularioRendimiento);
        formularioRendimiento.elements.minutos.focus();
    }

    /** El cuerpo: los campos con name y la lista de métricas con valor; la observación vacía va como null. */
    function cuerpo() {
        var datos = window.Formularios.datos(formularioRendimiento);
        datos.observacion = datos.observacion || null;
        datos.metricas = metricasConValor().map(function (control) {
            return { metrica_id: control.dataset.metrica, valor: Number(control.value) };
        });
        return datos;
    }

    /** Errores metricas.N junto a la métrica enviada en la posición N; la obligatoria faltante, junto al bloque. */
    function mostrarErrorDeRendimiento(error, enviadas) {
        var restantes = [];
        if (error.status !== 422 && error.status !== 409) {
            return window.Formularios.mostrarError(formularioRendimiento, avisoRendimiento, error);
        }
        error.errores.forEach(function (detalle) {
            var indice = /^metricas\.(\d+)\.(valor|metrica_id)$/.exec(detalle.campo || '');
            var control = indice ? enviadas[Number(indice[1])] : null;
            if (control) {
                control.classList.add('is-invalid');
                control.nextElementSibling.textContent = detalle.mensaje;
            } else if (detalle.campo === 'metricas') {
                errorDeMetricas.textContent = detalle.mensaje;
            } else {
                restantes.push(detalle);
            }
        });
        if (error.errores.length > 0 && restantes.length === 0) {
            return null;
        }
        return window.Formularios.mostrarError(formularioRendimiento, avisoRendimiento, { status: error.status, mensaje: error.mensaje, errores: restantes });
    }

    function guardar(metodo, direccion, datos, enviadas, exito) {
        var guardado = false;
        window.Formularios.limpiar(formularioRendimiento);
        window.Formularios.ocultarAviso(avisoRendimiento);
        window.Formularios.ocupar(botonGuardar);
        window.Api.solicitar(metodo, direccion, datos)
            .then(function () {
                guardado = true;
                window.Avisos.aviso(exito);
            }, function (error) {
                return mostrarErrorDeRendimiento(error, enviadas);
            })
            .then(function () {
                window.Formularios.liberar(botonGuardar);
                if (guardado) {
                    reiniciar();
                    window.Formularios.devolverFoco(formularioRendimiento);
                    cargarConvocados().then(function () {
                        tabla.recargar();
                    });
                }
            });
    }

    formularioRendimiento.addEventListener('submit', function (evento) {
        evento.preventDefault();
        if (botonGuardar.disabled) {
            return;
        }
        var enviadas = metricasConValor();
        var datos = cuerpo();
        if (!enCorreccion) {
            guardar('POST', ruta + '/rendimientos', datos, enviadas, tr.rendimiento_capturado);
            return;
        }
        window.Avisos.confirmar({
            titulo: window.Tabla.reemplazar(tr.corregir_titulo, { jugador: nombreDeJugador(enCorreccion.jugador_id) }),
            texto: tr.corregir_texto,
            boton: tr.corregir_boton
        }).then(function (confirmado) {
            if (!confirmado) {
                return;
            }
            guardar('PATCH', '/rendimientos/' + encodeURIComponent(enCorreccion.id), datos, enviadas, tr.rendimiento_corregido);
        });
    });

    botonCancelarCorreccion.addEventListener('click', function () {
        reiniciar();
        window.Formularios.devolverFoco(formularioRendimiento);
    });

    formularioRendimiento.elements.jugador_id.addEventListener('change', function () {
        mostrarMetricasDe(posicionDelElegido());
    });

    document.getElementById('tabla-rendimientos').addEventListener('click', function (evento) {
        var boton = evento.target.closest('.boton-corregir');
        if (!boton) {
            return;
        }
        empezarCorreccion(tabla.dt.row(boton.closest('tr')).data());
    });

    botonRendimientos.addEventListener('shown.bs.tab', alAbrir);

    if (window.location.hash === '#rendimientos') {
        botonRendimientos.click();
    }
})();
