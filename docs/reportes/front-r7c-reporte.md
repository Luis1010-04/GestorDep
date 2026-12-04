# FRONT-R7c: partidos, convocatoria y resultado (sin alineación)

Rama `frontend/blade-niceadmin`, sobre `85c1b0c` (FRONT-R8c).
- **Orden:** del responsable, del 03/12/2026 (la misma que autoriza las rebanadas que faltan de DAF-14, una tras otra).
- **Entorno:** proyecto Docker `gestordep-front`, con la web en `http://127.0.0.1:8001`.

## Resumen

- **Página del equipo:** dos pestañas nuevas para el entrenador.
  - **Partidos** (HU-12): programar, con filtros de temporada y estado y orden por fecha.
  - **Para convocar** (HU-24).
- **Página nueva `/partidos/{partido}`:**
  - datos, modificación, cancelación y resultado (HU-12, HU-13);
  - convocatoria, con convocar y quitar, y la vista de los convocados (HU-12, HU-24).
- **Ficha del jugador:** la pestaña **Vista para convocar** (HU-24), con el equipo del rendimiento.
- **Sin alineación,** como prevé el plan mientras falte PB-01.
- **Error propio corregido en la comprobación en navegador:** al modificar, «Sin torneo» no quitaba el torneo y aun así decía «Partido modificado.». Lo corregí con su prueba primero (ver «Corrección hallada en el navegador»).
- `make verificar` pasó, con código 0: 2564 pruebas y sin avisos de seguridad.

## Resultado

**Pestaña «Partidos»** (equipo; nueva, solo entrenador)
- **Formulario «Programar partido»:** fecha y hora, lugar, rival, torneo, tipo y condición.
  - La fecha y la hora se escriben y se muestran en la zona de presentación (DAF-18).
  - Lugar, rival y torneo salen de `GET /lugares`, `/rivales` y `/torneos`; el torneo se muestra con su temporada («Torneo de prueba R7c (Temporada de prueba R9)»).
  - «Sin torneo» no se envía.
  - La API decide la temporada y si el torneo procede (422 `sin_temporada`, `torneo_obligatorio`, `torneo_de_otra_temporada`). Las advertencias que lleguen se muestran después de guardar.
- **Tabla «Partidos del equipo»:**
  - Columnas: fecha y hora, rival, lugar, torneo, tipo, condición, estado, resultado y «Ver».
  - Ordena solo por fecha (`orden=inicia_en` o `-inicia_en`).
  - Filtros: temporada (`filtro[temporada_id]`, desde `GET /temporadas`) y estado (`filtro[estado]`).
  - Modo servidor, con descarga; la columna de acciones no se exporta.

**Pestaña «Para convocar»** (equipo; nueva, solo entrenador)
- `GET /equipos/{equipo}/jugadores/para-convocar`.
- Columnas: jugador, matrícula, disponibilidad y las cinco dimensiones (rendimiento reciente, situación académica, asistencia a entrenamientos, estado físico y progreso).
- Cada dato dice «Actualizado: fecha», o «Sin datos todavía» si la API no trae fecha. Si la API lo marca, añade «posiblemente desactualizado».
- La disponibilidad incluye el aviso pendiente si lo hay.
- El orden es el de la API, por desempeño (DA-106): ninguna columna ordena. Modo servidor, con descarga.

**Página `/partidos/{partido}`** (nueva)
- **Datos del partido** (`GET /partidos/{partido}`):
  - lugar, rival, torneo y temporada aparecen por su nombre;
  - el título y las migas llevan el equipo, que sale de `GET /equipos`, porque no hay `GET /equipos/{id}` (PB-04).
