# FRONT-R8b: salud

Rama `frontend/blade-niceadmin`, sobre `d403916` (FRONT-R7b).
- **Orden:** del responsable, del 03/12/2026 (la misma que autoriza las rebanadas que faltan de DAF-14, una tras otra).
- **Entorno:** proyecto Docker `gestordep-front`, con la web en `http://127.0.0.1:8001`.

## Resumen

- La ficha del jugador suma, para el entrenador, las acciones de salud del plan:
  - confirmar o descartar un aviso pendiente (HU-20);
  - cambiar el estado oficial o dar de alta (HU-30);
  - una pestaña nueva, Lesiones, con el listado, el detalle y la corrección de las lesiones que él registró (RN-15).
- Los tres historiales de salud (HU-26) van en la pestaña de lo que registran: avisos en «Avisos de lesión», estado oficial en «Disponibilidad» y lesiones en «Lesiones».
- Cada envío pide confirmación con SweetAlert2; la de descartar es de peligro. El 403 `no_es_registrante` muestra el mensaje de la API.
- Ninguna tabla de salud ofrece descargas (DAF-16).
- `make verificar` pasó, con código 0: 2543 pruebas y sin avisos de seguridad.

## Resultado

**Pestaña «Avisos de lesión»** (de FRONT-R4)
- **Columna «Acciones»,** solo para el entrenador y no exportable. Los botones Confirmar y Descartar aparecen solo en los avisos pendientes.
  - Para saber si mostrarla, la tabla de R4 ahora se crea después de conocer la sesión (`Sesion.usuario`). Sus cinco columnas no cambian.
- **Confirmar:** una tarjeta con el estado oficial (Elija, Apto, Con molestia, Lesionado) y el detalle: tipo, zona, causa, fecha estimada de regreso y nota (opcional).
  - Con «Apto», los cinco campos del detalle se deshabilitan y se ocultan, y `Formularios.datos` no los envía. El contrato los prohíbe con `apto` (DD-57).
  - La confirmación dice que el estado oficial cambia para sus entrenadores y docentes, y que el usuario queda como registrante.
- **Descartar:** una tarjeta con el motivo (`nota_descarte`). La confirmación es de peligro y lleva la fecha del aviso en el título.
- **Historial de los avisos,** debajo de la tabla.
- **Cambio en lo de R4:** al registrar un aviso se recarga también su historial (encontrado en el navegador; ver «Pruebas»).

**Pestaña «Disponibilidad»**
- **Si el estado no es «Apto»,** el entrenador ve dos formularios:
  - cambiar el estado (Con molestia o Lesionado) y la fecha estimada de regreso, con los valores vigentes ya puestos;
  - dar de alta, con la fecha de alta opcional (vacía, la API usa la de hoy).
- **Con «Apto»** los formularios no se muestran.
- **Historial del estado oficial,** para docente y entrenador.

**Pestaña «Lesiones»** (nueva, solo entrenador)
- **Tabla** de `GET /jugadores/{jugador}/lesiones` (solo las que registró el usuario), en modo servidor y sin descarga, con un botón «Ver».
- **Detalle** de `GET /lesiones/{lesion}` y **corrección** de tipo, zona, causa y nota con `PATCH /lesiones/{lesion}`.
  - Un 404 del detalle muestra «La lesión no existe o usted no la registró.».
  - La ayuda aclara que la fecha estimada vigente y el alta se cambian desde el estado oficial, y que la de la lesión es la que se registró al confirmar (DA-02, `docs/hitos/f1-h5.md:105`).
  - Ese texto lo cambié después de las capturas. En el navegador vi que, tras cambiar la fecha del estado a 2026-12-10, la lesión seguía con 2026-12-15 (pasos 7 y 9). Es lo que dice DA-02, pero el texto anterior podía hacer creer que la de la lesión también cambiaba. La captura `r8b-09` muestra el texto anterior.
- **Historial de las lesiones.**

**Después de guardar,** `refrescarSalud()` recarga lo que ya está a la vista: el estado oficial (si se abrió), los avisos, las lesiones y sus historiales.

**`avisos.js`:** el 403 con código `no_es_registrante` muestra el mensaje de la API, «Solo quien registró el estado oficial puede modificarlo.». Cualquier otro 403 sigue mostrando «No tiene autorización para esta acción.».
- Así se cumplen las dos líneas del plan que lo tocan: el §3 (línea 90) pide que avise que no hay autorización, y la fila de R8b (línea 257) pide que tenga su propio mensaje.

## Archivos

**Creados**
- `backend/tests/Feature/Web/SaludTest.php`.
- Este reporte, `docs/reportes/capturas/front-r8b/` (17 capturas) y `docs/reportes/logs/front-r8b/`.

