# FRONT-R5b: inscripciones, calificaciones, asistencia de clase e historial académico (docente)

Rama `frontend/blade-niceadmin`, sobre `2fecdd8`: `main` fusionada después del cierre de la Fase 1 (etiqueta `f1-h7` en `edfb490`).
- **Orden:** del responsable, del 03/12/2026. La hora llegó como «[hh:mm]»; el mensaje llegó a las 20:04 (−06:00). Autoriza las rebanadas que faltan de DAF-14, una tras otra, con las mismas reglas.
- **Construcción:** R5b se construyó y se comprobó en el navegador el 27/11/2026, después de R5a (`eb75424`), por la orden del 27/11/2026, 10:28. Esa sesión se cortó por el límite de uso antes del reporte y del commit.
- **Esta sesión:**
  - apartó el trabajo sin commit;
  - fusionó `main`;
  - lo recuperó;
  - corrigió el error de PHPStan que había dejado fallar `make verificar` (ver «Hallazgos»);
  - repitió lo esencial en el navegador.
- **Entorno:** proyecto Docker `gestordep-front`, con la web en `http://127.0.0.1:8001`. `worker` y `scheduler` siguen apagados.

## Resultado

- **`/academico/materias/{materia}`:**
  - **Inscritos:** tabla con `GET /materias/{materia}/inscripciones` (alumno, matrícula y acciones), sin orden porque la ruta no lo ofrece, y con las dos descargas.
  - **Inscripción por matrícula:** `POST /materias/{materia}/inscripciones`. El 404 `jugador_no_registrado` se muestra en el formulario con el mensaje de la API, sin datos de nadie (RN-20).
  - **Panel lateral por inscripción** (offcanvas, sin ruta propia, porque no existe `GET /inscripciones/{id}`):
    - Calificaciones: tabla con `GET /inscripciones/{id}/calificaciones` y captura con `POST`. Tipo, número de parcial, valor y fecha; para una final, el número de parcial se deshabilita y no se envía.
    - Asistencia a clase: tabla con `GET /inscripciones/{id}/asistencias` y captura con `POST`.
    - Correcciones con `PATCH /calificaciones/{id}` y `PATCH /asistencias-clase/{id}`. Cada una pide confirmación con el valor anterior y el nuevo, y avisa que la corrección queda en el historial.
- **Ficha del jugador:** pestaña «Historial académico», solo para el docente.
  - Datos: `GET /jugadores/{jugador}/historial/calificaciones` y `/historial/asistencias-clase` (HU-26).
  - Cada entrada muestra la fecha y hora, la operación, el autor, los cambios y el motivo.
  - Los cambios se escriben como «campo: antes → después». Al crear solo hay valores nuevos, y los identificadores (`*_id`) no se muestran.
- **`comun/formularios.js`:** un campo opcional del contrato (`data-opcional`) vacío no se envía, y uno deshabilitado tampoco. Así la API aplica su valor por omisión: la fecha de hoy.
- **`comun/tabla.js`:** la ruta puede ser una función, para que las tablas del panel cambien de inscripción sin recrearse.
- **`comun/paneles.css`** (nueva): ancho del panel, `min(760px, 100vw)`.

## Archivos

**Creados**
- `backend/public/assets/css/comun/paneles.css`.
- Este reporte, `docs/reportes/capturas/front-r5b/` (8 capturas), `docs/reportes/logs/front-r5b/` y `docs/reportes/logs/front-fusion-f1-h7/front-fusion-verificar.log` (`make verificar` de la fusión de `main`).

**Modificados**
- `backend/resources/views/modulos/materias/ver.blade.php` y `backend/public/assets/js/modulos/materias/ver.js`.
- `backend/resources/views/modulos/jugadores/ver.blade.php` y `backend/public/assets/js/modulos/jugadores/ver.js` (pestaña de historial).
- `backend/public/assets/js/comun/formularios.js` y `comun/tabla.js`.
- `backend/lang/es/interfaz.php`: `materias`, `historial`, `tipos_de_calificacion`, `estados_de_asistencia`, la pestaña de la ficha y `js.academico`.
- `backend/tests/Feature/Web/AcademicoTest.php`: seis pruebas nuevas y las enmiendas a FRONT-R5a 7 y 8.

Sin rutas web nuevas: `docs/trazabilidad.md` no cambia.

## Integración