- **Mientras está programado:**
  - **Cancelar partido:** confirmación de peligro. «No se puede deshacer…», luego `PATCH` con `estado: cancelado`.
  - **Modificar partido:** el formulario llega lleno con los datos actuales; se guarda con `PATCH`. «Sin torneo» envía `torneo_id: null`, que quita el torneo.
  - **Resultado:** goles a favor y en contra. Pide confirmación con los goles («El partido pasa a «Jugado» y el resultado ya no se puede corregir.») y se envía con `PUT /partidos/{partido}/resultado`.
  - **Convocar:**
    - se ofrecen los jugadores del equipo que aún no están convocados (`GET /jugadores?filtro[equipo_id]`, menos la convocatoria);
    - la advertencia `jugador_lesionado` sale después de guardar, con el nombre del jugador, porque la API guarda igual (RN-18).
  - **Quitar:** confirmación de peligro, «Si ya tenía lugar en la alineación, también se quita de ella.», como dice el contrato de `DELETE /convocatorias/{convocatoria}`.
- **Tabla «Convocados»:**
  - Columnas: jugador, última actualización y «Quitar».
  - La convocatoria no trae datos del jugador (DA-29): el nombre sale de la vista de los convocados, y uno que no esté en ella se muestra «no disponible».
  - Modo servidor, con descarga.
- **Tabla «Vista de los convocados»** (`GET /partidos/{partido}/convocatoria/vista`): las mismas columnas que «Para convocar». Modo servidor, con descarga.
- **Jugado o cancelado:** se ocultan cancelar, modificar, resultado, convocar y «Quitar». La convocatoria dice «La convocatoria solo se cambia mientras el partido está programado.».
- **Sin acceso** (un docente, o un entrenador que no entrena al equipo): «El partido no existe o usted no entrena a su equipo.», como la página del entrenamiento de R7b.

**Pestaña «Vista para convocar»** (ficha; nueva, solo entrenador, después de Pruebas físicas)
- `GET /jugadores/{jugador}/vista-para-convocar`, con la disponibilidad y las cinco dimensiones, cada una con su fecha de actualización.
- **«Equipo del rendimiento»:** un selector con los equipos del jugador que ve el entrenador. Envía `filtro[equipo_id]`; vacío, «Su evaluación más reciente del jugador».

**Dos archivos comunes nuevos**, porque cada uno lo usan varias páginas:
- `comun/partidos.js`: los catálogos y los textos de un partido. Lo usan la pestaña Partidos y la página del partido.
- `comun/convocar.js`: el texto de la disponibilidad y de las cinco dimensiones. Lo usan la pestaña Para convocar, la vista de los convocados y la ficha.

## Archivos

**Creados**
- `backend/resources/views/modulos/partidos/ver.blade.php`.
- `backend/public/assets/js/modulos/partidos/ver.js` y `backend/public/assets/js/modulos/equipos/partidos.js`.
- `backend/public/assets/js/comun/partidos.js` y `backend/public/assets/js/comun/convocar.js`.
- `backend/tests/Feature/Web/PartidosTest.php`.
- Este reporte, `docs/reportes/capturas/front-r7c/` (17 capturas) y `docs/reportes/logs/front-r7c/`.

**Modificados**
- `backend/routes/web.php`: `GET /partidos/{partido}`, con `auth:web` y `whereUuid`.
- `backend/app/Http/Controllers/Web/PaginaController.php`: `partido()`, que solo entrega la vista.
- `backend/resources/views/modulos/equipos/ver.blade.php`: las pestañas Partidos y Para convocar, sus paneles y sus scripts.
- `backend/resources/views/modulos/jugadores/ver.blade.php` y `backend/public/assets/js/modulos/jugadores/ver.js`: la pestaña Vista para convocar y su bloque.
- `backend/lang/es/interfaz.php`:
  - `equipos.pestanas.partidos` y `.convocar`, y `jugadores.pestanas.convocar`;
  - las secciones `partidos`, `tipos_de_partido`, `condiciones_de_partido`, `estados_de_partido` y `convocar`;
  - en `js.competencia`, los textos de partidos y convocatoria, y la sección `js.convocar`.
