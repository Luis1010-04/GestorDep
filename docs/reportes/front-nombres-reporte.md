# FRONT-NOMBRES: nombres de la API, consulta de un equipo y el 409 partido_futuro

Rama `frontend/blade-niceadmin`, sobre `f568277` (FRONT-POSICIONES), que va sobre la fusión `59f3733`.
- **Orden:** del responsable, del 05/12/2026, 08:09 am. Pide:
  - usar las rutas y los nombres nuevos donde hoy se muestran identificadores (PB-02 con PT-21, PB-04 con PT-20);
  - tratar el 409 `partido_futuro` con un mensaje claro.
- **Entorno:** proyecto Docker `gestordep-front`, con la web en `http://127.0.0.1:8001`.

## Resumen

- **Partidos:** el lugar, el rival y el torneo se muestran con el nombre que trae el partido, aunque estén eliminados. Antes salían de los catálogos y un registro eliminado se veía «no disponible».
- **Entrenamientos:** el lugar y el responsable se muestran con el nombre que trae el entrenamiento, en la tabla del equipo y en la página del entrenamiento. Antes, el responsable era el propio usuario u «Otro entrenador».
- **Equipo:** la página del equipo y los títulos del partido y del entrenamiento piden su equipo con `GET /equipos/{equipo}`, no con la lista de equipos.
- **409 `partido_futuro`:** al registrar el resultado de un partido que todavía no empieza, el aviso del formulario dice «El partido empieza el 12 dic 2026, 12:30 p.m.; todavía no se puede registrar el resultado.».
- **Pruebas:** cuatro nuevas (FRONT-NOMBRES 1 a 4). Ninguna prueba existente se cambió.
- **`make verificar`:** pasó con código 0: 2633 pruebas y sin avisos de seguridad.

## Resultado

**Partidos (`comun/partidos.js`)**
- `texto()` devuelve `partido.lugar.nombre` y `partido.rival.nombre`.
- El torneo:
  - sin torneo (`partido.torneo` nulo), «Sin torneo»;
  - con torneo, «Torneo (Temporada)» con `partido.torneo.nombre` y la temporada del partido. Esa es la temporada del torneo, porque la API exige que el torneo sea de la temporada de la fecha del partido (`torneo_de_otra_temporada`).
- La temporada del partido se sigue nombrando con `GET /temporadas`: el partido no trae su nombre.
- Los catálogos (`GET /lugares`, `/rivales`, `/torneos` y `/temporadas`) quedan para los selectores del formulario y los filtros, y para saber si un registro sigue en su catálogo (`existe`).
- Se quitaron `catalogo.lugar`, `catalogo.rival` y `catalogo.torneo`, que ya no usaba nadie.
- Lo usan la página del partido y la tabla de partidos del equipo.

**Entrenamientos (`modulos/equipos/entrenamientos.js` y `modulos/entrenamientos/ver.js`)**
- El lugar y el responsable salen de `entrenamiento.lugar.nombre` y `entrenamiento.responsable.nombre`.
- **La tabla del equipo** se crea sin esperar a los lugares ni a la sesión: los nombres llegan con cada fila.
- **El formulario para programar** sigue igual: los lugares de `GET /lugares` y el propio usuario como responsable (PB-03).
- **La página del entrenamiento:**
  - ya no lee la sesión para nombrar al responsable;
  - `GET /lugares` sigue, porque el selector del formulario solo ofrece los lugares que siguen en el catálogo.

**El equipo por `GET /equipos/{equipo}`**
- **Página del equipo** (`modulos/equipos/ver.js`): nombre y categoría.
  - El 404 (equipo ajeno, eliminado o inexistente) muestra «El equipo no existe o usted no lo entrena.», sin ventana de error.
  - Los demás errores, además, la ventana de error, como antes.
- **Partido y entrenamiento** (`nombrarEquipo`): el enlace y el título con el nombre del equipo.
  - Con 404 quedan los genéricos, como antes, cuando el equipo no estaba en la lista.
  - Con otro error, la ventana de error.
- **Pendientes de captura** sigue con `GET /equipos`: una sola petición para todas las filas, en lugar de una `GET /equipos/{equipo}` por fila. Solo cambió su comentario, que decía que no existía la ruta.

