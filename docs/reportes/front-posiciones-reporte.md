# FRONT-POSICIONES: alineación, plantillas propias, plantilla del umbral y métricas por posición

Rama `frontend/blade-niceadmin`, sobre `59f3733` (fusión de `tecnico/peticiones-del-front`, PT-17 a PT-21).
- **Orden:** del responsable, del 05/12/2026, 08:09 am. Pide completar lo que dependía de PB-01:
  - la alineación (R7c);
  - crear plantillas y el selector de plantilla del umbral (R8a);
  - filtrar las métricas por la posición del jugador en la captura de rendimiento.
- **Qué falta de la orden:** los nombres (PB-02 y PB-04) y el 409 `partido_futuro` van en FRONT-NOMBRES; las pestañas desplazables, en FRONT-PESTANAS. Cada uno lleva su commit y su reporte.
- **Entorno:** proyecto Docker `gestordep-front`, con la web en `http://127.0.0.1:8001`.

## Resumen

- **Fusión:** `tecnico/peticiones-del-front` (PR #49) en `frontend/blade-niceadmin`, commit `59f3733`. `make verificar` pasó sobre la fusión. No es `main`: ver «Desviaciones».
- **Alineación (R7c):** la pestaña «Partido» de un partido programado tiene una tarjeta con una fila por convocado. Cada fila tiene la posición (del catálogo `GET /posiciones`) y el rol (titular o suplente). Guarda con `PUT /partidos/{partido}/alineacion`. La tabla de convocados suma la posición y el rol.
- **Plantillas (R8a):** la página «Plantillas y métricas» permite crear una plantilla propia con `POST /plantillas-evaluacion`. La tabla suma la columna de la posición.
- **Umbral (R8a):** con «Una plantilla de su posición» se elige cuál: la de fábrica o una propia de la posición del jugador en el equipo.
- **Captura de rendimiento:** solo se ven las métricas de la posición del jugador en el equipo del partido. En la corrección, las de la posición con que se capturó.
- **Pruebas:** siete nuevas (FRONT-POSICIONES 1 a 7). Cuatro de FRONT-R8a se enmendaron, porque protegían la ausencia de lo que ahora se pide.
- **`make verificar`:** pasó con código 0: 2629 pruebas y sin avisos de seguridad.

## Resultado

**Catálogo de posiciones (`comun/posiciones.js`, nuevo)**
- Pide `GET /posiciones` una sola vez por página. Los scripts del partido, del equipo y de plantillas lo usan con `window.Posiciones.cargar()` y no piden el catálogo por su cuenta.
- Da el nombre de una posición por su `id` y traduce el código de `Jugador.equipos[].posicion` (`portero`, `defensa`, `medio`, `delantero`) a su `posicion_id`.
- El orden de las listas es el de la API: Defensa, Delantero, Medio, Portero (observado; PT-17 las ordena por código).

**Alineación (`modulos/partidos/ver.js`)**
- La tarjeta solo se ve con el partido programado (la API responde 409 `partido_no_programado` en los demás).
- Una fila por convocado, con su posición y su rol actuales. Sin convocados, dice «Convoque jugadores para armar la alineación.» y no ofrece guardar.
- **Qué se envía:** solo las filas con posición o rol, como `jugador_id`, `posicion_id` y `rol_alineacion`. Quien queda sin ninguno de los dos sale de la alineación, porque el `PUT` recibe la lista completa.
- **Fila incompleta:** con posición y sin rol (o al revés) se envía igual. La API responde 422 `alineacion.N.campo`, y el mensaje va en esa fila.
- **Al guardar:** se pintan las filas con la convocatoria que responde la API, se recarga la tabla de convocados y se avisa «Alineación guardada.».
- **En la tabla de convocados:** las columnas «Posición» y «Rol en la alineación»; sin dato, «Sin alineación».

**Crear plantillas (`modulos/plantillas/index.js`)**
- **Campos:** nombre, posición (del catálogo), calificación mínima (texto, con hasta dos decimales) y ventana.
- La API valida. El 409 `plantilla_duplicada` y los 422 van junto a su campo.
- Al crear, se vacía el formulario, se recarga la tabla y se avisa «Plantilla creada.».
- La tabla muestra la posición de cada plantilla por su nombre.

**Plantilla del umbral (`modulos/equipos/rendimiento.js`)**
- «Fijar con» ofrece «Una plantilla de su posición» (antes, «La plantilla de fábrica de su posición») y «Valores propios».
- **El selector «Plantilla»:**
  - la primera opción, «La de fábrica de su posición», va vacía y con `data-opcional`, así que el cuerpo sigue vacío, como en FRONT-R8a 12;
  - después vienen las plantillas propias de la posición del jugador en este equipo (`GET /plantillas-evaluacion` con `filtro[posicion_id]`, sin las de fábrica), como `plantilla_id`;
  - sin posición conocida, solo queda la de fábrica, y la API responde lo que corresponda.
- Con «Valores propios», el selector queda oculto y deshabilitado. Al volver, conserva lo elegido (como los valores propios en FRONT-PULIDO).

**Métricas por posición en la captura (`modulos/partidos/rendimientos.js`)**
- **Captura:** la posición del jugador elegido es la de su equipo en el partido. Sale de `GET /jugadores` con `filtro[equipo_id]` y su arreglo `equipos`, como valida la API (`CapturarRendimiento.php:61`, observado).
- **Corrección:** la posición es la `posicion_id` del rendimiento, como valida la API (`CorregirRendimiento.php:39`, observado).
- Se ven solo las métricas de esa posición, en su `orden`.
- **Sin jugador elegido:** no se ve ninguna, y el formulario dice «Elija al jugador para ver las métricas de su posición.».
- **Posición desconocida:** se ven todas, y la API decide.
- **Métricas ocultas:** se vacían al ocultarse, así que no se envían. Las que comparten las dos posiciones (goles, asistencias) conservan su valor.
- **Obligatorias:** la ayuda dice que, si falta una, se indica al guardar. Las marca y la valida la API (422 `metricas_posicion`).

## Archivos

**Creados**
- `backend/public/assets/js/comun/posiciones.js`.
- `backend/tests/Feature/Web/PosicionesWebTest.php`.
- Este reporte, `docs/reportes/capturas/front-posiciones/` (15 capturas) y, en `docs/reportes/logs/front-pb/`:
  - `front-pb-fusion-verificar.log` (la verificación de la fusión, que no se había incluido en `59f3733`);
  - `front-posiciones-pruebas-antes.log`;
  - `front-posiciones-pruebas-despues.log`;
  - `front-posiciones-verificar.log`.

**Modificados**
- `backend/lang/es/interfaz.php`: los textos nuevos (FRONT-POSICIONES 7), y `equipos.modo_plantilla` y `rendimientos.captura_ayuda` cambiados.
- `backend/resources/views/modulos/partidos/ver.blade.php`:
  - la tarjeta de la alineación;
  - las dos columnas nuevas de la tabla de convocados;
  - el aviso `metricas-sin-jugador`;
  - la carga de `comun/posiciones.js`.
- `backend/public/assets/js/modulos/partidos/ver.js` y `rendimientos.js`.
- `backend/resources/views/modulos/plantillas/index.blade.php`:
  - el formulario «Crear plantilla»;
  - la columna de la posición;
  - la carga de `comun/formularios.js` y `comun/posiciones.js`.
- `backend/public/assets/js/modulos/plantillas/index.js`.
- `backend/resources/views/modulos/equipos/ver.blade.php`: el grupo `data-plantilla` con el selector y la carga de `comun/posiciones.js`.
- `backend/public/assets/js/modulos/equipos/rendimiento.js`.
- `backend/tests/Feature/Web/RendimientoTest.php`: las enmiendas de FRONT-R8a 4, 6, 11 y 14.
- `docs/trazabilidad.md`, «Rutas web»: las filas de `/plantel/equipos/{equipo}`, `/partidos/{partido}` y `/rendimiento/plantillas` ya no dicen «sin alineación», «sin crear plantillas» ni «sin `plantilla_id`» (PB-01), y suman las rutas de la API que usan ahora.

## Pruebas

| Prueba | Qué comprueba |
|---|---|
| FRONT-POSICIONES 1 | `comun/posiciones.js` pide `GET /posiciones` una vez y traduce el código a `posicion_id`. Las tres páginas lo cargan antes de sus scripts, que no piden el catálogo por su cuenta |
| FRONT-POSICIONES 2 | La tarjeta de la alineación: oculta al cargar, con el formulario de `PUT /partidos/{partido}/alineacion` y sin controles fijos. La tabla de convocados suma `posicion_id` y `rol_alineacion` |
| FRONT-POSICIONES 3 | Las filas de la alineación, los roles del `enum` del contrato, qué filas se envían, los errores `alineacion.N` en su fila y lo que pasa al guardar |
| FRONT-POSICIONES 4 | El formulario para crear plantillas, la columna de la posición y la recarga al crear |
| FRONT-POSICIONES 5 | El selector de plantilla del umbral: opción vacía con `data-opcional`, las propias de la posición con `filtro[posicion_id]`, y oculto y deshabilitado con valores propios |
| FRONT-POSICIONES 6 | El filtro de métricas: posición del equipo en la captura, la del rendimiento en la corrección, ninguna sin jugador, el orden y el vaciado de las ocultas |
| FRONT-POSICIONES 7 | Los textos nuevos salen de `lang/es/interfaz.php` |

- **Antes de implementar** (`front-posiciones-pruebas-antes.log`): fallaron 11 por la razón correcta y pasaron 11.
  - Las siete nuevas: falta `comun/posiciones.js` (`FileNotFoundException`), faltan los nodos, las listas no coinciden y faltan los textos.
  - Las cuatro enmiendas de FRONT-R8a: esperan la columna de la posición, el formulario, el selector y los scripts nuevos.
- **Después** (`front-posiciones-pruebas-despues.log`): `tests/Feature/Web` y `EntornoDePruebasTest`, 178 pruebas que pasan (5222 aserciones). Son las 171 de FRONT-PULIDO más las siete nuevas.
- **Corrección de una prueba nueva, antes del commit:**
  - FRONT-POSICIONES 1 pasaba el nombre del archivo como segundo argumento de `toContain`, como si fuera un mensaje. Pero en Pest `toContain` recibe varias cadenas y exige todas, así que también buscaba el nombre del archivo dentro del script.
  - Ahora compara, por archivo, si pide el catálogo y si usa `window.Posiciones.cargar()`. La exigencia es la misma, por archivo.
  - En la corrida «antes», esa prueba no llegó a esa línea: falló antes, por el archivo que faltaba.
- **PHPStan** marcó un `instanceof` siempre verdadero en la lectura del contrato de la prueba nueva. Se cambió por el patrón de `ContratoDeVistasTest.php:89` (`?? null` y `toBeInstanceOf`).
- **Pint y PHPStan:** sin errores.

**`make verificar`** (`docs/reportes/logs/front-pb/front-posiciones-verificar.log`): **pasó**, con código 0, de 14:46:31 a 14:53:55 UTC, sobre `59f3733` más los cambios de este reporte sin commit.
- Pint: 1077 archivos sin cambios. PHPStan: sin errores.
- Pruebas: 2629 (las 2622 de la fusión más las siete nuevas), 21 157 aserciones, 362,31 s.
- Cobertura: Dominio 100,0 % (umbral 95 %), Aplicación 99,7 % (85 %), Infraestructura y HTTP 99,5 % (70 %).
- `composer audit`: «No security vulnerability advisories found.»
- **La verificación de la fusión** (`front-pb-fusion-verificar.log`, sobre `59f3733`, de 14:17:54 a 14:26:17 UTC): también pasó, con código 0, 2622 pruebas y 21 002 aserciones, con la misma cobertura y sin avisos de seguridad.

**Comprobación previa:** antes de cada corrida, `docker compose -p gestordep top app` y `docker compose -p gestordep-front top app` no mostraban procesos de Pest ni de PHPUnit.

## Comprobación en navegador (verificado)

Playwright contra `http://127.0.0.1:8001`, a 1366 × 900, el 05/12/2026, como `arturo.mendez@halcones.test`, entrenador del Sub-17 en los datos de demostración (`scripts/demo/`, datos inventados).

| Paso | Qué se hizo | Resultado (observado) | Captura |
|---|---|---|---|
| 1 | Partido programado del Sub-17 (12/12), sin convocados | Tarjeta «Alineación» con «Convoque jugadores para armar la alineación.», sin botón | `posiciones-01-alineacion-sin-convocados.png` |
| 2 | Convocar a cuatro, poner «Portero» al primero sin rol y guardar | 422 `alineacion.0.rol_alineacion`; el mensaje «El campo rol en la alineación es obligatorio.» queda bajo el rol de esa fila | `posiciones-02-alineacion-422-en-la-fila.png` |
| 3 | Completar tres filas (Portero titular, Defensa titular, Medio suplente) y dejar la cuarta vacía | 200. El cuerpo lleva tres entradas, aparece «Alineación guardada.» y las filas quedan como respondió la API. Al recargar la página, las filas vuelven igual | `posiciones-03-alineacion-guardada.png` |
| 4 | Tabla de convocados | Posición y rol de los tres; el cuarto, «Sin alineación» en las dos columnas | `posiciones-04-convocados-con-posicion-y-rol.png` |
| 5 | Partido jugado del Sub-17 (28/11): la tarjeta de la alineación está oculta. «Corregir» el rendimiento de un portero | Solo Goles, Asistencias, Atajadas y Goles recibidos, con sus valores | `posiciones-05-correccion-portero.png` |
| 6 | «Corregir» el de un defensa | Solo Goles, Asistencias, Recuperaciones y Faltas cometidas | `posiciones-06-correccion-defensa.png` |
| 7 | «Crear plantilla» con calificación «7.555» | 422 `regex`, junto a «Calificación mínima» | `posiciones-07-plantilla-422.png` |
| 8 | «Defensa exigente», Defensa, 7.50, 3 | 201; el cuerpo lleva `calificacion_minima` «7.50». El formulario se vacía, aparece «Plantilla creada.» y la tabla suma la fila con «Defensa» | `posiciones-08-plantilla-creada.png` |
| 9 | La misma otra vez | 409 `plantilla_duplicada`, junto al nombre | `posiciones-09-plantilla-409-duplicada.png` |
| 10 | Equipo Sub-17, «Rendimiento» de un portero y de un defensa | Portero: solo «La de fábrica de su posición». Defensa: esa y «Defensa exigente» | `posiciones-10-umbral-selector-defensa.png` |
| 11 | Elegir «Defensa exigente» y fijar el umbral (confirmado) | 200 con `{"plantilla_id": …}`. El umbral muestra «Defensa exigente», 7.50 y 3; el desempeño se recalcula con ellos («No pasa», promedio 6.00) | `posiciones-11-umbral-con-plantilla-propia.png` |
| 12 | «Valores propios» y volver | El selector se oculta y se deshabilita; al volver, sigue «Defensa exigente» | `posiciones-12-umbral-valores-propios.png` |
| 13 | Amistoso de prueba del 02/12 (creado, ver «Datos»), pestaña «Rendimientos» | Sin jugador elegido: ninguna métrica y el texto de ayuda | `posiciones-13-captura-sin-jugador.png` |
| 14 | Elegir al portero, escribir 3 en sus métricas y cambiar al delantero | Portero: cuatro métricas. Delantero: Goles, Asistencias y Tiros a portería; las compartidas conservan el 3 y ninguna oculta queda con valor | `posiciones-14-captura-delantero.png` |
| 15 | Guardar el rendimiento del delantero | 201, con tres métricas en el cuerpo. La tabla muestra «Goles: 1 · Asistencias: 0 · Tiros a portería: 2» y el formulario vuelve a pedir el jugador | `posiciones-15-captura-guardada.png` |

- **Consola:** sin errores de JavaScript. Los cinco errores registrados son respuestas de la red:
  - el 422 y el 409 provocados en los pasos 2, 7 y 9;
  - dos `404` de mis propias sondas de URL (`/login` y `/api/v1/partidos`, que no existen).
- **Datos:** la comprobación cambió datos de la demostración del front, siempre por la interfaz (casos de uso de la API):
  - el partido programado del Sub-17 del 12/12 tiene cuatro convocados (Álvarez Cortés, Contreras Acosta, Díaz Morales y Pérez Vargas) y una alineación de tres;
  - existe la plantilla «Defensa exigente» (Defensa, 7.50, 3);
  - Contreras Acosta tiene un umbral fijado con ella, y el anterior quedó cerrado en su historial;
  - existe un amistoso del Sub-17 contra Club Juvenil Cerro Alto, el 02/12/2026 a las 10:00, jugado 1-0, con dos convocados (Díaz Morales y Lara Chávez) y el rendimiento de Lara Chávez. Hizo falta porque la API solo convoca en partidos programados (`ConvocarJugador.php:34`, observado) y todos los convocados de los partidos jugados ya tenían rendimiento.
  - La demostración se puede reconstruir con `make fresh` y `scripts/demo/` (ver su `LEEME.md`). No la reconstruí: no lo pide la orden.

## Lo que no se hizo

- **El 409 `partido_futuro` y los nombres (PB-02 y PB-04):** van en FRONT-NOMBRES.
- **Las pestañas desplazables del equipo y del partido:** van en FRONT-PESTANAS.
- **Una alineación vacía** (todas las filas sin posición ni rol): se envía la lista vacía, pero no la probé en el navegador.

## Fuera de alcance

- **Columnas que no se agregaron:**
  - las posiciones de cada métrica en la tabla de métricas de «Plantillas y métricas»;
  - la posición en la tabla de rendimientos capturados;
  - una marca de «obligatoria» en las métricas de la captura.
  - La orden no las pide; los datos ya llegan (`MetricaDelCatalogo.posiciones[]`, `Rendimiento.posicion_id`).
- **Textos de la captura durante una corrección** (captura 5): siguen «Elija un convocado al que aún no le capturó el rendimiento…» y «Ya capturó el rendimiento de todos los convocados de este partido.». Viene de FRONT-R8a; no se tocó.
- **`POST /plantillas-evaluacion` con calificación «7.555» y ventana 0** respondió solo el error de la calificación (observado). El rango de la ventana no está en la regla HTTP (`SolicitudDePlantilla.php:23`, solo `required` e `integer:strict`), así que lo valida el dominio después. Es del backend y no cambia el front.

## Desviaciones

- **Fusión de `tecnico/peticiones-del-front`, no de `main`:**
  - la orden pide fusionar `main`, pero el PR #49 seguía abierto y `main` no tenía PT-17 a PT-21;
  - lo pregunté, y el responsable decidió fusionar la rama del backend;
  - cuando #49 entre en `main`, hará falta fusionar `main` otra vez en el front (no debería traer cambios de código si #49 entra sin cambios).
- **Enmiendas a cuatro pruebas de FRONT-R8a** (`RendimientoTest.php`). Cada nombre lo dice («enmienda FRONT-POSICIONES»):
  - 4: la tabla de plantillas suma `posicion_id`, y el único formulario es el de crearlas. Antes exigía que no hubiera formulario ni `posicion_id`, porque faltaba PB-01;
  - 6: la captura guarda las posiciones de cada métrica. Antes exigía que el script no mencionara posiciones, por la decisión del 04/12/2026 de ofrecer todas mientras faltara PB-01; la orden de hoy pide filtrar;
  - 11: el formulario del umbral suma el control `plantilla_id`;
  - 14: la página de plantillas carga también `comun/formularios.js` y `comun/posiciones.js`.
- **La columna de la posición en la tabla de plantillas** no está nombrada en la orden. La conté como parte de «crear plantillas»: sin ella, dos plantillas con el mismo nombre en posiciones distintas no se distinguen.

## Dudas y decisiones que necesitan aprobación

- Las decisiones de interfaz de «Resultado». Ninguna inventa reglas; las valida la API:
  - qué filas de la alineación se envían;
  - la opción vacía del selector de plantilla como la de fábrica;
  - qué se ve sin jugador elegido o con la posición desconocida;
  - el vaciado de las métricas ocultas.
- ¿Reconstruyo la demostración del front (`make fresh` y `scripts/demo/`) al terminar la orden, para quitar los datos de esta comprobación?