- **Pruebas existentes** (listas exactas que suman lo nuevo; ver «Pruebas»):
  - `backend/tests/Feature/EntornoDePruebasTest.php` y `backend/tests/Feature/Web/PaginasWebTest.php`: la ruta nueva.
  - `backend/tests/Feature/Web/ContratoDeVistasTest.php`: la página nueva en `paginasConContrato()`.
  - `backend/tests/Feature/Web/EntrenamientosTest.php`: las pestañas nuevas del equipo.
  - `backend/tests/Feature/Web/SaludTest.php` y `backend/tests/Feature/Web/CondicionFisicaTest.php`: la pestaña nueva de la ficha.
- `docs/trazabilidad.md`:
  - una fila nueva para `/partidos/{partido}`;
  - los endpoints de R7c en las filas de `/plantel/equipos/{equipo}` y `/jugadores/{jugador}`.

## Integración

- `GET` y `POST /equipos/{equipo}/partidos`, con `filtro[temporada_id]`, `filtro[estado]` y `orden`.
- `GET` y `PATCH /partidos/{partido}`; `PUT /partidos/{partido}/resultado`.
- `GET` y `POST /partidos/{partido}/convocatoria`; `DELETE /convocatorias/{convocatoria}`; `GET /partidos/{partido}/convocatoria/vista`.
- `GET /equipos/{equipo}/jugadores/para-convocar`; `GET /jugadores/{jugador}/vista-para-convocar`, con `filtro[equipo_id]`.
- Catálogos: `GET /lugares`, `/rivales`, `/torneos`, `/temporadas`, `/tipos-prueba` y `/equipos`, y `GET /jugadores?filtro[equipo_id]`.

## Pruebas

| N.º | Prueba (`PartidosTest`) | Antes de implementar |
|---|---|---|
| FRONT-R7c 1 | `/partidos/{partido}` sin sesión redirige a `/ingreso` sin contenido privado; con sesión responde 200 con el layout, el identificador y la zona; uno que no es UUID responde 404 (CA-GEN-005, DAF-18) | Falló |
| FRONT-R7c 2 | La página del equipo suma Partidos y Para convocar entre Asistencia y Gráficos, y la ficha suma Vista para convocar después de Pruebas físicas; todas solo para el entrenador y ocultas hasta conocer la sesión (CA-LAY-002, HU-12, HU-24) | Falló |
| FRONT-R7c 3 | Los formularios tienen exactamente los campos de su endpoint. Al programar, el torneo vacío no se envía; al modificar, sí, para poder quitarlo (CA-FOR-001, HU-12, HU-13, HU-24) | Falló |
| FRONT-R7c 4 | La tabla de partidos solo ordena por `inicia_en` y no exporta las acciones; Para convocar, la convocatoria y su vista no ordenan por la API; todas ofrecen descarga (plan R7c; CA-TAB-001 a 004, HU-24) | Falló |
| FRONT-R7c 5 | Los nombres de la convocatoria salen de su vista, y uno ausente se muestra «no disponible»; para convocar se ofrecen los jugadores del equipo aún no convocados (DA-29, HU-12) | Falló |
| FRONT-R7c 6 | La página muestra los datos de `GET /partidos/{partido}`; cancelar (de peligro), registrar el resultado y quitar (de peligro) piden confirmación antes de enviar (CA-FOR-003, HU-12, HU-13) | Falló |
| FRONT-R7c 7 | Modificar, cancelar, el resultado, convocar y quitar solo se ofrecen mientras el partido está programado (HU-13, `partido_no_programado`) | Falló |
| FRONT-R7c 8 | `jugador_lesionado` sale con `Avisos.advertencias` después de guardar, con el nombre del jugador; programar y modificar también muestran las advertencias (HU-12, RN-18) | Falló |
| FRONT-R7c 9 | La vista para convocar muestra la disponibilidad (con el aviso pendiente) y las cinco dimensiones, cada una con su fecha y, si la API la marca, «posiblemente desactualizado»; no recalcula ni reordena (HU-24, RNF-04, DA-98) | Falló |
| FRONT-R7c 10 | Las tres páginas cargan `comun/fechas.js` y `comun/convocar.js`, y las dos de partidos `comun/partidos.js`, después de `tabla.js` y antes de sus scripts (DAF-07, DAF-18) | Falló |
| FRONT-R7c 11 | Los textos de partidos y de la vista para convocar salen de `lang/es/interfaz.php` | Falló |
| FRONT-R7c 12 | Al modificar, «Sin torneo» envía `torneo_id` `null`, que quita el torneo (contrato de `modificarPartido`, DA-25) | Falló (se agregó tras la comprobación en navegador) |

