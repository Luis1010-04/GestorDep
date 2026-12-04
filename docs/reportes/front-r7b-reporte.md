# FRONT-R7b: entrenamientos y su asistencia

Rama `frontend/blade-niceadmin`, sobre `b62dd8d` (FRONT-R7a).
- **Orden:** del responsable, del 03/12/2026 (la misma que autoriza las rebanadas que faltan de DAF-14, una tras otra).
- **Entorno:** proyecto Docker `gestordep-front`, con la web en `http://127.0.0.1:8001`.

## Resumen

- La página del equipo suma dos pestañas para el entrenador: Entrenamientos y Asistencia (HU-10, HU-11).
- Página nueva `/entrenamientos/{entrenamiento}`: detalle, modificación, cambio de estado, y captura y corrección de la asistencia.
- Las fechas con hora se escriben y se muestran en la zona de presentación (`data-zona`, DAF-18), no en la del navegador. Lo hace la pieza común nueva `comun/fechas.js`.
- Las advertencias de la API (`empalme_de_lugar`, `jugador_lesionado`) salen después de guardar con `Avisos.advertencias`, como pide el §3 del plan.
- **Dos enmiendas aprobadas por el responsable:**
  - FRONT-R3 9: el campo se busca también en las partes de `allOf`.
  - FRONT-R2 14: `Avisos` ofrece también `advertencias`.
- `make verificar` pasó, con código 0: 2533 pruebas y sin avisos de seguridad.

## Resultado

**Pestaña Entrenamientos** (página del equipo)
- **Formulario para programar:** `inicia_en` y `termina_en` (`datetime-local`), `lugar_id` (selector con `GET /lugares`) y el responsable.
  - El responsable es siempre el propio usuario (PB-03). Se muestra su nombre y se envía su `id` en un campo oculto.
  - Una línea de ayuda dice en qué zona horaria se escriben las horas.
- **Filtros** `filtro[desde]` y `filtro[hasta]` (`date`).
- **Tabla** con DataTables en modo servidor, con descarga. Ordena por `inicia_en` y tiene un enlace «Ver» a cada entrenamiento.
- La columna «Responsable» muestra el nombre del usuario o «Otro entrenador» (PB-03).
- Un lugar que ya no está en `GET /lugares` se muestra «Lugar no disponible» (PB-02).

**Pestaña Asistencia** (página del equipo)
- El resumen de `GET /equipos/{equipo}/asistencia-entrenamientos`: porcentaje, presentes, faltas y faltas justificadas.
- La tabla «Por jugador», en modo cliente y con descarga.

**Página del entrenamiento**
- **Datos:** inicio, fin, lugar, responsable y estado. El título y la miga de pan llevan el nombre del equipo, tomado de `GET /equipos` (PB-04).
- **Mientras está programado:**
  - se puede modificar inicio, fin y lugar;
  - se puede marcar como realizado o cancelarlo. Los dos cambios son irreversibles y piden confirmación; la de cancelar es de peligro.
- **Asistencia:**
  - **Programado o cancelado:** un mensaje explica por qué no hay asistencia.
  - **Realizado:** la tabla de asistencias (modo servidor, con descarga) y la captura.
  - **La captura** tiene una fila por cada jugador de `jugadores_del_equipo` que aún no tiene registro, con un selector sin valor por omisión. Los que se dejan en «Elija» quedan pendientes.
  - **Corregir** pide confirmación con el estado anterior y el nuevo.
  - **Nombres de jugador:** salen de `jugadores_del_equipo`. Uno que ya no está en el equipo o está de baja se muestra «Jugador no disponible» (DA-19).

**Advertencias**
- **Sin advertencias,** el aviso breve de éxito de siempre.
- **Con advertencias,** una ventana con icono de advertencia, el texto de éxito como título y los mensajes como texto, nunca como HTML (FRONT-R5a 10).
- **`jugador_lesionado`** llega con un mensaje genérico. Por eso se le antepone el nombre del jugador que señala su `campo` (`registros.N.jugador_id`).

## Archivos

