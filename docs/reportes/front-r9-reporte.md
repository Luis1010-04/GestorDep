# FRONT-R9: gráficos del jugador y del equipo

Rama `frontend/blade-niceadmin`, sobre `024da9e` (FRONT-R5b).
- **Orden:** del responsable, del 03/12/2026. La hora llegó como «[hh:mm]»; el mensaje llegó a las 20:04 (−06:00). Autoriza las rebanadas que faltan de DAF-14, una tras otra.
- **Orden de las rebanadas:** la orden pone R9 en segundo lugar («R5, R9, R7a, R7b, R8a, R8b y las demás»). El plan (§7) la dejaba al final, porque dibuja lo que capturan R5, R7 y R8. Se siguió la orden. Como R7 y R8 todavía no tienen pantallas, los datos de las gráficas deportivas se crearon por la API (plan §5, punto 5).
- **Entorno:** proyecto Docker `gestordep-front`, con la web en `http://127.0.0.1:8001`. `worker` y `scheduler` siguen apagados.

## Resumen

- La ficha del jugador tiene la pestaña «Gráficos», para docente y entrenador. Muestra seis gráficas con `GET /jugadores/{jugador}/graficos`.
- La página del equipo tiene dos pestañas, «Jugadores» y «Gráficos». La segunda compara el equipo con un jugador a elegir (HU-25 c2).
- ApexCharts 4.4.0 de la plantilla, con su `LICENSE` MIT añadido. No se calcula nada en el front: el valor se convierte a número solo para dibujarlo, y el tooltip muestra la cadena tal como llega.
- **Decisión aprobada en esta rebanada:** la enmienda a FRONT-R2 12 para cargar ApexCharts desde la carpeta de la plantilla (03/12/2026; ver «Pruebas»).
- `make verificar` pasó, con código 0 en 473 s: 2516 pruebas y sin avisos de seguridad.

## Resultado

- **`comun/graficas.js`** (nuevo): `window.Graficas.dibujar(bloque, opciones)` y `ocultar(bloque)`.
  - Convierte cada `SerieDeGrafico` en una serie de ApexCharts.
  - Tres ejes: fechas (`fecha`, AAAA-MM-DD a medianoche UTC, mostrada en UTC), meses (`AAAA-MM`) y periodo escolar (su `nombre`).
  - Con varias series por mes, las alinea por mes. Donde una serie no tiene dato queda `null`: sin barra ni punto, nada inventado.
  - Valor: `Number(valor)` solo para dibujar. El tooltip muestra la cadena original («63.20», no 63.2), y no hay etiquetas de datos sobre las marcas.
  - Estado de cada serie, debajo del título: «Actualizado el …» en la zona de `data-zona` (DAF-18), y la insignia «Posiblemente desactualizado» con ícono, si corresponde (RNF-04).
  - Si ninguna serie tiene puntos, muestra «Todavía no hay datos para esta gráfica.» y no dibuja el lienzo (CA-PAN-001).
  - Leyenda cuando la gráfica tiene más de una serie, aunque solo una traiga puntos.
  - Los colores van en orden fijo, así que una serie conserva el suyo aunque otra llegue vacía.
  - Barra de descarga de ApexCharts apagada: F4 habla de tablas.
  - Idioma español desde `data-textos` (DAF-11).
  - **Escape:** ApexCharts 4.4.0 escribe la leyenda y el tooltip con `innerHTML` (`apexcharts.js:21942`, `23967`, `23976` y `23980`, observado). Por eso `graficas.js` escapa todo lo que viene de la API: nombres de asignatura, de periodo y de jugador, fechas y valores.
- **Ficha del jugador** (`modulos/jugadores/ver`): pestaña «Gráficos» con `data-roles="docente entrenador"`. Se carga la primera vez que se abre.
  - Cada bloque aparece solo si su campo llega: la API omite lo que el usuario no puede ver (DA-105).
  - Las gráficas siguen la tabla del plan:
    1. rendimiento por partido: línea por fecha;
    2. asistencia a entrenamientos: columnas por mes;
    3. peso, estatura e IMC: tres líneas pequeñas por mes;
    4. promedio académico: columnas por periodo escolar;
    5. calificaciones: una línea por materia, por fecha de captura;
    6. asistencia a clase: columnas por materia y mes.
