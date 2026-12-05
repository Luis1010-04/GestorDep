/*
 * Posiciones (FRONT-POSICIONES, PB-01): el catálogo de GET /posiciones (PT-17), pedido una sola vez por página.
 * - cargar() resuelve con la lista (en el orden de la API), nombre(id) e idDeCodigo(codigo). La posición de un jugador en
 *   un equipo llega como código (Jugador.equipos[].posicion); la alineación, las plantillas y las métricas usan
 *   posicion_id.
 * - codigoEnEquipo(jugador, equipoId): el código de la posición del jugador en ese equipo, o nulo si no tiene.
 */
(function () {
    'use strict';

    var tc = window.Api.textos().competencia;
    var catalogo = null;

    function cargar() {
        if (!catalogo) {
            catalogo = window.Api.solicitar('GET', '/posiciones').then(function (respuesta) {
                var porId = {};
                var porCodigo = {};
                respuesta.datos.forEach(function (posicion) {
                    porId[posicion.id] = posicion;
                    porCodigo[posicion.codigo] = posicion;
                });
                return {
                    lista: respuesta.datos,
                    nombre: function (id) { return porId[id] ? porId[id].nombre : tc.posicion_no_disponible; },
                    idDeCodigo: function (codigo) { return porCodigo[codigo] ? porCodigo[codigo].id : null; }
                };
            }, function (error) {
                catalogo = null;
                return Promise.reject(error);
            });
        }
        return catalogo;
    }

    function codigoEnEquipo(jugador, equipoId) {
        var membresia = (jugador.equipos || []).find(function (equipo) {
            return equipo.equipo_id === equipoId;
        });
        return membresia ? membresia.posicion : null;
    }

    window.Posiciones = { cargar: cargar, codigoEnEquipo: codigoEnEquipo };
})();
