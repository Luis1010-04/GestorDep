/*
 * Vista para convocar (FRONT-R7c, HU-24): el texto de la disponibilidad y de las cinco dimensiones de VistaParaConvocar,
 * para la página del equipo (para convocar), la del partido (vista de los convocados) y la ficha. Solo presenta lo que
 * manda la API (DA-94): los promedios, los porcentajes, el orden por desempeño (DA-106) y la marca de posiblemente
 * desactualizado (RNF-04, DA-98) vienen calculados; aquí no se recalcula ni se reordena nada. Cada dimensión termina con
 * su fecha de actualización y, si la API la marca, «Posiblemente desactualizado».
 * - preparar(): pide GET /tipos-prueba una vez por página, para nombrar las pruebas del estado físico.
 * - dimensiones(vista, zona): el texto de cada dimensión, con su nombre en la API.
 * - columnas(zona): las columnas de DataTables de una lista de vistas: jugador, matrícula y las seis dimensiones.
 * - nombre(jugador): «Apellidos, Nombres».
 */
(function () {
    'use strict';

    var textos = window.Api.textos();
    var tv = textos.convocar;
    var te = textos.estatus;
    var tj = textos.jugadores;
    var tiposDePrueba = {};
    var tipos = null;

    function preparar() {
        if (!tipos) {
            tipos = window.Api.solicitar('GET', '/tipos-prueba').then(function (respuesta) {
                respuesta.datos.forEach(function (tipo) {
                    tiposDePrueba[tipo.id] = tipo;
                });
            }, function (error) {
                window.Avisos.error(error);
            });
        }
        return tipos;
    }

    function nombre(jugador) {
        return jugador.apellidos + ', ' + jugador.nombres;
    }

    function conDato(valor) {
        return valor === null || valor === undefined ? tj.sin_dato : String(valor);
    }

    function porcentaje(valor) {
        return valor === null ? tj.sin_dato : tv.porcentaje.replace(':valor', valor);
    }

    /** Cierra la dimensión con su fecha de actualización y, si la API la marca, «Posiblemente desactualizado». */
    function conActualizacion(partes, dimension, zona) {
        partes.push(dimension.actualizado_en ? tv.actualizado.replace(':fecha', window.Fechas.mostrar(dimension.actualizado_en, zona)) : tv.sin_actualizacion);
        if (dimension.posiblemente_desactualizado) {
            partes.push(tv.desactualizado);
        }
        return partes.join(' · ');
    }

    function textoDeDisponibilidad(disponibilidad, zona) {
        var partes = [te.estados[disponibilidad.estado] || disponibilidad.estado];
        if (disponibilidad.fecha_estimada_regreso) {
            partes.push(te.regreso.replace(':fecha', disponibilidad.fecha_estimada_regreso));
        }
        if (disponibilidad.aviso_pendiente) {
            partes.push(tv.aviso_pendiente);
        }
        return conActualizacion(partes, disponibilidad, zona);
    }

    function textoDeRendimiento(rendimiento, zona) {
        var partes = [
            rendimiento.promedio === null ? tv.sin_evaluacion : tv.promedio.replace(':valor', rendimiento.promedio),
            te.resultados[rendimiento.resultado] || rendimiento.resultado
        ];
        return conActualizacion(partes, rendimiento, zona);
    }

    function textoDeSituacion(situacion, zona) {
        if (situacion.periodo === null) {
            return conActualizacion([tv.sin_periodo], situacion, zona);
        }
        var partes = [situacion.periodo.nombre, tv.promedio.replace(':valor', conDato(situacion.promedio))];
        if (situacion.porcentaje_asistencia !== null) {
            partes.push(tv.asistencia_clases.replace(':valor', situacion.porcentaje_asistencia));
        }
        if (situacion.nivel_riesgo) {
            partes.push(tj.niveles[situacion.nivel_riesgo] || situacion.nivel_riesgo);
        }
        partes.push(tv.reprobadas.replace(':numero', situacion.materias_reprobadas));
        partes.push(tv.sin_calificar.replace(':numero', situacion.materias_sin_calificar));
        if (situacion.dato_incompleto) {
            partes.push(tv.dato_incompleto);
        }
        return conActualizacion(partes, situacion, zona);
    }

    /** La del equipo y la de las capturas del usuario, cada una con su propia actualización (DA-111). */
    function textoDeAsistencia(asistencia, zona) {
        return [
            conActualizacion([tv.asistencia_equipo.replace(':valor', porcentaje(asistencia.equipo.porcentaje))], asistencia.equipo, zona),
            conActualizacion([tv.asistencia_mis_capturas.replace(':valor', porcentaje(asistencia.de_mis_capturas.porcentaje))], asistencia.de_mis_capturas, zona)
        ].join('; ');
    }

    /** Con conMedicion en false (las descargas, FRONT-AUDITORIA AF-15) no lleva peso, estatura ni IMC. */
    function textoDeEstadoFisico(estado, zona, conMedicion) {
        var partes = [];
        var medicion = estado.ultima_medicion;
        if (conMedicion !== false) {
            if (medicion) {
                partes.push(tv.peso.replace(':valor', medicion.peso_kg), tv.estatura.replace(':valor', medicion.estatura_cm), tv.imc.replace(':valor', medicion.imc));
            } else {
                partes.push(tv.sin_medicion);
            }
        }
        estado.pruebas.forEach(function (prueba) {
            var tipo = tiposDePrueba[prueba.tipo_prueba_id];
            partes.push(tv.prueba
                .replace(':tipo', tipo ? tipo.nombre : tv.tipo_no_disponible)
                .replace(':resultado', prueba.resultado)
                .replace(':unidad', tipo ? tipo.unidad : '').trim());
        });
        if (partes.length === 0) {
            partes.push(tv.sin_pruebas);
        }
        return conActualizacion(partes, estado, zona);
    }

    function textoDeProgreso(progreso, zona) {
        if (!progreso.primero) {
            return conActualizacion([tv.sin_progreso], progreso, zona);
        }
        var partes = [tv.primero.replace(':valor', progreso.primero.valor).replace(':fecha', progreso.primero.fecha)];
        if (progreso.ultimo) {
            partes.push(tv.ultimo.replace(':valor', progreso.ultimo.valor).replace(':fecha', progreso.ultimo.fecha));
        }
        return conActualizacion(partes, progreso, zona);
    }

    var textoDe = {
        disponibilidad: textoDeDisponibilidad,
        rendimiento_reciente: textoDeRendimiento,
        situacion_academica: textoDeSituacion,
        asistencia: textoDeAsistencia,
        estado_fisico: textoDeEstadoFisico,
        progreso: textoDeProgreso
    };

    function dimensiones(vista, zona) {
        var resultado = {};
        Object.keys(textoDe).forEach(function (dimension) {
            resultado[dimension] = textoDe[dimension](vista[dimension], zona);
        });
        return resultado;
    }

    /**
     * Lo que llevan las descargas en vez del texto de la pantalla (FRONT-AUDITORIA, AF-15, decisión del responsable del
     * 05/12/2026): la disponibilidad solo como «Disponible» o «No disponible» y el estado físico sin peso, estatura ni IMC.
     */
    var paraDescargar = {
        disponibilidad: function (valor) { return window.Estatus.textoParaDescargar(valor); },
        estado_fisico: function (valor, zona) { return textoDeEstadoFisico(valor, zona, false); }
    };

    function columnas(zona) {
        return [{ data: 'jugador', texto: nombre }, { data: 'jugador.matricula' }].concat(Object.keys(textoDe).map(function (dimension) {
            var columna = { data: dimension, texto: function (valor) { return textoDe[dimension](valor, zona); } };
            if (paraDescargar[dimension]) {
                columna.exportar = function (valor) { return paraDescargar[dimension](valor, zona); };
            }
            return columna;
        }));
    }

    window.Convocar = { preparar: preparar, dimensiones: dimensiones, columnas: columnas, nombre: nombre };
})();