- `GET`, `POST /materias/{materia}/inscripciones`.
- `GET`, `POST /inscripciones/{inscripcion}/calificaciones` y `PATCH /calificaciones/{calificacion}`.
- `GET`, `POST /inscripciones/{inscripcion}/asistencias` y `PATCH /asistencias-clase/{asistencia}`.
- `GET /jugadores/{jugador}/historial/calificaciones` y `/historial/asistencias-clase`.

## Pruebas

| N.º | Prueba (`AcademicoTest`) | Antes de implementar |
|---|---|---|
| FRONT-R5b 1 | La materia tiene la inscripción por matrícula y, en el panel, la captura y la corrección de calificaciones y de asistencia, cada formulario con exactamente los campos de su endpoint | Falló |
| FRONT-R5b 2 | Solo `numero_parcial` y las dos `fecha` llevan `data-opcional`, y `formularios.js` omite los opcionales vacíos y los deshabilitados | Falló |
| FRONT-R5b 3 | Las tablas de inscritos, calificaciones, asistencias e historiales usan su endpoint, no ordenan, y su columna de acciones no se exporta; `tabla.js` acepta la ruta como función | Falló |
| FRONT-R5b 4 | La ficha suma la pestaña «Historial académico», solo para el docente y oculta hasta conocer la sesión | Falló |
| FRONT-R5b 5 | Corregir una calificación o una asistencia pide confirmación antes del `PATCH` | Falló |
| FRONT-R5b 6 | Textos de `lang/es/interfaz.php` | Falló |

**Enmiendas, sin debilitar:**
- **FRONT-R5a 7:** la página de la materia ahora tiene tablas, así que las cuatro páginas académicas cargan DataTables. Falló antes de implementar. Su versión final exige a cada página SweetAlert2, avisos, formularios, DataTables, `tabla.js` y su script, en ese orden (ver «Hallazgos»).
- **FRONT-R5a 8:** la confirmación que se busca es la más cercana antes de la escritura, porque la página ahora tiene varias. Pasaba antes y después.

Log de la corrida anterior a la implementación: `docs/reportes/logs/front-r5b/front-r5b-pruebas-antes.log`, con 7 fallos y 90 pruebas que pasan.

**Después:** pasan las 99 pruebas web (`tests/Feature/Web` y `EntornoDePruebasTest`).

**`make verificar`:**
- **Fusión de `main`**, sobre `2fecdd8`, sin R5b (`docs/reportes/logs/front-fusion-f1-h7/front-fusion-verificar.log`): **pasó**, con código 0 en 549 s. Pasan las 2504 pruebas (17 490 aserciones), sin avisos de seguridad.
- **R5b** (`docs/reportes/logs/front-r5b/front-r5b-verificar.log`): **pasó**, con código 0 en 516 s.
  - Pint: 1048 archivos. PHPStan, sin errores.
  - 2510 pruebas (17 737 aserciones).
  - Cobertura: Dominio 100,0 %, Aplicación 99,7 % e Infraestructura y HTTP 99,5 %.
  - Sin avisos de seguridad.
  - El log reemplaza al de la corrida fallida del 27/11 (ver «Hallazgos» 1).
- **Comprobación previa:** antes de cada corrida, `docker compose -p gestordep top app` no mostraba `pest`, `phpunit` ni `phpstan`.
- **CI del #38 sobre la fusión** (`2fecdd8`): pasó en las dos corridas, 47253484027 (`pull_request`) y 47253476790 (`push`).

## Comprobación en navegador (verificado)

Playwright contra `http://127.0.0.1:8001`. Datos inventados por la propia interfaz:
- la materia HIS-R5A de R5a;
- los jugadores de prueba PRB-0001 y PRB-2000 (en baja);
- una matrícula inexistente.

**27/11/2026, como `docente@example.test` y `entrenador1@example.test`:**

