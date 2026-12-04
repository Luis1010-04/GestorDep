# Reporte final: fusión de `main` y rebanadas restantes de DAF-14

Rama `frontend/blade-niceadmin`, de `2fecdd8` (fusión de `main` con la etiqueta `f1-h7`) a `30e4b22` (FRONT-R8a).
- **Orden:** del responsable, del 03/12/2026: fusionar `main`, confirmar el CI del #38 y hacer todas las rebanadas que faltan del plan, una tras otra, y al final un reporte de todas juntas. No fusionar el #38.
- **Este archivo:** guarda el reporte que entregué en el chat el 04/12/2026, por la orden del responsable del 04/12/2026, 12:50 pm. Los pendientes llevan su estado después de esa orden, y se agregan dos secciones: «Peticiones al backend» (PB-06 y PB-08) y «Recálculo del resumen académico (R5b)».
- **#38:** abierto y sin fusionar. No se creó ninguna etiqueta.

## Resumen

- La fusión de `main` y las ocho rebanadas que faltaban están hechas y empujadas. Cada una tiene su commit, su reporte (`docs/reportes/front-rN-reporte.md`), `make verificar` con código 0 y el CI en verde.
- Con esto, todas las rebanadas del plan, de R2 a R9, están construidas. Solo falta lo que depende de PB-01.

## Rebanadas, pruebas y CI

| Paso | Commit | Pruebas en `make verificar` | CI `pull_request` / `push` |
|---|---|---|---|
| Fusión de `main` (`f1-h7`) | `2fecdd8` | 2504 | 47253484027 / 47253476790 |
| R5b | `024da9e` | 2510 | 47255068729 / 47255062782 |
| R9 | `7c0a73f` | 2516 | 47265146261 / 47265137545 |
| R7a | `b62dd8d` | 2524 | 47280420633 / 47280412658 |
| R7b | `d403916` | 2533 | 47330833083 / 47330826452 |
| R8b | `3a2bcc9` | 2543 | 47336818141 / 47336810516 |
| R8c | `85c1b0c` | 2552 | 47341739090 / 47341731824 |
| R7c | `3e216f7` | 2564 | 47393474876 / 47393463620 |
| R8a | `30e4b22` | 2579 | 47399913922 / 47399901763 |

- Todas las corridas terminaron en `success` (observado). Ninguna tuvo avisos de seguridad.
- Los logs y las capturas de cada rebanada están en `docs/reportes/logs/front-rN/` y `docs/reportes/capturas/front-rN/`.

## Qué hace cada rebanada

- **R5b (docente):**
  - inscripción por matrícula;
  - calificaciones y asistencia de clase, con su corrección;
  - historial académico en la ficha del jugador.
- **R9:** gráficos en la ficha del jugador y comparación del equipo con un jugador, con ApexCharts de la plantilla.
- **R7a:** lugares, rivales, temporadas y torneos, con alta, tabla y borrado lógico.
- **R7b:**
  - entrenamientos y su asistencia, con la página `/entrenamientos/{id}`;
  - `comun/fechas.js`, que muestra y escribe las fechas en la zona de presentación (DAF-18).
- **R8b (salud):**
  - confirmar o descartar un aviso de lesión;
  - estado oficial y alta;
  - lesiones;
  - los tres historiales de salud.
- **R8c:** mediciones y pruebas físicas. Si el registro ya existe (409), se ofrece corregirlo, con su motivo.
- **R7c:**
  - partidos, convocatoria y resultado;
  - «Para convocar» y «Vista para convocar»;
  - **sin alineación** (falta PB-01).
- **R8a:**
  - pendientes de captura;
  - plantillas y métricas, solo de consulta;
  - captura y corrección de rendimiento;
  - desempeño y umbral del jugador.

## Lo que PB-01 deja fuera

PB-01 es el catálogo de posiciones, o `posicion_id` en `Jugador.equipos[]`. Sigue pendiente en el backend. Mientras falte:

- **R7c:** no hay alineación.
- **R8a:** no se pueden crear plantillas, y no hay selector de plantilla al fijar el umbral.
- **Captura de rendimiento (R8a):** muestra todas las métricas, y la API rechaza con 422 las que no son de la posición del jugador. Es la decisión del responsable del 04/12/2026.

PB-02 a PB-05 siguen como están en el plan (`front-plan-rebanadas.md`). Las rebanadas no pidieron nada nuevo a la API; PB-06 y PB-08 se anotan abajo, por la orden del 04/12/2026.

## Enmiendas aprobadas por el responsable

- **R9:** FRONT-R2 12, para cargar ApexCharts desde la carpeta de la plantilla.
- **R7b:**
  - FRONT-R3 9 busca el campo también en las partes de `allOf`;
  - FRONT-R2 14 añade `Avisos.advertencias`.
- **R8c:** FRONT-R3 9 acepta respuestas `oneOf` («Enmendar para oneOf»).

Además, en cada rebanada se añadieron las rutas nuevas a las pruebas que enumeran rutas y enlaces aprobados, sin quitar ninguna comprobación.

