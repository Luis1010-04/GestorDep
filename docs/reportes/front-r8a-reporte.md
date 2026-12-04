# FRONT-R8a: rendimiento, plantillas, umbral y desempeño

Rama `frontend/blade-niceadmin`, sobre `3e216f7` (FRONT-R7c).
- **Orden:** del responsable, del 03/12/2026 (la misma que autoriza las rebanadas que faltan de DAF-14, una tras otra).
- **Decisión del responsable del 04/12/2026** (sobre PB-01): «Todas las métricas + 422». La captura ofrece las nueve métricas del catálogo y la API decide cuáles aplican a la posición del jugador. No se filtra por posición, no se deduce la posición y no se fija en el código qué métrica es de qué posición.
- **Entorno:** proyecto Docker `gestordep-front`, con la web en `http://127.0.0.1:8001`.

## Resumen

- **Dos páginas nuevas** en una sección «Rendimiento» del menú, solo para el entrenador:
  - **Pendientes de captura** (`/rendimiento/pendientes`, HU-14 c3);
  - **Plantillas y métricas** (`/rendimiento/plantillas`, HU-15), solo de consulta.
- **Página del partido:** ahora tiene dos pestañas.
  - **Partido:** todo lo de FRONT-R7c, sin cambios.
  - **Rendimientos** (HU-14): captura, corrección y la tabla de lo que capturó el usuario.
- **Página del equipo:** «Rendimiento» en cada jugador abre su desempeño (HU-16) y su umbral, y permite fijarlo (HU-15).
- **Lo que PB-01 deja fuera:** crear plantillas y mostrar en la captura solo las métricas de la posición del jugador (ver «Lo que no se hizo»).
- `make verificar` pasó con código 0 en la segunda corrida: 2579 pruebas y sin avisos de seguridad. La primera falló por 16 errores de PHPStan en mi prueba nueva; los corregí sin cambiar lo que comprueba (ver «Pruebas»).
- **Corrección propia en el navegador:** con `#rendimientos`, un partido no disponible igual pedía la tabla de rendimientos. Corregido (ver «Corrección hallada en el navegador»).

## Resultado

**Menú:** una sección «Rendimiento», después de Competencia, con «Pendientes de captura» y «Plantillas y métricas». Solo la ve el entrenador y se oculta hasta conocer la sesión, como las demás.

**Pendientes de captura** (`GET /partidos/pendientes-de-rendimiento`)
- Columnas: fecha y hora (en la zona de presentación, DAF-18), equipo por su nombre (de `GET /equipos`, PB-04), convocados sin rendimiento y «Capturar».
- El orden es el de la API, del más reciente al más antiguo: la ruta no admite `orden`, así que ninguna columna ordena.
- Modo servidor, con descarga; la columna de acciones no se exporta.
- «Capturar» lleva a `/partidos/{partido}#rendimientos`, que abre la pestaña Rendimientos.

**Plantillas y métricas**
- **Plantillas de evaluación** (`GET /plantillas-evaluacion`): nombre, calificación mínima, ventana y si es de fábrica. Modo servidor, con descarga.
  - Sin columna de posición ni formulario para crear: las dos necesitan el catálogo de posiciones (PB-01).
- **Métricas del catálogo** (`GET /metricas`): nombre, tipo de dato, mínimo y máximo. Modo cliente y sin descarga, como dice el plan («es un catálogo de consulta»). Sin las posiciones de cada métrica, por PB-01.