**Creados**
- `backend/resources/views/modulos/entrenamientos/ver.blade.php`.
- `backend/public/assets/js/modulos/entrenamientos/ver.js` y `backend/public/assets/js/modulos/equipos/entrenamientos.js`.
- `backend/public/assets/js/comun/fechas.js`: `Fechas.mostrar`, `aEntrada` y `aInstante`. Usa `Intl` con `timeZone`; no usa `getTimezoneOffset`.
- `backend/tests/Feature/Web/EntrenamientosTest.php`.
- Este reporte, `docs/reportes/capturas/front-r7b/` (22 capturas) y `docs/reportes/logs/front-r7b/`.

**Modificados**
- `backend/app/Http/Controllers/Web/PaginaController.php`: `entrenamiento()`.
- `backend/routes/web.php`: `/entrenamientos/{entrenamiento}`, con `auth:web` y `whereUuid`.
- `backend/resources/views/modulos/equipos/ver.blade.php`: las dos pestañas, sus paneles y los scripts `comun/fechas.js` y `modulos/equipos/entrenamientos.js`.
- `backend/public/assets/js/comun/avisos.js`: `advertencias(lista, textoDeExito)`.
- `backend/lang/es/interfaz.php`: `equipos.pestanas.{entrenamientos,asistencia}`, las secciones `entrenamientos` y `estados_de_entrenamiento`, y claves nuevas en `js.competencia`.
- `docs/trazabilidad.md`: fila nueva `/entrenamientos/{entrenamiento}`, y los endpoints de R7b en la fila de `/plantel/equipos/{equipo}`.
- Enmiendas, ver «Pruebas»: `tests/Feature/EntornoDePruebasTest.php`, `tests/Feature/Web/PaginasWebTest.php`, `tests/Feature/Web/ContratoDeVistasTest.php` y `tests/Feature/Web/EstructuraDelFrontTest.php`.

## Integración

- `GET` y `POST /equipos/{equipo}/entrenamientos`; `GET /equipos/{equipo}/asistencia-entrenamientos`.
- `GET` y `PATCH /entrenamientos/{entrenamiento}`.
- `GET` y `POST /entrenamientos/{entrenamiento}/asistencias`; `PATCH /asistencias-entrenamiento/{asistencia}`.
- `GET /lugares` (selector y nombres) y `GET /equipos` (nombre del equipo, PB-04).

## Pruebas

| N.º | Prueba (`EntrenamientosTest`) | Antes de implementar |
|---|---|---|
| FRONT-R7b 1 | `/entrenamientos/{entrenamiento}` sin sesión redirige a `/ingreso`; con sesión, 200 con el layout, `data-entrenamiento` y `data-zona`; un identificador que no es UUID da 404 (CA-GEN-005, DAF-18) | Falló |
| FRONT-R7b 2 | Las pestañas Entrenamientos y Asistencia van entre Jugadores y Gráficos, solo para el entrenador y ocultas hasta conocer la sesión (CA-LAY-002) | Falló |
| FRONT-R7b 3 | Cada formulario tiene exactamente los campos de su endpoint; la captura arma sus controles con los jugadores (CA-FOR-001) | Falló |
| FRONT-R7b 4 | Entrenamientos solo ordena por `inicia_en`; asistencias y «por jugador» no ordenan por la API; las acciones no se exportan (CA-TAB-003, F4) | Falló |
| FRONT-R7b 5 | La pestaña Asistencia muestra el resumen y el detalle por jugador (HU-11) | Falló |
| FRONT-R7b 6 | Datos del entrenamiento; realizado, cancelado (de peligro) y corregir piden confirmación antes del `PATCH` (CA-FOR-003) | Falló |
| FRONT-R7b 7 | Las advertencias salen con `Avisos.advertencias` después de guardar, con el nombre del jugador en `jugador_lesionado` (plan §3) | Falló |
| FRONT-R7b 8 | `comun/fechas.js` trabaja en la zona de `data-zona`, no en la del navegador, y las dos páginas lo cargan en orden (DAF-18, DAF-07) | Falló |
| FRONT-R7b 9 | Los textos salen de `lang/es/interfaz.php` | Falló |