**Logs antes de implementar**
- **`front-r7c-pruebas-antes.log`:** 17 fallos y 135 pruebas que pasaban.
  - Las 11 nuevas fallaron por la razón correcta: no existían la ruta, los elementos ni las claves. FRONT-R7c 5, 7 y 8 dieron `FileNotFoundException` porque los scripts aún no existían.
  - Las otras 6 son pruebas existentes cuyas listas exactas ya llevaban lo nuevo:
    - FRONT-R8c 1 y FRONT-R8b 1, por la pestaña de la ficha;
    - FRONT-R7b 2, por las pestañas del equipo;
    - PT-12 15 y F1-H0-T03, por la ruta;
    - FRONT-R3 9, porque la página nueva de `paginasConContrato()` todavía respondía 404.
- **`front-r7c-pruebas-antes-torneo-null.log`:** 2 fallos y 10 que pasaban. Son FRONT-R7c 3 y 12, ya corregidas, antes de corregir el código (ver «Corrección hallada en el navegador»).

**Ajuste de FRONT-R7c 4 después del primer log,** sin debilitar
- La prueba contaba `orden: '` en los tres scripts y esperaba uno. Pero `Tabla.todas` también lleva `orden` (jugadores por apellidos, equipos por nombre), así que el conteo mezclaba dos cosas.
- Ahora exige dos cosas:
  - exactamente una columna con `orden` (`{ data: '…', orden: '`), la de `inicia_en`;
  - que cualquier otro `orden: '` de esos scripts sea parámetro de `Tabla.todas`.
- La segunda condición conserva la fuerza del conteo original. Lo comprobé con una copia en memoria del script en la que una columna pone `orden` después de `texto`: la prueba falla («total=4» contra «todas=2»). No modifiqué ningún archivo para esa comprobación.

**Corrección hallada en el navegador (torneo al modificar)**
- **Observado:**
  - Al modificar el partido oficial, elegí «Sin torneo» y guardé: salió «Partido modificado.», pero el torneo seguía.
  - El `PATCH` (petición 125) no llevaba `torneo_id`, porque el control tenía `data-opcional`, y la respuesta conservaba el torneo.
- **Contrato:** `modificarPartido` dice «torneo_id null quita el torneo».
- **Prueba:**
  - FRONT-R7c 3, que yo había escrito en esta rebanada y aún no estaba en ningún commit, fijaba ese comportamiento. La corregí: en modificar ya no hay campos `data-opcional`; programar los conserva, porque en un `POST` omitirlo equivale a no tener torneo.
  - Agregué FRONT-R7c 12.
  - Las dos fallaron antes de tocar el código.
- **Código:**
  - en la vista, `torneo-modificar` ya no lleva `data-opcional`;
  - en `ver.js`, `cambios.torneo_id = cambios.torneo_id || null;`.
- **Verificado en navegador:** ver los pasos 8 y 13 de la tabla.

**Contrato de vistas:** la página nueva está en `paginasConContrato()`. Así, FRONT-R3 9, 10 y 11 y FRONT-R6 10 comparan con `docs/api/openapi.yaml` sus `data-endpoint`, `data-campo`, controles y opciones fijas. La ficha y la página del equipo ya estaban.