**Pestaña «Rendimientos» del partido**
- **Solo en un partido jugado.** Cada vez que se abre la pestaña, consulta el estado del partido, porque el resultado se puede registrar en la pestaña Partido. Si no está jugado: «El rendimiento se captura cuando el partido está jugado.» y sin formulario.
- **Formulario «Capturar rendimiento»** (`POST /partidos/{partido}/rendimientos`):
  - **Datos comunes:** jugador, minutos jugados, fue titular, tarjetas amarillas y rojas, calificación general y observación. La observación vacía va como `null`.
  - **Jugador:** se ofrecen los convocados a los que el usuario aún no les capturó. El nombre sale de la vista de la convocatoria, porque la convocatoria y el rendimiento no traen datos del jugador (DA-29). Si ya capturó a todos, lo dice.
  - **Métricas:** un campo por cada una de las nueve métricas del catálogo, con su rango («De 0 a 99»). Solo se envían las que tienen valor, como `{ metrica_id, valor }` con valor entero.
  - **Errores de métricas:**
    - `metricas.N.valor` y `metricas.N.metrica_id` (valor fuera de rango, métrica que no aplica a la posición) van junto a la métrica que se envió en la posición N;
    - `metrica_obligatoria_faltante` (campo `metricas`) va bajo el título «Métricas»;
    - el resto, como en todos los formularios.
- **Tabla «Rendimientos que usted capturó»** (`GET /partidos/{partido}/rendimientos`):
  - columnas: jugador por su nombre, minutos, titular, tarjetas, calificación, categoría, observación, métricas por su nombre del catálogo, última actualización y «Corregir»;
  - la categoría es la que calcula la API (RN-06): no se recalcula;
  - modo servidor, con descarga; sin orden, porque la ruta no lo admite.
- **Corregir** (`PATCH /rendimientos/{rendimiento}`):
  - lleva el rendimiento al formulario: título «Corregir el rendimiento de …», el jugador fijo (el control queda deshabilitado, así que no se envía `jugador_id`) y «Cancelar corrección»;
  - pide confirmación: «¿Corregir el rendimiento de …? Se reemplazan los datos y la lista de métricas por los del formulario…»;
  - envía la lista completa de métricas, que reemplaza la anterior.

**Rendimiento de un jugador** (página del equipo, pestaña Jugadores; botón «Rendimiento» en cada fila)
- **Desempeño** (`GET .../desempeno`): resultado, promedio, calificación mínima, ventana, partidos considerados y fecha del cálculo. Llega calculado (RN-08): solo se muestra.
- **Umbral** (`GET .../umbral`): origen, plantilla (su nombre, de `GET /plantillas-evaluacion`, o «Valores propios»), calificación mínima, ventana y vigente desde.
- **Sin dato:** el 404 (sin posición en el equipo o fuera del alcance, mismo cuerpo) dice «El jugador no tiene posición en este equipo o ya no está disponible para usted…». El 409 `sin_umbral_aplicable` muestra el mensaje de la API. Los dos aparecen en el lugar del dato.
- **Fijar el umbral** (`PUT .../umbral`):
  - **«La plantilla de fábrica de su posición»:** envía el cuerpo vacío, y la API copia esa plantilla.
  - **«Valores propios»:** calificación mínima (texto, con hasta dos decimales, como pide el contrato) y ventana.
  - **Sin selector de plantilla:** las cuatro de fábrica se llaman «Desarrollo», con 6.00 y 5, y sin el catálogo de posiciones no se distinguen.
  - Pide confirmación porque cierra el umbral vigente. Después recarga el umbral y el desempeño.

## Archivos

**Creados**
- `backend/resources/views/modulos/pendientes/index.blade.php` y `backend/resources/views/modulos/plantillas/index.blade.php`.
- `backend/public/assets/js/modulos/pendientes/index.js`, `backend/public/assets/js/modulos/plantillas/index.js`, `backend/public/assets/js/modulos/partidos/rendimientos.js` y `backend/public/assets/js/modulos/equipos/rendimiento.js`.
- `backend/tests/Feature/Web/RendimientoTest.php`.
- Este reporte, `docs/reportes/capturas/front-r8a/` (19 capturas) y `docs/reportes/logs/front-r8a/`.

