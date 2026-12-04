# FRONT-PULIDO: tres correcciones de interfaz

Rama `frontend/blade-niceadmin`, sobre `5d79800` (FRONT: reporte final y trazabilidad), que va sobre `30e4b22` (FRONT-R8a).
- **Orden:** del responsable, del 04/12/2026, 12:50 pm, después del reporte final de las rebanadas (`docs/reportes/front-rebanadas-reporte-final.md`, pendiente 4). Pide tres correcciones, con la prueba primero donde aplique, en un commit `FRONT-PULIDO: ...`.
- **Decisión del responsable del 04/12/2026:** este reporte va en el commit del pulido. La comprobación del recálculo (R5b) y PB-06/PB-08 van en el reporte final.
- **Entorno:** proyecto Docker `gestordep-front`, con la web en `http://127.0.0.1:8001`.

## Resumen

- **«Volver»:** el botón que cierra una confirmación sin hacer nada dice «Volver», no «Cancelar». Ya no se confunde con «Sí, cancelarlo».
- **Pestañas de la ficha:** quedan en una sola línea. Si no caben, la barra se desplaza en horizontal y la pestaña activa conserva su subrayado.
- **Umbral (R8a):** con «La plantilla de fábrica de su posición», los valores propios quedan ocultos, además de deshabilitados.
- **Pruebas:** tres nuevas (FRONT-PULIDO 1 a 3) que fallaron antes del cambio y pasan después. Ninguna prueba existente se cambió.
- **`make verificar`:** pasó con código 0 en la segunda corrida: 2582 pruebas y sin avisos de seguridad. La primera se cortó porque alguien bajó el entorno; no fue un fallo de prueba (ver «Pruebas»).

## Resultado

**«Volver» en las confirmaciones**
- `interfaz.js.cancelar` pasa de «Cancelar» a «Volver».
- Esa clave solo la usa `comun/avisos.js`, como `cancelButtonText`. Por eso cambia en todas las ventanas de `Avisos.confirmar`, con y sin motivo, y en ninguna otra parte.
- No cambian, porque no son confirmaciones:
  - los botones de formulario que dicen «Cancelar» (`interfaz.formulario.cancelar`: cancelar la baja, una corrección, la posición);
  - las acciones «Cancelar entrenamiento» y «Cancelar partido».

**Pestañas de la ficha del jugador**
- La barra lleva la clase `pestanas-desplazables`, de la hoja nueva `comun/pestanas.css`, que solo carga la ficha:
  - no se parte (`flex-wrap: nowrap`);
  - se desplaza en horizontal (`overflow-x: auto`);
  - cada pestaña queda en una línea (`white-space: nowrap`).
- **El subrayado:** en `nav-tabs-bordered`, el subrayado azul de la pestaña activa se dibujaba sobre el borde gris de la barra, con `margin-bottom: -2px`. Con el desplazamiento, eso queda fuera de la barra y se recortaría. Ahora:
  - la línea gris es una sombra interior (`box-shadow: inset 0 -2px 0 #ebeef4`), dentro de la barra;
  - la pestaña no baja (`margin-bottom: 0`), y su subrayado cae sobre esa línea, como antes.
- La barra de desplazamiento es delgada (`scrollbar-width: thin`).

**Umbral: valores propios**
- Los dos campos («Calificación mínima» y «Ventana (partidos)») van en grupos con `data-valor-propio`, ocultos al cargar.
- `alCambiarModo` los muestra solo con «Valores propios», junto con su `disabled`.
- Ocultar no los borra: al volver a «Valores propios» siguen los valores escritos. Con la plantilla de fábrica siguen deshabilitados, así que no se envían (cuerpo vacío, como en FRONT-R8a 12).

## Archivos

**Creados**
- `backend/public/assets/css/comun/pestanas.css`.
- `backend/tests/Feature/Web/PulidoTest.php`.
- Este reporte, `docs/reportes/capturas/front-pulido/` (8 capturas) y `docs/reportes/logs/front-pulido/`.

**Modificados**
- `backend/lang/es/interfaz.php`: `js.cancelar` = «Volver».
- `backend/resources/views/modulos/jugadores/ver.blade.php`: carga `comun/pestanas.css` y añade la clase a la barra de pestañas.
- `backend/resources/views/modulos/equipos/ver.blade.php`: `data-valor-propio` y `hidden` en los grupos de los dos valores propios.
- `backend/public/assets/js/modulos/equipos/rendimiento.js`: `valoresPropios` y su `hidden` en `alCambiarModo`, con el comentario de la función.

## Pruebas

| Prueba | Qué comprueba |
|---|---|
| FRONT-PULIDO 1 | `data-textos` de la página lleva `cancelar` = «Volver», y `avisos.js` lo usa como único `cancelButtonText` |
| FRONT-PULIDO 2 | La barra de pestañas de la ficha lleva `pestanas-desplazables`; la ficha carga `comun/pestanas.css`; la hoja no parte la barra, la desplaza en horizontal, dibuja la línea con la sombra interior y no parte cada pestaña |
| FRONT-PULIDO 3 | Los dos valores propios del umbral están en grupos `data-valor-propio`, ocultos y deshabilitados al cargar, y `alCambiarModo` cambia su `hidden` con el modo |

- **Antes de implementar** (`front-pulido-pruebas-antes.log`): las tres fallaron por la razón correcta:
  - 1: llegó «Cancelar»;
  - 2: la barra no tenía la clase;
  - 3: no había grupos.
- **Después** (`front-pulido-pruebas-despues.log`): `tests/Feature/Web` y `EntornoDePruebasTest`, 171 pruebas que pasan (5067 aserciones): las 168 de antes más las tres nuevas.
- **Sin cambios a pruebas existentes:** FRONT-R8a 12 sigue igual. Comprueba el principio de `alCambiarModo`, y el ocultamiento va después de los dos `disabled`.
- **Pint y PHPStan** de la prueba nueva: sin errores.