**409 `partido_futuro` (`modulos/partidos/ver.js`)**
- La API responde con su mensaje: «Todavía no se puede capturar el resultado: el partido no ha empezado.».
- El front lo reemplaza por `interfaz.js.competencia.resultado_partido_futuro`, que agrega cuándo empieza, en la zona de la aplicación: «El partido empieza el :inicio; todavía no se puede registrar el resultado.». Dice «registrar», como el botón.
- Los demás errores del resultado siguen con `Formularios.mostrarError`.
- **Cambio después de la comprobación en navegador:** la primera redacción terminaba en la fecha («…empieza el :inicio.») y quedaba «12:30 p.m..». Se reordenó para que la fecha no quede al final.

## Archivos

**Creados**
- `backend/tests/Feature/Web/NombresWebTest.php`.
- Este reporte, `docs/reportes/capturas/front-nombres/` (7 capturas) y, en `docs/reportes/logs/front-pb/`:
  - `front-nombres-pruebas-antes.log`;
  - `front-nombres-pruebas-despues.log`;
  - `front-nombres-verificar.log`.

**Modificados**
- `backend/public/assets/js/comun/partidos.js`.
- `backend/public/assets/js/modulos/equipos/entrenamientos.js` y `modulos/entrenamientos/ver.js`.
- `backend/public/assets/js/modulos/equipos/ver.js` y `modulos/partidos/ver.js`.
- `backend/public/assets/js/modulos/equipos/partidos.js` y `modulos/pendientes/index.js`: solo el comentario.
- `backend/lang/es/interfaz.php`: `js.competencia.resultado_partido_futuro`.
- `docs/trazabilidad.md`, «Rutas web»: las filas de `/plantel/equipos/{equipo}`, `/entrenamientos/{entrenamiento}` y `/partidos/{partido}`.

## Pruebas

| Prueba | Qué comprueba |
|---|---|
| FRONT-NOMBRES 1 | `comun/partidos.js` toma el lugar, el rival y el torneo del partido; el selector de torneos sigue con su temporada; ya no hay textos de «no disponible» para lugar, rival ni torneo |
| FRONT-NOMBRES 2 | La tabla del equipo y la página del entrenamiento toman el lugar y el responsable del entrenamiento; ninguna usa «Otro entrenador» ni «Lugar no disponible» |
| FRONT-NOMBRES 3 | La página del equipo, la del partido y la del entrenamiento piden `GET /equipos/{equipo}` y no la lista; en la del equipo, el 404 muestra «no disponible» sin ventana de error |
| FRONT-NOMBRES 4 | El 409 `partido_futuro` del resultado pone en el aviso el texto con la fecha y la hora de inicio; los demás errores siguen con `Formularios.mostrarError`; el texto existe en `lang/es` y lleva `:inicio` |

- **Antes de implementar** (`front-nombres-pruebas-antes.log`): las cuatro fallaron por la razón correcta. A cada script le faltaba el código nuevo:
  - 1: el lugar del partido salía de `catalogo.lugar`;
  - 2: el lugar del entrenamiento, de `nombresDeLugar`;
  - 3: el equipo, de `GET /equipos`;
  - 4: no había rama para `partido_futuro`.
- **Después** (`front-nombres-pruebas-despues.log`): `tests/Feature/Web` y `EntornoDePruebasTest`, 182 pruebas que pasan (5247 aserciones). Son las 178 de FRONT-POSICIONES más las cuatro nuevas.
- **Pruebas existentes:** ninguna cambió. FRONT-R8a 3 (pendientes con `GET /equipos`) sigue igual.
- **Pint y PHPStan:** sin errores. Pint solo cambió comillas en la prueba nueva.

**`make verificar`** (`docs/reportes/logs/front-pb/front-nombres-verificar.log`): **pasó**, con código 0, de 15:36:57 a 15:44:18 UTC, sobre `f568277` más los cambios de este reporte sin commit.
- Pint: 1078 archivos sin cambios. PHPStan: sin errores.
- Pruebas: 2633 (las 2629 de FRONT-POSICIONES más las cuatro nuevas), 21 182 aserciones, 361,55 s.
- Cobertura: Dominio 100,0 % (umbral 95 %), Aplicación 99,7 % (85 %), Infraestructura y HTTP 99,5 % (70 %).
- `composer audit`: «No security vulnerability advisories found.»

**Comprobación previa:** antes de cada corrida, `docker compose -p gestordep top app` y `docker compose -p gestordep-front top app` no mostraban procesos de Pest ni de PHPUnit.

## Comprobación en navegador (verificado)