**Modificados**
- `backend/resources/views/modulos/jugadores/ver.blade.php`: la pestaña Lesiones y su panel; las acciones y el historial en Disponibilidad; la columna de acciones, las tarjetas y el historial en Avisos.
- `backend/public/assets/js/modulos/jugadores/ver.js`: el bloque de salud (FRONT-R8b) y la recarga del historial de avisos en el envío de R4.
- `backend/public/assets/js/comun/avisos.js`: el mensaje del 403 `no_es_registrante`.
- `backend/lang/es/interfaz.php`: claves nuevas en `avisos`, `disponibilidad` y `js.estatus`, la sección `lesiones` y `jugadores.pestanas.lesiones`.
- `docs/trazabilidad.md`: los endpoints de R8b en la fila de `/jugadores/{jugador}`.
  - Sus criterios pasan de «CA-TAB-001» a «CA-TAB-001 a 004», porque la página suma cuatro tablas paginadas con `Tabla.crear`.

No cambian rutas, controladores ni pruebas existentes: todo va en la ficha, que ya existía.

## Integración

- `POST /avisos-lesion/{aviso}/confirmacion` y `POST /avisos-lesion/{aviso}/descarte`.
- `PATCH /jugadores/{jugador}/estado-disponibilidad` y `POST /jugadores/{jugador}/estado-disponibilidad/alta`.
- `GET /jugadores/{jugador}/lesiones`; `GET` y `PATCH /lesiones/{lesion}`.
- `GET /jugadores/{jugador}/historial/avisos-lesion`, `/historial/estados-disponibilidad` y `/historial/lesiones`.

## Pruebas

| N.º | Prueba (`SaludTest`) | Antes de implementar |
|---|---|---|
| FRONT-R8b 1 | La ficha suma la pestaña Lesiones después de Avisos, solo para el entrenador y oculta hasta conocer la sesión (CA-LAY-002, RN-15) | Falló |
| FRONT-R8b 2 | Cada formulario de salud tiene exactamente los campos de su endpoint; la nota, la fecha de alta y la nota de la lesión son opcionales y no se envían vacías (CA-FOR-001, HU-20, HU-30) | Falló |
| FRONT-R8b 3 | Al confirmar como apto se deshabilitan los cinco campos que el contrato prohíbe, y `Formularios.datos` no envía los deshabilitados (DD-57) | Falló |
| FRONT-R8b 4 | Lesiones y los tres historiales no ordenan por la API ni ofrecen descargas (DAF-16); las columnas de acciones no se exportan (CA-TAB-003) | Falló |
| FRONT-R8b 5 | Descartar (de peligro), confirmar, cambiar el estado, dar de alta y corregir una lesión piden confirmación antes de enviar (CA-FOR-003, HU-20, HU-30) | Falló |
| FRONT-R8b 6 | El 403 `no_es_registrante` muestra el mensaje de la API (HU-20, RN-16) | Falló |
| FRONT-R8b 7 | Las acciones sobre los avisos, solo para el entrenador y en los pendientes; las del estado, solo para el entrenador y si no es apto (HU-20, HU-30, CA-LAY-002) | Falló |
| FRONT-R8b 8 | La tabla y el detalle de la lesión y los tres historiales muestran los campos de su endpoint; los cambios se leen «campo: antes → después» (HU-26, RN-15) | Falló |
| FRONT-R8b 9 | Los textos de salud salen de `lang/es/interfaz.php` | Falló |
| FRONT-R8b 10 | Después de guardar se recarga lo de salud que está a la vista; al registrar un aviso, también su historial (HU-26) | Falló (escrita después; ver abajo) |

**Logs antes de implementar**
- **`front-r8b-pruebas-antes.log`:** 9 fallos, las 9 nuevas, por la razón correcta: faltaban los elementos, los patrones del script y las claves. Las 122 existentes pasaban.
- **Ajustes después de ese log,** sin debilitar:
  - FRONT-R8b 2 comparaba los `data-opcional` de toda la ficha en un orden que no era el del DOM. Ahora los compara por formulario, lo que es más estricto.
  - FRONT-R8b 5 esperaba `te.descartar_titulo,`, pero el título lleva la fecha con `.replace(':fecha', …)`. Ahora exige `peligro: true` en el mismo objeto de opciones.
- **FRONT-R8b 10, escrita después de implementar.** En el paso 1 del navegador vi que el historial de avisos no se recargaba al registrar uno, y lo corregí sin escribir antes la prueba. La recarga tras guardar (`refrescarSalud`) tampoco tenía prueba. Para no dejarlas sin cubrir:
  - escribí FRONT-R8b 10;
  - quité la corrección y la prueba falló en la aserción del aviso creado (`front-r8b-prueba-10-antes.log`, línea 237);
  - quité una llamada a `refrescarSalud()` y falló con «4 is identical to 5» (`front-r8b-prueba-10-sin-refrescar.log`);
  - restauré el código y comprobé que vuelven a estar las cinco llamadas a `refrescarSalud()` y la recarga del historial (`ver.js:345`), y que `node --check` pasa. Luego pasó la prueba.

