# FRONT-R7a: lugares, rivales, temporadas y torneos

Rama `frontend/blade-niceadmin`, sobre `7c0a73f` (FRONT-R9).
- **Orden:** del responsable, del 03/12/2026 (la misma que autoriza las rebanadas que faltan de DAF-14, una tras otra).
- **Entorno:** proyecto Docker `gestordep-front`, con la web en `http://127.0.0.1:8001`.

## Resumen

- Cuatro páginas nuevas para el entrenador, bajo el grupo «Competencia» del menú: `/competencia/lugares`, `/competencia/rivales`, `/competencia/temporadas` y `/competencia/torneos` (HU-28, parte de Competencia).
- Cada una tiene un formulario de alta y una tabla con DataTables en modo servidor, orden y descarga. Eliminar pide confirmación de peligro, porque es un borrado lógico sin forma de restaurarlo.
- La API decide todo: duplicados (409), cruce de temporadas (409 `temporada_solapada`), temporada vigente (409 `temporada_vigente`), rango de fechas y temporada inexistente (422). El front solo muestra sus respuestas.
- `make verificar` pasó, con código 0: 2524 pruebas y sin avisos de seguridad.

## Resultado

- **Menú:** encabezado «Competencia» y cuatro ítems, con `data-roles="entrenador" hidden`, después de «Plantel» y antes de «Académico». Marca la sección activa como los demás grupos.
- **Lugares y rivales:** formulario con `nombre`; la tabla ordena por `nombre`.
- **Temporadas:** formulario con `nombre`, `fecha_inicio` y `fecha_fin` (`type="date"`). La tabla ordena por `fecha_inicio`. Una línea de ayuda explica las dos reglas de la API: las fechas no pueden cruzarse, extremos incluidos, y la temporada vigente no se elimina.
- **Torneos:** formulario con `nombre` y `temporada_id` (selector con las temporadas de `GET /temporadas`, de la más reciente a la más antigua). La tabla ordena por `nombre`. La columna «Temporada» toma el nombre del mismo listado. El torneo de una temporada eliminada muestra «Temporada no disponible», porque `GET /temporadas` ya no la devuelve. La tabla se crea cuando ya llegaron las temporadas, para no mostrar «no disponible» por un instante (corregido durante la comprobación en navegador).

## Archivos

**Creados**
- `backend/resources/views/modulos/{lugares,rivales,temporadas,torneos}/index.blade.php`.
- `backend/public/assets/js/modulos/{lugares,rivales,temporadas,torneos}/index.js`.
- `backend/tests/Feature/Web/CompetenciaTest.php`.
- Este reporte, `docs/reportes/capturas/front-r7a/` (16 capturas) y `docs/reportes/logs/front-r7a/`.

**Modificados**
- `backend/app/Http/Controllers/Web/PaginaController.php`: `lugares()`, `rivales()`, `temporadas()` y `torneos()`.
- `backend/routes/web.php`: las cuatro rutas, con `auth:web`.
- `backend/resources/views/parciales/menu.blade.php`: el grupo «Competencia».
- `backend/lang/es/interfaz.php`: `menu.{competencia,lugares,rivales,temporadas,torneos}`, las secciones `lugares`, `rivales`, `temporadas` y `torneos`, y `js.competencia`.
- `docs/trazabilidad.md`: cuatro filas en «Rutas web».
- Enmiendas de listas, ver «Pruebas»: `tests/Feature/EntornoDePruebasTest.php`, `tests/Feature/Web/PaginasWebTest.php`, `tests/Feature/Web/PanelTest.php` y `tests/Feature/Web/ContratoDeVistasTest.php`.

## Integración

- `GET`, `POST /lugares` y `DELETE /lugares/{lugar}`.
- `GET`, `POST /rivales` y `DELETE /rivales/{rival}`.
- `GET`, `POST /temporadas` y `DELETE /temporadas/{temporada}`.
- `GET`, `POST /torneos` y `DELETE /torneos/{torneo}`; `GET /temporadas` para el selector y los nombres.

## Pruebas

