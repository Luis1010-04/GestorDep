/*
 * Rendimiento de un jugador en el equipo (FRONT-R8a, entrenador): GET /equipos/{equipo}/jugadores/{jugador}/desempeno
 * (HU-16, RN-08) y GET y PUT /equipos/{equipo}/jugadores/{jugador}/umbral (HU-15). «Rendimiento», en la fila del jugador
 * (modulos/equipos/ver.js), abre su tarjeta.
 * - El desempeño y el umbral llegan calculados: aquí solo se muestran, en la zona de data-zona (comun/fechas.js). El 404
 *   es el de un jugador sin posición en el equipo o fuera del alcance (mismo cuerpo); el 409 sin_umbral_aplicable, el de
 *   una posición sin plantilla de fábrica: se avisa en el lugar del dato. El nombre de la plantilla sale de GET
 *   /plantillas-evaluacion.
 * - Fijar el umbral: con la plantilla de fábrica de su posición (cuerpo vacío) o con valores propios (la calificación
 *   mínima va como texto, con hasta dos decimales, y la ventana). Sin selector de plantilla: mientras ninguna ruta
 *   publique el catálogo de cada posición (PB-01), las plantillas no se distinguen. Pide confirmación porque cierra el
 *   umbral vigente; después se recargan el umbral y el desempeño.
 */