## Errores propios hallados y corregidos

Cada corrección de código se hizo con la prueba primero.

- **R5b:** el `make verificar` del 27/11 no había pasado (PHPStan, en `AcademicoTest.php:153`), aunque la tarea se notificó con código 0. Se quitó la rama muerta del ternario y ninguna página perdió comprobaciones.
- **R9:**
  - faltaba la leyenda cuando solo una serie tenía puntos;
  - un ParseError de Blade (`@php(...)` seguido de un bloque `@php`).
- **R7c:** «Sin torneo» no quitaba el torneo al modificar y, aun así, decía «Partido modificado.».
- **R8a:**
  - con `#rendimientos`, un partido no disponible igual pedía la tabla;
  - la primera corrida de `make verificar` dio 16 errores de PHPStan en la prueba nueva. Se corrigieron sin cambiar lo que comprueba (`docs/reportes/logs/front-r8a/front-r8a-verificar-phpstan.log`).

## Pendientes y observaciones, con su estado

1. **Trazabilidad de R5b y R9 (observado):** ni `024da9e` ni `7c0a73f` tocaron `docs/trazabilidad.md`.
   - **Estado:** corregido en el commit de este reporte. En «Rutas web» se agregaron:
     - en `/academico/materias/{materia}`, las rutas de R5b (inscripciones, calificaciones, asistencias y sus correcciones), con FRONT-R5b y CA-TAB-001 a 004;
     - en `/jugadores/{jugador}`, los historiales académicos de R5b y `GET /jugadores/{jugador}/graficos` de R9;
     - en `/plantel/equipos/{equipo}`, `GET /equipos/{equipo}/graficos` de R9.
2. **Mensajes de validación del backend:** `validation.regex` sale sin traducir, y faltan atributos («fecha estimada regreso», «nota descarte», «estatura cm»).
   - **Estado:** anotado dentro de PB-06 (ver «Peticiones al backend»).
3. **Resultado de un partido futuro (R7c):** la API lo acepta y el contrato no lo prohíbe.
   - **Estado:** anotado como PB-08.
4. **Interfaz:**
   - el botón «Cancelar» de las confirmaciones, junto a «Sí, cancelarlo», podía confundir (R7c);
   - a 1520 px de ancho, las once pestañas de la ficha pasaban a dos líneas (R8c);
   - en R8a, los valores propios del umbral seguían a la vista, deshabilitados, al volver a «plantilla de fábrica».
   - **Estado:** corregidos en el commit FRONT-PULIDO, con su reporte, `docs/reportes/front-pulido-reporte.md`.
5. **Código repetido:** las funciones de historial de R5b, R8b y R8c tienen la misma forma.
   - **Estado:** no se unen, por orden del responsable del 04/12/2026.
6. **Recálculo del resumen académico después de capturar o corregir (R5b):** no se había comprobado, porque `worker` estaba apagado.
   - **Estado:** comprobado el 04/12/2026 (ver «Recálculo del resumen académico (R5b)»).
7. **Datos de prueba creados por la interfaz:** cada reporte describe lo que dejó en la base del proyecto `gestordep-front`. Por ejemplo, en R8a quedaron el rendimiento corregido del jugador 1005 y sus dos umbrales, y el partido 1007 sigue pendiente de captura. La comprobación del recálculo dejó el parcial 2 descrito abajo.

Cada reporte trae los demás puntos de «Fuera de alcance» de su rebanada (R7a, R7b y R9).

## Peticiones al backend

Se anotan aquí, como PB-06 en los reportes de R2, R3 y R6. No cambian el front ni el contrato.

**PB-06, se amplía (menor): mensajes de validación sin traducir y atributos que faltan**

Es del backend: `backend/lang/es/validation.php`. Hasta ahora, PB-06 cubría el nombre técnico del campo en `PUT /contrasena`, `GET /jugadores/busqueda`, `POST /categorias`, `POST /equipos`, `POST /jugadores`, `PATCH /jugadores/{id}` y la baja. Se agrega:

| Ruta | Envío | Mensaje de la API (observado) | Rebanada |
|---|---|---|---|
| `POST /jugadores/{jugador}/mediciones` | `estatura_cm` «170.00» (dos decimales; el contrato pide uno) | «validation.regex», la clave sin traducir | R9 |
| `POST /jugadores/{jugador}/mediciones` | `peso_kg` «abc» | «validation.regex» | R8c, paso 2 |
| `POST /jugadores/{jugador}/mediciones` | `estatura_cm` vacía | «El campo estatura cm es obligatorio.» | R8c, paso 2 |
| `POST /avisos-lesion/{aviso}/confirmacion` | sin `fecha_estimada_regreso` | «El campo fecha estimada regreso es obligatorio.» | R8b, paso 2 |
| `POST /avisos-lesion/{aviso}/descarte` | sin `nota_descarte` | «El campo nota descarte es obligatorio.» | R8b, paso 10 |