**Contrato de vistas:** la ficha ya está en `paginasConContrato()`. Así, FRONT-R3 9, 10 y 11 y FRONT-R6 10 comparan con `docs/api/openapi.yaml` los `data-endpoint`, `data-campo`, controles y opciones nuevos. Las opciones de estado y causa son las del enum.

**Después:** pasan las 132 pruebas de `tests/Feature/Web` y `EntornoDePruebasTest`.

**`make verificar`** (`docs/reportes/logs/front-r8b/front-r8b-verificar.log`): **pasó**, con código 0.
- Pint: 1052 archivos. PHPStan, sin errores.
- 2543 pruebas (18 994 aserciones), en 363 s.
- Cobertura: Dominio 100,0 %, Aplicación 99,7 % e Infraestructura y HTTP 99,5 %.
- Sin avisos de seguridad.

**Comprobación previa:** antes de cada corrida, `docker compose -p gestordep top app` y `docker compose -p gestordep-front top app` no mostraban `pest` ni `phpunit`.

**Corrida descartada:** `backend/build/front-r8b-verificar-sin-prueba-10.log`. Pasó con 2542 pruebas, pero es anterior a FRONT-R8b 10 y al cambio del texto de ayuda de la lesión.

**CI de la rebanada anterior:** FRONT-R7b (`d403916`) pasó en las dos corridas del #38: 47330833083 (`pull_request`) y 47330826452 (`push`).

## Comprobación en navegador (verificado)

Playwright contra `http://127.0.0.1:8001`, el 04/12/2026 (hora local). Datos inventados.
- Como `entrenador1@example.test`: Prueba 1008, 1009 y 1010 del «Equipo de prueba B».
- Como `docente@example.test`: Prueba 0001 del «Equipo de prueba A».

| N.º | Paso | Resultado observado | Captura |
|---|---|---|---|
| 1 | 1009: registrar un aviso | Aparece pendiente, con Confirmar y Descartar | `r8b-01-aviso-pendiente-con-acciones.png` |
| 2 | Confirmarlo como «Lesionado» sin detalle | 422 junto a cada campo, con el mensaje de la API | `r8b-02-confirmar-sin-detalle-422.png` |
| 3 | Completar el detalle y enviar | Confirmación «¿Confirmar el aviso?» | `r8b-03-confirmar-aviso.png` |
| 4 | Aceptar | «Aviso confirmado.»; el aviso queda sin botones y el historial dice «Estado: Pendiente → Confirmado» | `r8b-04-aviso-confirmado-e-historial.png` |
| 5 | Pestaña Disponibilidad | «Lesionado», con los formularios de cambio y alta y el historial | `r8b-05-disponibilidad-lesionado.png` |
| 6 | Cambiar a «Con molestia», regreso 2026-12-10 | Confirmación «¿Cambiar el estado oficial a «Con molestia»?» | `r8b-06-confirmar-cambio-de-estado.png` |
| 7 | Aceptar | «Estado cambiado.»; el historial suma el cierre del anterior y el nuevo (3 entradas) | `r8b-07-estado-cambiado-e-historial.png` |
| 8 | Pestaña Lesiones, «Ver», zona «Muslo derecho» | Confirmación «¿Corregir el detalle de la lesión?» | `r8b-08-confirmar-correccion-de-lesion.png` |
| 9 | Aceptar | «Lesión corregida.»; tabla, detalle e historial con «Zona: Muslo → Muslo derecho» | `r8b-09-lesion-corregida-e-historial.png` |
| 10 | 1008: aviso nuevo y «Descartar» sin motivo | Confirmación de peligro con la fecha; al aceptar, 422 «El campo nota descarte es obligatorio.» junto al campo | `r8b-10-confirmar-descarte.png` |
| 11 | Escribir el motivo, enviar y aceptar | «Aviso descartado.»; tarjeta cerrada, aviso sin botones e historial con el motivo | `r8b-11-aviso-descartado-e-historial.png` |
| 12 | 1010: aviso nuevo, «Confirmar» y elegir «Apto» | El detalle se oculta y sus cinco campos quedan deshabilitados (comprobado en el DOM) | `r8b-12-confirmar-como-apto-sin-detalle.png` |
| 13 | Aceptar y abrir Disponibilidad | «Apto», sin formularios de cambio; historial con el alta del estado | `r8b-13-apto-sin-cambios-de-estado.png` |
| 14 | 1009: «Dar de alta» con la fecha vacía | Confirmación «¿Dar de alta al jugador?» | `r8b-14-confirmar-alta.png` |
| 15 | Aceptar | «Alta registrada.»; «Apto», sin formularios, historial de 5 entradas. En Lesiones, la lesión queda con alta 2026-12-04 y su historial dice «Alta: Sin dato → 2026-12-04» | `r8b-15-alta-registrada-e-historial.png` |
| 16 | Docente, 0001, Disponibilidad | Sin acciones de estado ni pestaña Lesiones; historial visible | `r8b-16-docente-disponibilidad-sin-acciones.png` |
| 17 | Docente, 0001, Avisos de lesión | Formulario de aviso (HU-19), tabla sin columna «Acciones» e historial | `r8b-17-docente-avisos-sin-acciones.png` |

