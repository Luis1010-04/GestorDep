/*
 * Avisos y confirmaciones sobre SweetAlert2 (F3). Es el único archivo que llama a Swal: las vistas y los scripts de
 * los módulos usan window.Avisos. Los textos salen de lang/es/interfaz.php por data-textos.
 *
 * - exito(texto): ventana con icono de éxito y botón Aceptar.
 * - error(detalle): un 401 lleva al ingreso; un 419 (sesión vencida) avisa que el cambio no se guardó y, al aceptar, lleva
 *   al ingreso; cualquier otro error abre una ventana con icon: 'error' y el mensaje que corresponde a su código
 *   (CA-GEN-003), sin trazas ni detalles internos. Acepta un error de Api o un texto.
 * - aviso(texto, icono): aviso breve en la esquina superior derecha, sin botón, que se cierra solo a los 5 s y se detiene
 *   mientras el cursor está encima (FRONT-AUDITORIA, AF-14; antes duraba 1,5 s).
 * - confirmar(opciones): resuelve con true solo si el usuario confirma; peligro pinta el botón de rojo. Con motivo: true
 *   (FRONT-R8c, corrección de docs/convenciones-api.md §4.1) pide además el motivo, que no puede quedar vacío, y resuelve
 *   con ese texto, o con null si el usuario cancela.
 * - advertencias(lista, textoDeExito): las advertencias[] de un 200 o 201; la API ya guardó. Sin advertencias, el aviso
 *   breve de éxito; con ellas, una ventana de advertencia con el éxito de título y los mensajes como texto.
 * Ningún aviso de éxito se muestra antes de la respuesta del servidor (CA-FOR-003): quien llama decide cuándo.
 */
(function () {
    'use strict';

    var textos = window.Api.textos();
    var clasesDeBotones = { confirmButton: 'btn btn-primary mx-1', cancelButton: 'btn btn-outline-secondary mx-1' };

    function mostrar(opciones) {
        return window.Swal.fire(Object.assign({
            buttonsStyling: false,
            customClass: clasesDeBotones,
            confirmButtonText: textos.aceptar,
            cancelButtonText: textos.cancelar
        }, opciones));
    }

    function mensajeDeError(detalle) {
        if (detalle.status === 0) {
            return textos.sin_conexion;
        }
        // no_es_registrante (FRONT-R8b): solo quien registró el estado oficial lo cambia; su mensaje dice por qué.
        if (detalle.status === 403) {
            return detalle.codigo === 'no_es_registrante' && detalle.mensaje ? detalle.mensaje : textos.sin_autorizacion;
        }
        if (detalle.status === 404) {
            return textos.no_disponible;
        }
        if (detalle.status === 429) {
            var minutos = detalle.retryAfter === null ? null : Math.ceil(detalle.retryAfter / 60);
            return minutos === null ? (detalle.mensaje || textos.error_generico) : window.Tabla.reemplazar(textos.bloqueada, { minutos: minutos });
        }
        if ((detalle.status === 409 || detalle.status === 422) && detalle.mensaje) {
            return detalle.mensaje;
        }
        return textos.error_generico;
    }

    function exito(texto) {
        return mostrar({ icon: 'success', text: texto });
    }

    function error(detalle) {
        if (typeof detalle === 'string') {
            return mostrar({ icon: 'error', text: detalle });
        }
        if (detalle && detalle.status === 401) {
            window.location.assign('/ingreso?expirada=1');
            return Promise.resolve();
        }
        // 419 (FRONT-AUDITORIA, AF-01): la sesión venció y la API rechazó la escritura sin guardar nada.
        if (detalle && detalle.status === 419) {
            return mostrar({ icon: 'error', text: textos.sesion_vencida, allowOutsideClick: false }).then(function () {
                window.location.assign('/ingreso?expirada=1');
            });
        }
        return mostrar({ icon: 'error', text: mensajeDeError(detalle || {}) });
    }

    function aviso(texto, icono) {
        return window.Swal.fire({
            toast: true,
            position: 'top-end',
            icon: icono || 'success',
            text: texto,
            showConfirmButton: false,
            timer: 5000,
            timerProgressBar: true,
            didOpen: function (ventana) {
                ventana.addEventListener('mouseenter', window.Swal.stopTimer);
                ventana.addEventListener('mouseleave', window.Swal.resumeTimer);
            }
        });
    }

    /** El título va como texto (titleText): suele llevar nombres que llegan de la API, y title de SweetAlert2 es HTML. */
    function confirmar(opciones) {
        var ventana = {
            icon: opciones.peligro ? 'warning' : 'question',
            titleText: opciones.titulo,
            text: opciones.texto,
            showCancelButton: true,
            focusCancel: true,
            confirmButtonText: opciones.boton || textos.aceptar,
            customClass: {
                confirmButton: (opciones.peligro ? 'btn btn-danger' : 'btn btn-primary') + ' mx-1',
                cancelButton: clasesDeBotones.cancelButton
            }
        };
        if (opciones.motivo) {
            Object.assign(ventana, {
                input: 'textarea',
                inputLabel: textos.motivo,
                focusCancel: false,
                inputValidator: function (valor) {
                    return valor && valor.trim() !== '' ? null : textos.motivo_obligatorio;
                }
            });
        }
        return mostrar(ventana).then(function (resultado) {
            if (opciones.motivo) {
                return resultado.isConfirmed === true ? resultado.value.trim() : null;
            }
            return resultado.isConfirmed === true;
        });
    }

    /** Los mensajes van como texto, no como HTML: llegan de la API y pueden llevar nombres (de jugadores, por ejemplo). */
    function advertencias(lista, textoDeExito) {
        if (!lista || lista.length === 0) {
            return aviso(textoDeExito);
        }
        return mostrar({
            icon: 'warning',
            titleText: textoDeExito,
            text: lista.map(function (advertencia) {
                return advertencia.mensaje;
            }).join(' ')
        });
    }

    window.Avisos = { exito: exito, error: error, aviso: aviso, confirmar: confirmar, advertencias: advertencias };
})();
