# PT-17 a PT-21: peticiones del frontend al backend

Rama `tecnico/peticiones-del-front`, desde `main` (`edfb490`, con el PR #47). Orden del responsable del 05/12/2026: «Sigue con el front, que funcione completamente con el backend» y «apruebo las recomendaciones». La aprobación no trae hora; se registra solo la fecha.

El plan aprobado tiene dos partes:
1. **Backend** (este reporte). Atiende las peticiones PB-01, PB-08, PB-06, PB-04 y PB-02 que el frontend anotó en la rama `frontend/blade-niceadmin`. Va en una rama propia, con un commit por petición, y termina en un PR a `main` que fusiona el responsable.
2. **Frontend**, después de la fusión, en `frontend/blade-niceadmin`. Tiene su propio reporte.

| Tarea | Petición | Commit | Cambio |
|---|---|---|---|
| PT-17 | PB-01 | `2ce4803` | `GET /api/v1/posiciones`: el catálogo de posiciones. |
| PT-18 | PB-08 | `36db951` | El resultado de un partido que todavía no empieza se rechaza con 409 `partido_futuro`. |
| PT-19 | PB-06 | `381fa37` | Los mensajes de validación nombran los campos en español legible. |
| PT-20 | PB-04 | `b95ed4a` | `GET /api/v1/equipos/{equipo}`: un equipo del entrenador. |
| PT-21 | PB-02 | `a234b3d` y `d73b091` | Partidos y entrenamientos traen el nombre de su lugar, rival, torneo y responsable. El segundo commit agrega la prueba del responsable desactivado. |

Este reporte y sus logs van en un commit aparte:
- el reporte, `docs/reportes/pt-17-21-reporte.md`;
- en `docs/reportes/logs/pt-17-21/`: `pt-21-verificar.log`, `pt-21-verificar-2.log`, `pt-17-21-mutacion.log` y `pt-21-mutacion-desactivado.log`.

Los logs de PT-18 (`pt-18-fresh.log` y `pt-18-humo-h0-h7.log`) van en su propio commit.

## PT-17: catálogo de posiciones (PB-01)
`GET /api/v1/posiciones`, en el grupo `rol:entrenador`, devuelve las posiciones vigentes ordenadas por `codigo`. Cada posición trae `id`, `codigo` y `nombre`. La lista no se pagina: son cuatro filas de fábrica, y un `?por_pagina` se ignora. Una posición con borrado lógico no aparece.

La alineación, las plantillas de evaluación y el filtro de métricas piden un `posicion_id`, y antes ninguna ruta lo daba.

**Archivos creados**
- `backend/src/Plantel/Aplicacion/`: `PosicionDelCatalogo.php`, `CatalogoDePosiciones.php` (puerto) y `ListarPosiciones.php`.
- `backend/src/Plantel/Infraestructura/CatalogoDePosicionesSql.php`.
- `backend/app/Http/Controllers/PosicionController.php`.
- `backend/app/Http/Resources/PosicionRecurso.php`.
- `backend/tests/Feature/Plantel/PosicionesTest.php`.

**Archivos modificados**
- `PlantelServiceProvider.php`: el enlace del puerto.
- `routes/api.php`: la ruta.
- `docs/api/openapi.yaml`: la ruta `/posiciones` y el esquema `Posicion`.
- `docs/trazabilidad.md`: la fila PT-17.

**Pruebas (4)**
- PT-17 (PB-01): GET /posiciones trae las cuatro posiciones de fábrica por código, con id y nombre, sin paginar.
- PT-17 (PB-01): el nombre sale de la tabla y una posición con borrado lógico no aparece.
- PT-17 (PB-01): sin sesión responde 401 y un docente recibe 403 sin_permiso.
- PT-17 (PB-01): las respuestas de GET /posiciones cumplen el contrato.

## PT-18: resultado de un partido que no ha empezado (PB-08)
`Partido::conResultado` lanza `PartidoFuturo` (409 `partido_futuro`) si el instante es anterior a `inicia_en`. El resultado se acepta desde la hora de inicio exacta. Las reglas se comprueban en este orden: primero el estado (`partido_no_programado`), después la hora de inicio y al final el rango de goles (DA-33). HU-13 dice «Dado un partido finalizado»; el responsable aprobó la regla el 05/12/2026.

Mensaje (`lang/es/errores.php`): «Todavía no se puede capturar el resultado: el partido no ha empezado.»

**Archivos**
- Creado: `backend/src/Competencia/Dominio/PartidoFuturo.php`.
- Modificados:
  - `Partido.php`.
  - `CapturarResultado.php`: `@throws`.
  - `FormatoDeError.php`: lista de 409.
  - `lang/es/errores.php`.
  - `openapi.yaml`: la descripción de la ruta y del 409.
  - `trazabilidad.md`.

**Pruebas**
- Unitarias, en `PartidoTest`:
  - HU-13 (PT-18, PB-08): un partido que todavía no empieza rechaza el resultado con partido_futuro y sin cambiar.
  - HU-13 (PT-18): desde la hora de inicio exacta el resultado se acepta. Dos casos: la hora exacta y un segundo después.
  - HU-13 (PT-18, DA-33): primero el estado, después la hora de inicio y al final el rango.
- De integración, en `AlineacionYResultadoTest`:
  - HU-13 (PT-18, PB-08): el resultado de un partido que todavía no empieza da 409 partido_futuro y no cambia el partido. Comprueba la respuesta exacta y que no hay historial nuevo.
  - HU-13 (PT-18): a la hora de inicio exacta el resultado se acepta.
  - HU-13 (PT-18, DA-33): en un partido futuro, el estado va antes que la hora de inicio y la hora antes que el rango. Dos casos.
- `ContratoDeAlineacionYResultadoTest` valida también la respuesta `partido_futuro`.

**Pruebas existentes ajustadas.** Las pruebas unitarias de `conResultado` usaban `instanteDePartido()` (5/9/2026), anterior al inicio del partido de prueba (12/9/2026). Con la regla nueva habrían fallado por `partido_futuro` y no por lo que prueban. Ahora usan `instanteTrasElPartido()` (13/9/2026 01:00 UTC). Lo que comprueban no cambia.

**Guiones de humo.** H3, H4 y H6 programaban sus partidos para «hoy» entre las 08:00 y las 18:00 y capturaban el resultado en seguida. Con la regla nueva, ese resultado se rechaza cuando el guion corre antes de esa hora. Ahora programan los partidos para ayer, dentro de la temporada que crea H3, que va de 30 días antes a 120 días después. En H4 y H6 se quitó la función `instante()`, que quedó sin uso.

Además, H3 tomaba el `posicion_id` con una consulta a la base, con un comentario que decía que no había ruta. Ahora usa `GET /posiciones` (paso 10 nuevo, «E1 consulta el catálogo de posiciones»).

Con la autorización del responsable para un `make fresh` en `gestordep`, se corrió `make humo` de H0 a H7.
- `docs/reportes/logs/pt-17-21/pt-18-fresh.log`: código 0.
- `docs/reportes/logs/pt-17-21/pt-18-humo-h0-h7.log`: todos los pasos OK, código 0. Corrió a las 04:16 de Ciudad de México, cuando los partidos de «hoy» de los guiones anteriores habrían sido futuros.

## PT-19: nombres legibles en los mensajes de validación (PB-06)
`backend/lang/es/validation.php`:
- Da nombre en `attributes` a cada campo de petición del contrato. Incluye los campos de arreglos (por ejemplo `alineacion.*.jugador_id` → «jugador») y los filtros (`filtro.tipo_alerta` → «tipo de alerta»).
- Agrega `estatus_academico` y `estatus_deportivo`. No son campos de petición, pero la edición del jugador los rechaza nombrándolos (HU-05).
- Agrega el texto de la regla `regex`, que salía como `validation.regex`.

**Pruebas, en `backend/tests/Feature/Api/NombresDeCamposTest.php`**
- PT-19 (PB-06): todo campo de petición del contrato tiene su nombre legible en lang/es, sin guion bajo. Lee `openapi.yaml`, así que un campo nuevo sin nombre la hace fallar.
- PT-19 (PB-06): la regla regex tiene su texto en español.
- PT-19 (PB-06): un campo dentro de un arreglo se nombra sin su ruta técnica. Cuatro casos.
- PT-19 (PB-06): los mensajes observados por el frontend nombran el campo en español. Once casos, de las pantallas R2, R3, R6, R8b, R8c y R9.

**Prueba existente ajustada.** En `ExpedienteDeJugadorTest` (HU-05), el mensaje esperado se armaba con `str_replace('_', ' ', $campo)`. Ahora cada fila lleva el nombre legible explícito; por ejemplo, la fila «solo no permitidos» espera «matrícula». No se quitó ninguna fila ni aserción.

## PT-20: un equipo del entrenador (PB-04)
`GET /api/v1/equipos/{equipo}`, solo para entrenadores. Devuelve un equipo con asignación vigente del usuario, con el mismo formato que un elemento del listado, incluida la categoría aunque esté eliminada.

Estos casos dan el mismo 404, byte por byte:
- un equipo ajeno;
- un equipo eliminado;
- un equipo con la asignación cerrada;
- un equipo inexistente;
- un identificador que no es UUID v7.

El caso de uso `VerEquipo` reutiliza `RepositorioDeEquipos::buscarDelEntrenador`.

**Archivos**
- Creados: `backend/src/Plantel/Aplicacion/VerEquipo.php` y `backend/tests/Feature/Plantel/VerEquipoTest.php`.
- Modificados: `EquipoController.php` (método `ver`), `routes/api.php`, `openapi.yaml` y `trazabilidad.md`.

**Pruebas (5)**
- PT-20 (PB-04): un entrenador consulta su equipo con su categoría, igual que en el listado.
- PT-20 (HU-28): la categoría eliminada se sigue mostrando.
- PT-20 (RNF-01): un equipo ajeno, uno eliminado, uno con la asignación cerrada, uno inexistente y un UUID que no es v7 dan el mismo 404.
- PT-20: un docente recibe 403 sin_permiso y sin sesión 401.
- PT-20: las respuestas de GET /equipos/{equipo} cumplen el contrato.

## PT-21: nombres de las referencias de partidos y entrenamientos (PB-02)
Además de los identificadores, que se conservan, las respuestas llevan cada referencia como `{id, nombre}`:
- el partido: `torneo` (nulo sin torneo), `rival` y `lugar`;
- el entrenamiento: `lugar` y `responsable`.

Aplica en el alta, el detalle, el listado, el cambio y el resultado. Un lugar, rival o torneo eliminado se sigue nombrando, igual que un usuario desactivado. Los listados de catálogos excluyen lo eliminado, así que sin esto el frontend no podía nombrarlos.

**Diseño.** Los casos de uso no cambian. Los controladores pasan lo que devuelven por los servicios de aplicación `NombrarPartidos` y `NombrarEntrenamientos`. Cada uno hace una consulta por catálogo para toda la lista y devuelve los modelos de lectura `PartidoConNombres` y `EntrenamientoConNombres`.

El nombre del responsable llega por el puerto `NombresDeUsuarios`, que vive en Compartido y lo implementa Identidad. Es el mismo patrón de `EquiposDelEntrenador`, así que Competencia no lee la tabla `usuarios`.

**Archivos creados**
- `backend/src/Compartido/Aplicacion/NombresDeUsuarios.php`.
- `backend/src/Identidad/Infraestructura/NombresDeUsuariosIdentidad.php`.
- En `backend/src/Competencia/Aplicacion/`: `NombresDeCatalogos.php` (puerto), `PartidoConNombres.php`, `EntrenamientoConNombres.php`, `NombrarPartidos.php` y `NombrarEntrenamientos.php`.
- `backend/src/Competencia/Infraestructura/NombresDeCatalogosSql.php`.
- `backend/tests/Feature/Competencia/NombresDeReferenciasTest.php`.

**Archivos modificados**
- `PartidoRecurso.php` y `EntrenamientoRecurso.php`.
- `PartidoController.php`, `EntrenamientoController.php` y `AlineacionYResultadoController.php`.
- `CompetenciaServiceProvider.php` e `IdentidadServiceProvider.php`: los enlaces.
- `openapi.yaml`:
  - esquema nuevo `ReferenciaConNombre`;
  - campos nuevos, obligatorios, en `Partido` y `Entrenamiento`;
  - `torneo` va en línea con `nullable`, porque OpenAPI 3.0 no admite `nullable` junto a `$ref`.
- `trazabilidad.md`.

**Pruebas (6)**
- PT-21 (PB-02): el partido trae lugar, rival y torneo con su nombre en el alta, el detalle, el listado, el cambio y el resultado.
- PT-21 (PB-02): un amistoso sin torneo trae torneo nulo, y cambiar el lugar y el rival cambia sus nombres.
- PT-21 (PB-02): el lugar, el rival y el torneo eliminados de un partido se siguen nombrando.
- PT-21 (PB-02): el entrenamiento trae lugar y responsable con su nombre en el alta, el detalle, el listado y el cambio.
- PT-21 (PB-02): el lugar eliminado de un entrenamiento se sigue nombrando.
- PT-21 (PB-02): el responsable desactivado de un entrenamiento se sigue nombrando en el detalle y en el listado.

Las cinco primeras fallaron antes de implementar porque faltaban los campos. La sexta se agregó después de `make verificar`, al notar que ninguna prueba sostenía «aunque el usuario esté desactivado». `UsuarioModelo` excluye a los inactivos (PT-13), y el adaptador usa el constructor de consultas directamente, así que ese scope no se aplica.

Para comprobar que la prueba detecta un filtro por `activo`, se agregó temporalmente `->where('activo', true)` en `NombresDeUsuariosIdentidad` y se restauró con `git checkout`. La prueba falló con 500 `referencia_sin_nombre`. Salida: `docs/reportes/logs/pt-17-21/pt-21-mutacion-desactivado.log`.

El contrato de los campos nuevos lo validan las pruebas de contrato que ya existían, que pasan con el esquema nuevo: `ContratoDePartidosTest` (incluido un amistoso con `torneo` nulo), `ContratoDeEntrenamientosTest` y `ContratoDeAlineacionYResultadoTest`.

**Pruebas existentes ajustadas.** `PartidosTest` (HU-12, §7.4 fila 1) y `EntrenamientosTest` (HU-10, §7.2 fila 1) comparan la respuesta completa con `toBe`. Se agregaron los campos nuevos con sus valores exactos. La comparación sigue siendo exacta.

## Resultado de `make verificar`
**`docs/reportes/logs/pt-17-21/pt-21-verificar.log`, sobre `a234b3d` (PT-21): pasó.**
- 2486 pruebas y 16141 aserciones.
- Pint y PHPStan sin errores.
- Sin avisos de seguridad.
- Cobertura: Dominio 100,0 %, Aplicación 99,7 %, Infraestructura y HTTP 99,5 %.
- Código 0, de las 10:41:53 a las 10:49:28 UTC.

**`docs/reportes/logs/pt-17-21/pt-21-verificar-2.log`, sobre `d73b091` (la prueba del responsable desactivado): pasó.**
- 2487 pruebas y 16146 aserciones.
- Pint y PHPStan sin errores.
- Sin avisos de seguridad.
- Cobertura: Dominio 100,0 %, Aplicación 99,7 %, Infraestructura y HTTP 99,5 %.
- Código 0, de las 10:51:08 a las 10:58:31 UTC.

La única línea nueva sin cubrir es la salida temprana de `NombresDeUsuariosIdentidad` con una lista vacía (línea 17, archivo al 87,5 %). Solo se alcanza cuando un listado de entrenamientos sale vacío. Según la cobertura (inferido, no revisado prueba por prueba), ninguna prueba lista entrenamientos sin resultados. La salida equivalente de `NombresDeCatalogosSql` sí se cubre, con el amistoso sin torneo. Queda dentro del umbral del 70 % y no se agregó una prueba solo para cubrirla.

Las pruebas dirigidas de cada tarea, Pint y PHPStan se corrieron antes de cada commit. `make verificar` no se corrió commit por commit, sino al final de la serie.

## Resultado de `make mutacion`
`docs/reportes/logs/pt-17-21/pt-17-21-mutacion.log`, sobre `d73b091`: **pasó**. Se corrió porque PT-18 cambia el Dominio (`Partido::conResultado` y `PartidoFuturo`).
- 1003 mutantes, todos eliminados por las pruebas.
- MSI 100 % (mínimo 80 %) y MSI de código cubierto 100 % (mínimo 85 %).
- Código 0, de las 10:58:31 a las 11:01:50 UTC.

## Resultado de `make humo`
Corrido en PT-18, que es la tarea que lo exige porque cambia los guiones de H3, H4 y H6: H0 a H7 con código 0 (`docs/reportes/logs/pt-17-21/pt-18-humo-h0-h7.log`). PT-19, PT-20 y PT-21 no tocan los guiones ni las respuestas que estos comprueban. No se volvió a correr porque exige otro `make fresh` en `gestordep`, y la autorización era para uno solo.

## Lo que no se hizo
- **PB-03** (fuera por RN-22). No se construye.
- **PB-05** (fuera por decisión del responsable del 05/12/2026). Contradice PT-15, que se descartó el 19/11/2026.
- **El frontend.** Empieza después de que el responsable fusione el PR de esta rama.

## Fuera de alcance
- El mensaje «Debe enviar al menos uno de: nombres, apellidos, fecha_nacimiento» sigue listando los nombres técnicos. Es un texto propio de la regla, no un `attribute`, y su prueba lo espera así. Cambiarlo es otra petición.
- `make humo` no corre en CI (`.github/workflows/verificar.yml`); solo se corre a mano.

## Desviaciones
- **La orden no trae hora:** se cita como «orden del responsable del 05/12/2026».
- **Guiones de humo de H3, H4 y H6:** cambian por la regla de PT-18. Los partidos se programan para ayer, y H3 lee las posiciones por la API.
- **Pruebas existentes cuya expectativa cambió** por el comportamiento nuevo:
  - unitarias de `conResultado` (PT-18): el instante;
  - HU-05 de `ExpedienteDeJugadorTest` (PT-19): el nombre legible;
  - HU-12 de `PartidosTest` y HU-10 de `EntrenamientosTest` (PT-21): los campos nuevos.

  Ninguna perdió filas ni aserciones.
- **La regla de PT-18** queda en la trazabilidad (fila PT-18) y no en `docs/registro-decisiones.md`, como las demás tareas técnicas.

## Dudas
Ninguna abierta.