**Logs antes de implementar**
- **`front-r7b-pruebas-antes.log`:** 12 fallos, las 9 nuevas y 3 existentes. Las existentes son la lista de rutas, el middleware y FRONT-R3 9, que fallaba porque la página aún no existía.
  - Después de ese log se afinó la expresión de FRONT-R7b 6, para que no pudiera abarcar otra confirmación.
- **`front-r7b-advertencias-antes.log`:** 2 fallos, por la razón correcta: falta la función y falta la exportación en `avisos.js`. Corresponde a la corrección de las advertencias (ver «Desviaciones corregidas»), donde se reescribió FRONT-R7b 7 y se enmendó FRONT-R2 14.

**Enmiendas de listas, sin debilitar** (como en las rebanadas anteriores):
- F1-H0-T03 (`EntornoDePruebasTest`): la lista de rutas registradas suma `entrenamientos/{entrenamiento}`.
- PT-12 15 (`PaginasWebTest`): su middleware (`auth:web`).
- `paginasConContrato()` (`ContratoDeVistasTest`) suma la página del entrenamiento. Así, FRONT-R3 9, 10 y 11 y FRONT-R6 10 comparan sus `data-endpoint`, `data-campo`, controles y `data-orden` con `docs/api/openapi.yaml`.

**Enmiendas aprobadas por el responsable**
- **FRONT-R3 9** (`ContratoDeVistasTest`):
  - La respuesta de `GET /entrenamientos/{entrenamiento}` declara `datos` con `allOf` (`openapi.yaml:7698`). El ayudante no lo recorría y la prueba fallaba con campos que sí existen.
  - `campoDelEsquema` ahora usa `propiedadDelEsquema`, que también entra en las partes de `allOf`. El nombre de la prueba lo dice.
  - Sigue fallando con cualquier campo que no esté en el contrato.
- **FRONT-R2 14** (`EstructuraDelFrontTest`):
  - La lista exacta de `window.Avisos` suma `advertencias`, como pide el §3 del plan. El nombre de la prueba lo dice.
  - El resto de la prueba no cambia. FRONT-R5a 10, sin `title:` ni `html:` en `avisos.js`, sigue igual y pasa.

**Después:** pasan las 122 pruebas de `tests/Feature/Web` y `EntornoDePruebasTest`.

**`make verificar`** (`docs/reportes/logs/front-r7b/front-r7b-verificar.log`): **pasó**, con código 0.
- Pint: 1051 archivos. PHPStan, sin errores.
- 2533 pruebas (18 613 aserciones), en 364 s.
- Cobertura: Dominio 100,0 %, Aplicación 99,7 % e Infraestructura y HTTP 99,5 %.
- Sin avisos de seguridad.

**Comprobación previa:** antes de cada corrida, `docker compose -p gestordep top app` y `docker compose -p gestordep-front top app` no mostraban `pest` ni `phpunit`.

**Corrida descartada:** `backend/build/front-r7b-verificar-con-caja.log`. Es una corrida anterior, con la primera versión de las advertencias. Pasó con 2533 pruebas, pero ya no corresponde al código entregado.

**CI de la rebanada anterior:** FRONT-R7a (`b62dd8d`) pasó en las dos corridas del #38: 47280420633 (`pull_request`) y 47280412658 (`push`).

## Comprobación en navegador (verificado)

Playwright contra `http://127.0.0.1:8001`, del 03/12/2026 al 04/12/2026 (hora local). Datos inventados, como `entrenador1@example.test`, en el «Equipo de prueba B» (7 jugadores). El A tiene 1003 y la captura sería ilegible.