- **Qué falta (inferido de los mensajes):** el texto de la regla `regex` y los atributos `estatura_cm`, `peso_kg`, `fecha_estimada_regreso` y `nota_descarte`, con su nombre legible en español.
- **El front no cambia:** ya muestra el `mensaje` de cada error junto a su campo.

**PB-08: impedir registrar el resultado de un partido futuro**

- **Observado en R7c:** la API aceptó el 04/12/2026 el resultado de un partido oficial del 12/12/2026 («Equipo de prueba B», `01a24221-29e8-78a2-bf66-e36dbf6ef30c`), que quedó en estado «jugado».
- **Lo que se pide:** que `PUT /partidos/{partido}/resultado` rechace el resultado de un partido que aún no empieza. El código, el estado HTTP y el mensaje los define el backend, en su contrato.
- **El front no cambia:** hoy no lo impide, para no inventar una regla. Cuando la API la tenga, el error se mostrará como los demás 409 y 422, con el `mensaje` de la API (inferido del comportamiento común de `Formularios.mostrarError`).

## Recálculo del resumen académico (R5b), comprobado el 04/12/2026

- **Orden:** encender el `worker` solo para comprobar el recálculo después de capturar y de corregir una calificación, con capturas, y apagarlo al terminar.
- **Encendido y apagado:**
  - el `worker` estuvo encendido de 19:02:31 a 19:03:59 UTC, con `docker compose -p gestordep-front --profile apagado up -d --no-deps worker` y después `stop worker`;
  - el `scheduler` no se tocó y sigue apagado.

**Antes de encender (consulta de solo lectura a `trabajos`):**
- Había 18 trabajos pendientes desde el 27/11/2026, de la comprobación de R5b: 9 `RecalcularResumenAcademico` y 9 `RecalcularAlertaAcademica`.
- Todos eran de `Prueba 0001, Jugador` en HIS-R5A («Periodo R5a de prueba»).
- Encender el `worker` los procesa primero: es lo que hace la cola. No se borró ni se cambió ningún trabajo.

**Cómo se eligió la calificación:**
- La ficha muestra el resumen del periodo vigente, «Periodo de prueba 2026-2027» (`situacion-academica`, DD-45).
- En HIS-R5A ya hay final. Por RN-02 la final prevalece, así que un parcial nuevo no movería el promedio.
- Por eso la comprobación se hizo en MAT-PRB, del periodo vigente, donde ese jugador solo tenía el parcial 1 = 8.50.

| Paso | Acción (docente) | Resultado (observado) | Captura |
|---|---|---|---|
| 1 | Situación académica antes de encender | Promedio 8.50; calculado el 25 nov 2026, 11:12 a. m. | `recalculo-01-resumen-antes-del-worker.png` |
| 2 | Encender el `worker` | Los 18 pendientes terminan a las 19:02:33 UTC, sin fallos. Promedio 8.50 (esos trabajos son de otro periodo); `calculado_en` pasa a 2026-12-04T19:02:33Z | `recalculo-02-resumen-tras-pendientes.png` |
| 3 | Capturar el parcial 2 = 6.50 en MAT-PRB (`POST`, 201) | Dos trabajos a las 19:03:01 UTC | `recalculo-03-calificacion-capturada.png` |
| 4 | Recargar la situación académica | **Promedio 7.50**, la media de 8.50 y 6.50 (RN-02, sin final); calculado el 4 dic 2026, 1:03 p. m. | `recalculo-04-resumen-tras-capturar.png` |
| 5 | Corregir el parcial 2, de 6.50 a 7.50: la confirmación ofrece «Sí, corregir» y «Volver» (`PATCH`, 200) | Dos trabajos a las 19:03:40 UTC | `recalculo-05-confirmar-correccion.png` |
| 6 | Recargar la situación académica | **Promedio 8.00**; `calculado_en` 2026-12-04T19:03:40Z | `recalculo-06-resumen-tras-corregir.png` |
| 7 | Apagar el `worker` | `Exited (143)`, la salida normal de `stop`; `trabajos` y `trabajos_fallidos` en 0 | (log) |

- **Capturas:** `docs/reportes/capturas/front-recalculo-r5b/`.
- **Log:** `docs/reportes/logs/front-recalculo-r5b/front-recalculo-worker.log`, con el registro del `worker` (22 trabajos terminados, ninguno fallido) y el estado después de apagarlo.
- **Alertas:** las nueve `RecalcularAlertaAcademica` pendientes y las cuatro nuevas también corrieron. Al terminar, `GET /jugadores/{jugador}/alertas` de ese jugador devuelve una lista vacía (observado).
- **Datos que quedan** (inventados y creados por la API): el parcial 2 de `Prueba 0001, Jugador` en MAT-PRB (`01a24270-35f7-7dd8-8ce1-3f13703a30bc`), corregido de 6.50 a 7.50, con su historial, y el resumen del periodo vigente recalculado (promedio 8.00).
- **Contenedor:** queda creado y detenido; el perfil `apagado` del override lo deja fuera de `up`.