| N.º | Prueba (`CompetenciaTest`) | Antes de implementar |
|---|---|---|
| FRONT-R7a 1 | Sin sesión, las cuatro páginas redirigen a `/ingreso` sin contenido privado (CA-GEN-005) | Falló |
| FRONT-R7a 2 | Con sesión responden 200 con el layout | Falló |
| FRONT-R7a 3 | El menú agrupa «Competencia» con sus cuatro ítems, solo para el entrenador, ocultos hasta conocer la sesión, y marca la sección activa (CA-LAY-002) | Falló |
| FRONT-R7a 4 | Cada formulario tiene exactamente los campos de su endpoint, con el tipo de control adecuado (CA-FOR-001) | Falló |
| FRONT-R7a 5 | Las tablas solo ordenan por el campo que admite su endpoint, y la columna de acciones no se exporta (CA-TAB-003, F4) | Falló |
| FRONT-R7a 6 | Los textos salen de `lang/es/interfaz.php` | Falló |
| FRONT-R7a 7 | Cada página carga SweetAlert2, avisos, formularios, DataTables, `tabla.js` y su script, en ese orden (DAF-07) | Falló |
| FRONT-R7a 8 | Eliminar pide confirmación de peligro antes del `DELETE` (CA-FOR-003) | Falló |

- **Log antes de implementar:** `docs/reportes/logs/front-r7a/front-r7a-pruebas-antes.log`, con 12 fallos: las 8 nuevas y las 4 listas enmendadas.
- **Enmiendas de listas, sin debilitar:** como en R6, R4 y R5a, cuatro pruebas existentes enumeran las rutas o enlaces aprobados, y se les añadieron las cuatro páginas de R7a. Ninguna afloja su condición:
  - F1-H0-T03 (`EntornoDePruebasTest`): la lista de rutas registradas;
  - PT-12 15 (`PaginasWebTest`): el middleware de cada ruta web (`auth:web`);
  - PT-12 8 (`PanelTest`): los ítems exactos del menú y sus textos, y `PAGINAS_PROPIAS`;
  - FRONT-R3 9 y 10 (`ContratoDeVistasTest`): `paginasConContrato()` incluye las cuatro páginas, así que cada `data-endpoint` y `data-campo` se compara con `docs/api/openapi.yaml`.
- **Después:** pasan las 113 pruebas de `tests/Feature/Web` y `EntornoDePruebasTest`.

**`make verificar`** (`docs/reportes/logs/front-r7a/front-r7a-verificar.log`): **pasó**, con código 0.
- Pint: 1050 archivos. PHPStan, sin errores.
- 2524 pruebas (18 230 aserciones), en 371 s.
- Cobertura: Dominio 100,0 %, Aplicación 99,7 % e Infraestructura y HTTP 99,5 %.
- Sin avisos de seguridad.

**Comprobación previa:** antes de la corrida, `docker compose -p gestordep top app` no mostraba `pest` ni `phpunit`.

**CI de la rebanada anterior:** FRONT-R9 (`7c0a73f`) pasó en las dos corridas del #38: 47265146261 (`pull_request`) y 47265137545 (`push`).

## Comprobación en navegador (verificado)

Playwright contra `http://127.0.0.1:8001`, el 03/12/2026 (hora local). Datos inventados, creados desde las propias páginas como `entrenador1@example.test`.

