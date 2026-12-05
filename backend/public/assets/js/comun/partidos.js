/*
 * Partidos (FRONT-R7c): lo que comparten la página del equipo y la del partido.
 * - catalogos(): pide completos GET /lugares, /rivales, /torneos y /temporadas para los formularios: llenar(formulario)
 *   pone sus opciones en los selectores de lugar, rival y torneo, y existe(campo, id) dice si un registro sigue en su
 *   catálogo. El torneo lleva su temporada, porque la API pide que sea de la temporada de la fecha del partido
 *   (torneo_de_otra_temporada). La temporada del partido se nombra con su catálogo.
 * - texto(campo, partido, catalogo): el texto de un dato del partido tal como llega de la API, sin recalcular nada. El
 *   lugar, el rival y el torneo llegan con su nombre, aunque estén eliminados (FRONT-NOMBRES, PB-02, PT-21).
 */
(function () {
    'use strict';

    var textos = window.Api.textos();
    var tc = textos.competencia;
    var tj = textos.jugadores;

    /** «Torneo (Temporada)», en los datos del partido y en las opciones del selector. */
    function nombreDeTorneo(torneo, temporada) {
        return window.Tabla.reemplazar(tc.torneo_con_temporada, { torneo: torneo, temporada: temporada });
    }

    function porId(elementos) {
        var mapa = {};
        elementos.forEach(function (elemento) {
            mapa[elemento.id] = elemento;
        });
        return mapa;
    }

    function catalogos() {
        return Promise.all([
            window.Tabla.todas('/lugares', { orden: 'nombre' }, Infinity),
            window.Tabla.todas('/rivales', { orden: 'nombre' }, Infinity),
            window.Tabla.todas('/torneos', { orden: 'nombre' }, Infinity),
            window.Tabla.todas('/temporadas', { orden: '-fecha_inicio' }, Infinity)
        ]).then(function (listas) {
            var lugares = porId(listas[0]);
            var rivales = porId(listas[1]);
            var torneos = porId(listas[2]);
            var temporadas = porId(listas[3]);

            function nombreDeTemporada(id) {
                return temporadas[id] ? temporadas[id].nombre : tc.temporada_no_disponible;
            }

            return {
                temporadas: listas[3],
                temporada: nombreDeTemporada,
                existe: function (campo, id) {
                    return Boolean({ lugar_id: lugares, rival_id: rivales, torneo_id: torneos }[campo][id]);
                },
                llenar: function (formulario) {
                    listas[0].forEach(function (lugar) { formulario.elements.lugar_id.add(new Option(lugar.nombre, lugar.id)); });
                    listas[1].forEach(function (rival) { formulario.elements.rival_id.add(new Option(rival.nombre, rival.id)); });
                    listas[2].forEach(function (torneo) {
                        formulario.elements.torneo_id.add(new Option(nombreDeTorneo(torneo.nombre, nombreDeTemporada(torneo.temporada_id)), torneo.id));
                    });
                }
            };
        });
    }

    /** El resultado tal como llega: «2 – 1», o «Sin dato» mientras no se registra. */
    function resultado(partido) {
        if (partido.goles_favor === null || partido.goles_contra === null) {
            return tj.sin_dato;
        }
        return partido.goles_favor + ' – ' + partido.goles_contra;
    }

    function texto(campo, partido, catalogo) {
        var valor = partido[campo];
        switch (campo) {
        case 'lugar_id':
            return partido.lugar.nombre;
        case 'rival_id':
            return partido.rival.nombre;
        case 'torneo_id':
            return partido.torneo === null ? tc.sin_torneo : nombreDeTorneo(partido.torneo.nombre, catalogo.temporada(partido.temporada_id));
        case 'temporada_id':
            return catalogo.temporada(valor);
        case 'tipo':
            return tc.tipos_partido[valor] || valor;
        case 'condicion':
            return tc.condiciones_partido[valor] || valor;
        case 'estado':
            return tc.estados_partido[valor] || valor;
        case 'resultado':
            return resultado(partido);
        default:
            return String(valor);
        }
    }

    window.Partidos = { catalogos: catalogos, texto: texto, resultado: resultado };
})();
