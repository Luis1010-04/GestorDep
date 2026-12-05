/*
 * Página de un equipo (FRONT-R6, entrenador). El nombre y la categoría salen de GET /equipos/{equipo} (FRONT-NOMBRES,
 * PB-04, PT-20); su 404 (ajeno, eliminado o inexistente) se muestra «no disponible». Los jugadores, de GET /jugadores
 * con filtro[equipo_id]; la posición en este equipo, de su arreglo equipos.
 * Escrituras: PATCH /equipos/{equipo}/jugadores/{jugador} (posición) y POST /equipos/{equipo}/jugadores (asignar por
 * matrícula, RN-20). La API autoriza y valida; aquí solo se muestran sus respuestas. «Rendimiento», en cada fila, abre el
 * desempeño y el umbral del jugador (modulos/equipos/rendimiento.js, FRONT-R8a).
 */
(function () {
    'use strict';

    var textos = window.Api.textos();
    var tp = textos.plantel;
    var tj = textos.jugadores;
    var id = document.getElementById('equipo').dataset.equipo;
    var ruta = '/equipos/' + encodeURIComponent(id);
    var tarjetaPosicion = document.getElementById('tarjeta-posicion');
    var formularioPosicion = document.getElementById('formulario-posicion');
    var avisoPosicion = document.getElementById('aviso-posicion');
    var formularioAsignar = document.getElementById('formulario-asignar');
    var avisoAsignar = document.getElementById('aviso-asignar');
    var jugadorDeLaPosicion = null;

    function posicionEnEsteEquipo(equipos) {
        var membresia = (equipos || []).find(function (equipo) { return equipo.equipo_id === id; });
        return membresia ? membresia.posicion : null;
    }

    function noDisponible() {
        var aviso = document.getElementById('aviso-no-disponible');
        aviso.textContent = tp.equipo_no_disponible;
        aviso.classList.remove('d-none');
        document.getElementById('contenido-equipo').hidden = true;
    }

    window.Api.solicitar('GET', '/equipos/' + encodeURIComponent(id)).then(function (respuesta) {
        document.getElementById('titulo-equipo').textContent = respuesta.datos.nombre;
        document.getElementById('categoria-equipo').textContent = respuesta.datos.categoria.nombre;
    }, function (error) {
        noDisponible();
        if (error.status !== 404) {
            window.Avisos.error(error);
        }
    });

    var lista = window.Tabla.crear(document.getElementById('tabla-jugadores-equipo'), {
        ruta: '/jugadores',
        archivo: 'jugadores-del-equipo',
        titulo: function () { return document.getElementById('titulo-equipo').textContent; },
        filtros: function () { return { 'filtro[equipo_id]': id }; },
        columnas: [
            { data: 'apellidos', orden: 'apellidos' },
            { data: 'nombres', orden: 'nombres' },
            { data: 'matricula' },
            {
                data: 'equipos',
                texto: function (equipos) {
                    var posicion = posicionEnEsteEquipo(equipos);
                    return posicion ? tj.posiciones[posicion] : tj.sin_dato;
                }
            },
            {
                data: 'id',
                clase: 'no-exportar',
                html: function (jugador) {
                    return '<a class="btn btn-sm btn-outline-primary" href="/jugadores/' + encodeURIComponent(jugador) + '">'
                        + window.Tabla.escapar(tj.ver_ficha) + '</a> '
                        + '<button type="button" class="btn btn-sm btn-outline-secondary boton-posicion">'
                        + window.Tabla.escapar(tp.cambiar_posicion) + '</button> '
                        + '<button type="button" class="btn btn-sm btn-outline-secondary boton-rendimiento">'
                        + window.Tabla.escapar(textos.rendimiento.boton) + '</button>';
                }
            }
        ]
    });

    document.getElementById('tabla-jugadores-equipo').addEventListener('click', function (evento) {
        var boton = evento.target.closest('.boton-posicion');
        if (!boton) {
            return;
        }
        var fila = lista.dt.row(boton.closest('tr')).data();
        jugadorDeLaPosicion = fila.id;
        document.getElementById('jugador-de-la-posicion').textContent = fila.apellidos + ', ' + fila.nombres;
        formularioPosicion.elements.posicion.value = posicionEnEsteEquipo(fila.equipos) || '';
        window.Formularios.limpiar(formularioPosicion);
        window.Formularios.ocultarAviso(avisoPosicion);
        window.Formularios.recordarAbridor(tarjetaPosicion);
        tarjetaPosicion.hidden = false;
        formularioPosicion.elements.posicion.focus();
    });

    document.getElementById('cancelar-posicion').addEventListener('click', function () {
        tarjetaPosicion.hidden = true;
        window.Formularios.devolverFoco(tarjetaPosicion);
        jugadorDeLaPosicion = null;
    });

    formularioPosicion.addEventListener('submit', function (evento) {
        evento.preventDefault();
        var boton = formularioPosicion.querySelector('button[type="submit"]');
        if (boton.disabled || !jugadorDeLaPosicion) {
            return;
        }
        window.Formularios.limpiar(formularioPosicion);
        window.Formularios.ocultarAviso(avisoPosicion);
        window.Formularios.ocupar(boton);
        window.Api.solicitar('PATCH', ruta + '/jugadores/' + encodeURIComponent(jugadorDeLaPosicion), window.Formularios.datos(formularioPosicion))
            .then(function () {
                tarjetaPosicion.hidden = true;
                window.Formularios.devolverFoco(tarjetaPosicion);
                jugadorDeLaPosicion = null;
                window.Avisos.aviso(tp.posicion_cambiada);
                lista.recargar();
            }, function (error) {
                return window.Formularios.mostrarError(formularioPosicion, avisoPosicion, error);
            })
            .then(function () {
                window.Formularios.liberar(boton);
            });
    });

    formularioAsignar.addEventListener('submit', function (evento) {
        evento.preventDefault();
        var boton = formularioAsignar.querySelector('button[type="submit"]');
        if (boton.disabled) {
            return;
        }
        window.Formularios.limpiar(formularioAsignar);
        window.Formularios.ocultarAviso(avisoAsignar);
        window.Formularios.ocupar(boton);
        window.Api.solicitar('POST', ruta + '/jugadores', window.Formularios.datos(formularioAsignar))
            .then(function () {
                formularioAsignar.reset();
                window.Avisos.aviso(tp.jugador_asignado);
                lista.recargar();
            }, function (error) {
                if (error.status === 404) {
                    // El equipo ya se comprobó al cargar la página: el 404 es de la matrícula (RN-20).
                    avisoAsignar.textContent = tp.matricula_sin_jugador;
                    avisoAsignar.classList.remove('d-none');
                    return null;
                }
                return window.Formularios.mostrarError(formularioAsignar, avisoAsignar, error);
            })
            .then(function () {
                window.Formularios.liberar(boton);
            });
    });

    /*
     * Gráficos del equipo (FRONT-R9, entrenador): GET /equipos/{equipo}/graficos y, con filtro[jugador_id], las mismas
     * series del jugador contra las del equipo (HU-25 c2). El selector ofrece los jugadores del equipo (GET /jugadores con
     * filtro[equipo_id]). Las series llegan ya calculadas: aquí solo se dibujan (comun/graficas.js).
     */
    var tg = textos.graficas;
    var formularioGraficos = document.getElementById('formulario-graficos-equipo');
    var selectorDeJugador = formularioGraficos.elements['filtro[jugador_id]'];
    var avisoGraficos = document.getElementById('aviso-graficos-equipo');
    var graficasDelEquipo = [
        { bloque: document.getElementById('grafica-rendimiento-equipo'), serie: 'rendimiento_partidos', tipo: 'line', eje: 'fecha' },
        { bloque: document.getElementById('grafica-asistencia-equipo'), serie: 'asistencia_entrenamientos', tipo: 'bar', eje: 'mes' }
    ];

    function dibujarGraficos() {
        var jugadorId = selectorDeJugador.value;
        var nombreDelJugador = jugadorId ? selectorDeJugador.options[selectorDeJugador.selectedIndex].textContent : '';
        var consulta = jugadorId ? '?' + new URLSearchParams({ 'filtro[jugador_id]': jugadorId }).toString() : '';
        avisoGraficos.classList.add('d-none');
        selectorDeJugador.disabled = true;
        window.Api.solicitar('GET', ruta + '/graficos' + consulta)
            .then(function (respuesta) {
                var graficos = respuesta.datos;
                graficasDelEquipo.forEach(function (grafica) {
                    var series = [{ nombre: tg.equipo, datos: graficos.equipo[grafica.serie] }];
                    if (graficos.jugador) {
                        series.push({ nombre: nombreDelJugador, datos: graficos.jugador[grafica.serie] });
                    }
                    window.Graficas.dibujar(grafica.bloque, { tipo: grafica.tipo, eje: grafica.eje, series: series });
                });
            }, function (error) {
                if (error.status !== 404) {
                    window.Avisos.error(error);
                    return;
                }
                // Con jugador elegido, el 404 es del jugador (ya no es del equipo o está en baja); sin él, del equipo.
                graficasDelEquipo.forEach(function (grafica) { window.Graficas.ocultar(grafica.bloque); });
                avisoGraficos.textContent = jugadorId ? tg.jugador_no_disponible : tp.equipo_no_disponible;
                avisoGraficos.classList.remove('d-none');
            })
            .then(function () {
                selectorDeJugador.disabled = false;
            });
    }

    function prepararGraficos() {
        window.Tabla.todas('/jugadores', { 'filtro[equipo_id]': id, orden: 'apellidos' }, Infinity).then(function (jugadores) {
            jugadores.forEach(function (jugador) {
                selectorDeJugador.add(new Option(jugador.apellidos + ', ' + jugador.nombres, jugador.id));
            });
        }, function (error) {
            window.Avisos.error(error);
        });
        dibujarGraficos();
    }

    formularioGraficos.addEventListener('submit', function (evento) {
        evento.preventDefault();
    });
    selectorDeJugador.addEventListener('change', dibujarGraficos);

    var graficosPreparados = false;
    document.getElementById('boton-graficos-equipo').addEventListener('shown.bs.tab', function () {
        if (!graficosPreparados) {
            graficosPreparados = true;
            prepararGraficos();
        }
    });
})();
