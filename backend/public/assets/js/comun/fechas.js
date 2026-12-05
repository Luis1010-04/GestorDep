/*
 * Fechas con hora (DAF-18). La API guarda y devuelve instantes (date-time con desplazamiento o Z); la aplicación los
 * muestra y los pide en su zona de presentación (config('app.zona_presentacion'), que la vista pasa en data-zona), no en
 * la del navegador. Las fechas AAAA-MM-DD siguen tal como llegan (DAF-13).
 *
 * - mostrar(instante, zona): el instante en la zona, con Intl es-MX (fecha media y hora corta).
 * - aEntrada(instante, zona): el instante como valor de un input datetime-local (AAAA-MM-DDTHH:MM) en la zona.
 * - aInstante(valor, zona): el valor de un input datetime-local, leído en la zona, como AAAA-MM-DDTHH:MM:00±HH:MM.
 *   Un valor vacío o con otro formato se devuelve tal cual, para que la API diga qué falta (CA-FOR-002).
 */
(function () {
    'use strict';

    var ENTRADA = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})$/;

    function partes(fecha, zona) {
        var resultado = {};
        new Intl.DateTimeFormat('en-US', {
            timeZone: zona,
            hourCycle: 'h23',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        }).formatToParts(fecha).forEach(function (parte) {
            resultado[parte.type] = parte.value;
        });
        return resultado;
    }

    /** Minutos que la zona va adelante de UTC en ese momento (negativo al oeste). */
    function desplazamiento(milisegundos, zona) {
        var p = partes(new Date(milisegundos), zona);
        var comoUtc = Date.UTC(Number(p.year), Number(p.month) - 1, Number(p.day), Number(p.hour), Number(p.minute), Number(p.second));
        return Math.round((comoUtc - Math.floor(milisegundos / 1000) * 1000) / 60000);
    }

    function dosCifras(numero) {
        return (numero < 10 ? '0' : '') + numero;
    }

    function mostrar(instante, zona) {
        return new Intl.DateTimeFormat('es-MX', { timeZone: zona, dateStyle: 'medium', timeStyle: 'short' }).format(new Date(instante));
    }

    function aEntrada(instante, zona) {
        var p = partes(new Date(instante), zona);
        return p.year + '-' + p.month + '-' + p.day + 'T' + p.hour + ':' + p.minute;
    }

    function aInstante(valor, zona) {
        var m = ENTRADA.exec(valor || '');
        if (!m) {
            return valor;
        }
        var comoUtc = Date.UTC(Number(m[1]), Number(m[2]) - 1, Number(m[3]), Number(m[4]), Number(m[5]));
        var minutos = desplazamiento(comoUtc, zona);
        // Se recalcula en el instante resultante, por si la zona cambia de horario entre medias.
        minutos = desplazamiento(comoUtc - minutos * 60000, zona);
        var signo = minutos < 0 ? '-' : '+';
        var absoluto = Math.abs(minutos);
        return valor + ':00' + signo + dosCifras(Math.floor(absoluto / 60)) + ':' + dosCifras(absoluto % 60);
    }

    window.Fechas = { mostrar: mostrar, aEntrada: aEntrada, aInstante: aInstante };
})();
