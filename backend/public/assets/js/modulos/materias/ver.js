/*
 * Página de una materia (docente). FRONT-R5a: GET /materias/{materia} para sus datos y el criterio aplicado (RN-03), y
 * PUT /materias/{materia}/criterio para definir el criterio propio (HU-08). FRONT-R5b: los inscritos (GET y POST
 * /materias/{materia}/inscripciones, por matrícula, RN-20) y, en un panel lateral por inscripción (no existe
 * GET /inscripciones/{id}), sus calificaciones y asistencias a clase con su captura y su corrección (HU-07):
 * /inscripciones/{inscripcion}/calificaciones y /asistencias, PATCH /calificaciones/{id} y /asistencias-clase/{id}.
 * La API autoriza (404 a lo ajeno, DD-50), valida y recalcula; aquí solo se muestran sus respuestas. Definir el criterio
 * y cada corrección piden confirmación antes de llamar a la API (CA-FOR-003): el criterio cierra el vigente, y una
 * corrección queda en el historial.
 */
(function () {
    'use strict';

    var textos = window.Api.textos();
    var ta = textos.academico;
    var tj = textos.jugadores;
    var id = document.getElementById('materia').dataset.materia;
    var ruta = '/materias/' + encodeURIComponent(id);
    var datos = document.getElementById('datos-materia');
    var formulario = document.getElementById('formulario-criterio');
    var boton = formulario.querySelector('button[type="submit"]');
    var aviso = document.getElementById('aviso-criterio');
    var formularioInscripcion = document.getElementById('formulario-inscripcion');
    var avisoInscripcion = document.getElementById('aviso-inscripcion');
    var panel = document.getElementById('panel-inscripcion');
    var formularioCalificacion = document.getElementById('formulario-calificacion');
    var avisoCalificacion = document.getElementById('aviso-calificacion');
    var tarjetaCorreccionCalificacion = document.getElementById('tarjeta-correccion-calificacion');
    var formularioCorreccionCalificacion = document.getElementById('formulario-correccion-calificacion');
    var avisoCorreccionCalificacion = document.getElementById('aviso-correccion-calificacion');
    var formularioAsistencia = document.getElementById('formulario-asistencia');
    var avisoAsistencia = document.getElementById('aviso-asistencia');
    var tarjetaCorreccionAsistencia = document.getElementById('tarjeta-correccion-asistencia');
    var formularioCorreccionAsistencia = document.getElementById('formulario-correccion-asistencia');
    var avisoCorreccionAsistencia = document.getElementById('aviso-correccion-asistencia');
    var inscripcion = null;
    var calificacionACorregir = null;
    var asistenciaACorregir = null;
    var tablaCalificaciones = null;
    var tablaAsistencias = null;

    function poner(campo, texto) {
        datos.querySelector('[data-campo="' + campo + '"]').textContent = texto;
    }

    function textoDeCriterio(criterio) {
        return window.Tabla.reemplazar(ta.criterio_valor, {
            valor: criterio.calificacion_minima,
            ambito: ta.ambitos[criterio.ambito] || criterio.ambito
        });
    }

    function textoDeCalificacion(calificacion) {
        return calificacion.tipo === 'parcial' ? ta.tipos.parcial + ' ' + calificacion.numero_parcial : ta.tipos.final;
    }

    function textoDeEstado(estado) {
        return ta.estados[estado] || estado;
    }

    function nombreDelAlumno(jugador) {
        return jugador.apellidos + ', ' + jugador.nombres;
    }

    function noDisponible() {
        var avisoGeneral = document.getElementById('aviso-no-disponible');
        avisoGeneral.textContent = ta.materia_no_disponible;
        avisoGeneral.classList.remove('d-none');
        document.getElementById('contenido-materia').hidden = true;
    }

    /** Envía un formulario con su botón ocupado; 422 y 409 se quedan en el formulario (Formularios.mostrarError). */
    function enviar(formularioDeEnvio, avisoDeEnvio, solicitud, alTerminar) {
        var botonDeEnvio = formularioDeEnvio.querySelector('button[type="submit"]');
        window.Formularios.ocupar(botonDeEnvio);
        return solicitud
            .then(alTerminar, function (error) {
                return window.Formularios.mostrarError(formularioDeEnvio, avisoDeEnvio, error);
            })
            .then(function () {
                window.Formularios.liberar(botonDeEnvio);
            });
    }

    /** Antes de enviar: sin errores ni avisos de un envío anterior, y sin enviar dos veces. */
    function preparar(formularioDeEnvio, avisoDeEnvio) {
        if (formularioDeEnvio.querySelector('button[type="submit"]').disabled) {
            return false;
        }
        window.Formularios.limpiar(formularioDeEnvio);
        window.Formularios.ocultarAviso(avisoDeEnvio);
        return true;
    }

    window.Api.solicitar('GET', ruta).then(function (respuesta) {
        var materia = respuesta.datos;
        document.getElementById('titulo-materia').textContent = materia.asignatura.clave + ' · ' + materia.asignatura.nombre;
        document.getElementById('periodo-materia').textContent = materia.periodo.nombre;
        poner('asignatura.clave', materia.asignatura.clave);
        poner('asignatura.nombre', materia.asignatura.nombre);
        poner('periodo.nombre', materia.periodo.nombre);
        poner('criterio_aplicado.calificacion_minima criterio_aplicado.ambito', textoDeCriterio(materia.criterio_aplicado));
        boton.disabled = false;
        formularioInscripcion.querySelector('button[type="submit"]').disabled = false;
    }, function (error) {
        if (error.status === 404) {
            noDisponible();
            return;
        }
        window.Avisos.error(error);
    });

    formulario.addEventListener('submit', function (evento) {
        evento.preventDefault();
        if (!preparar(formulario, aviso)) {
            return;
        }
        window.Avisos.confirmar({
            titulo: window.Tabla.reemplazar(ta.criterio_titulo, { valor: formulario.elements.calificacion_minima.value.trim() }),
            texto: ta.criterio_texto,
            boton: ta.criterio_boton
        }).then(function (confirmado) {
            if (!confirmado) {
                return;
            }
            enviar(formulario, aviso, window.Api.solicitar('PUT', ruta + '/criterio', window.Formularios.datos(formulario)), function (respuesta) {
                formulario.reset();
                poner('criterio_aplicado.calificacion_minima criterio_aplicado.ambito', textoDeCriterio(respuesta.datos));
                window.Avisos.aviso(ta.criterio_guardado);
            });
        });
    });

    var inscritos = window.Tabla.crear(document.getElementById('tabla-inscripciones'), {
        ruta: ruta + '/inscripciones',
        archivo: 'inscritos',
        titulo: function () { return window.Tabla.reemplazar(ta.inscritos_de, { materia: document.getElementById('titulo-materia').textContent }); },
        columnas: [
            { data: 'jugador', texto: nombreDelAlumno },
            { data: 'jugador.matricula' },
            {
                data: 'jugador.id',
                clase: 'no-exportar',
                html: function (jugador) {
                    return '<button type="button" class="btn btn-sm btn-outline-primary boton-panel">' + window.Tabla.escapar(ta.abrir_panel) + '</button> '
                        + '<a class="btn btn-sm btn-outline-secondary" href="/jugadores/' + encodeURIComponent(jugador) + '">' + window.Tabla.escapar(tj.ver_ficha) + '</a>';
                }
            }
        ]
    });

    formularioInscripcion.addEventListener('submit', function (evento) {
        evento.preventDefault();
        if (!preparar(formularioInscripcion, avisoInscripcion)) {
            return;
        }
        var botonInscripcion = formularioInscripcion.querySelector('button[type="submit"]');
        window.Formularios.ocupar(botonInscripcion);
        window.Api.solicitar('POST', ruta + '/inscripciones', window.Formularios.datos(formularioInscripcion))
            .then(function () {
                formularioInscripcion.reset();
                window.Avisos.aviso(ta.inscrito);
                inscritos.recargar();
            }, function (error) {
                if (error.status === 404 && error.codigo === 'jugador_no_registrado') {
                    // Sin expediente con esa matrícula (RN-20): se dice en el formulario, sin datos de nadie.
                    avisoInscripcion.textContent = error.mensaje || ta.matricula_sin_jugador;
                    avisoInscripcion.classList.remove('d-none');
                    return null;
                }
                return window.Formularios.mostrarError(formularioInscripcion, avisoInscripcion, error);
            })
            .then(function () {
                window.Formularios.liberar(botonInscripcion);
            });
    });

    /* Panel de una inscripción: calificaciones y asistencia a clase (FRONT-R5b). */

    var rutaDeInscripcion = function () { return '/inscripciones/' + encodeURIComponent(inscripcion.id); };
    var tipo = formularioCalificacion.elements.tipo;
    var numeroParcial = formularioCalificacion.elements.numero_parcial;

    /** Una final no lleva número de parcial (contrato): el campo se deshabilita y no se envía. */
    function alCambiarTipo() {
        numeroParcial.disabled = tipo.value === 'final';
        if (numeroParcial.disabled) {
            numeroParcial.value = '';
        }
    }

    function reiniciar(formularioDelPanel, avisoDelPanel) {
        formularioDelPanel.reset();
        window.Formularios.limpiar(formularioDelPanel);
        window.Formularios.ocultarAviso(avisoDelPanel);
    }

    function prepararTablasDelPanel() {
        var tituloDelPanel = function () { return document.getElementById('titulo-panel').textContent; };
        tablaCalificaciones = window.Tabla.crear(document.getElementById('tabla-calificaciones'), {
            ruta: function () { return rutaDeInscripcion() + '/calificaciones'; },
            archivo: 'calificaciones',
            titulo: tituloDelPanel,
            columnas: [
                { data: 'tipo', texto: function (valor, calificacion) { return textoDeCalificacion(calificacion); } },
                { data: 'valor' },
                { data: 'criterio', texto: textoDeCriterio },
                { data: 'fecha' },
                {
                    data: 'id',
                    clase: 'no-exportar',
                    html: function () {
                        return '<button type="button" class="btn btn-sm btn-outline-secondary boton-corregir">' + window.Tabla.escapar(ta.corregir) + '</button>';
                    }
                }
            ]
        });
        tablaAsistencias = window.Tabla.crear(document.getElementById('tabla-asistencias'), {
            ruta: function () { return rutaDeInscripcion() + '/asistencias'; },
            archivo: 'asistencias-a-clase',
            titulo: tituloDelPanel,
            columnas: [
                { data: 'fecha' },
                { data: 'estado', texto: textoDeEstado },
                {
                    data: 'id',
                    clase: 'no-exportar',
                    html: function () {
                        return '<button type="button" class="btn btn-sm btn-outline-secondary boton-corregir">' + window.Tabla.escapar(ta.corregir) + '</button>';
                    }
                }
            ]
        });
    }

    document.getElementById('tabla-inscripciones').addEventListener('click', function (evento) {
        var botonPanel = evento.target.closest('.boton-panel');
        if (!botonPanel) {
            return;
        }
        inscripcion = inscritos.dt.row(botonPanel.closest('tr')).data();
        document.getElementById('titulo-panel').textContent = nombreDelAlumno(inscripcion.jugador) + ' · ' + inscripcion.jugador.matricula;
        reiniciar(formularioCalificacion, avisoCalificacion);
        reiniciar(formularioAsistencia, avisoAsistencia);
        alCambiarTipo();
        tarjetaCorreccionCalificacion.hidden = true;
        tarjetaCorreccionAsistencia.hidden = true;
        if (tablaCalificaciones) {
            tablaCalificaciones.recargar();
            tablaAsistencias.recargar();
        } else {
            prepararTablasDelPanel();
        }
        window.bootstrap.Offcanvas.getOrCreateInstance(panel).show();
    });

    tipo.addEventListener('change', alCambiarTipo);

    formularioCalificacion.addEventListener('submit', function (evento) {
        evento.preventDefault();
        if (!preparar(formularioCalificacion, avisoCalificacion)) {
            return;
        }
        enviar(formularioCalificacion, avisoCalificacion,
            window.Api.solicitar('POST', rutaDeInscripcion() + '/calificaciones', window.Formularios.datos(formularioCalificacion)),
            function () {
                formularioCalificacion.reset();
                alCambiarTipo();
                window.Avisos.aviso(ta.calificacion_registrada);
                tablaCalificaciones.recargar();
            });
    });

    formularioAsistencia.addEventListener('submit', function (evento) {
        evento.preventDefault();
        if (!preparar(formularioAsistencia, avisoAsistencia)) {
            return;
        }
        enviar(formularioAsistencia, avisoAsistencia,
            window.Api.solicitar('POST', rutaDeInscripcion() + '/asistencias', window.Formularios.datos(formularioAsistencia)),
            function () {
                formularioAsistencia.reset();
                window.Avisos.aviso(ta.asistencia_registrada);
                tablaAsistencias.recargar();
            });
    });

    document.getElementById('tabla-calificaciones').addEventListener('click', function (evento) {
        var botonCorregir = evento.target.closest('.boton-corregir');
        if (!botonCorregir) {
            return;
        }
        calificacionACorregir = tablaCalificaciones.dt.row(botonCorregir.closest('tr')).data();
        reiniciar(formularioCorreccionCalificacion, avisoCorreccionCalificacion);
        document.getElementById('calificacion-a-corregir').textContent = textoDeCalificacion(calificacionACorregir) + ' (' + calificacionACorregir.valor + ')';
        formularioCorreccionCalificacion.elements.valor.value = calificacionACorregir.valor;
        window.Formularios.recordarAbridor(tarjetaCorreccionCalificacion);
        tarjetaCorreccionCalificacion.hidden = false;
        formularioCorreccionCalificacion.elements.valor.focus();
    });

    document.getElementById('tabla-asistencias').addEventListener('click', function (evento) {
        var botonCorregir = evento.target.closest('.boton-corregir');
        if (!botonCorregir) {
            return;
        }
        asistenciaACorregir = tablaAsistencias.dt.row(botonCorregir.closest('tr')).data();
        reiniciar(formularioCorreccionAsistencia, avisoCorreccionAsistencia);
        document.getElementById('asistencia-a-corregir').textContent = asistenciaACorregir.fecha + ' (' + textoDeEstado(asistenciaACorregir.estado) + ')';
        formularioCorreccionAsistencia.elements.estado.value = asistenciaACorregir.estado;
        window.Formularios.recordarAbridor(tarjetaCorreccionAsistencia);
        tarjetaCorreccionAsistencia.hidden = false;
        formularioCorreccionAsistencia.elements.estado.focus();
    });

    document.getElementById('cancelar-correccion-calificacion').addEventListener('click', function () {
        tarjetaCorreccionCalificacion.hidden = true;
        window.Formularios.devolverFoco(tarjetaCorreccionCalificacion);
    });

    document.getElementById('cancelar-correccion-asistencia').addEventListener('click', function () {
        tarjetaCorreccionAsistencia.hidden = true;
        window.Formularios.devolverFoco(tarjetaCorreccionAsistencia);
    });

    formularioCorreccionCalificacion.addEventListener('submit', function (evento) {
        evento.preventDefault();
        if (!preparar(formularioCorreccionCalificacion, avisoCorreccionCalificacion)) {
            return;
        }
        var calificacion = calificacionACorregir;
        window.Avisos.confirmar({
            titulo: window.Tabla.reemplazar(ta.corregir_calificacion_titulo, { calificacion: textoDeCalificacion(calificacion) }),
            texto: window.Tabla.reemplazar(ta.corregir_texto, { antes: calificacion.valor, despues: formularioCorreccionCalificacion.elements.valor.value.trim() }),
            boton: ta.corregir_boton
        }).then(function (confirmado) {
            if (!confirmado) {
                return;
            }
            enviar(formularioCorreccionCalificacion, avisoCorreccionCalificacion,
                window.Api.solicitar('PATCH', '/calificaciones/' + encodeURIComponent(calificacion.id), window.Formularios.datos(formularioCorreccionCalificacion)),
                function () {
                    tarjetaCorreccionCalificacion.hidden = true;
                    window.Formularios.devolverFoco(tarjetaCorreccionCalificacion);
                    window.Avisos.aviso(ta.calificacion_corregida);
                    tablaCalificaciones.recargar();
                });
        });
    });

    formularioCorreccionAsistencia.addEventListener('submit', function (evento) {
        evento.preventDefault();
        if (!preparar(formularioCorreccionAsistencia, avisoCorreccionAsistencia)) {
            return;
        }
        var asistencia = asistenciaACorregir;
        window.Avisos.confirmar({
            titulo: window.Tabla.reemplazar(ta.corregir_asistencia_titulo, { fecha: asistencia.fecha }),
            texto: window.Tabla.reemplazar(ta.corregir_texto, { antes: textoDeEstado(asistencia.estado), despues: textoDeEstado(formularioCorreccionAsistencia.elements.estado.value) }),
            boton: ta.corregir_boton
        }).then(function (confirmado) {
            if (!confirmado) {
                return;
            }
            enviar(formularioCorreccionAsistencia, avisoCorreccionAsistencia,
                window.Api.solicitar('PATCH', '/asistencias-clase/' + encodeURIComponent(asistencia.id), window.Formularios.datos(formularioCorreccionAsistencia)),
                function () {
                    tarjetaCorreccionAsistencia.hidden = true;
                    window.Formularios.devolverFoco(tarjetaCorreccionAsistencia);
                    window.Avisos.aviso(ta.asistencia_corregida);
                    tablaAsistencias.recargar();
                });
        });
    });
})();