| N.º | Paso | Resultado observado | Captura |
|---|---|---|---|
| 1 | Equipo B, pestaña Entrenamientos | Formulario con la ayuda de zona y el responsable propio; tabla | `r7b-01-equipo-entrenamientos.png` |
| 2 | Programar en un lugar y horario ya usados | Se guarda y avisa `empalme_de_lugar`. *Primera versión, con la caja en la página, sustituida por la ventana: ver paso 18* | `r7b-02-empalme-de-lugar.png` |
| 3 | Programar con el fin antes del inicio | 422 junto al campo «Fin», con el mensaje de la API | `r7b-03-horario-invertido-422.png` |
| 4 | Filtrar por un día | La tabla muestra solo los de ese día | `r7b-04-filtro-por-dia.png` |
| 5 | Filtro «hasta» anterior a «desde» | 422; `tabla.js` muestra el mensaje general de la API (ver «Fuera de alcance») | `r7b-05-filtro-invertido-422.png` |
| 6 | «Ver» un entrenamiento programado | Datos en hora de Ciudad de México, acciones de estado y formulario para modificar | `r7b-06-entrenamiento-programado.png` |
| 7 | Modificarlo a las 20:00–21:00 | «Entrenamiento modificado.» y los datos se actualizan | `r7b-07-entrenamiento-modificado.png` |
| 8 | Marcar como realizado | Confirmación que dice que no se puede deshacer | `r7b-08-confirmar-realizado.png` |
| 9 | Confirmar | Estado «Realizado»; aparecen la captura y la tabla de asistencias | `r7b-09-realizado-captura.png` |
| 10 | Registrar 1004 presente, 1005 falta, 1006 falta justificada y 1007 presente (lesionado) | Se registran; `jugador_lesionado` con «Prueba 1007, Jugador: …». *Primera versión, con la caja, sustituida: ver paso 21* | `r7b-10-asistencia-y-lesionado.png` |
| 11 | Corregir a 1005 de falta a falta justificada | Confirmación con el estado anterior y el nuevo | `r7b-11-confirmar-correccion.png` |
| 12 | Confirmar | «Asistencia corregida.» y la tabla lo refleja | `r7b-12-asistencia-corregida.png` |
| 13 | Cancelar otro entrenamiento programado | Confirmación de peligro (botón rojo) | `r7b-13-confirmar-cancelar.png` |
| 14 | Confirmar | Estado «Cancelado», sin acciones y «El entrenamiento está cancelado: no lleva asistencia.» | `r7b-14-entrenamiento-cancelado.png` |
| 15 | Equipo B, pestaña Asistencia | Resumen 50.00 % (2 presentes, 0 faltas, 2 justificadas) y tabla por jugador | `r7b-15-asistencia-del-equipo-b.png` |
| 16 | Equipo A, pestaña Asistencia | Resumen y tabla por jugador con los datos de fábrica | `r7b-16-asistencia-del-equipo-a.png` |
| 17 | Docente, `/entrenamientos/{id}` escrito a mano | La API responde 403; la página muestra «El entrenamiento no existe o usted no entrena a su equipo.» y «No tiene autorización para esta acción.» | `r7b-17-docente-no-disponible.png` |
| 18 | Ya con `Avisos.advertencias`: programar en el horario del paso 2 | Ventana de advertencia «Entrenamiento programado.» con el mensaje del empalme | `r7b-18-empalme-en-ventana.png` |
| 19 | Modificar ese entrenamiento sin salir del empalme | Ventana «Entrenamiento modificado.» con el empalme | `r7b-19-empalme-al-modificar.png` |
| 20 | Marcarlo realizado | Ventana «Entrenamiento marcado como realizado.»: el `PATCH` de estado también devuelve `empalme_de_lugar` | `r7b-20-realizado-con-empalme.png` |
| 21 | Registrar 1004 y 1007 presentes y 1008 falta | Ventana «Asistencia registrada.» con «Prueba 1007, Jugador: El jugador no está disponible por una lesión.» | `r7b-21-lesionado-en-ventana.png` |
| 22 | Registrar 1005 presente | Sin advertencias: el aviso breve «Asistencia registrada.» | `r7b-22-sin-advertencias-aviso-breve.png` |

**Zona horaria (verificado en la red):**
- Los cuerpos de `POST` y `PATCH` llevan el desplazamiento de la zona, por ejemplo `"inicia_en":"2026-12-03T18:00:00-06:00"`.
- La API los guarda en UTC: 18:00 en Ciudad de México es `2026-12-04T00:00:00+00:00`.