**Modificados**
- `backend/routes/web.php`: `GET /rendimiento/pendientes` y `GET /rendimiento/plantillas`, con `auth:web`.
- `backend/app/Http/Controllers/Web/PaginaController.php`: `pendientes()` y `plantillas()`, que solo entregan la vista.
- `backend/resources/views/parciales/menu.blade.php`: la sección «Rendimiento».
- `backend/resources/views/modulos/partidos/ver.blade.php`: las pestañas Partido (el contenido de R7c, sin cambios, solo reindentado) y Rendimientos, y su script.
- `backend/resources/views/modulos/equipos/ver.blade.php`: la tarjeta «Rendimiento» del jugador y su script.
- `backend/public/assets/js/modulos/equipos/ver.js`: el botón «Rendimiento» en cada fila.
- `backend/lang/es/interfaz.php`:
  - `menu.rendimiento`, `.pendientes` y `.plantillas`;
  - en `equipos`, los textos de la tarjeta, y en `partidos`, `pestanas`;
  - las secciones `pendientes`, `plantillas` y `rendimientos`, y `js.rendimiento`.
- **Pruebas existentes** (listas exactas que suman lo nuevo; ver «Pruebas»):
  - `backend/tests/Feature/EntornoDePruebasTest.php` y `backend/tests/Feature/Web/PaginasWebTest.php`: las rutas nuevas;
  - `backend/tests/Feature/Web/PanelTest.php`: los ítems del menú y las páginas propias;
  - `backend/tests/Feature/Web/ContratoDeVistasTest.php`: las dos páginas en `paginasConContrato()`.
- `docs/trazabilidad.md`:
  - dos filas nuevas, `/rendimiento/pendientes` y `/rendimiento/plantillas`;
  - los endpoints de R8a en las filas de `/partidos/{partido}` y `/plantel/equipos/{equipo}`.

## Integración

- `GET /partidos/pendientes-de-rendimiento`.
- `GET /metricas`; `GET` y `POST /partidos/{partido}/rendimientos`; `PATCH /rendimientos/{rendimiento}`.
- `GET /plantillas-evaluacion` (sin `POST`, PB-01).
- `GET` y `PUT /equipos/{equipo}/jugadores/{jugador}/umbral` (sin `plantilla_id`); `GET /equipos/{equipo}/jugadores/{jugador}/desempeno`.
- Para los nombres: `GET /equipos` y `GET /partidos/{partido}/convocatoria/vista`.

## Pruebas