**403 `no_es_registrante`: no comprobado en navegador.** Haría falta otro entrenador del mismo jugador.
- `entrenador2@example.test` no tiene equipos. Lo vi con una consulta de solo lectura a `entrenador_equipo`.
- No hay API para asignar entrenadores, y no escribo en la base.
- Lo cubre solo FRONT-R8b 6.

**Consola:** ninguna página dio errores de JavaScript.
- `r8b-consola-entrenador.log`: solo los dos 422 provocados en los pasos 2 y 10.
- `r8b-consola-docente.log`: abarca toda la sesión del navegador, también la parte del entrenador. Del docente solo hay un 404 de `GET /jugadores/{1009}`: abrí primero la ficha de 1009, que no está en su alcance, y luego elegí a 0001.

**Red:** `r8b-red-entrenador.log` y `r8b-red-docente.log`.
- Las escrituras a la API son las de la tabla, sin otras.
- Además hay `POST /_boost/browser-logs`: es el registro de consola de Laravel Boost en desarrollo, no de la aplicación.

Al terminar se cerró la sesión de la aplicación y el navegador.

**Datos que quedan en el entorno** (equipo B), todos inventados y creados por la API:
- **Prueba 1009:**
  - aviso `01a240fc-502f…`, confirmado como lesionado;
  - estado cambiado a con molestia y luego alta: hoy está «Apto»;
  - lesión `01a240fc-d6ea…` («Distensión de prueba», «Muslo derecho», partido), con alta 2026-12-04.
- **Prueba 1008:** aviso `01a240ff-41b3…`, descartado.
- **Prueba 1010:** aviso `01a240ff-d28a…`, confirmado como apto.

## Criterios

- **Cumplidos:** CA-GEN-001, 003 y 005; CA-TAB-001 a 004; CA-FOR-001 a 003; CA-LAY-002. Por historia:
  - HU-20: confirmar y descartar avisos; el registrante.
  - HU-26: los tres historiales de salud.
  - HU-30: cambiar el estado, la fecha estimada y dar de alta.
  - RN-15: las lesiones y su detalle, solo de quien las registró.

## Lo que no se hizo

- Nada de lo que pide el plan para R8b.
- La comprobación en navegador del 403 `no_es_registrante` (ver arriba).

## Fuera de alcance

- **Mensaje de la API sin «de».** El 422 de la confirmación dice «El campo fecha estimada regreso es obligatorio.» (paso 2), y el del descarte, «El campo nota descarte es obligatorio.» (paso 10). Faltan esos atributos en la traducción de validación del backend. No lo cambié.
- **Marcas 422 detrás de la confirmación.** Si un envío dio 422 y se vuelve a enviar, las marcas del anterior siguen visibles detrás de la ventana de confirmación, y se limpian al aceptar. Es el orden común de los formularios con confirmación.
- **Confirmación antes de la validación.** Descartar sin motivo pide primero la confirmación, y el 422 llega después (paso 10). El front no valida obligatorios: decide la API.
- **Historial con funciones parecidas.** `textoDeCambiosDeSalud` repite la forma del historial académico (R5b) con otros nombres de campos. No las uní, para no tocar R5b.

## Desviaciones

- **Ubicación:**
  - Todo va en la ficha (`views/modulos/jugadores/ver.blade.php` y `assets/js/modulos/jugadores/ver.js`). El plan habla de `Web/RendimientoController.php`, `views/rendimiento/*.blade.php` y `paginas/*.js`, pero las pantallas de R8b son todas «en la ficha». Es la estructura `modulos/` que ordenó el responsable el 24/11 a las 14:15.
  - El código de salud va en el mismo `ver.js` y no en un script aparte. FRONT-R4 7 (`EstatusTest.php:91`) exige que la tabla de avisos, que R8b amplía con sus acciones, se cree en `ver.js`. Las acciones y la recarga tras guardar usan esa misma tabla.
  - Las pruebas van en `SaludTest.php`, no en `RendimientoTest.php`, como R7b usó `EntrenamientosTest.php`.
- **Historiales:** el plan dice «historiales» en la ficha, sin decir dónde. Cada uno va en la pestaña de lo que registra.