**`make verificar`** (`docs/reportes/logs/front-r7c/front-r7c-verificar.log`): **pasó**, con código 0.
- Pint: 1054 archivos. PHPStan, sin errores.
- 2564 pruebas (20 252 aserciones), en 388 s: las 2552 de R8c y las 12 nuevas.
- Cobertura: Dominio 100,0 %, Aplicación 99,7 % e Infraestructura y HTTP 99,5 %.
- Sin avisos de seguridad.
- **Una corrida anterior quedó interrumpida.** Mientras corría, endurecí FRONT-R7c 4 (ver arriba). La detuve, la dejé terminar dentro del contenedor para no cortar a medias las bases de prueba, y repetí la corrida completa con el código final. El log es el de esta última.

**Comprobación previa:** antes de la corrida, `docker compose -p gestordep top app` y `docker compose -p gestordep-front top app` no mostraban `pest` ni `phpunit`.

**CI de la rebanada anterior:** FRONT-R8c (`85c1b0c`) pasó en las dos corridas del #38: 47341739090 (`pull_request`) y 47341731824 (`push`).

## Comprobación en navegador (verificado)

Playwright contra `http://127.0.0.1:8001`, el 04/12/2026 (hora local). Datos inventados.
- Como `entrenador1@example.test`: el «Equipo de prueba B» y sus jugadores 1004 a 1010. El 1007 tiene una lesión con regreso estimado el 2026-12-20, registrada en R7b.
- Como `docente@example.test`: Prueba 0001, del «Equipo de prueba A».
- El torneo «Torneo de prueba R7c» (Temporada de prueba R9) lo creé por la interfaz de R7a, para esta comprobación.

| N.º | Paso | Resultado observado | Captura |
|---|---|---|---|
| 1 | Abrir la pestaña Partidos | Formulario con los catálogos cargados; tabla vacía, con sus descargas | `r7c-01-equipo-partidos-vacia.png` |
| 2 | Programar un oficial sin torneo | 422 «El partido oficial o de torneo debe indicar el torneo.» junto al torneo | `r7c-02-oficial-sin-torneo-422.png` |
| 3 | Programar un oficial el 12/12 a las 10:00, con el torneo R7c, local; y un amistoso el 19/12 a las 17:30, sin torneo, de visitante | Dos «Partido programado.»; la tabla muestra los nombres de lugar, rival y torneo, «Programado» y «Sin dato» | `r7c-03-partidos-programados.png` |
| 4 | Filtrar por Jugado; luego Programado con la Temporada R9; ordenar por fecha | Jugado: «No hay registros.». Programado y R9: los dos. El orden se invierte al segundo clic. Peticiones 72 a 76: `filtro[estado]`, `filtro[temporada_id]`, `orden=inicia_en` y `orden=-inicia_en` | `r7c-04-filtros-y-orden.png` |
| 5 | Pestaña Para convocar | Siete jugadores con las seis columnas y sus fechas. 1007, «Lesionado · regreso estimado 2026-12-20». Comparé la fila de 1004 con la respuesta de la API: coincide | `r7c-05-equipo-para-convocar.png` |
| 6 | Abrir el oficial | Datos con nombres, «Partido · Equipo de prueba B», migas con el equipo, formulario lleno y candidatos 1004 a 1010 | `r7c-06-partido-programado.png` |
| 7 | Modificar la hora a las 11:00 | «Partido modificado.»; los datos dicen 11:00 a.m. | — |
| 8 | Elegir «Sin torneo» y guardar | **Antes de la corrección:** «Partido modificado.» y el torneo seguía (petición 125). **Después:** 422 `torneo_obligatorio` junto al torneo (petición 171) | `r7c-07-modificar-oficial-sin-torneo-422.png` |
| 9 | Convocar a 1007 | «Jugador convocado.» con la advertencia «Prueba 1007, Jugador (PRB-1007): El jugador no está disponible por una lesión.» | `r7c-08-convocar-lesionado-advertencia.png` |
| 10 | Convocar a 1004 | «Jugador convocado.» sin advertencia; los nombres de «Convocados» salen de la vista; 1007 y 1004 ya no son candidatos | — |
| 11 | «Quitar» a 1004 | Confirmación de peligro «¿Quitar a Prueba 1004, Jugador de la convocatoria?». Al aceptar, «Jugador quitado de la convocatoria.» y 1004 vuelve a los candidatos | `r7c-09-quitar-confirmacion.png` |
| 12 | Convocar a 1005 y registrar 2 a 1 | Confirmación con los goles. Al aceptar: «Resultado registrado.», «Jugado», «2 – 1»; desaparecen cancelar, modificar, resultado, convocar y «Quitar»; sale el mensaje de convocatoria cerrada | `r7c-10-resultado-confirmacion.png`, `r7c-11-partido-jugado.png` |
| 13 | En el amistoso: poner el torneo R7c y luego «Sin torneo» | Dos «Partido modificado.». El torneo se pone y luego se quita: la petición 290 lleva `torneo_id: null` | — |
| 14 | Cancelar el amistoso | Confirmación de peligro «¿Cancelar el partido?». Al aceptar: «Partido cancelado.», «Cancelado» y las acciones ocultas | `r7c-12-cancelar-confirmacion.png` |
| 15 | Volver a la pestaña Partidos | El oficial, «Jugado» y «2 – 1»; el amistoso, «Cancelado» | — |
| 16 | La pestaña Partidos a 390 px de ancho (lo preguntó el responsable durante la comprobación) | Menú lateral oculto tras ☰; campos en una columna; la tabla se desplaza a lo ancho dentro de su tarjeta y la página no se desborda (375 px de contenido en 390 px de ventana) | `r7c-13-partidos-movil.png`, `r7c-14-partidos-movil-tabla.png` |
| 17 | Ficha de 1004, Vista para convocar; elegir el equipo B | Las seis dimensiones con sus fechas; el selector envía `filtro[equipo_id]` (petición 374) | `r7c-15-ficha-vista-para-convocar.png` |
| 18 | Docente, `/partidos/{oficial}` | «El partido no existe o usted no entrena a su equipo.» y «No tiene autorización para esta acción.», sin datos del partido, como en R7b (`r7b-17`) | `r7c-16-docente-partido-no-disponible.png` |
| 19 | Docente, ficha de 0001 | Sin la pestaña Vista para convocar | `r7c-17-docente-ficha-sin-vista-para-convocar.png` |