| N.º | Prueba (`RendimientoTest`) | Antes de implementar |
|---|---|---|
| FRONT-R8a 1 | Las dos páginas sin sesión redirigen a `/ingreso` sin contenido privado; con sesión, 200 con el layout (CA-GEN-005) | Falló |
| FRONT-R8a 2 | El menú agrupa «Rendimiento» con las dos páginas, solo para el entrenador, oculto hasta conocer la sesión, y marca la activa (CA-LAY-002) | Falló |
| FRONT-R8a 3 | Pendientes: fecha, equipo por su nombre y convocados sin rendimiento, en el orden de la API, con descarga y un enlace a `#rendimientos`; la acción no se exporta (HU-14 c3, CA-TAB-001 a 004) | Falló |
| FRONT-R8a 4 | Plantillas con descarga, sin formulario ni columna de posición (PB-01); métricas en modo cliente sin descarga (HU-15, plan R8a) | Falló |
| FRONT-R8a 5 | La página del partido tiene las pestañas Partido (lo de R7c, abierta) y Rendimientos; la captura tiene exactamente los datos comunes y un bloque de métricas; la tabla no ordena por la API (HU-14 c1, CA-FOR-001, CA-TAB-001) | Falló |
| FRONT-R8a 6 | La captura ofrece todas las métricas y envía solo las que tienen valor, como `metrica_id` y valor entero; no menciona posiciones; la observación vacía va como `null` (PB-01, decisión del 04/12/2026, HU-14) | Falló (`FileNotFoundException`) |
| FRONT-R8a 7 | Los errores `metricas.N` van junto a la métrica enviada en la posición N, y la obligatoria faltante junto al bloque (CA-FOR-002) | Falló (`FileNotFoundException`) |
| FRONT-R8a 8 | Solo se captura en un partido jugado; se ofrecen los convocados aún sin captura del usuario, con el nombre de la vista (HU-14, `partido_no_jugado`, DA-29) | Falló (`FileNotFoundException`) |
| FRONT-R8a 9 | Corregir pide confirmación antes del `PATCH`, no envía `jugador_id` y reemplaza la lista de métricas (CA-FOR-003) | Falló (`FileNotFoundException`) |
| FRONT-R8a 10 | La tabla muestra el jugador por su nombre, la categoría y las métricas por su nombre; no recalcula la categoría (RN-06) | Falló (`FileNotFoundException`) |
| FRONT-R8a 11 | En el equipo, «Rendimiento» por jugador, con desempeño, umbral y el formulario para fijarlo (plantilla de fábrica o valores propios, sin selector de plantilla) (HU-15, HU-16, PB-01) | Falló |
| FRONT-R8a 12 | Con la plantilla de fábrica el cuerpo va vacío; fijar pide confirmación y después recarga umbral y desempeño; sin umbral aplicable o sin posición se avisa en su lugar (HU-15, HU-16) | Falló (`FileNotFoundException`) |
| FRONT-R8a 13 | `#rendimientos` abre la pestaña Rendimientos | Falló (`FileNotFoundException`) |
| FRONT-R8a 14 | Cada página carga sus scripts en orden (DAF-07, DAF-18) | Falló |
| FRONT-R8a 15 | Los textos salen de `lang/es/interfaz.php` | Falló |

**Log antes de implementar** (`front-r8a-pruebas-antes.log`): 19 fallos y 149 pruebas que pasaban.
- Las 15 nuevas fallaron por la razón correcta: no existían las rutas, los elementos, las claves ni los scripts.
- Las otras 4 son pruebas existentes cuyas listas exactas ya llevaban lo nuevo: PT-12 8 (menú), PT-12 15 y F1-H0-T03 (rutas), y FRONT-R3 9 (las páginas nuevas de `paginasConContrato()` aún respondían 404).

**Primera corrida de `make verificar`: falló por PHPStan** (`front-r8a-verificar-phpstan.log`, código 2).
- 16 errores, todos en `RendimientoTest.php`, de tipado:
  - en FRONT-R8a 1, el `@var TestCase $this` estaba antes de un `foreach`, y PHPStan no lo aplicaba a `$this`;
  - siete `$xpath->query(...)?->length`, porque `query()` puede devolver `false`.
- **Corrección, sin cambiar lo que comprueba:**
  - el `@var` va antes de una asignación (`$rutas = array_keys(...)`), como en `PartidosTest`;
  - un ayudante `cuentaDeRendimiento()` cuenta los nodos.
  - Las consultas son fijas y válidas, así que `query()` nunca devuelve `false` en ellas: los conteos esperados (0 y 1) siguen siendo los mismos.
- Después: PHPStan sin errores en el archivo y las 15 pruebas pasan.

**Contrato de vistas:** las dos páginas nuevas están en `paginasConContrato()`. Así, FRONT-R3 9, 10 y 11 y FRONT-R6 10 comparan con `docs/api/openapi.yaml` sus `data-endpoint`, `data-campo`, controles y opciones fijas. La página del partido y la del equipo ya estaban.

**`make verificar`** (`docs/reportes/logs/front-r8a/front-r8a-verificar.log`): **pasó**, con código 0.
- Pint: 1055 archivos. PHPStan, sin errores.
- 2579 pruebas (20 771 aserciones), en 343 s: las 2564 de R7c y las 15 nuevas.
- Cobertura: Dominio 100,0 %, Aplicación 99,7 % e Infraestructura y HTTP 99,5 %.
- Sin avisos de seguridad.