**Consola:** ninguna página dio errores de JavaScript.
- `r7b-consola-entrenador.log`: solo los dos 422 provocados en los pasos 3 y 5.
- `r7b-consola-docente.log`: abarca toda la sesión del navegador, también la parte del entrenador. Del docente solo hay 403:
  - dos cargas de la página del paso 17;
  - una solicitud mía a `GET /lugares`, para medir cuánto tardaba la respuesta (238 ms), porque la primera captura del paso 17 salió en blanco al tomarse antes de que cargara la página.
- `r7b-consola-advertencias.log`: sin errores.

**Red:** `r7b-red-entrenador.log`, `r7b-red-docente.log` y `r7b-red-advertencias.log`.

Al terminar se cerró la sesión de la aplicación y el navegador.

**Datos que quedan en el entorno** (equipo B), todos inventados:
- Cuatro entrenamientos.
  - `01a240d0-9ed4…`, programado.
  - `01a240d0-b26e…`, realizado, con 4 asistencias.
  - `01a240d1-0161…`, cancelado.
  - `01a240e8-7e6e…`, realizado, con 4 asistencias.
- **Prueba 1007 está lesionado** (aviso `01a240d2-3d02…` confirmado, regreso el 2026-12-20).
  - Lo creé por la API, con `POST /jugadores/{jugador}/avisos-lesion` y su confirmación, para poder provocar `jugador_lesionado`.
  - Es un caso de uso, no una escritura directa en la base.

## Criterios

- **Cumplidos:** CA-GEN-001, 003 y 005; CA-TAB-001 a 004; CA-FOR-001 a 003; CA-LAY-002. Por historia:
  - HU-10: programar, modificar, cambiar el estado y el aviso de empalme.
  - HU-11: captura, corrección, el aviso de lesionado y la asistencia del equipo.

## Lo que no se hizo

- Nada de lo que pide el plan para R7b.

## Limitaciones del plan, aplicadas

- **PB-02:** un lugar eliminado se muestra «Lugar no disponible».
- **PB-03:** el responsable es siempre el propio usuario. Los entrenamientos de otro responsable muestran «Otro entrenador».
- **PB-04:** el nombre del equipo sale de `GET /equipos`.

## Fuera de alcance

- **Filtro invertido (paso 5).** El 422 de `filtro[hasta]` anterior a `filtro[desde]` solo muestra el mensaje general «Los datos enviados no son válidos.». Es el comportamiento común de `tabla.js` desde R3, que no coloca los `errores` de un GET junto a los filtros. No lo cambié.
- **Porcentaje nulo.** En «Por jugador», el jugador sin registros tiene `porcentaje: null` en la API y la celda queda vacía (paso 15). El plan no pide otro texto.
- **Advertencias en el GET.** El contrato permite `advertencias` en el GET del entrenamiento, pero no llegaron (observado). Por el plan, solo se muestran después de guardar.
- **Docente: 403, no 404.** El docente recibe 403 porque su rol no entra a entrenamientos. La página muestra el aviso de «no disponible» y la ventana de error de `avisos.js`, como en R7a.

## Desviaciones

- **Ubicación:** vista en `views/modulos/entrenamientos/ver.blade.php` y scripts en `assets/js/modulos/...`, en vez de las rutas del plan. Es la estructura `modulos/` que ordenó el responsable el 24/11 a las 14:15.
  - Las pestañas del equipo usan un script aparte, `modulos/equipos/entrenamientos.js`, para no mezclarlas con las de R6 y R9.

## Desviaciones corregidas

- **Advertencias:**
  - **Primera versión:** las mostré en una caja amarilla de la página, con un `Formularios.advertencias` nuevo. Contradecía el §3 del plan, que pone `advertencias` en `avisos.js`.
  - **Al notarlo:** me detuve y pregunté. El responsable eligió ajustarse al plan.
  - **Corrección:** se quitaron la caja y `Formularios.advertencias` (`formularios.js` quedó como estaba), se reescribió FRONT-R7b 7 y se enmendó FRONT-R2 14. Luego se repitió la comprobación en navegador (pasos 18 a 22) y `make verificar`.