| N.º | Paso | Resultado observado | Captura |
|---|---|---|---|
| 1 | Inscribir una matrícula que no existe | 404 `jugador_no_registrado`: el mensaje de la API queda en el formulario | — |
| 2 | Inscribir a PRB-0001, repetirlo, inscribir a PRB-2000 (en baja) y enviar vacío | 201 y la tabla recargada; 409 (ya inscrito); 409 (en baja); 422 debajo del campo | — |
| 3 | Calificaciones de PRB-0001 en el panel | `numero_parcial` se envía como número y `valor` como texto (DD-51); la fecha vacía no se envía y la API usa la de hoy. La final, un parcial duplicado (409) y un valor fuera de rango (422) responden como dice el contrato. `red.log` registra además un primer 422, cuya causa la sesión no anotó | `r5b-01-panel-calificaciones.png` |
| 4 | Corregir el Parcial 1, de 8.50 a 9 | Confirmación con el valor anterior y el nuevo; 200 y la tabla recargada. Una corrección cancelada no envía nada | `r5b-02-confirmar-correccion.png` |
| 5 | Asistencia: alta, duplicado y corrección de la falta del 26/11 a «Falta justificada» | 201; 409; confirmación y 200. Solo salieron los dos `PATCH` confirmados | `r5b-03-panel-asistencia-corregida.png` |
| 6 | Historial académico en la ficha de PRB-0001 | Cada alta y cada corrección, como «campo: antes → después», con autor y hora | `r5b-04-ficha-historial-academico.png` |
| 7 | Panel a 375 px | Cabe en la pantalla; las tablas se desplazan dentro del panel | `r5b-05-panel-375px.png` |
| 8 | Entrenador | Sin la pestaña de historial ni el menú «Académico». En `/academico/periodos`, la API responde 403 y la página avisa que no hay autorización | `r5b-06-entrenador-en-periodos-403.png` |

**03/12/2026, después de fusionar `main`, como `docente@example.test`:**

| N.º | Paso | Resultado observado | Captura |
|---|---|---|---|
| 9 | Eliminar «Periodo de prueba 2026-2027», el vigente (cambio de `main`, DA-164) | Confirmación de peligro; luego 409 `periodo_vigente`: «No se puede eliminar el periodo escolar vigente.» El periodo sigue en la tabla | `r5b-07-periodo-vigente-409.png` |
| 10 | Panel de PRB-0001 | Carga sus tres calificaciones y sus dos asistencias, igual que el 27/11 | `r5b-08-panel-tras-fusion.png` |

Al terminar se cerró la sesión de la aplicación y el navegador.

**Consola:** ningún error de JavaScript.
- `consola.log` (27/11) trae 19 errores: los 9 primeros son de la sesión de R5a, que siguió abierta, y los demás son los 404, 409, 422 y 403 provocados a propósito en R5b.
- `consola-2.log` (03/12) trae solo el 409 del paso 9.

**Red:** cada escritura corresponde a una acción y ninguna va por GET (`red.log` y `red-2.log`).

## Criterios

- **Cumplidos:**
  - CA-TAB-001 a 004.
  - CA-FOR-001 a 003: 409 `jugador_ya_inscrito`, `jugador_en_baja`, `calificacion_duplicada` y `asistencia_duplicada`; 404 `jugador_no_registrado`; confirmación antes de cada corrección.
  - CA-GEN-001, 003, 005 y 006.
  - CA-LAY-002.

## Hallazgos (corregidos en esta rebanada)

1. **`make verificar` de R5b no había pasado.** El 27/11, la tarea en segundo plano se notificó con código 0, pero el log dice «código de salida 2 · 21 s». PHPStan marcó «Ternary operator condition is always true» en `AcademicoTest.php:153`.
   - **Causa:** la enmienda a FRONT-R5a 7 puso `true` a las cuatro páginas, porque todas tienen tabla, y la rama sin tabla del ternario quedó muerta.
   - **Corrección:** se quitó la rama muerta. Ninguna página pierde comprobaciones: cada una sigue obligada a cargar los siete scripts en orden, DataTables incluido.
   - **Por qué pasó:** el reporte no se escribió, así que nadie leyó el log.
2. **Periodo vigente:** después de la fusión, borrarlo responde 409 `periodo_vigente`. `avisos.js` ya mostraba el `mensaje` de un 409, así que no hubo que tocar el front (paso 9).

## Lo que no se hizo

- **El recálculo del resumen académico** después de capturar o corregir no se comprobó, porque `worker` sigue apagado. Es de la API.

## Fuera de alcance

Ninguno nuevo.

## Desviaciones

- **Ubicación:** `views/modulos/materias/ver.blade.php` y `js/modulos/materias/ver.js`, en vez de `views/academico/materia.blade.php` y `paginas/academico-materia.js`. Es la estructura que ordenó el responsable el 24/11 a las 14:15, igual que en R5a.