- **Página del equipo** (`modulos/equipos/ver`):
  - Las tres tarjetas de R6 pasan, sin cambios, a la pestaña «Jugadores».
  - La pestaña «Gráficos» (`data-roles="entrenador"`) tiene un selector «Comparar con el jugador», que ofrece los jugadores del equipo de `GET /jugadores?filtro[equipo_id]`, ordenados por apellidos.
  - Dibuja dos gráficas: rendimiento (dos líneas, promedio del equipo y jugador) y asistencia (columnas agrupadas).
  - Un 404 con jugador elegido se explica como del jugador; sin jugador, como del equipo.
  - La sección lleva `data-zona`.

## Archivos

**Creados**
- `backend/public/assets/js/comun/graficas.js`.
- `backend/public/NiceAdmin/assets/vendor/apexcharts/LICENSE`, del paquete npm `apexcharts@4.4.0` (sha256 `4db98d10…2241`).
- `backend/tests/Feature/Web/GraficosTest.php`.
- Este reporte, `docs/reportes/capturas/front-r9/` (10 capturas) y `docs/reportes/logs/front-r9/`.

**Modificados**
- `backend/resources/views/modulos/jugadores/ver.blade.php` y `backend/public/assets/js/modulos/jugadores/ver.js`.
- `backend/resources/views/modulos/equipos/ver.blade.php` y `backend/public/assets/js/modulos/equipos/ver.js`.
- `backend/lang/es/interfaz.php`:
  - `equipos.pestanas` y `equipos.graficos_*`;
  - `jugadores.pestanas.graficos`;
  - `graficos`;
  - `js.graficas`, con el idioma de ApexCharts copiado de `locales/es.json` de la plantilla.
- `backend/tests/Feature/Web/EstructuraDelFrontTest.php`: enmienda a FRONT-R2 12.
- `frontend/docs/ACTIVOS_NICEADMIN.md`: §3 bis nuevo (ApexCharts, usado desde R9), y §4 ya no lo lista como inactivo.

Sin rutas web nuevas: `docs/trazabilidad.md` no cambia.

## Integración

- `GET /jugadores/{jugador}/graficos`.
- `GET /equipos/{equipo}/graficos`, con `filtro[jugador_id]` opcional.
- `GET /jugadores` con `filtro[equipo_id]` (selector de jugador).

## Pruebas

| N.º | Prueba (`GraficosTest`) | Antes de implementar |
|---|---|---|
| FRONT-R9 1 | ApexCharts es la 4.4.0, con `LICENSE` MIT y los SHA-256 del paquete oficial | Falló (faltaba `LICENSE`) |
| FRONT-R9 2 | Solo la ficha y la página del equipo cargan ApexCharts, con su CSS, antes de `comun/graficas.js` y del script de la página | Falló |
| FRONT-R9 3 | La ficha tiene la pestaña para docente y entrenador, oculta hasta conocer la sesión, y un bloque por campo de `GraficosDelJugador`. Cada bloque está oculto hasta que llega su campo y tiene lienzo, estado vacío y estado de actualización | Falló |
| FRONT-R9 4 | El equipo tiene las pestañas «Jugadores» (activa, con la tabla) y «Gráficos» (solo entrenador). El formulario tiene un único control, `select name="filtro[jugador_id]"`, y los bloques declaran `equipo.*` y `jugador.*` | Falló |
| FRONT-R9 5 | `graficas.js` apaga la barra, usa el idioma de `data-textos`, dibuja `Number(valor)` y muestra el valor original, no pone etiquetas de datos, nombra las series en la leyenda, escapa leyenda y tooltip, y no asigna `innerHTML` | Falló |
| FRONT-R9 6 | Textos e idioma de ApexCharts en `lang/es/interfaz.php` | Falló |

- **Logs de las corridas previas:**
  - `docs/reportes/logs/front-r9/front-r9-pruebas-antes.log`: primera versión, 6 fallos.
  - `front-r9-pruebas-antes-2.log`: las pruebas 3 y 4 se reescribieron para leer el HTML con DOM en vez de expresiones regulares, y la 5 se endureció para exigir el escape del valor. En esa corrida, 5 fallos; la 1 ya pasaba porque el `LICENSE` estaba copiado.
- **Ya cubierto por pruebas existentes:**
  - «Ninguna vista usa `.echart`» lo exige FRONT-R2 10.
  - El contrato de las vistas nuevas lo revisan FRONT-R3 9 y 10 de `ContratoDeVistasTest`, porque la ficha y el equipo ya estaban en `paginasConContrato()`: cada `data-campo` existe en `GraficosDelJugador` o `GraficosDelEquipo`, y `filtro[jugador_id]` es parámetro de la consulta.