**Comprobación previa:** antes de cada corrida, `docker compose -p gestordep top app` y `docker compose -p gestordep-front top app` no mostraban `pest` ni `phpunit`.

**CI de la rebanada anterior:** FRONT-R7c (`3e216f7`) pasó en las dos corridas del #38: 47393474876 (`pull_request`) y 47393463620 (`push`).

## Comprobación en navegador (verificado)

Playwright contra `http://127.0.0.1:8001`, el 04/12/2026 (hora local). Datos inventados.
- Como `entrenador1@example.test`: el «Equipo de prueba B» y el partido oficial del 12/12/2026, jugado 2 a 1, con 1007 (delantero) y 1005 (defensa) convocados, de R7c.
- Como `docente@example.test`.
- La posición de 1005 la consulté por la API (`GET /jugadores?filtro[equipo_id]`, petición 103), solo para saber qué métricas escribir en el paso 7.

| N.º | Paso | Resultado observado | Captura |
|---|---|---|---|
| 1 | Pendientes de captura | El oficial del 12/12, «Equipo de prueba B», 2 convocados sin rendimiento; menú con la sección Rendimiento | `r8a-01-pendientes.png` |
| 2 | «Capturar» | Abre `/partidos/{oficial}#rendimientos` en la pestaña Rendimientos: 1007 y 1005 en la lista, los nueve campos de métricas con su rango, tabla vacía | `r8a-02-partido-rendimientos.png` |
| 3 | Guardar vacío | 422 junto a jugador, minutos, tarjetas amarillas, tarjetas rojas y calificación general | — |
| 4 | 1005 con Atajadas 3, Goles 1 y Pases completados 500 | 422 «La métrica no corresponde a la posición del jugador.» junto a Atajadas (`metricas.0.metrica_id`) | `r8a-03-metrica-no-aplica.png` |
| 5 | Sin Atajadas | El mismo error, junto a Pases completados (`metricas.1`): el índice se traduce a la métrica correcta | — |
| 6 | Solo Goles | «Falta una métrica obligatoria de la posición del jugador.» bajo «Métricas» | `r8a-04-obligatoria-faltante.png` |
| 7 | Asistencias 0, Faltas cometidas 2, Recuperaciones 150 | «El valor está fuera del rango permitido.» junto a Recuperaciones | `r8a-05-fuera-de-rango.png` |
| 8 | Recuperaciones 6 y una observación | «Rendimiento capturado.» (petición 105, 201); 1005 sale de la lista; la tabla lo muestra con «Bueno» y sus cuatro métricas por nombre | `r8a-06-capturado.png` |
| 9 | «Corregir»: calificación 9, Goles 2, observación vacía | Formulario en modo corrección, con el jugador fijo; confirmación «¿Corregir el rendimiento de Prueba 1005, Jugador?». Al aceptar: «Rendimiento corregido.» (petición 110, `PATCH`), «Sobresaliente» (de la API) y observación vacía | `r8a-07-confirmar-correccion.png`, `r8a-08-corregido.png` |
| 10 | «Corregir» y luego «Cancelar corrección» | Vuelve a «Capturar rendimiento», formulario vacío y el jugador habilitado, con solo 1007 | — |
| 11 | Pestaña Partido | Lo de R7c, igual que antes | `r8a-09-pestana-partido.png` |
| 12 | El amistoso cancelado, con `#rendimientos` | «El rendimiento se captura cuando el partido está jugado.», sin formulario | `r8a-10-no-jugado.png` |
| 13 | Plantillas y métricas | Las cuatro «Desarrollo» de fábrica (6.00, 5, Sí) y las nueve métricas, enteras, sin descargas | `r8a-11-plantillas.png` |
| 14 | Equipo B, «Rendimiento» de 1005 | Desempeño «Datos insuficientes» (1 de 5 partidos); umbral «Plantilla de fábrica de su posición», «Desarrollo», 6.00 y 5, sin «vigente desde»; valores propios deshabilitados | `r8a-12-equipo-rendimiento.png` |
| 15 | Valores propios 11 y 3 | Confirmación «¿Fijar el umbral de Prueba 1005, Jugador?». Al aceptar, 422 «El valor está fuera del rango permitido.» junto a la calificación mínima (petición 231) | `r8a-13-umbral-fuera-de-rango.png` |
| 16 | Valores propios 7.50 y 1 | «Umbral fijado.» (petición 232). Umbral «Umbral fijado por usted», «Valores propios», con su fecha. Desempeño recalculado por la API: «Pasa», promedio 9.00 | `r8a-14-umbral-propio.png` |
| 17 | La plantilla de fábrica | El cuerpo enviado es `{}` (petición 235). Umbral «Umbral fijado por usted», plantilla «Desarrollo», 6.00 y 5; desempeño otra vez «Datos insuficientes» | `r8a-15-umbral-fabrica.png` |
| 18 | La pestaña Rendimientos a 390 px | Campos en una columna; la tabla se desplaza a lo ancho dentro de su tarjeta; la página no se desborda (375 px de contenido en 390 px) | `r8a-16-movil-rendimientos.png` |
| 19 | Docente, Pendientes de captura | Sin la sección Rendimiento en el menú; «No tiene autorización para esta acción.» y la tabla «No se pudieron cargar los registros.» | `r8a-17-docente-pendientes.png` |
| 20 | Docente, Plantillas y métricas | Lo mismo; la tabla de métricas no se crea | `r8a-18-docente-plantillas.png` |
| 21 | Docente, `/partidos/{oficial}#rendimientos` | «El partido no existe o usted no entrena a su equipo.» y «No tiene autorización…», sin datos. Aquí encontré una petición de más (ver abajo) | `r8a-19-docente-partido.png` |
| 22 | Entrenador otra vez, con el script corregido | La pestaña se abre por el enlace, la tabla se crea, y al ir a Partido y volver no se duplican los campos de métricas (siguen siendo nueve); ninguna petición con error | — |

