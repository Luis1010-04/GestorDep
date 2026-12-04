/*
 * Partidos (FRONT-R7c): lo que comparten la página del equipo y la del partido.
 * - catalogos(): pide completos GET /lugares, /rivales, /torneos y /temporadas y resuelve con un objeto que nombra cada
 *   id; lo que ya no está en su catálogo (eliminado) se muestra «no disponible» (PB-02). llenar(formulario) pone sus
 *   opciones en los selectores de lugar, rival y torneo. El torneo lleva su temporada, porque la API pide que sea de la
 *   temporada de la fecha del partido (torneo_de_otra_temporada).
 * - texto(campo, partido, catalogo): el texto de un dato del partido tal como llega de la API, sin recalcular nada.
 */
(function () {
    'use strict';

    var textos = window.Api.textos();
    var tc = textos.competencia;
    var tj = textos.jugadores;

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

            function nombreDeTorneo(id) {
                if (id === null) {
                    return tc.sin_torneo;
                }
                if (!torneos[id]) {
                    return tc.torneo_no_disponible;
                }
                return tc.torneo_con_temporada.replace(':torneo', torneos[id].nombre).replace(':temporada', nombreDeTemporada(torneos[id].temporada_id));
            }

            return {
                temporadas: listas[3],
                lugar: function (id) { return lugares[id] ? lugares[id].nombre : tc.lugar_no_disponible; },
                rival: function (id) { return rivales[id] ? rivales[id].nombre : tc.rival_no_disponible; },
                torneo: nombreDeTorneo,
                temporada: nombreDeTemporada,
                existe: function (campo, id) {
                    return Boolean({ lugar_id: lugares, rival_id: rivales, torneo_id: torneos }[campo][id]);
                },
                llenar: function (formulario) {
                    listas[0].forEach(function (lugar) { formulario.elements.lugar_id.add(new Option(lugar.nombre, lugar.id)); });
                    listas[1].forEach(function (rival) { formulario.elements.rival_id.add(new Option(rival.nombre, rival.id)); });
                    listas[2].forEach(function (torneo) { formulario.elements.torneo_id.add(new Option(nombreDeTorneo(torneo.id), torneo.id)); });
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
            return catalogo.lugar(valor);
        case 'rival_id':
            return catalogo.rival(valor);
        case 'torneo_id':
            return catalogo.torneo(valor);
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