- **Enmienda, sin debilitar (aprobada por el responsable el 03/12/2026):** FRONT-R2 12 admitía solo scripts de `/assets/vendor/`, `/assets/js/comun/` y `/assets/js/modulos/{modulo}/`, y ApexCharts se queda en la carpeta de la plantilla (F1, DAF-04, plan §2.2.1 punto 1).
  - La prueba admite ahora, además, exactamente `/NiceAdmin/assets/vendor/apexcharts/apexcharts.min.js`, y solo en `jugadores/ver` y `equipos/ver`.
  - Falló por el cambio de R9 antes de la enmienda: fue la única de las 103 pruebas web.
- **Después:** pasan las 103 pruebas de `tests/Feature/Web`, las seis de R9 incluidas.

**`make verificar`** (`docs/reportes/logs/front-r9/front-r9-verificar.log`): **pasó**, con código 0 en 473 s.
- Pint: 1049 archivos. PHPStan, sin errores.
- 2516 pruebas (17 911 aserciones).
- Cobertura: Dominio 100,0 %, Aplicación 99,7 % e Infraestructura y HTTP 99,5 %.
- Sin avisos de seguridad.

**Comprobación previa:** antes de la corrida, `docker compose -p gestordep top app` no mostraba `pest` ni `phpunit`.

**CI de la rebanada anterior:** FRONT-R5b (`024da9e`) pasó en las dos corridas del #38, 47255068729 (`pull_request`) y 47255062782 (`push`).

## Comprobación en navegador (verificado)

Playwright contra `http://127.0.0.1:8001`, a 1366 × 900, el 03/12/2026.

**Datos.** Datos inventados, creados por la API como `entrenador1@example.test` en el equipo «Equipo de prueba A». No representan personas reales:
- la temporada «Temporada de prueba R9», del 2026-08-01 al 2027-06-30, porque sin temporada la API responde 422 `sin_temporada` al crear un partido;
- un lugar y un rival de prueba;
- tres entrenamientos (22/09, 20/10 y 17/11), marcados como realizados, con asistencia de los jugadores 0002, 0003 y 0004;
- tres partidos (27/09, 25/10 y 22/11), con convocatoria, resultado y rendimiento de los jugadores 0002 y 0003;
- tres mediciones del jugador 0002.

Como no hay catálogo de posiciones (PB-01), las métricas de cada rendimiento se eligieron probando cada grupo de métricas por posición hasta que la API aceptó uno. Los 422 de esos intentos están en la consola.

| N.º | Usuario y paso | Resultado observado | Captura |
|---|---|---|---|
| 1 | Entrenador, ficha del jugador 0002 | Las seis gráficas del entrenador, con «Actualizado el …». Sin las gráficas del docente | `r9-01-ficha-entrenador.png` |
| 2 | Tooltip del peso de octubre | «2026-10 · Peso (kg): 63.20», la cadena de la API | `r9-02-tooltip-cadena-original.png` |
| 3 | Tooltip del primer partido | «2026-09-27 · …: 7»: la fecha AAAA-MM-DD tal cual | `r9-03-tooltip-fecha.png` |
| 4 | Serie simulada desde la consola, con `Graficas.dibujar` sobre un bloque de la ficha | Ver el detalle debajo de la tabla | `r9-04-simulada-desactualizado-y-escape.png` |
| 5 | Entrenador, ficha del jugador 0004 (sin rendimiento ni mediciones) | Cinco bloques con «Todavía no hay datos para esta gráfica.», sin lienzo. En la asistencia, septiembre y noviembre valen "0.00" en la API y se ven sin barra | `r9-05-ficha-series-vacias.png` |
| 6 | Entrenador, equipo A, pestaña «Gráficos», «Solo el equipo» | Promedio del equipo por partido y asistencia del equipo por mes | `r9-06-equipo-solo-equipo.png` |
| 7 | Elegir al jugador 0003 | Dos series con leyenda («Equipo» y «Prueba 0003, Jugador») y una línea de estado por serie. Los valores coinciden con la API, que también cuenta tres entrenamientos de noviembre creados antes | `r9-07-equipo-contra-jugador.png` |
| 8 | Elegir un jugador que no es del equipo. La opción se añadió desde la consola, porque el selector solo ofrece jugadores del equipo | 404: «El jugador elegido no es de este equipo o ya no está disponible.» Las gráficas se ocultan | `r9-08-equipo-jugador-404.png` |
| 9 | Docente, ficha del jugador 0001 | Solo «Calificaciones por materia» y «Asistencia a clase por materia y mes», con las materias MAT-PRB e HIS-R5A. Las gráficas del entrenador y su pestaña de asistencia no aparecen | `r9-09-ficha-docente.png` |
| 10 | La misma, después de corregir la leyenda (ver «Hallazgos» 1) | La barra de asistencia queda nombrada como HIS-R5A en la leyenda, y MAT-PRB figura como «Sin datos todavía» | `r9-10-ficha-docente-leyenda.png` |