**Corrección hallada en el navegador (petición de más con `#rendimientos`)**
- **Observado** (paso 21, petición 406 de `r8a-red-docente.log`): con `#rendimientos` y un partido no disponible, el script igual creaba la tabla y pedía `GET /partidos/{partido}/rendimientos` (otro 403). Ante un 404 habría repetido el aviso que ya da la pestaña Partido.
- **Código** (`modulos/partidos/rendimientos.js`):
  - si el partido no se puede consultar, la tabla no se crea;
  - el 404 lo avisa solo `ver.js`.
- **Sin prueba nueva:** es una ruta de error de mi propio código, que no cambia ningún texto que comprueben las pruebas. Las 15 siguen pasando.
- **Verificado:** en la segunda carga (peticiones 452 a 458) ya no se pide la tabla; el paso 22 confirma el camino normal.
- La primera carga del paso 21 no tomó el script nuevo: navegar a la misma dirección con `#` no recarga la página. Pasé por `/panel` y volví.

**Consola:** ninguna página dio errores de JavaScript.
- `r8a-consola-entrenador.log`: solo seis errores de recurso, todos esperados: los cinco 422 de los pasos 3 a 7 y el 422 del paso 15.
- `r8a-consola-docente.log`: abarca toda la sesión del navegador. Los del docente empiezan en la línea 20: los 403 de `/equipos`, `/partidos/pendientes-de-rendimiento`, `/plantillas-evaluacion` y `/metricas`, y los de la página del partido (los cinco catálogos de R7c, `/metricas` y el partido; en la primera carga, también la tabla).

**Red:** `r8a-red-entrenador.log` y `r8a-red-docente.log` (este abarca toda la sesión; el docente empieza en la petición 285).
- Escrituras del entrenador:
  - seis `POST` de rendimiento: cinco 422 y un 201;
  - un `PATCH` de corrección;
  - tres `PUT` de umbral: un 422 y dos 200.