Playwright contra `http://127.0.0.1:8001`, a 1366 × 900, el 05/12/2026, como `arturo.mendez@halcones.test`, entrenador del Sub-17 en los datos de demostración.

| Paso | Qué se hizo | Resultado (observado) | Captura |
|---|---|---|---|
| 1 | Partido programado del Sub-17 (12/12) | Título «Partido · Halcones del Valle Sub-17». Rival, lugar y torneo por su nombre: «Liga Juvenil del Valle 2026-2027 (Temporada 2026-2027)». La única petición de equipos fue `GET /equipos/01a243ae-…f537` | `nombres-01-partido-con-nombres.png` |
| 2 | Registrar 2 – 1 y confirmar | 409 `partido_futuro`. El aviso dice «El partido empieza el 12 dic 2026, 12:30 p.m.; todavía no se puede registrar el resultado.» y el partido sigue «Programado» | `nombres-02-resultado-409-partido-futuro.png` |
| 3 | Página del equipo Sub-17 | «Halcones del Valle Sub-17», categoría «Sub-17». Una sola petición de equipos, `GET /equipos/{equipo}`; ninguna a la lista | `nombres-03-equipo-cabecera.png` |
| 4 | Pestaña «Entrenamientos» | Lugar «Cancha de entrenamiento Halcones del Valle» y responsable «Arturo Méndez Villalobos» en cada fila | `nombres-04-entrenamientos-lugar-y-responsable.png` |
| 5 | Pestaña «Partidos» | Rival, lugar y torneo por su nombre; el amistoso del 02/12, «Sin torneo» | `nombres-05-partidos-del-equipo.png` |
| 6 | Un entrenamiento (02/11) | Título con el equipo, lugar y responsable por su nombre. Pidió `GET /equipos/{equipo}` y no la lista | `nombres-06-entrenamiento-con-nombres.png` |
| 7 | Página del equipo Sub-15, que entrena otra persona | 404 de `GET /equipos/{equipo}`: «El equipo no existe o usted no lo entrena.», sin contenido ni ventana de error | `nombres-07-equipo-ajeno-no-disponible.png` |

- **Consola:** sin errores de JavaScript. Los errores registrados son el 409 del paso 2 y el 404 del paso 7, que eran los esperados, y el 404 de una sonda mía con un UUID inexistente.
- **Datos:** esta comprobación no cambió ningún dato. El 409 no registra nada y las demás pantallas solo leen.
- **No comprobado en el navegador: un lugar, rival o torneo eliminado, o un responsable desactivado.** Haría falta borrar o desactivar registros de la demostración.
  - El front muestra el nombre que llegue, sin otra lógica.
  - Que la API lo siga mandando lo prueban en el backend `NombresDeReferenciasTest` (PT-21) y la prueba del responsable desactivado (`d73b091`).

## Lo que no se hizo

- **Las pestañas desplazables del equipo y del partido:** van en FRONT-PESTANAS.
- **Pendientes de captura con `GET /equipos/{equipo}`:** no se cambió. Con la lista basta una petición para todas las filas.

## Fuera de alcance

- **Textos sin uso:** `interfaz.js.competencia.lugar_no_disponible`, `rival_no_disponible`, `torneo_no_disponible` y `responsable_otro` ya no los usa ningún script.
  - Siguen en `lang/es/interfaz.php` porque FRONT-R7b 9 y FRONT-R7c 11 exigen que existan.
  - Quitarlos obligaría a cambiar esas pruebas.
- **`data-campo` de las columnas:** siguen nombrando el identificador (`lugar_id`, `rival_id`, `torneo_id` y `responsable_id`), aunque la celda muestra el nombre. Pasar a `lugar.nombre` y los demás también cambiaría pruebas de R7b y R7c. Ver «Dudas».

## Desviaciones

Ninguna.

## Dudas y decisiones que necesitan aprobación

- **El texto del 409 `partido_futuro`:** lo pone el front y no usa el mensaje de la API, para decir cuándo empieza el partido. Si se prefiere el de la API, basta con quitar la rama.
- **`data-campo`:** ¿cambio las columnas que ahora muestran nombres a `lugar.nombre`, `rival.nombre`, `torneo.nombre` y `responsable.nombre`? `ContratoDeVistasTest` admite rutas con punto. Obliga a enmendar las listas de `data-campo` de FRONT-R7b y FRONT-R7c.
- **Los cuatro textos sin uso:** ¿los quito y enmiendo las pruebas de textos de R7b y R7c?