**Detalle del paso 4.** En el entorno no hay capturas viejas ni nombres con HTML, así que se dibujó una serie simulada:
- la insignia «Posiblemente desactualizado» aparece junto a la serie marcada;
- la tercera serie, vacía, figura como «Sin datos todavía»;
- un nombre con `<img onerror>` se muestra como texto en el estado, la leyenda y el tooltip, sin crear ningún `<img>` ni ejecutar nada.

Al terminar se cerró la sesión de la aplicación y el navegador.

**Consola:** ninguna página de gráficos dio errores de JavaScript (`r9-consola-entrenador.log` y `r9-consola-docente.log`).
- Los 21 errores de `r9-consola-entrenador.log` son respuestas de la API registradas por el navegador mientras se creaban los datos en `/panel`: 409 `entrenamiento_no_realizado` antes de marcar los entrenamientos, 422 `sin_temporada`, los 422 de métricas y los 422 de `estatura_cm` con dos decimales.
- El último es el 404 provocado en el paso 8.

**Red:** `r9-red-equipo.log` registra las solicitudes a la API de la página del equipo. Solo hay GET.

**Sin verificar en navegador:** un usuario con los dos roles. `UsuariosDemoSeeder` no tiene ninguno, ninguna ruta asigna roles, y las reglas prohíben modificar la base fuera de migraciones, seeders o casos de uso. Queda como «Implementado, no verificado»: cada bloque se muestra si su campo llega, y la API entrega a ese usuario los campos de los dos roles.

## Criterios

- **Cumplidos:**
  - CA-GEN-001: contrato de vistas.
  - CA-GEN-003: 404 del jugador en el equipo.
  - CA-GEN-006: sin errores de consola en las páginas de gráficos.
  - CA-PAN-001: estado vacío con texto.
  - CA-LAY-002: pestañas por rol.

## Hallazgos (corregidos en esta rebanada)

1. **Leyenda ausente con una sola serie dibujada.** En una gráfica de varias materias donde solo una tenía puntos, ApexCharts ocultaba la leyenda, y la barra quedaba sin nombre visible (captura 9). Ahora la leyenda se muestra cuando la gráfica tiene más de una serie (`showForSingleSeries`), y FRONT-R9 5 lo exige.
2. **Blade:** `@php(...)` seguido de un bloque `@php … @endphp` en la misma vista rompe la compilación (ParseError). Las dos variables de `equipos/ver` quedaron en un solo bloque.

## Lo que no se hizo

- **Usuario con los dos roles en el navegador:** ver arriba.

## Fuera de alcance

- **Mensaje sin traducir en la API.** `POST /jugadores/{jugador}/mediciones` con `estatura_cm` "170.00" (dos decimales; el contrato pide uno) responde 422 con `errores[].mensaje` = «validation.regex», la clave sin traducir (observado). Es del backend: `lang/es` no tiene el texto de la regla `regex`, o la regla no lleva mensaje propio. El front lo mostraría tal cual junto al campo cuando R8 tenga la captura de mediciones.
- **Selector de jugador largo.** «Equipo de prueba A» tiene más de 1000 jugadores de prueba, y el selector los carga todos, en once páginas de 100. Con equipos reales de 20 a 30 jugadores no pesa; no se cambió.

## Desviaciones

- **Ubicación:**
  - pestañas en `views/modulos/jugadores/ver.blade.php` y `views/modulos/equipos/ver.blade.php`;
  - script en `public/assets/js/comun/graficas.js`;
  - en vez de `views/jugadores/ficha.blade.php`, `views/plantel/equipo.blade.php` y `assets/js/graficas.js`.
  
  Es la estructura `modulos/` que ordenó el responsable el 24/11 a las 14:15.
- **Colores:** el plan no fija paleta. Se usa una categórica de ocho colores en orden fijo, revisada con un validador de paletas:
  - pasa la separación para daltonismo y la de visión normal;
  - cuatro de los ocho tienen contraste menor a 3:1 contra el blanco, y se compensa con la leyenda, las líneas de estado con el nombre de cada serie y el tooltip;
  - más de ocho series en una gráfica repetirían colores; un docente con más de ocho materias del mismo jugador no es un caso previsto.