- El docente no escribe nada: cierre de sesión, ingreso y consultas que responden 403.
- Además hay `POST /_boost/browser-logs`: es el registro de consola de Laravel Boost en desarrollo, no de la aplicación.
- Los logs no tienen contraseñas ni tokens (lo busqué con `grep`).

Al terminar se cerró la sesión de la aplicación y el navegador.

**Datos que quedan en el entorno** (equipo B), todos inventados y creados por la API:
- el rendimiento de 1005 en el oficial del 12/12, corregido una vez (90 minutos, titular, una amarilla, calificación 9, Goles 2, Asistencias 0, Recuperaciones 6 y Faltas cometidas 2);
- dos umbrales de 1005 para entrenador1: el propio (7.50 y 1), ya cerrado, y el de la plantilla de fábrica (6.00 y 5), vigente;
- el oficial sigue en Pendientes, con 1007 por capturar.

## Criterios

- **Cumplidos:** CA-GEN-005; CA-TAB-001 a 004; CA-FOR-001 a 003; CA-LAY-002. Por historia:
  - **HU-14 c3:** los pendientes de captura.
  - **HU-14 c1 y c2, en parte:** la captura tiene los datos comunes y pide las métricas, y la API exige las de la posición (goles y asistencias en todas). Pero el formulario ofrece las nueve, no solo las de la posición (PB-01, decisión del 04/12/2026).
  - **HU-15, en parte:** ver las plantillas, ver el umbral (la plantilla de la posición mientras no hay umbral propio) y fijarlo para un jugador en su equipo. El registro de quién, cuándo y el valor anterior (c3) lo hace la API; aquí se ve «vigente desde». Crear plantillas queda fuera, por PB-01.
  - **HU-16:** pasa, no pasa y datos insuficientes, con los datos y el umbral del entrenador.

## Lo que no se hizo

- **Crear plantillas** (`POST /plantillas-evaluacion`, que pide `posicion_id`), por PB-01, como prevé el plan.
- **Mostrar en la captura solo las métricas de la posición:** sin PB-01 no se puede saber cuál es la posición del jugador como `posicion_id`. El responsable decidió el 04/12/2026 ofrecer todas y que la API decida.
- **Elegir una plantilla al fijar el umbral:** sin PB-01 las cuatro «Desarrollo» de fábrica no se distinguen. Se fija con la de fábrica de su posición (cuerpo vacío) o con valores propios.
- **Posición en las tablas:** ni el rendimiento (`posicion_id`) ni las plantillas muestran la posición, por la misma razón.

## Fuera de alcance

- **Deducir la posición desde el umbral:** el umbral de fábrica de un jugador trae `plantilla_id`, y esa plantilla su `posicion_id`. Con eso se podría filtrar las métricas, pero el responsable eligió no deducir la posición. No lo hice.
- **Valores propios al volver a «plantilla de fábrica»:** los valores escritos siguen a la vista, deshabilitados, y no se envían. Se entiende, pero podría limpiarlos; no lo cambié para no salirme de lo probado.

## Desviaciones

- **Ubicación:** seguí la estructura `modulos/` que ordenó el responsable el 24/11, como R7a, R7b y R7c: `views/modulos/pendientes`, `views/modulos/plantillas`, `assets/js/modulos/...`, y las rutas en `PaginaController`. Las pruebas van en `RendimientoTest.php`.
- **El plan recomendaba esperar PB-01** para R8a. El responsable decidió el 04/12/2026 hacerla sin PB-01, con todas las métricas y los 422.
- **Pruebas existentes que cambian:** cuatro, todas listas exactas que suman lo nuevo: PT-12 8 (menú y `PAGINAS_PROPIAS`), PT-12 15 y F1-H0-T03 (rutas) y `paginasConContrato()`. Ninguna afloja lo que comprobaba.