- **El entorno se reinició entre los pasos 2 y 3.**
  - Los contenedores de `gestordep-front` desaparecieron: `docker ps -a` no listaba ninguno, pero los volúmenes seguían.
  - Los levanté con `make levantar`, sin `fresh`. Los datos seguían, entre ellos el torneo R7c y los partidos de R9.
  - Las capturas 01 y 02 son de antes; los logs de consola y de red empiezan después.
- **Ancho de la ventana.** Las capturas 03 a 12 y 15 a 19 son a 1920 px, para que la tabla de partidos, de nueve columnas, se vea entera. A 1440 px se desplaza a lo ancho dentro de su tarjeta. Playwright fija el tamaño de la ventana: por eso la página no se adapta si se cambia la ventana del navegador mientras corre.
- **La captura 11 es de página completa,** tomada después de volver arriba. La primera, tomada a media página, dejaba la cabecera fija en medio de la imagen.

**Consola:** ninguna página dio errores de JavaScript.
- `r7c-consola-entrenador.log`: solo dos errores de recurso, los dos esperados.
  - Un 401: mi primer intento de ingreso, con un correo de otro dominio.
  - Un 422: el del paso 8, después de la corrección.
- `r7c-consola-docente.log`: abarca toda la sesión del navegador. Del docente (desde la línea 14) hay cinco 403, de `/lugares`, `/rivales`, `/torneos`, `/temporadas` y `/tipos-prueba`. La página los pide antes que el partido, y con ese error muestra «no disponible».