| N.º | Paso | Resultado observado | Captura |
|---|---|---|---|
| 1 | Entrenador, `/competencia/lugares` | Menú «Competencia» con «Lugares» activo; formulario y tabla con los dos lugares de antes | `r7a-01-lugares-lista.png` |
| 2 | Crear «Cancha de prueba R7a» | «Lugar creado.» y la tabla se recarga | `r7a-02-lugar-creado.png` |
| 3 | Crear «CANCHA DE PRUEBA r7a» | 409 `lugar_duplicado`: «Ya existe un lugar con ese nombre.» en el aviso del formulario | `r7a-03-lugar-duplicado-409.png` |
| 4 | Eliminar «Cancha de prueba R7a» | Confirmación de peligro con el nombre y el aviso de que no se restaura | `r7a-04-lugar-confirmar-eliminar.png` |
| 5 | Confirmar | «Lugar eliminado.» y la fila desaparece | `r7a-05-lugar-eliminado.png` |
| 6 | Rivales: crear «Rival de prueba R7a» y luego «rival de prueba r7a» | Creado, y después 409 `rival_duplicado` | `r7a-06-rival-creado-y-duplicado-409.png` |
| 7 | Eliminar el rival, con confirmación | «Rival eliminado.» | `r7a-07-rival-eliminado.png` |
| 8 | Temporadas: crear del 2027-06-30 al 2028-06-30 | 409 `temporada_solapada`: «Las fechas se cruzan con otra temporada.» (la de R9 termina el 2027-06-30: extremos incluidos) | `r7a-08-temporada-solapada-409.png` |
| 9 | Crear con fin anterior al inicio | 422 junto al campo «Fecha de fin», con el mensaje de la API | `r7a-09-temporada-fechas-422.png` |
| 10 | Crear «Temporada de prueba R7a» (2027-08-01 a 2028-06-30) y eliminar «Temporada de prueba R9», la vigente | Creada; el borrado responde 409 `temporada_vigente`: «No se puede eliminar la temporada vigente.», y la fila sigue | `r7a-10-temporada-vigente-409.png` |
| 11 | Torneos: crear «Torneo de prueba R7a» en la temporada R7a | «Torneo creado.»; la columna muestra «Temporada de prueba R7a (2027-08-01 – 2028-06-30)» | `r7a-11-torneo-creado.png` |
| 12 | Crear «torneo de prueba R7A» en la misma temporada | 409 `torneo_duplicado`: «Ya existe un torneo con ese nombre en la temporada.» | `r7a-12-torneo-duplicado-409.png` |
| 13 | Con la página abierta, eliminar la temporada R7a por la API desde la consola (como si fuera otra pestaña) y crear «Otro torneo R7a» con ella, que sigue en el selector | 422 `temporada_inexistente`: «La temporada indicada no existe.» | `r7a-13-torneo-temporada-inexistente-422.png` |
| 14 | Recargar la página | El torneo muestra «Temporada no disponible» y el selector ya no ofrece la temporada eliminada | `r7a-14-torneo-temporada-no-disponible.png` |
| 15 | Eliminar el torneo, con confirmación | Confirmación de peligro; después, «Torneo eliminado.» | `r7a-15-torneo-confirmar-eliminar.png` |
| 16 | Docente, `/competencia/lugares` escrito a mano | El menú no muestra «Competencia». La API responde 403 y se ve «No tiene autorización para esta acción.»; la tabla, «No se pudieron cargar los registros.» | `r7a-16-docente-sin-competencia-403.png` |

Al terminar se cerró la sesión de la aplicación y el navegador. Quedan en el entorno, de antes, «Cancha de prueba R9», «Rival de prueba R9» y «Temporada de prueba R9» (vigente). Lo creado en R7a quedó eliminado.

**Consola:** ninguna página dio errores de JavaScript.
- `r7a-consola-lugares.log`, `r7a-consola-rivales-temporadas.log` y `r7a-consola-torneos.log` solo registran las respuestas 409 y 422 provocadas en los pasos 3, 6, 8, 9, 10, 12 y 13.
- `r7a-consola-docente.log`: sin avisos ni errores después del 403 del paso 16.

**Red:** `r7a-red-entrenador.log` registra las solicitudes a la API del entrenador.

**Navegación ajena (observado):** entre el paso 16 y el cierre, la sesión del docente navegó a `/panel`, `/jugadores`, la ficha del jugador 0001, `/academico/periodos`, `/academico/asignaturas`, `/academico/materias` y una materia, y descargó dos PDF de jugadores (consola de Playwright, de +188 s a +288 s). No lo hice yo. Solo hubo lecturas.

## Criterios

- **Cumplidos:** CA-TAB-001 a 004, CA-FOR-001 a 003 (409 de duplicados, `temporada_solapada` y `temporada_vigente`; 422 de fechas y `temporada_inexistente`), CA-LAY-002 y CA-GEN-005.

## Lo que no se hizo

- Nada de lo que pide el plan para R7a.

## Fuera de alcance

- **Nombres de catálogos eliminados.** Un torneo de una temporada eliminada no puede mostrar su nombre, porque `GET /temporadas` solo devuelve las no eliminadas. Es el mismo caso que PB-02 describe para los lugares en R7b. No se pide nada nuevo: la página muestra «Temporada no disponible».
- **Un 422 sin campo.** `temporada_inexistente` llega sin `errores` por campo, así que se muestra en el aviso general del formulario y no junto al selector. Es el comportamiento común de `Formularios.mostrarError`.

## Desviaciones

- **Ubicación:** páginas en `PaginaController`, vistas en `views/modulos/{catalogo}/index.blade.php` y scripts en `assets/js/modulos/{catalogo}/index.js`, en vez de `Web/CompetenciaController.php`, `views/competencia/*.blade.php` y `paginas/competencia-*.js` del plan. Es la estructura `modulos/` que ordenó el responsable el 24/11 a las 14:15.
