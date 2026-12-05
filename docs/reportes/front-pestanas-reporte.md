# FRONT-PESTANAS: pestañas desplazables en el equipo y en el partido

Rama `frontend/blade-niceadmin`, sobre `7257f35` (FRONT-NOMBRES).
- **Orden:** del responsable, del 05/12/2026, 08:09 am: «Aplica la clase de desplazamiento a las pestañas del equipo y del partido». Es lo que FRONT-PULIDO dejó en «Fuera de alcance».
- **Entorno:** proyecto Docker `gestordep-front`, con la web en `http://127.0.0.1:8001`.

## Resumen

- Las barras de pestañas de la página del equipo (seis pestañas para el entrenador) y de la del partido (dos) llevan `pestanas-desplazables`, la clase de la ficha del jugador.
- Las dos páginas cargan `comun/pestanas.css`. La hoja no cambió.
- **Pruebas:** una nueva (FRONT-PESTANAS 1). Ninguna prueba existente se cambió.
- **`make verificar`:** pasó con código 0: 2634 pruebas y sin avisos de seguridad.

## Resultado

- **Página del equipo:** la barra pasa de `nav nav-tabs nav-tabs-bordered mb-3` a `nav nav-tabs nav-tabs-bordered mb-3 pestanas-desplazables`.
- **Página del partido:** el mismo cambio.
- Las dos páginas cargan `/assets/css/comun/pestanas.css` después de `comun/tablas.css`, como la ficha.
- `mb-3` se conserva: separa la barra del contenido, y la hoja no toca el margen inferior de la barra.

## Archivos

**Creados**
- `backend/tests/Feature/Web/PestanasWebTest.php`.
- Este reporte, `docs/reportes/capturas/front-pestanas/` (6 capturas) y, en `docs/reportes/logs/front-pb/`:
  - `front-pestanas-pruebas-antes.log`;
  - `front-pestanas-pruebas-despues.log`;
  - `front-pestanas-verificar.log`.

**Modificados**
- `backend/resources/views/modulos/equipos/ver.blade.php` y `backend/resources/views/modulos/partidos/ver.blade.php`: la hoja y la clase.

## Pruebas

| Prueba | Qué comprueba |
|---|---|
| FRONT-PESTANAS 1 | En la página del equipo y en la del partido, la única barra de pestañas lleva `nav nav-tabs nav-tabs-bordered mb-3 pestanas-desplazables`, y la página carga `comun/pestanas.css`. Lo que hace la hoja ya lo comprueba FRONT-PULIDO 2 |

- **Antes de implementar** (`front-pestanas-pruebas-antes.log`): falló por la razón correcta. En las dos páginas faltaban la clase y la hoja.
- **Después** (`front-pestanas-pruebas-despues.log`): `tests/Feature/Web` y `EntornoDePruebasTest`, 183 pruebas que pasan (5250 aserciones). Son las 182 de FRONT-NOMBRES más la nueva.
- **Pint y PHPStan:** sin errores.

**`make verificar`** (`docs/reportes/logs/front-pb/front-pestanas-verificar.log`): **pasó**, con código 0, de 15:47:24 a 15:55:29 UTC, sobre `7257f35` más los cambios de este reporte sin commit.
- Pint: 1079 archivos sin cambios. PHPStan: sin errores.
- Pruebas: 2634 (las 2633 de FRONT-NOMBRES más la nueva), 21 185 aserciones, 404,06 s.
- Cobertura: Dominio 100,0 % (umbral 95 %), Aplicación 99,7 % (85 %), Infraestructura y HTTP 99,5 % (70 %).
- `composer audit`: «No security vulnerability advisories found.»

**Comprobación previa:** antes de cada corrida, `docker compose -p gestordep top app` y `docker compose -p gestordep-front top app` no mostraban procesos de Pest ni de PHPUnit.

## Comprobación en navegador (verificado)

Playwright contra `http://127.0.0.1:8001`, el 05/12/2026, como `arturo.mendez@halcones.test`, en el equipo Sub-17 y su partido programado del 12/12.

| Paso | Qué se hizo | Resultado (observado) | Captura |
|---|---|---|---|
| 0 | Equipo a 390 px, quitando la clase solo en el navegador (cómo era antes) | La barra se parte en tres líneas y mide 117 px de alto | `pestanas-00-equipo-390-sin-la-clase.png` |
| 1 | Equipo a 1366 px | Una línea; la barra mide 991 px y su contenido también, así que no se desplaza. La pestaña activa tiene su subrayado azul (rgb(65, 84, 241)) | `pestanas-01-equipo-1366.png` |
| 2 | Equipo a 390 px | Una línea. La barra (335 px) se desplaza: su contenido mide 673 px. La página no se desborda (375 px de contenido en 375 px) | `pestanas-02-equipo-390.png` |
| 3 | Abrir «Gráficos», la última | La barra se desplaza hasta ella (322 px) y la marca activa, con su subrayado | `pestanas-03-equipo-390-graficos.png` |
| 4 | Partido a 390 px | Las dos pestañas caben en una línea (335 px de 335 px), sin desplazamiento | `pestanas-04-partido-390.png` |
| 5 | Partido a 1366 px | Una línea, con el subrayado de la activa | `pestanas-05-partido-1366.png` |

- **Consola:** sin errores ni advertencias.
- **Datos:** esta comprobación no cambió ningún dato.

## Lo que no se hizo

Nada de la orden.

## Fuera de alcance

Nada. Con esta tarea, las tres barras de pestañas de la aplicación (ficha del jugador, equipo y partido) usan la clase; no hay otras (observado: `role="tablist"` solo aparece en esas tres vistas).

## Desviaciones

Ninguna.