(function () {
    'use strict';

    var tr = window.Api.textos().rendimiento;
    var seccion = document.getElementById('equipo');
    var zona = seccion.dataset.zona;
    var ruta = '/equipos/' + encodeURIComponent(seccion.dataset.equipo);
    var tablaJugadores = document.getElementById('tabla-jugadores-equipo');
    var tarjeta = document.getElementById('tarjeta-rendimiento-jugador');
    var desempeno = document.getElementById('desempeno-jugador');
    var avisoDesempeno = document.getElementById('aviso-desempeno');
    var umbral = document.getElementById('umbral-jugador');
    var avisoUmbralActual = document.getElementById('aviso-umbral-actual');
    var formularioUmbral = document.getElementById('formulario-umbral');
    var avisoUmbral = document.getElementById('aviso-umbral');
    var modo = document.getElementById('modo-umbral');
    var valoresPropios = formularioUmbral.querySelectorAll('[data-valor-propio]');
    var jugador = null;
    var nombresDePlantilla = null;

    function rutaDelJugador() {
        return ruta + '/jugadores/' + encodeURIComponent(jugador.id);
    }

    function poner(contenedor, campo, texto) {
        contenedor.querySelector('dd[data-campo="' + campo + '"]').textContent = texto;
    }

    /** 404: sin posición en el equipo o fuera del alcance; 409: sin umbral aplicable. Lo demás, como en toda la aplicación. */
    function sinDato(aviso, error) {
        if (error.status !== 404 && error.status !== 409) {
            window.Avisos.error(error);
            return;
        }
        aviso.textContent = error.status === 404 ? tr.sin_posicion : error.mensaje;
        aviso.classList.remove('d-none');
    }

    /** Los nombres de las plantillas visibles, una vez por página. */
    function plantillas() {
        if (!nombresDePlantilla) {
            nombresDePlantilla = window.Tabla.todas('/plantillas-evaluacion', {}, Infinity).then(function (lista) {
                var nombres = {};
                lista.forEach(function (plantilla) {
                    nombres[plantilla.id] = plantilla.nombre;
                });
                return nombres;
            }, function (error) {
                nombresDePlantilla = null;
                window.Avisos.error(error);
                return {};
            });
        }
        return nombresDePlantilla;
    }

    function textoDePlantilla(id, nombres) {
        if (id === null) {
            return tr.valores_propios;
        }
        return Object.prototype.hasOwnProperty.call(nombres, id) ? nombres[id] : tr.plantilla_no_disponible;
    }

    function cargarDesempeno() {
        var pedido = jugador;
        desempeno.hidden = true;
        window.Formularios.ocultarAviso(avisoDesempeno);
        window.Api.solicitar('GET', rutaDelJugador() + '/desempeno').then(function (respuesta) {
            var datos = respuesta.datos;
            if (jugador !== pedido) {
                return;
            }
            poner(desempeno, 'resultado', tr.resultados[datos.resultado] || datos.resultado);
            poner(desempeno, 'promedio', datos.promedio === null ? tr.sin_dato : datos.promedio);
            poner(desempeno, 'calificacion_minima', datos.calificacion_minima);
            poner(desempeno, 'ventana_partidos', String(datos.ventana_partidos));
            poner(desempeno, 'partidos_considerados', String(datos.partidos_considerados));
            poner(desempeno, 'calculado_en', window.Fechas.mostrar(datos.calculado_en, zona));
            desempeno.hidden = false;
        }, function (error) {
            if (jugador === pedido) {
                sinDato(avisoDesempeno, error);
            }
        });
    }

    function cargarUmbral() {
        var pedido = jugador;
        umbral.hidden = true;
        window.Formularios.ocultarAviso(avisoUmbralActual);
        Promise.all([window.Api.solicitar('GET', rutaDelJugador() + '/umbral'), plantillas()]).then(function (resultados) {
            var datos = resultados[0].datos;
            if (jugador !== pedido) {
                return;
            }
            poner(umbral, 'origen', tr.origenes[datos.origen] || datos.origen);
            poner(umbral, 'plantilla_id', textoDePlantilla(datos.plantilla_id, resultados[1]));
            poner(umbral, 'calificacion_minima', datos.calificacion_minima);
            poner(umbral, 'ventana_partidos', String(datos.ventana_partidos));
            poner(umbral, 'vigente_desde', datos.vigente_desde === null ? tr.sin_dato : window.Fechas.mostrar(datos.vigente_desde, zona));
            umbral.hidden = false;
        }, function (error) {
            if (jugador === pedido) {
                sinDato(avisoUmbralActual, error);
            }
        });
    }

    /** El umbral y el desempeño del jugador abierto; si la tarjeta ya se cerró, no hay nada que cargar. */
    function cargarCriterio() {
        if (!jugador) {
            return;
        }
        cargarUmbral();
        cargarDesempeno();
    }

    /**
     * Con la plantilla de fábrica, los valores propios quedan ocultos y deshabilitados, y no se envían (cuerpo vacío).
     * Se ocultan sin borrarlos (FRONT-PULIDO): al volver a «Valores propios», siguen ahí.
     */
    function alCambiarModo() {
        var propio = modo.value === 'propio';
        formularioUmbral.elements.calificacion_minima.disabled = !propio;
        formularioUmbral.elements.ventana_partidos.disabled = !propio;
        valoresPropios.forEach(function (grupo) {
            grupo.hidden = !propio;
        });
        window.Formularios.limpiar(formularioUmbral);
        window.Formularios.ocultarAviso(avisoUmbral);
    }

    function abrir(fila) {
        jugador = { id: fila.id, nombre: fila.apellidos + ', ' + fila.nombres };
        document.getElementById('jugador-del-rendimiento').textContent = jugador.nombre;
        formularioUmbral.reset();
        alCambiarModo();
        tarjeta.hidden = false;
        document.getElementById('cerrar-rendimiento').focus();
        cargarCriterio();
    }

    tablaJugadores.addEventListener('click', function (evento) {
        var boton = evento.target.closest('.boton-rendimiento');
        if (!boton) {
            return;
        }
        abrir(new window.DataTable.Api(tablaJugadores).row(boton.closest('tr')).data());
    });

    document.getElementById('cerrar-rendimiento').addEventListener('click', function () {
        tarjeta.hidden = true;
        jugador = null;
    });

    modo.addEventListener('change', alCambiarModo);

    formularioUmbral.addEventListener('submit', function (evento) {
        evento.preventDefault();
        var boton = formularioUmbral.querySelector('button[type="submit"]');
        if (boton.disabled || !jugador) {
            return;
        }
        window.Avisos.confirmar({
            titulo: tr.fijar_titulo.replace(':jugador', jugador.nombre),
            texto: tr.fijar_texto,
            boton: tr.fijar_boton
        }).then(function (confirmado) {
            if (!confirmado) {
                return;
            }
            window.Formularios.limpiar(formularioUmbral);
            window.Formularios.ocultarAviso(avisoUmbral);
            window.Formularios.ocupar(boton);
            window.Api.solicitar('PUT', rutaDelJugador() + '/umbral', window.Formularios.datos(formularioUmbral))
                .then(function () {
                    window.Avisos.aviso(tr.umbral_fijado);
                    cargarCriterio();
                }, function (error) {
                    return window.Formularios.mostrarError(formularioUmbral, avisoUmbral, error);
                })
                .then(function () {
                    window.Formularios.liberar(boton);
                });
        });
    });
})();