**Primera corrida de `make verificar`: interrumpida, no cuenta** (`front-pulido-verificar-interrumpido.log`)
- Empezó a las 19:05:35 UTC. Pint y PHPStan pasaron. Las pruebas se cortaron a las 19:08:20 con `make: *** [Makefile:38: verificar] Error 137`, sin ningún fallo de prueba hasta ese punto.
- **Causa (observado en `%LOCALAPPDATA%\Docker\log\host\com.docker.backend.exe.log`):**
  - a las 19:08:20 UTC, Docker registra `ContainerStopComposeLinux` y `ContainerDeleteComposeLinux` sobre los contenedores del front, incluido el que reenvía `127.0.0.1:8001`;
  - después, el cliente `compose/v5.6.1` borra la red;
  - no hay ninguna acción de la ventana de Docker Desktop (`compose/bulk`).
- **Inferido:** fue un `docker compose down` del proyecto `gestordep-front`, como el de `make bajar`. Ninguno de mis comandos lo hizo: a esa hora solo corrían la comprobación en navegador y `make verificar`.
- **Después:**
  - Docker Desktop salió a las 20:56:53 UTC con `exit status 0x40010004`, el código de un apagado o reinicio de Windows;
  - a las 23:13 UTC lo encontré detenido, lo inicié y levanté el entorno con `make levantar` (`backend/build/front-pulido-levantar.log`, código 0);
  - `make levantar` no enciende el `worker`.
- **Datos intactos:** `down` no borra volúmenes. Una consulta de solo lectura encontró el parcial 2 de la comprobación del recálculo con su valor corregido (7.50), y la cola, vacía.

**Segunda corrida de `make verificar`** (`docs/reportes/logs/front-pulido/front-pulido-verificar.log`): **pasó**, con código 0, de 23:15:21 a 23:24:00 UTC.
- Pint: 1056 archivos sin cambios. PHPStan: sin errores.
- Pruebas: 2582 (las 2579 de FRONT-R8a más las tres nuevas), 20 789 aserciones, 383,79 s.
- Cobertura: Dominio 100,0 % (umbral 95 %), Aplicación 99,7 % (85 %), Infraestructura y HTTP 99,5 % (70 %).
- `composer audit`: «No security vulnerability advisories found.»

**Comprobación previa:** antes de cada corrida, `docker compose -p gestordep top app` y `docker compose -p gestordep-front top app` no mostraban procesos de Pest ni de PHPUnit. Antes de la segunda, `gestordep` no tenía contenedores.

## Comprobación en navegador (verificado)

| Paso | Qué se hizo | Resultado (observado) | Captura |
|---|---|---|---|
| 1 | Entrenador, ficha de `Prueba 0001, Jugador`, a 1520 px | Las once pestañas en una línea. La barra mide 1120 px y su contenido 1462 px, así que se desplaza; la activa tiene su subrayado azul (#4154f1) | `pulido-01-pestanas-una-linea.png` |
| 2 | Abrir «Gráficos», la última | La barra se desplaza hasta ella y la marca como activa, con su subrayado | `pulido-02-pestanas-desplazadas-graficos.png` |
| 3 | La misma ficha a 390 px | Una línea; la barra (295 px) se desplaza y la página no se desborda (375 px de contenido en 375 px) | `pulido-03-pestanas-390px.png` |
| 4 | Entrenamiento programado del equipo B, «Cancelar entrenamiento», y después «Volver» | La confirmación ofrece «Sí, cancelarlo» y «Volver». Con «Volver» no se envía nada: solo hubo peticiones `GET` | `pulido-04-confirmacion-volver.png` |
| 5 | Equipo A, «Rendimiento» de `Prueba 0001, Jugador` | «Fijar con» en la plantilla de fábrica, sin los valores propios a la vista | `pulido-05-umbral-plantilla-oculto.png` |
| 6 | «Valores propios», escribir 7.25 y 4 | Aparecen los dos campos, habilitados | `pulido-06-umbral-valores-propios.png` |
| 7 | Volver a la plantilla de fábrica | Los campos se ocultan y se deshabilitan, sin perder lo escrito; `Formularios.datos` del formulario devuelve `{}` | `pulido-07-umbral-vuelve-a-plantilla.png` |
| 8 | Otra vez «Valores propios», «Fijar umbral» y «Volver» | Los valores 7.25 y 4 siguen ahí. La confirmación ofrece «Sí, fijarlo» y «Volver»; con «Volver» no hubo `PUT` (solo el `GET` del umbral) | `pulido-08-umbral-confirmacion-volver.png` |

- **Consola:** sin errores ni advertencias.
- **Datos:** esta comprobación no cambió ningún dato, porque las dos confirmaciones se cerraron con «Volver».
- **«Volver» en la corrección de una calificación:** se vio también durante la comprobación del recálculo (reporte final, captura `recalculo-05-confirmar-correccion.png`).

## Lo que no se hizo

- **Unir las funciones de historial** de R5b, R8b y R8c: por orden del responsable, no se unen.
- **Borrar los valores propios** al volver a la plantilla de fábrica: la orden pide ocultarlos; quedan para cuando se vuelva a «Valores propios».

## Fuera de alcance

- **Otras barras de pestañas:** la del equipo (seis pestañas para el entrenador) y la del partido (dos) no usan `pestanas-desplazables`, porque la orden habla de la ficha.
  - A 1520 px, la del equipo cabe en una línea (observado: 1160 px de ancho, seis pestañas en una línea).
  - Si se quiere lo mismo en ellas, basta con la clase y la hoja.

## Desviaciones

Ninguna.