**Red:** `r7c-red-entrenador.log` y `r7c-red-docente.log`.
- Las escrituras del entrenador son el ingreso y las de los pasos:
  - dos `POST` de partidos;
  - cinco `PATCH`: hora, «Sin torneo» antes de la corrección, el 422, y en el amistoso poner y quitar el torneo;
  - el `PATCH` de cancelar;
  - tres `POST` de convocatoria, un `DELETE` y un `PUT` de resultado.
- En el del docente, desde la petición 375: cierre de sesión, ingreso, consultas de `GET /sesion`, los cinco 403 y `GET /jugadores/{0001}`, nada más. No pide la vista para convocar.
- Además hay `POST /_boost/browser-logs`: es el registro de consola de Laravel Boost en desarrollo, no de la aplicación.

Al terminar se cerró la sesión de la aplicación y el navegador.

**Datos que quedan en el entorno** (equipo B), todos inventados y creados por la API:
- el torneo «Torneo de prueba R7c», de la Temporada de prueba R9;
- el oficial del 12/12/2026 a las 11:00, jugado 2 a 1, con 1007 y 1005 convocados (1004, quitado);
- el amistoso del 19/12/2026, cancelado.

## Criterios

- **Cumplidos:** CA-GEN-001, 003 y 005; CA-TAB-001 a 004; CA-FOR-001 a 003; CA-LAY-002. Por historia:
  - HU-12: programar, modificar y cancelar partidos; convocar y quitar, con la advertencia de lesión;
  - HU-13: registrar el resultado;
  - HU-24: para convocar, la vista de los convocados y la vista de un jugador.

## Lo que no se hizo

- **Alineación** (PB-01, como prevé el plan). No hay `PUT /partidos/{partido}/alineacion` ni su confirmación «Guardar alineación». La alineación pide `posicion_id` y ninguna ruta publica el catálogo de posiciones.
- Por lo mismo, la tabla «Convocados» no muestra `posicion_id` ni `rol_alineacion`, que trae la convocatoria: sin el catálogo, la posición solo sería un identificador.

## Fuera de alcance

- **Resultado de un partido futuro.** La API aceptó el resultado del oficial del 12/12 el 04/12. El contrato de `PUT /partidos/{partido}/resultado` no exige que la fecha haya pasado, así que el front no lo impide, para no inventar una regla. Si debe impedirse, es una regla del backend.
- **«Cancelar» en la confirmación de cancelar el partido.** El botón que no hace nada se llama «Cancelar», el de todas las confirmaciones (`avisos.js`), junto a «Sí, cancelarlo» (captura 12). Se entiende, pero podría confundir. Cambiarlo tocaría `avisos.js` y todas las rebanadas; no lo hice.
- **Trazabilidad de R5b y R9.** Al actualizar `docs/trazabilidad.md` vi que ni `024da9e` (R5b) ni `7c0a73f` (R9) la tocaron: no hay ninguna mención de FRONT-R5b ni de FRONT-R9. Es de rebanadas anteriores, así que no lo cambié aquí; lo dejo para el reporte final.

## Desviaciones

- **Ubicación:**
  - El plan, para R7, habla de `Web/CompetenciaController.php`, `views/competencia/*.blade.php`, `paginas/competencia-*.js` y `CompetenciaTest.php` (`front-plan-rebanadas.md:216`).
  - Seguí la estructura `modulos/` que ordenó el responsable el 24/11, como R7a y R7b: `views/modulos/partidos/ver.blade.php`, `assets/js/modulos/partidos/ver.js` y `modulos/equipos/partidos.js`, y la ruta en `PaginaController`.
  - Las pruebas van en `PartidosTest.php`, como R7b usó `EntrenamientosTest.php`.
- **Pruebas existentes que cambian:** seis, todas listas exactas que suman lo nuevo:
  - FRONT-R7b 2: las pestañas del equipo;
  - FRONT-R8b 1 y FRONT-R8c 1: la pestaña de la ficha;
  - PT-12 15 y F1-H0-T03: la ruta;
  - `paginasConContrato()`: la página nueva.
  - Ninguna afloja lo que comprobaba.
- **Sin alineación,** por PB-01, como prevé el plan.
