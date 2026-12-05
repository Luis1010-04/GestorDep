/*
 * Ficha del jugador (FRONT-R3). Solo lectura: GET /jugadores/{id}, /situacion-academica y /asistencia-entrenamientos.
 * Cada pestaña pide sus datos la primera vez que se abre (D9: php -S atiende una solicitud a la vez). Los decimales y
 * las fechas AAAA-MM-DD se muestran tal como llegan (DAF-13); las fechas con hora, en la zona de presentación de la
 * aplicación (config app.zona_presentacion, DAF-18), sin cambiar el dato.
 */
(function () {
    'use strict';

    var textos = window.Api.textos();
    var tj = textos.jugadores;
    var ficha = document.getElementById('ficha');
    var id = ficha.dataset.jugador;
    var zona = ficha.dataset.zona;
    var ruta = '/jugadores/' + encodeURIComponent(id);

    function panel(nombre) {
        return document.getElementById('pestana-' + nombre);
    }

    function poner(contenedor, campo, texto) {
        contenedor.querySelector('[data-campo="' + campo + '"]').textContent = texto;
    }

    function conDato(valor) {
        return valor === null || valor === undefined ? tj.sin_dato : String(valor);
    }

    function fechaHora(valor) {
        if (!valor) {
            return tj.sin_dato;
        }
        return new Intl.DateTimeFormat('es-MX', { timeZone: zona, dateStyle: 'medium', timeStyle: 'short' }).format(new Date(valor));
    }

    function mensaje(contenedor, texto) {
        contenedor.querySelector('[data-mensaje]').textContent = texto;
        contenedor.querySelector('[data-mensaje]').hidden = false;
        contenedor.querySelector('[data-contenido]').hidden = true;
    }

    function listo(contenedor) {
        contenedor.querySelector('[data-mensaje]').hidden = true;
        contenedor.querySelector('[data-contenido]').hidden = false;
    }

    /** 404 o 401 en la ficha: no se revela nada del jugador (CA-GEN-003). */
    function noDisponible() {
        var aviso = document.getElementById('aviso-ficha');
        aviso.textContent = tj.no_disponible;
        aviso.classList.remove('d-none');
        document.getElementById('tarjeta-ficha').hidden = true;
        // d-none y no hidden: sesion.js quita hidden a los elementos por rol cuando llega la sesión.
        document.getElementById('acciones-del-entrenador').classList.add('d-none');
    }

    /** Devuelve la promesa de la carga: las pestañas de condición física (FRONT-R8c) esperan a conocer los equipos. */
    function cargarDatos() {
        var contenedor = panel('datos');
        return window.Api.solicitar('GET', ruta).then(function (respuesta) {
            var jugador = respuesta.datos;
            document.getElementById('titulo-ficha').textContent = jugador.apellidos + ', ' + jugador.nombres;
            ['apellidos', 'nombres', 'matricula', 'fecha_nacimiento'].forEach(function (campo) {
                poner(contenedor, campo, jugador[campo]);
            });
            poner(contenedor, 'estatus_academico', tj.estatus[jugador.estatus_academico]);
            poner(contenedor, 'estatus_deportivo', tj.estatus[jugador.estatus_deportivo]);

            var cuerpo = document.getElementById('equipos-del-jugador');
            cuerpo.textContent = '';
            if (jugador.equipos.length === 0) {
                var fila = cuerpo.insertRow();
                var celda = fila.insertCell();
                celda.colSpan = 3;
                celda.className = 'text-muted';
                celda.textContent = tj.sin_equipos;
            }
            jugador.equipos.forEach(function (equipo) {
                var fila = cuerpo.insertRow();
                fila.insertCell().textContent = equipo.nombre;
                fila.insertCell().textContent = equipo.categoria.nombre;
                fila.insertCell().textContent = tj.posiciones[equipo.posicion];
            });
            nombreDelJugador = jugador.nombres + ' ' + jugador.apellidos;
            equiposDelJugador = jugador.equipos;
            if (jugador.estatus_deportivo === 'baja' || jugador.estatus_academico === 'baja') {
                document.getElementById('boton-baja').classList.add('d-none');
            }
            listo(contenedor);
        }, function (error) {
            if (error.status === 404) {
                noDisponible();
                return;
            }
            mensaje(contenedor, tj.error_de_carga);
            window.Avisos.error(error);
        });
    }

    function cargarSituacionAcademica() {
        var contenedor = panel('academica');
        window.Api.solicitar('GET', ruta + '/situacion-academica').then(function (respuesta) {
            var situacion = respuesta.datos;
            poner(contenedor, 'periodo.nombre', situacion.periodo ? situacion.periodo.nombre : tj.sin_periodo);
            poner(contenedor, 'promedio', conDato(situacion.promedio));
            poner(contenedor, 'materias_reprobadas', String(situacion.materias_reprobadas));
            poner(contenedor, 'materias_sin_calificar', String(situacion.materias_sin_calificar));
            poner(contenedor, 'porcentaje_asistencia', conDato(situacion.porcentaje_asistencia));
            poner(contenedor, 'nivel_riesgo', situacion.nivel_riesgo ? tj.niveles[situacion.nivel_riesgo] : tj.sin_dato);
            poner(contenedor, 'dato_incompleto', situacion.dato_incompleto ? tj.si : tj.no);
            poner(contenedor, 'calculado_en', fechaHora(situacion.calculado_en));

            // materias solo llega a quien es docente del jugador (DD-48); si no llega, la tabla no se muestra.
            if (Array.isArray(situacion.materias)) {
                document.getElementById('bloque-materias').hidden = false;
                window.Tabla.crear(document.getElementById('tabla-materias'), {
                    datos: situacion.materias,
                    archivo: 'materias',
                    titulo: function () { return tj.materias_titulo + ' · ' + document.getElementById('titulo-ficha').textContent; },
                    columnas: [
                        { data: 'asignatura.clave' },
                        { data: 'asignatura.nombre' },
                        { data: 'calificacion', texto: conDato },
                        { data: 'criterio.calificacion_minima' },
                        { data: 'aprobada', texto: function (aprobada) { return aprobada === null ? tj.sin_dato : (aprobada ? tj.si : tj.no); } }
                    ]
                });
            }
            listo(contenedor);
        }, function (error) {
            if (error.status === 404) {
                noDisponible();
                return;
            }
            mensaje(contenedor, tj.error_de_carga);
            window.Avisos.error(error);
        });
    }

    function cargarAsistencia() {
        var contenedor = panel('asistencia');
        window.Api.solicitar('GET', ruta + '/asistencia-entrenamientos').then(function (respuesta) {
            var asistencia = respuesta.datos;
            poner(contenedor, 'porcentaje', conDato(asistencia.porcentaje));
            ['presentes', 'faltas', 'faltas_justificadas'].forEach(function (campo) {
                poner(contenedor, campo, String(asistencia[campo]));
            });
            listo(contenedor);
        }, function (error) {
            if (error.status === 404) {
                // Sin alcance de entrenador sobre el jugador (DA-20): la ficha sigue, la pestaña no tiene datos para él.
                mensaje(contenedor, tj.asistencia_no_disponible);
                return;
            }
            mensaje(contenedor, tj.error_de_carga);
            window.Avisos.error(error);
        });
    }

    function alAbrirPorPrimeraVez(boton, cargar) {
        var cargada = false;
        boton.addEventListener('shown.bs.tab', function () {
            if (!cargada) {
                cargada = true;
                cargar();
            }
        });
    }

    /*
     * Baja del jugador (FRONT-R6, entrenador): POST /jugadores/{id}/baja con motivo y fecha (HU-29, RN-23). Es definitiva
     * y la API no ofrece forma de revertirla, así que pide confirmación de peligro antes de enviar (CA-FOR-003).
     */
    var tarjetaBaja = document.getElementById('tarjeta-baja');
    var formularioBaja = document.getElementById('formulario-baja');
    var avisoBaja = document.getElementById('aviso-baja');
    var nombreDelJugador = '';

    function mostrarBaja(visible) {
        tarjetaBaja.hidden = !visible;
        formularioBaja.hidden = !visible;
    }

    document.getElementById('boton-baja').addEventListener('click', function () {
        window.Formularios.limpiar(formularioBaja);
        window.Formularios.ocultarAviso(avisoBaja);
        window.Formularios.recordarAbridor(tarjetaBaja);
        mostrarBaja(true);
        formularioBaja.elements.motivo.focus();
    });

    document.getElementById('cancelar-baja').addEventListener('click', function () {
        mostrarBaja(false);
        window.Formularios.devolverFoco(tarjetaBaja);
    });

    formularioBaja.addEventListener('submit', function (evento) {
        evento.preventDefault();
        var boton = formularioBaja.querySelector('button[type="submit"]');
        if (boton.disabled) {
            return;
        }
        window.Avisos.confirmar({
            titulo: window.Tabla.reemplazar(textos.plantel.baja_titulo, { nombre: nombreDelJugador }),
            texto: textos.plantel.baja_texto,
            boton: textos.plantel.baja_boton,
            peligro: true
        }).then(function (confirmado) {
            if (!confirmado) {
                return;
            }
            window.Formularios.limpiar(formularioBaja);
            window.Formularios.ocultarAviso(avisoBaja);
            window.Formularios.ocupar(boton);
            window.Api.solicitar('POST', ruta + '/baja', window.Formularios.datos(formularioBaja))
                .then(function () {
                    return window.Avisos.exito(textos.plantel.baja_registrada).then(function () {
                        window.location.reload();
                    });
                }, function (error) {
                    return window.Formularios.mostrarError(formularioBaja, avisoBaja, error);
                })
                .then(function () {
                    window.Formularios.liberar(boton);
                });
        });
    });

    /*
     * Alertas, disponibilidad y avisos de lesión (FRONT-R4, docente y entrenador). Solo se muestra lo que manda la API:
     * cada quien ve las alertas que le corresponden (DA-89, DA-90) y la nota de un aviso solo si la escribió o lo confirmó
     * (DD-58); para los demás llega nula y se dice que no es visible.
     */
    var te = textos.estatus;
    var equiposDelJugador = [];

    function nombreDeEquipo(equipoId) {
        var equipo = equiposDelJugador.find(function (candidato) { return candidato.equipo_id === equipoId; });
        return equipo ? equipo.nombre : tj.sin_dato;
    }

    function cargarAlertas() {
        var contenedor = panel('alertas');
        window.Api.solicitar('GET', ruta + '/alertas').then(function (respuesta) {
            var cuerpo = document.getElementById('alertas-del-jugador');
            cuerpo.textContent = '';
            if (respuesta.datos.length === 0) {
                var celda = cuerpo.insertRow().insertCell();
                celda.colSpan = 4;
                celda.className = 'text-muted';
                celda.textContent = te.sin_alertas;
            }
            respuesta.datos.forEach(function (alerta) {
                var fila = cuerpo.insertRow();
                fila.insertCell().textContent = window.Estatus.textoDeTipo(alerta.tipo);
                fila.insertCell().textContent = window.Estatus.textoDeCausa(alerta.causa);
                fila.insertCell().textContent = alerta.equipo_id ? nombreDeEquipo(alerta.equipo_id) : tj.sin_dato;
                fila.insertCell().textContent = fechaHora(alerta.activada_en);
            });
            listo(contenedor);
        }, function (error) {
            if (error.status === 404) {
                // Un jugador en baja o fuera de alcance no tiene alertas visibles (RN-23).
                mensaje(contenedor, te.alertas_no_disponibles);
                return;
            }
            mensaje(contenedor, tj.error_de_carga);
            window.Avisos.error(error);
        });
    }

    function cargarDisponibilidad() {
        var contenedor = panel('disponibilidad');
        window.Api.solicitar('GET', ruta + '/estado-disponibilidad').then(function (respuesta) {
            var estado = respuesta.datos;
            poner(contenedor, 'estado', te.estados[estado.estado]);
            poner(contenedor, 'fecha_estimada_regreso', conDato(estado.fecha_estimada_regreso));
            poner(contenedor, 'vigente_desde', fechaHora(estado.vigente_desde));
            poner(contenedor, 'es_implicito', estado.es_implicito ? te.es_implicito : te.registrado);
            poner(contenedor, 'requiere_actualizacion', estado.requiere_actualizacion ? tj.si : tj.no);
            // Cambiar el estado o dar de alta solo procede si no es apto (409 sin_lesion_vigente); la API decide el resto.
            cambiosDeEstado.classList.toggle('d-none', estado.estado === 'apto');
            if (estado.estado !== 'apto') {
                formularioEstado.elements.estado.value = estado.estado;
                formularioEstado.elements.fecha_estimada_regreso.value = estado.fecha_estimada_regreso || '';
            }
            disponibilidadCargada = true;
            listo(contenedor);
            if (historialDeEstados) {
                historialDeEstados.recargar();
            } else {
                historialDeEstados = historialDeSalud('tabla-historial-estados', '/historial/estados-disponibilidad', 'historial-del-estado-oficial');
            }
        }, function (error) {
            mensaje(contenedor, error.status === 404 ? tj.no_disponible : tj.error_de_carga);
            if (error.status !== 404) {
                window.Avisos.error(error);
            }
        });
    }

    var tablaDeAvisos = null;
    var formularioAviso = document.getElementById('formulario-aviso');
    var avisoDeLesion = document.getElementById('aviso-de-lesion');

    /** La columna de acciones (FRONT-R8b) solo se ve si el usuario es entrenador: se espera a la sesión antes de crear la tabla. */
    function prepararAvisos() {
        window.Sesion.usuario.then(function (usuario) {
            esEntrenador = usuario.roles.indexOf('entrenador') !== -1;
        }, function () {
            esEntrenador = false;
        }).then(function () {
            tablaDeAvisos = window.Tabla.crear(document.getElementById('tabla-avisos'), {
                ruta: ruta + '/avisos-lesion',
                archivo: 'avisos-de-lesion',
                titulo: function () { return document.getElementById('titulo-ficha').textContent; },
                descargas: false,
                columnas: [
                    { data: 'fecha_aviso' },
                    { data: 'estado', texto: function (estado) { return te.estados_de_aviso[estado] || estado; } },
                    { data: 'reportado_por_jugador', texto: function (valor) { return valor ? tj.si : tj.no; } },
                    { data: 'nota', texto: function (nota) { return nota === null ? te.nota_no_visible : nota; } },
                    { data: 'es_propio', texto: function (valor) { return valor ? tj.si : tj.no; } },
                    { data: 'id', clase: 'no-exportar', visible: esEntrenador, html: botonesDeAviso }
                ]
            });
            historialDeAvisos = historialDeSalud('tabla-historial-avisos', '/historial/avisos-lesion', 'historial-de-avisos-de-lesion');
        });
    }

    formularioAviso.addEventListener('submit', function (evento) {
        evento.preventDefault();
        var boton = formularioAviso.querySelector('button[type="submit"]');
        if (boton.disabled) {
            return;
        }
        window.Formularios.limpiar(formularioAviso);
        window.Formularios.ocultarAviso(avisoDeLesion);
        window.Formularios.ocupar(boton);
        window.Api.solicitar('POST', ruta + '/avisos-lesion', window.Formularios.datos(formularioAviso))
            .then(function () {
                formularioAviso.reset();
                window.Avisos.aviso(te.aviso_creado);
                if (tablaDeAvisos) {
                    tablaDeAvisos.recargar();
                }
                if (historialDeAvisos) {
                    historialDeAvisos.recargar();
                }
            }, function (error) {
                return window.Formularios.mostrarError(formularioAviso, avisoDeLesion, error);
            })
            .then(function () {
                window.Formularios.liberar(boton);
            });
    });

    /*
     * Salud (FRONT-R8b, entrenador): confirmar o descartar un aviso pendiente (HU-20, HU-30), cambiar el estado oficial o
     * dar de alta (solo su registrante: 403 no_es_registrante, RN-16), y las lesiones que el usuario registró, con su
     * detalle y su corrección (RN-15). Cada envío pide confirmación (CA-FOR-003). Los tres historiales de salud (HU-26) van
     * en su pestaña y, como toda tabla de salud, sin descargas (DAF-16).
     */
    var esEntrenador = false;
    var avisoElegido = null;
    var lesionElegida = null;
    var disponibilidadCargada = false;
    var historialDeAvisos = null;
    var historialDeEstados = null;
    var historialDeLesiones = null;
    var tablaDeLesiones = null;
    var cambiosDeEstado = document.getElementById('cambios-de-estado');
    var formularioEstado = document.getElementById('formulario-estado');
    var formularioAlta = document.getElementById('formulario-alta');
    var formularioConfirmar = document.getElementById('formulario-confirmar-aviso');
    var formularioDescartar = document.getElementById('formulario-descartar-aviso');
    var formularioLesion = document.getElementById('formulario-lesion');
    var tarjetaLesion = document.getElementById('tarjeta-lesion');
    var camposDelDetalle = ['tipo', 'zona', 'causa', 'fecha_estimada_regreso', 'nota'];

    function textoDeValorDeSalud(campo, valor) {
        if (valor === null || valor === undefined) {
            return tj.sin_dato;
        }
        if (campo === 'estado') {
            return te.estados[valor] || te.estados_de_aviso[valor] || String(valor);
        }
        if (campo === 'causa') {
            return te.causas[valor] || String(valor);
        }
        if (campo === 'reportado_por_jugador') {
            return valor ? tj.si : tj.no;
        }
        if (campo === 'vigente_desde' || campo === 'vigente_hasta') {
            return fechaHora(valor);
        }
        return String(valor);
    }

    /** Como el historial académico: al crear, los valores; al corregir, solo lo que cambió, «campo: antes → después». */
    function textoDeCambiosDeSalud(datosNuevos, entrada) {
        var antes = entrada.datos_anteriores || {};
        var despues = datosNuevos || {};
        var campos = Object.keys(Object.assign({}, antes, despues)).filter(function (campo) {
            return campo !== 'id' && !/_id$/.test(campo);
        });
        return campos.map(function (campo) {
            var nombre = te.campos_historial[campo] || campo;
            if (entrada.datos_anteriores && datosNuevos) {
                if (JSON.stringify(antes[campo]) === JSON.stringify(despues[campo])) {
                    return null;
                }
                return nombre + ': ' + textoDeValorDeSalud(campo, antes[campo]) + ' → ' + textoDeValorDeSalud(campo, despues[campo]);
            }
            return nombre + ': ' + textoDeValorDeSalud(campo, datosNuevos ? despues[campo] : antes[campo]);
        }).filter(function (parte) { return parte !== null; }).join('; ');
    }

    function historialDeSalud(tabla, sufijo, archivo) {
        return window.Tabla.crear(document.getElementById(tabla), {
            ruta: ruta + sufijo,
            archivo: archivo,
            titulo: function () { return document.getElementById('titulo-ficha').textContent; },
            descargas: false,
            columnas: [
                { data: 'ocurrido_en', texto: fechaHora },
                { data: 'operacion', texto: function (operacion) { return ta.operaciones[operacion] || operacion; } },
                { data: 'datos_nuevos', texto: textoDeCambiosDeSalud },
                { data: 'motivo', texto: conDato }
            ]
        });
    }

    /** Tras un cambio de salud se recarga lo que ya estaba a la vista: el estado oficial, las lesiones y sus historiales. */
    function refrescarSalud() {
        if (disponibilidadCargada) {
            cargarDisponibilidad();
        }
        [tablaDeAvisos, historialDeAvisos, tablaDeLesiones, historialDeLesiones].forEach(function (tabla) {
            if (tabla) {
                tabla.recargar();
            }
        });
    }

    function botonesDeAviso(id, aviso) {
        if (!esEntrenador || aviso.estado !== 'pendiente') {
            return '';
        }
        return '<button type="button" class="btn btn-sm btn-outline-primary me-1" data-accion="confirmar">' + window.Tabla.escapar(te.confirmar) + '</button>' +
            '<button type="button" class="btn btn-sm btn-outline-danger" data-accion="descartar">' + window.Tabla.escapar(te.descartar) + '</button>';
    }

    /** Con apto, el contrato prohíbe el detalle de la lesión y la nota (DD-57): se deshabilitan y Formularios.datos no los envía. */
    function ajustarConfirmacion() {
        var apto = formularioConfirmar.elements.estado.value === 'apto';
        camposDelDetalle.forEach(function (campo) {
            formularioConfirmar.elements[campo].disabled = apto;
        });
        document.getElementById('detalle-de-confirmacion').hidden = apto;
    }

    function abrirTarjeta(id, formulario) {
        window.Formularios.recordarAbridor(document.getElementById(id));
        ['tarjeta-confirmar-aviso', 'tarjeta-descartar-aviso'].forEach(function (otra) {
            document.getElementById(otra).hidden = otra !== id;
        });
        formulario.reset();
        window.Formularios.limpiar(formulario);
        window.Formularios.ocultarAviso(document.getElementById(id.replace('tarjeta-', 'aviso-')));
        document.getElementById(id).scrollIntoView({ block: 'nearest' });
    }

    formularioConfirmar.elements.estado.addEventListener('change', ajustarConfirmacion);

    document.getElementById('tabla-avisos').addEventListener('click', function (evento) {
        var boton = evento.target.closest('button[data-accion]');
        if (!boton || !tablaDeAvisos) {
            return;
        }
        avisoElegido = tablaDeAvisos.dt.row(boton.closest('tr')).data();
        if (boton.dataset.accion === 'confirmar') {
            abrirTarjeta('tarjeta-confirmar-aviso', formularioConfirmar);
            ajustarConfirmacion();
            formularioConfirmar.elements.estado.focus();
        } else {
            abrirTarjeta('tarjeta-descartar-aviso', formularioDescartar);
            formularioDescartar.elements.nota_descarte.focus();
        }
    });

    document.querySelectorAll('[data-cerrar]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            var tarjeta = document.getElementById(boton.dataset.cerrar);
            tarjeta.hidden = true;
            window.Formularios.devolverFoco(tarjeta);
        });
    });

    formularioConfirmar.addEventListener('submit', function (evento) {
        evento.preventDefault();
        var boton = formularioConfirmar.querySelector('button[type="submit"]');
        var aviso = document.getElementById('aviso-confirmar-aviso');
        if (boton.disabled || !avisoElegido) {
            return;
        }
        var datos = window.Formularios.datos(formularioConfirmar);
        window.Avisos.confirmar({
            titulo: te.confirmar_aviso_titulo,
            texto: te.confirmar_aviso_texto,
            boton: te.confirmar_aviso_boton
        }).then(function (confirmado) {
            if (!confirmado) {
                return;
            }
            window.Formularios.limpiar(formularioConfirmar);
            window.Formularios.ocultarAviso(aviso);
            window.Formularios.ocupar(boton);
            window.Api.solicitar('POST', '/avisos-lesion/' + encodeURIComponent(avisoElegido.id) + '/confirmacion', datos)
                .then(function () {
                    document.getElementById('tarjeta-confirmar-aviso').hidden = true;
                    window.Formularios.devolverFoco(document.getElementById('tarjeta-confirmar-aviso'));
                    window.Avisos.aviso(te.aviso_confirmado);
                    refrescarSalud();
                }, function (error) {
                    return window.Formularios.mostrarError(formularioConfirmar, aviso, error);
                })
                .then(function () {
                    window.Formularios.liberar(boton);
                });
        });
    });

    formularioDescartar.addEventListener('submit', function (evento) {
        evento.preventDefault();
        var boton = formularioDescartar.querySelector('button[type="submit"]');
        var aviso = document.getElementById('aviso-descartar-aviso');
        if (boton.disabled || !avisoElegido) {
            return;
        }
        var datos = window.Formularios.datos(formularioDescartar);
        window.Avisos.confirmar({
            titulo: window.Tabla.reemplazar(te.descartar_titulo, { fecha: avisoElegido.fecha_aviso }),
            texto: te.descartar_texto,
            boton: te.descartar_boton,
            peligro: true
        }).then(function (confirmado) {
            if (!confirmado) {
                return;
            }
            window.Formularios.limpiar(formularioDescartar);
            window.Formularios.ocultarAviso(aviso);
            window.Formularios.ocupar(boton);
            window.Api.solicitar('POST', '/avisos-lesion/' + encodeURIComponent(avisoElegido.id) + '/descarte', datos)
                .then(function () {
                    document.getElementById('tarjeta-descartar-aviso').hidden = true;
                    window.Formularios.devolverFoco(document.getElementById('tarjeta-descartar-aviso'));
                    window.Avisos.aviso(te.aviso_descartado);
                    refrescarSalud();
                }, function (error) {
                    return window.Formularios.mostrarError(formularioDescartar, aviso, error);
                })
                .then(function () {
                    window.Formularios.liberar(boton);
                });
        });
    });

    formularioEstado.addEventListener('submit', function (evento) {
        evento.preventDefault();
        var boton = formularioEstado.querySelector('button[type="submit"]');
        var aviso = document.getElementById('aviso-estado');
        if (boton.disabled) {
            return;
        }
        var datos = window.Formularios.datos(formularioEstado);
        window.Avisos.confirmar({
            titulo: window.Tabla.reemplazar(te.cambiar_estado_titulo, { estado: te.estados[datos.estado] || datos.estado }),
            texto: te.cambiar_estado_texto,
            boton: te.cambiar_estado_boton
        }).then(function (confirmado) {
            if (!confirmado) {
                return;
            }
            window.Formularios.limpiar(formularioEstado);
            window.Formularios.ocultarAviso(aviso);
            window.Formularios.ocupar(boton);
            window.Api.solicitar('PATCH', ruta + '/estado-disponibilidad', datos)
                .then(function () {
                    window.Avisos.aviso(te.estado_cambiado);
                    refrescarSalud();
                }, function (error) {
                    return window.Formularios.mostrarError(formularioEstado, aviso, error);
                })
                .then(function () {
                    window.Formularios.liberar(boton);
                });
        });
    });

    formularioAlta.addEventListener('submit', function (evento) {
        evento.preventDefault();
        var boton = formularioAlta.querySelector('button[type="submit"]');
        var aviso = document.getElementById('aviso-alta');
        if (boton.disabled) {
            return;
        }
        var datos = window.Formularios.datos(formularioAlta);
        window.Avisos.confirmar({
            titulo: te.alta_titulo,
            texto: te.alta_texto,
            boton: te.alta_boton
        }).then(function (confirmado) {
            if (!confirmado) {
                return;
            }
            window.Formularios.limpiar(formularioAlta);
            window.Formularios.ocultarAviso(aviso);
            window.Formularios.ocupar(boton);
            window.Api.solicitar('POST', ruta + '/estado-disponibilidad/alta', datos)
                .then(function () {
                    formularioAlta.reset();
                    window.Avisos.aviso(te.alta_registrada);
                    refrescarSalud();
                }, function (error) {
                    return window.Formularios.mostrarError(formularioAlta, aviso, error);
                })
                .then(function () {
                    window.Formularios.liberar(boton);
                });
        });
    });

    function pintarLesion(lesion) {
        var datos = document.getElementById('datos-lesion');
        ['tipo', 'zona', 'fecha_inicio', 'fecha_estimada_regreso'].forEach(function (campo) {
            poner(datos, campo, lesion[campo]);
        });
        poner(datos, 'causa', te.causas[lesion.causa] || lesion.causa);
        poner(datos, 'fecha_alta', conDato(lesion.fecha_alta));
        poner(datos, 'nota', lesion.nota === null ? te.sin_nota : lesion.nota);
        poner(datos, 'actualizado_en', fechaHora(lesion.actualizado_en));
        formularioLesion.elements.tipo.value = lesion.tipo;
        formularioLesion.elements.zona.value = lesion.zona;
        formularioLesion.elements.causa.value = lesion.causa;
        formularioLesion.elements.nota.value = lesion.nota || '';
    }

    function verLesion(id) {
        lesionElegida = id;
        window.Formularios.recordarAbridor(tarjetaLesion);
        window.Formularios.limpiar(formularioLesion);
        window.Formularios.ocultarAviso(document.getElementById('aviso-correccion-lesion'));
        window.Api.solicitar('GET', '/lesiones/' + encodeURIComponent(id)).then(function (respuesta) {
            pintarLesion(respuesta.datos);
            tarjetaLesion.hidden = false;
            tarjetaLesion.scrollIntoView({ block: 'nearest' });
        }, function (error) {
            tarjetaLesion.hidden = true;
            window.Avisos.error(error.status === 404 ? te.lesion_no_disponible : error);
        });
    }

    function prepararLesiones() {
        tablaDeLesiones = window.Tabla.crear(document.getElementById('tabla-lesiones'), {
            ruta: ruta + '/lesiones',
            archivo: 'lesiones',
            titulo: function () { return document.getElementById('titulo-ficha').textContent; },
            descargas: false,
            columnas: [
                { data: 'tipo' },
                { data: 'zona' },
                { data: 'causa', texto: function (causa) { return te.causas[causa] || causa; } },
                { data: 'fecha_inicio' },
                { data: 'fecha_estimada_regreso' },
                { data: 'fecha_alta', texto: conDato },
                {
                    data: 'id',
                    clase: 'no-exportar',
                    html: function () {
                        return '<button type="button" class="btn btn-sm btn-outline-secondary boton-ver-lesion">' + window.Tabla.escapar(te.ver) + '</button>';
                    }
                }
            ]
        });
        historialDeLesiones = historialDeSalud('tabla-historial-lesiones', '/historial/lesiones', 'historial-de-lesiones');
    }

    document.getElementById('tabla-lesiones').addEventListener('click', function (evento) {
        var boton = evento.target.closest('.boton-ver-lesion');
        if (boton && tablaDeLesiones) {
            verLesion(tablaDeLesiones.dt.row(boton.closest('tr')).data().id);
        }
    });

    formularioLesion.addEventListener('submit', function (evento) {
        evento.preventDefault();
        var boton = formularioLesion.querySelector('button[type="submit"]');
        var aviso = document.getElementById('aviso-correccion-lesion');
        if (boton.disabled || !lesionElegida) {
            return;
        }
        var datos = window.Formularios.datos(formularioLesion);
        window.Avisos.confirmar({
            titulo: te.corregir_lesion_titulo,
            texto: te.corregir_lesion_texto,
            boton: te.corregir_lesion_boton
        }).then(function (confirmado) {
            if (!confirmado) {
                return;
            }
            window.Formularios.limpiar(formularioLesion);
            window.Formularios.ocultarAviso(aviso);
            window.Formularios.ocupar(boton);
            window.Api.solicitar('PATCH', '/lesiones/' + encodeURIComponent(lesionElegida), datos)
                .then(function (respuesta) {
                    pintarLesion(respuesta.datos);
                    window.Avisos.aviso(te.lesion_corregida);
                    refrescarSalud();
                }, function (error) {
                    return window.Formularios.mostrarError(formularioLesion, aviso, error);
                })
                .then(function () {
                    window.Formularios.liberar(boton);
                });
        });
    });

    /*
     * Condición física (FRONT-R8c, entrenador): las mediciones (HU-17) y pruebas físicas (HU-18) que registró el usuario,
     * la vista de un periodo y sus historiales (HU-26), todo con descarga. El equipo se elige entre los del jugador que ve
     * el entrenador (GET /jugadores/{id}) y el tipo, entre los de GET /tipos-prueba. Registrar lo que ya está en el periodo
     * responde 409: se ofrece corregirlo, con motivo (docs/convenciones-api.md §4.1). Los decimales llegan y se muestran
     * como texto (DAF-13).
     */
    var tc = textos.condicion;
    var formularioMedicion = document.getElementById('formulario-medicion');
    var avisoMedicion = document.getElementById('aviso-medicion');
    var formularioPrueba = document.getElementById('formulario-prueba');
    var avisoPrueba = document.getElementById('aviso-prueba');
    var filtrosPruebas = document.getElementById('filtros-pruebas');
    var formularioPeriodo = document.getElementById('formulario-periodo');
    var camposOcultosDelHistorial = ['id', 'jugador_id', 'registrado_por'];
    var tiposDePrueba = {};
    var tablaDeMediciones = null;
    var historialDeMediciones = null;
    var tablaDePruebas = null;
    var historialDePruebas = null;
    var tablaDelPeriodo = null;
    var periodoMostrado = '';
    // El tipo de prueba del filtro aplicado (FRONT-AUDITORIA, AF-06): la tabla y «Descargar todo» usan este, no el elegido sin aplicar.
    var tipoDePruebaAplicado = '';

    /** Con un solo equipo queda ya elegido, también después de limpiar el formulario (defaultSelected). */
    function opcionesDeEquipo(select) {
        equiposDelJugador.forEach(function (equipo) {
            var opcion = new Option(equipo.nombre, equipo.equipo_id);
            opcion.defaultSelected = equiposDelJugador.length === 1;
            opcion.selected = opcion.defaultSelected;
            select.add(opcion);
        });
    }

    function nombreDeTipo(id) {
        return tiposDePrueba[id] ? tiposDePrueba[id].nombre : tc.tipo_no_disponible;
    }

    function conUnidad(resultado, tipoId) {
        return tiposDePrueba[tipoId] ? resultado + ' ' + tiposDePrueba[tipoId].unidad : resultado;
    }

    function textoDeValorFisico(campo, valor) {
        if (valor === null || valor === undefined) {
            return tj.sin_dato;
        }
        if (campo === 'equipo_id') {
            return nombreDeEquipo(valor);
        }
        if (campo === 'tipo_prueba_id') {
            return nombreDeTipo(valor);
        }
        return String(valor);
    }

    /** Como los otros historiales, «campo: antes → después», con el equipo y el tipo por su nombre. */
    function textoDeCambiosFisicos(datosNuevos, entrada) {
        var antes = entrada.datos_anteriores || {};
        var despues = datosNuevos || {};
        var campos = Object.keys(Object.assign({}, antes, despues)).filter(function (campo) {
            return camposOcultosDelHistorial.indexOf(campo) === -1;
        });
        return campos.map(function (campo) {
            var nombre = tc.campos_historial[campo] || campo;
            if (entrada.datos_anteriores && datosNuevos) {
                if (JSON.stringify(antes[campo]) === JSON.stringify(despues[campo])) {
                    return null;
                }
                return nombre + ': ' + textoDeValorFisico(campo, antes[campo]) + ' → ' + textoDeValorFisico(campo, despues[campo]);
            }
            return nombre + ': ' + textoDeValorFisico(campo, datosNuevos ? despues[campo] : antes[campo]);
        }).filter(function (parte) { return parte !== null; }).join('; ');
    }

    function historialFisico(tabla, sufijo, archivo) {
        return window.Tabla.crear(document.getElementById(tabla), {
            ruta: ruta + sufijo,
            archivo: archivo,
            titulo: function () { return document.getElementById('titulo-ficha').textContent; },
            columnas: [
                { data: 'ocurrido_en', texto: fechaHora },
                { data: 'operacion', texto: function (operacion) { return ta.operaciones[operacion] || operacion; } },
                { data: 'datos_nuevos', texto: textoDeCambiosFisicos },
                { data: 'motivo', texto: conDato }
            ]
        });
    }

    /**
     * El primer POST va sin es_correccion. Si la API responde 409 con el código de «ya registrada en el periodo», se ofrece
     * corregir y se pide el motivo; aceptado, se reenvía el mismo cuerpo con es_correccion y motivo. El botón sigue ocupado
     * hasta la última respuesta, para no registrar dos veces (DA-64).
     */
    function registrarConCorreccion(formulario, aviso, sufijo, mensajes, alGuardar) {
        var boton = formulario.querySelector('button[type="submit"]');
        if (boton.disabled) {
            return;
        }
        var datos = window.Formularios.datos(formulario);
        window.Formularios.limpiar(formulario);
        window.Formularios.ocultarAviso(aviso);
        window.Formularios.ocupar(boton);

        function guardado(texto) {
            return function () {
                formulario.reset();
                window.Avisos.aviso(texto);
                alGuardar();
            };
        }

        window.Api.solicitar('POST', ruta + sufijo, datos)
            .then(guardado(mensajes.registrada), function (error) {
                if (error.status !== 409 || error.codigo !== mensajes.codigo) {
                    return window.Formularios.mostrarError(formulario, aviso, error);
                }
                return window.Avisos.confirmar({ titulo: mensajes.titulo, texto: tc.corregir_texto, boton: tc.corregir_boton, motivo: true }).then(function (motivo) {
                    if (motivo === null) {
                        return null;
                    }
                    return window.Api.solicitar('POST', ruta + sufijo, Object.assign({}, datos, { es_correccion: true, motivo: motivo }))
                        .then(guardado(mensajes.corregida), function (errorDeCorreccion) {
                            return window.Formularios.mostrarError(formulario, aviso, errorDeCorreccion);
                        });
                });
            })
            .then(function () {
                window.Formularios.liberar(boton);
            });
    }

    formularioMedicion.addEventListener('submit', function (evento) {
        evento.preventDefault();
        registrarConCorreccion(formularioMedicion, avisoMedicion, '/mediciones', {
            codigo: 'medicion_ya_registrada',
            titulo: tc.corregir_medicion_titulo,
            registrada: tc.medicion_registrada,
            corregida: tc.medicion_corregida
        }, function () {
            [tablaDeMediciones, historialDeMediciones].forEach(function (tabla) {
                if (tabla) {
                    tabla.recargar();
                }
            });
        });
    });

    formularioPrueba.addEventListener('submit', function (evento) {
        evento.preventDefault();
        registrarConCorreccion(formularioPrueba, avisoPrueba, '/pruebas-fisicas', {
            codigo: 'prueba_ya_registrada',
            titulo: tc.corregir_prueba_titulo,
            registrada: tc.prueba_registrada,
            corregida: tc.prueba_corregida
        }, function () {
            [tablaDePruebas, historialDePruebas].forEach(function (tabla) {
                if (tabla) {
                    tabla.recargar();
                }
            });
            if (periodoMostrado !== '') {
                cargarPeriodo(periodoMostrado);
            }
        });
    });

    filtrosPruebas.addEventListener('submit', function (evento) {
        evento.preventDefault();
        tipoDePruebaAplicado = filtrosPruebas.elements['filtro[tipo_prueba_id]'].value;
        if (tablaDePruebas) {
            tablaDePruebas.recargar();
        }
    });

    function cargarPeriodo(periodo) {
        var boton = formularioPeriodo.querySelector('button[type="submit"]');
        window.Formularios.ocupar(boton);
        window.Api.solicitar('GET', ruta + '/pruebas-fisicas?' + new URLSearchParams({ 'filtro[periodo]': periodo }))
            .then(function (respuesta) {
                periodoMostrado = periodo;
                tablaDelPeriodo.dt.clear().rows.add(respuesta.datos).draw();
            }, function (error) {
                window.Avisos.error(error);
            })
            .then(function () {
                window.Formularios.liberar(boton);
            });
    }

    formularioPeriodo.addEventListener('submit', function (evento) {
        evento.preventDefault();
        var periodo = formularioPeriodo.elements['filtro[periodo]'].value;
        if (!tablaDelPeriodo || periodo === '') {
            formularioPeriodo.elements['filtro[periodo]'].focus();
            return;
        }
        cargarPeriodo(periodo);
    });

    function prepararMediciones() {
        datosDelJugador.then(function () {
            opcionesDeEquipo(formularioMedicion.elements.equipo_id);
            tablaDeMediciones = window.Tabla.crear(document.getElementById('tabla-mediciones'), {
                ruta: ruta + '/mediciones',
                archivo: 'mediciones',
                titulo: function () { return document.getElementById('titulo-ficha').textContent; },
                columnas: [
                    { data: 'periodo' },
                    { data: 'fecha' },
                    { data: 'peso_kg' },
                    { data: 'estatura_cm' },
                    { data: 'imc' },
                    { data: 'equipo_id', texto: nombreDeEquipo }
                ]
            });
        });
        historialDeMediciones = historialFisico('tabla-historial-mediciones', '/historial/mediciones', 'historial-de-mediciones');
    }

    /** Las tablas de pruebas esperan a los tipos, para mostrar su nombre y su unidad. */
    function prepararPruebas() {
        var tipos = window.Api.solicitar('GET', '/tipos-prueba').then(function (respuesta) {
            respuesta.datos.forEach(function (tipo) {
                tiposDePrueba[tipo.id] = tipo;
                formularioPrueba.elements.tipo_prueba_id.add(new Option(tipo.nombre + ' (' + tipo.unidad + ')', tipo.id));
                filtrosPruebas.elements['filtro[tipo_prueba_id]'].add(new Option(tipo.nombre, tipo.id));
            });
        }, function (error) {
            window.Avisos.error(error);
        });
        datosDelJugador.then(function () {
            opcionesDeEquipo(formularioPrueba.elements.equipo_id);
            return tipos;
        }).then(function () {
            tablaDePruebas = window.Tabla.crear(document.getElementById('tabla-pruebas'), {
                ruta: ruta + '/pruebas-fisicas',
                archivo: 'pruebas-fisicas',
                titulo: function () { return document.getElementById('titulo-ficha').textContent; },
                filtros: function () {
                    return { 'filtro[tipo_prueba_id]': tipoDePruebaAplicado };
                },
                columnas: [
                    { data: 'periodo' },
                    { data: 'fecha' },
                    { data: 'tipo_prueba_id', texto: nombreDeTipo },
                    { data: 'resultado', texto: function (resultado, prueba) { return conUnidad(resultado, prueba.tipo_prueba_id); } },
                    { data: 'equipo_id', texto: nombreDeEquipo }
                ]
            });
            tablaDelPeriodo = window.Tabla.crear(document.getElementById('tabla-periodo'), {
                datos: [],
                archivo: 'pruebas-del-periodo',
                titulo: function () { return document.getElementById('titulo-ficha').textContent + ' · ' + periodoMostrado; },
                columnas: [
                    { data: 'tipo_prueba_id', texto: nombreDeTipo },
                    { data: 'prueba', texto: function (prueba) {
                        return prueba === null ? tj.sin_dato : conUnidad(prueba.resultado, prueba.tipo_prueba_id);
                    } },
                    { data: 'prueba', texto: function (prueba) {
                        return prueba === null ? tj.sin_dato : prueba.fecha;
                    } }
                ]
            });
        });
        historialDePruebas = historialFisico('tabla-historial-pruebas', '/historial/pruebas-fisicas', 'historial-de-pruebas-fisicas');
    }

    /*
     * Historial académico (FRONT-R5b, docente): GET /jugadores/{id}/historial/calificaciones y /historial/asistencias-clase
     * (HU-26). La API solo entrega los cambios de las materias del docente (DD-48). datos_anteriores y datos_nuevos son la
     * fila completa (DD-39): al crear solo hay nuevos, al eliminar solo anteriores, y al corregir se muestran los campos
     * que cambiaron, como «campo: antes → después». Los identificadores (*_id) no se muestran: no dicen nada a quien lee.
     */
    var ta = textos.academico;

    function textoDeValorHistorico(campo, valor) {
        if (valor === null || valor === undefined) {
            return tj.sin_dato;
        }
        if (campo === 'estado') {
            return ta.estados[valor] || String(valor);
        }
        if (campo === 'tipo') {
            return ta.tipos[valor] || String(valor);
        }
        return String(valor);
    }

    function textoDeCambios(datosNuevos, entrada) {
        var antes = entrada.datos_anteriores || {};
        var despues = datosNuevos || {};
        var campos = Object.keys(Object.assign({}, antes, despues)).filter(function (campo) {
            return campo !== 'id' && !/_id$/.test(campo);
        });
        return campos.map(function (campo) {
            var nombre = ta.campos_historial[campo] || campo;
            if (entrada.datos_anteriores && datosNuevos) {
                if (JSON.stringify(antes[campo]) === JSON.stringify(despues[campo])) {
                    return null;
                }
                return nombre + ': ' + textoDeValorHistorico(campo, antes[campo]) + ' → ' + textoDeValorHistorico(campo, despues[campo]);
            }
            return nombre + ': ' + textoDeValorHistorico(campo, datosNuevos ? despues[campo] : antes[campo]);
        }).filter(function (parte) { return parte !== null; }).join('; ');
    }

    function prepararHistorial() {
        [['tabla-historial-calificaciones', '/historial/calificaciones', 'historial-de-calificaciones'],
            ['tabla-historial-asistencias', '/historial/asistencias-clase', 'historial-de-asistencia-a-clase']].forEach(function (tabla) {
            window.Tabla.crear(document.getElementById(tabla[0]), {
                ruta: ruta + tabla[1],
                archivo: tabla[2],
                titulo: function () { return document.getElementById('titulo-ficha').textContent; },
                columnas: [
                    { data: 'ocurrido_en', texto: fechaHora },
                    { data: 'operacion', texto: function (operacion) { return ta.operaciones[operacion] || operacion; } },
                    { data: 'autor', texto: function (autor) { return autor === null ? ta.sin_autor : conDato(autor.nombre); } },
                    { data: 'datos_nuevos', texto: textoDeCambios },
                    { data: 'motivo', texto: conDato }
                ]
            });
        });
    }

    /*
     * Gráficos (FRONT-R9, docente y entrenador): GET /jugadores/{id}/graficos (HU-25, DA-105). La API omite el campo que el
     * usuario no puede ver, y su bloque no se muestra; quien tiene los dos roles ve los de cada uno. Las series llegan ya
     * calculadas: aquí solo se dibujan (comun/graficas.js).
     */
    var tg = textos.graficas;

    function nombreDeMateria(serieDeMateria) {
        return serieDeMateria.asignatura.clave + ' ' + serieDeMateria.asignatura.nombre;
    }

    function cargarGraficos() {
        var contenedor = panel('graficos');
        window.Api.solicitar('GET', ruta + '/graficos').then(function (respuesta) {
            var graficos = respuesta.datos;
            listo(contenedor);

            function bloque(campo) {
                return contenedor.querySelector('[data-campo="' + campo + '"]');
            }

            function sola(campo, datos, tipo, eje, alto) {
                var elemento = bloque(campo);
                if (!datos) {
                    window.Graficas.ocultar(elemento);
                    return;
                }
                window.Graficas.dibujar(elemento, {
                    tipo: tipo,
                    eje: eje,
                    alto: alto,
                    series: [{ nombre: elemento.querySelector('.card-title').textContent, datos: datos }]
                });
            }

            function porMateria(campo, materias, tipo, eje) {
                if (!Array.isArray(materias)) {
                    window.Graficas.ocultar(bloque(campo));
                    return;
                }
                window.Graficas.dibujar(bloque(campo), {
                    tipo: tipo,
                    eje: eje,
                    series: materias.map(function (materia) { return { nombre: nombreDeMateria(materia), datos: materia.serie }; })
                });
            }

            var mediciones = graficos.mediciones || {};
            sola('rendimiento_partidos', graficos.rendimiento_partidos, 'line', 'fecha');
            sola('asistencia_entrenamientos', graficos.asistencia_entrenamientos, 'bar', 'mes');
            sola('mediciones.peso_kg', mediciones.peso_kg, 'line', 'mes', 200);
            sola('mediciones.estatura_cm', mediciones.estatura_cm, 'line', 'mes', 200);
            sola('mediciones.imc', mediciones.imc, 'line', 'mes', 200);
            sola('resumen_academico', graficos.resumen_academico, 'bar', 'periodo');
            porMateria('calificaciones', graficos.calificaciones, 'line', 'fecha');
            porMateria('asistencia_clases', graficos.asistencia_clases, 'bar', 'mes');
        }, function (error) {
            if (error.status === 404) {
                mensaje(contenedor, tg.no_disponible);
                return;
            }
            mensaje(contenedor, tj.error_de_carga);
            window.Avisos.error(error);
        });
    }

    /*
     * Vista para convocar (FRONT-R7c, entrenador): GET /jugadores/{id}/vista-para-convocar (HU-24), con la disponibilidad y
     * las cinco dimensiones (comun/convocar.js). El equipo del rendimiento se elige entre los del jugador que ve el
     * entrenador (filtro[equipo_id]); sin elegir, la API usa el de su evaluación más reciente (DA-119).
     */
    var formularioVistaConvocar = document.getElementById('formulario-vista-convocar');

    function cargarVistaParaConvocar() {
        var contenedor = panel('convocar');
        var equipo = formularioVistaConvocar.elements['filtro[equipo_id]'].value;
        var consulta = equipo === '' ? '' : '?' + new URLSearchParams({ 'filtro[equipo_id]': equipo });
        window.Api.solicitar('GET', ruta + '/vista-para-convocar' + consulta).then(function (respuesta) {
            var dimensiones = window.Convocar.dimensiones(respuesta.datos, zona);
            contenedor.querySelectorAll('dd[data-dimension]').forEach(function (celda) {
                celda.textContent = dimensiones[celda.dataset.dimension];
            });
            listo(contenedor);
        }, function (error) {
            if (error.status === 404) {
                mensaje(contenedor, textos.convocar.no_disponible);
                return;
            }
            mensaje(contenedor, tj.error_de_carga);
            window.Avisos.error(error);
        });
    }

    function prepararVistaParaConvocar() {
        Promise.all([datosDelJugador, window.Convocar.preparar()]).then(function () {
            equiposDelJugador.forEach(function (equipo) {
                formularioVistaConvocar.elements['filtro[equipo_id]'].add(new Option(equipo.nombre, equipo.equipo_id));
            });
            cargarVistaParaConvocar();
        });
    }

    formularioVistaConvocar.addEventListener('submit', function (evento) {
        evento.preventDefault();
    });
    formularioVistaConvocar.addEventListener('change', cargarVistaParaConvocar);

    alAbrirPorPrimeraVez(document.getElementById('boton-convocar'), prepararVistaParaConvocar);
    alAbrirPorPrimeraVez(document.getElementById('boton-graficos'), cargarGraficos);
    alAbrirPorPrimeraVez(document.getElementById('boton-historial'), prepararHistorial);
    alAbrirPorPrimeraVez(document.getElementById('boton-academica'), cargarSituacionAcademica);
    alAbrirPorPrimeraVez(document.getElementById('boton-asistencia'), cargarAsistencia);
    alAbrirPorPrimeraVez(document.getElementById('boton-alertas'), cargarAlertas);
    alAbrirPorPrimeraVez(document.getElementById('boton-disponibilidad'), cargarDisponibilidad);
    alAbrirPorPrimeraVez(document.getElementById('boton-avisos'), prepararAvisos);
    alAbrirPorPrimeraVez(document.getElementById('boton-lesiones'), prepararLesiones);
    alAbrirPorPrimeraVez(document.getElementById('boton-mediciones'), prepararMediciones);
    alAbrirPorPrimeraVez(document.getElementById('boton-pruebas'), prepararPruebas);
    var datosDelJugador = cargarDatos();
})();
