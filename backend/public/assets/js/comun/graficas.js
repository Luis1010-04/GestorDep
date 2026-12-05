/*
 * Gráficas con ApexCharts 4.4.0 de la plantilla (FRONT-R9, DAF-04). Convierte cada SerieDeGrafico de la API en una serie
 * de ApexCharts sin calcular nada (DA-97): el valor, una cadena con decimales o un entero, pasa a número solo para
 * dibujarlo, y el tooltip muestra la cadena tal como llegó (DAF-13). Los textos y el idioma español salen de data-textos
 * (DAF-11). La barra de descarga va apagada: la descarga de F4 es de tablas.
 *
 * ApexCharts escribe la leyenda y el tooltip con innerHTML, así que todo lo que viene de la API (nombres de asignatura,
 * de periodo o de jugador, fechas y valores) pasa por escapar() antes de llegar ahí.
 *
 * Cada bloque de gráfica de la vista trae [data-lienzo] (donde se dibuja), [data-vacio] (estado vacío con texto,
 * CA-PAN-001: nunca un lienzo vacío ni puntos inventados) y [data-estado] (actualizado_en de cada serie, en la zona de
 * presentación de data-zona, y la insignia «posiblemente desactualizado», RNF-04).
 */
(function () {
    'use strict';

    var tg = window.Api.textos().graficas;
    // Orden fijo, validado sobre fondo blanco: cada serie conserva su color aunque otra llegue vacía. Naranja, aqua, ámbar
    // y rosa van oscurecidos para llegar a 3:1 contra el blanco (FRONT-AUDITORIA, AF-13); la paleta pasa el validador de
    // dataviz en pares adyacentes, que es lo que pide para líneas y barras.
    var COLORES = ['#257de0', '#d4581b', '#00876c', '#a37700', '#d0458a', '#008a17', '#6a4ce2', '#ec4647'];
    var dibujadas = new WeakMap();

    function escapar(valor) {
        var nodo = document.createElement('span');
        nodo.textContent = valor === null || valor === undefined ? '' : String(valor);
        return nodo.innerHTML;
    }

    function fechaHora(valor, zona) {
        return new Intl.DateTimeFormat('es-MX', { timeZone: zona, dateStyle: 'medium', timeStyle: 'short' }).format(new Date(valor));
    }

    /** El periodo de un punto como texto: el mes AAAA-MM tal cual o el nombre del periodo escolar. */
    function etiquetaDePeriodo(periodo) {
        return typeof periodo === 'string' ? periodo : periodo.nombre;
    }

    function claveDePeriodo(periodo) {
        return typeof periodo === 'string' ? periodo : periodo.id;
    }

    /**
     * Las series de ApexCharts y, alineados con ellas, los puntos originales de la API, para el tooltip.
     * Eje «fecha»: X de fechas (la fecha AAAA-MM-DD a medianoche UTC, que ApexCharts muestra en UTC).
     * Eje «mes» y «periodo»: X de categorías; con varias series se alinean por mes (los meses AAAA-MM se ordenan como
     * texto), y donde una serie no tiene punto queda null: sin barra ni punto, nada inventado.
     */
    function prepararSeries(series, eje) {
        if (eje === 'fecha') {
            return {
                categorias: null,
                series: series.map(function (entrada) {
                    return {
                        name: entrada.nombre,
                        data: entrada.datos.serie.map(function (punto) {
                            return { x: Date.parse(punto.fecha + 'T00:00:00Z'), y: Number(punto.valor) };
                        })
                    };
                }),
                originales: series.map(function (entrada) { return entrada.datos.serie; })
            };
        }

        var claves = [];
        var etiquetas = {};
        series.forEach(function (entrada) {
            entrada.datos.serie.forEach(function (punto) {
                var clave = claveDePeriodo(punto.periodo);
                if (!(clave in etiquetas)) {
                    claves.push(clave);
                    etiquetas[clave] = etiquetaDePeriodo(punto.periodo);
                }
            });
        });
        if (eje === 'mes') {
            claves.sort();
        }
        var originales = series.map(function (entrada) {
            var porClave = {};
            entrada.datos.serie.forEach(function (punto) { porClave[claveDePeriodo(punto.periodo)] = punto; });
            return claves.map(function (clave) { return porClave[clave] || null; });
        });

        return {
            categorias: claves.map(function (clave) { return etiquetas[clave]; }),
            series: series.map(function (entrada, indice) {
                return {
                    name: entrada.nombre,
                    data: originales[indice].map(function (punto) { return punto === null ? null : Number(punto.valor); })
                };
            }),
            originales: originales
        };
    }

    function configuracion(opciones, preparadas, colores) {
        var series = preparadas.series;
        var originales = preparadas.originales;
        var esLinea = opciones.tipo === 'line';

        function puntoDe(contexto) {
            var serie = contexto && originales[contexto.seriesIndex];
            return serie ? serie[contexto.dataPointIndex] || null : null;
        }

        return {
            chart: {
                type: opciones.tipo,
                height: opciones.alto || 260,
                fontFamily: 'inherit',
                toolbar: { show: false },
                zoom: { enabled: false },
                animations: { enabled: false },
                locales: [tg.locale],
                defaultLocale: 'es'
            },
            series: series,
            colors: colores,
            dataLabels: { enabled: false },
            stroke: esLinea ? { width: 2, curve: 'straight' } : { show: true, width: 2, colors: ['transparent'] },
            markers: esLinea ? { size: 4, strokeWidth: 2, strokeColors: '#fff', hover: { sizeOffset: 2 } } : { size: 0 },
            plotOptions: { bar: { borderRadius: 4, borderRadiusApplication: 'end', columnWidth: '60%' } },
            grid: { borderColor: '#eceef1', strokeDashArray: 3 },
            legend: { show: opciones.series.length > 1, showForSingleSeries: true, formatter: function (nombre) { return escapar(nombre); } },
            xaxis: preparadas.categorias === null
                ? { type: 'datetime', labels: { datetimeUTC: true }, tooltip: { enabled: false } }
                : { type: 'category', categories: preparadas.categorias, tooltip: { enabled: false } },
            yaxis: { forceNiceScale: true },
            tooltip: {
                shared: false,
                intersect: false,
                x: {
                    formatter: function (valor, contexto) {
                        var punto = puntoDe(contexto);
                        if (punto === null) {
                            return escapar(preparadas.categorias ? preparadas.categorias[contexto.dataPointIndex] : '');
                        }
                        return escapar(punto.fecha || etiquetaDePeriodo(punto.periodo));
                    }
                },
                y: {
                    title: { formatter: function (nombre) { return escapar(nombre); } },
                    formatter: function (valor, contexto) {
                        var punto = puntoDe(contexto);
                        if (punto === null) {
                            return '';
                        }
                        return escapar(String(punto.valor));
                    }
                }
            }
        };
    }

    /**
     * Una línea por serie: cuándo se actualizó y, si corresponde, la insignia de posiblemente desactualizado. Con varias
     * series, cada línea lleva el nombre de la suya; una serie sola y vacía no lleva línea, porque ya la explica el
     * estado vacío.
     */
    function pintarEstado(lista, series, zona) {
        lista.textContent = '';
        series.forEach(function (entrada) {
            if (series.length === 1 && !entrada.datos.actualizado_en) {
                return;
            }
            var linea = document.createElement('li');
            var texto = entrada.datos.actualizado_en
                ? window.Tabla.reemplazar(tg.actualizado, { fecha: fechaHora(entrada.datos.actualizado_en, zona) })
                : tg.serie_vacia;
            linea.textContent = series.length > 1 ? entrada.nombre + ' · ' + texto : texto;
            if (entrada.datos.posiblemente_desactualizado) {
                var insignia = document.createElement('span');
                var icono = document.createElement('i');
                insignia.className = 'badge bg-warning text-dark ms-2';
                icono.className = 'bi bi-exclamation-triangle me-1';
                icono.setAttribute('aria-hidden', 'true');
                insignia.appendChild(icono);
                insignia.appendChild(document.createTextNode(tg.desactualizado));
                linea.appendChild(insignia);
            }
            lista.appendChild(linea);
        });
    }

    /**
     * Dibuja un bloque de gráfica, o su estado vacío si ninguna serie tiene puntos. Vuelve a dibujar si ya estaba.
     *
     * @param {HTMLElement} bloque el elemento de la vista con [data-lienzo], [data-vacio] y [data-estado]
     * @param {{tipo: string, eje: string, alto?: number, series: Array<{nombre: string, datos: object}>}} opciones
     *        tipo «line» o «bar»; eje «fecha», «mes» o «periodo»; datos es una SerieDeGrafico tal como llega de la API
     */
    function dibujar(bloque, opciones) {
        var lienzo = bloque.querySelector('[data-lienzo]');
        var vacio = bloque.querySelector('[data-vacio]');
        var anterior = dibujadas.get(bloque);
        if (anterior) {
            anterior.destroy();
            dibujadas.delete(bloque);
        }

        bloque.hidden = false;
        pintarEstado(bloque.querySelector('[data-estado]'), opciones.series, bloque.closest('[data-zona]').dataset.zona);

        var colores = [];
        var conPuntos = opciones.series.filter(function (entrada, indice) {
            if (entrada.datos.serie.length === 0) {
                return false;
            }
            colores.push(COLORES[indice % COLORES.length]);
            return true;
        });
        if (conPuntos.length === 0) {
            vacio.textContent = tg.sin_datos;
            vacio.hidden = false;
            lienzo.hidden = true;
            return;
        }

        vacio.hidden = true;
        lienzo.hidden = false;
        var grafica = new window.ApexCharts(lienzo, configuracion(opciones, prepararSeries(conPuntos, opciones.eje), colores));
        grafica.render();
        dibujadas.set(bloque, grafica);
    }

    /** Oculta un bloque cuya serie no llegó (la API omite lo que el usuario no puede ver). */
    function ocultar(bloque) {
        var anterior = dibujadas.get(bloque);
        if (anterior) {
            anterior.destroy();
            dibujadas.delete(bloque);
        }
        bloque.hidden = true;
    }

    window.Graficas = { dibujar: dibujar, ocultar: ocultar };
})();
