# FRONT-R8c: condición física

Rama `frontend/blade-niceadmin`, sobre `3a2bcc9` (FRONT-R8b).
- **Orden:** del responsable, del 03/12/2026 (la misma que autoriza las rebanadas que faltan de DAF-14, una tras otra).
- **Entorno:** proyecto Docker `gestordep-front`, con la web en `http://127.0.0.1:8001`.

## Resumen

- La ficha del jugador suma, para el entrenador, dos pestañas nuevas después de Lesiones:
  - **Mediciones** (HU-17): formulario, tabla de las que registró y su historial;
  - **Pruebas físicas** (HU-18): formulario, tabla con filtro por tipo, vista de un periodo y su historial.
- Registrar algo que ya existe en el periodo responde 409 `medicion_ya_registrada` o `prueba_ya_registrada`. SweetAlert2 ofrece corregirlo, pide el motivo y reenvía con `es_correccion` (`docs/convenciones-api.md` §4.1). El botón sigue ocupado hasta la última respuesta (DA-64).
- Las cinco tablas ofrecen descarga, como pide el plan.
- `make verificar` pasó, con código 0: 2552 pruebas y sin avisos de seguridad.

## Resultado

**Pestaña «Mediciones»** (nueva, solo entrenador)
- **Formulario:** equipo, peso (kg), estatura (cm) y fecha opcional (vacía, la API usa la de hoy).
  - El equipo se elige entre los del jugador que ve el entrenador (`GET /jugadores/{jugador}`). Con uno solo, queda elegido, también después de limpiar el formulario.
  - Peso y estatura son `type="text"` con `inputmode="decimal"`. `Formularios.datos` convierte los `number` en número, y el contrato los pide como cadena (DAF-13).
- **Tabla «Mediciones que usted registró»:** periodo, fecha, peso, estatura, IMC y equipo. El IMC llega de la API; el front no lo calcula. Modo servidor, con descarga.
- **Historial de las mediciones:** fecha y hora, operación, cambios («campo: antes → después», con el equipo por su nombre) y motivo. Modo servidor, con descarga.

**Pestaña «Pruebas físicas»** (nueva, solo entrenador)
- **Formulario:** equipo, tipo de prueba, resultado y fecha opcional. Los tipos salen de `GET /tipos-prueba`, con su unidad («Velocidad (s)»).
- **Tabla «Pruebas físicas que usted registró»:** periodo, fecha, tipo, resultado (con la unidad del tipo) y equipo. Tiene un filtro por tipo (`filtro[tipo_prueba_id]`). Modo servidor, con descarga.
- **Vista de un periodo:** un campo de mes y «Ver periodo» piden `filtro[periodo]` (`AAAA-MM`).
  - Muestra una fila por tipo. El tipo sin prueba en el periodo dice «Sin dato» en resultado y fecha (HU-18).
  - Modo cliente, con descarga; el título del archivo lleva el periodo.
  - Si se registra o corrige una prueba con la vista abierta, se recarga.
- **Historial de las pruebas físicas,** con el tipo y el equipo por su nombre.

**Corrección** (los dos formularios, `registrarConCorreccion` en `ver.js`)
- El primer `POST` va sin `es_correccion`.
- Un 409 con el código de su formulario abre «¿Corregir la medición de ese periodo?» o «¿Corregir la prueba de ese periodo?», con un área de texto para el motivo, que no puede quedar vacío.
- «Sí, corregir» reenvía el mismo cuerpo con `es_correccion: true` y `motivo`.
- «Cancelar» no envía nada, libera el botón y deja los valores escritos.
- Cualquier otro error (un 422, o un 409 con otro código) se muestra en el formulario, como en las demás rebanadas.

**`avisos.js`:** `confirmar` acepta `motivo: true`.
- Sin `motivo` no cambia: resuelve `true` o `false`.
- Con `motivo` resuelve con el texto, o con `null` si se cancela.
- Amplié `confirmar` en vez de exportar una función nueva, así que la lista exportada que fija FRONT-R2 14 no cambia.

**`ver.js`, fuera del bloque nuevo:** `cargarDatos()` ahora devuelve su promesa (`datosDelJugador`), para que los formularios esperen a los equipos del jugador. Lo que ya hacía no cambia.

## Archivos

**Creados**
- `backend/tests/Feature/Web/CondicionFisicaTest.php`.
- Este reporte, `docs/reportes/capturas/front-r8c/` (8 capturas) y `docs/reportes/logs/front-r8c/`.

**Modificados**
- `backend/resources/views/modulos/jugadores/ver.blade.php`: las dos pestañas y sus paneles.
- `backend/public/assets/js/modulos/jugadores/ver.js`: el bloque de condición física (FRONT-R8c) y la promesa de `cargarDatos()`.
- `backend/public/assets/js/comun/avisos.js`: `confirmar` con `motivo`.
- `backend/lang/es/interfaz.php`: `jugadores.pestanas.mediciones` y `.pruebas`, la sección `condicion`, y `js.motivo`, `js.motivo_obligatorio` y `js.condicion`.
- `backend/tests/Feature/Web/ContratoDeVistasTest.php`: la enmienda de FRONT-R3 9 que aprobó el responsable (ver «Pruebas»).
- `backend/tests/Feature/Web/SaludTest.php`: la lista de pestañas de FRONT-R8b 1 suma `boton-mediciones` y `boton-pruebas`.
- `docs/trazabilidad.md`: los endpoints de R8c en la fila de `/jugadores/{jugador}`.

No cambian rutas ni controladores: todo va en la ficha, que ya existía.

## Integración

- `GET` y `POST /jugadores/{jugador}/mediciones`.
- `GET /tipos-prueba`.
- `GET` y `POST /jugadores/{jugador}/pruebas-fisicas`, con `filtro[tipo_prueba_id]` o `filtro[periodo]`.
- `GET /jugadores/{jugador}/historial/mediciones` y `/historial/pruebas-fisicas`.

## Pruebas

| N.º | Prueba (`CondicionFisicaTest`) | Antes de implementar |
|---|---|---|
| FRONT-R8c 1 | La ficha suma Mediciones y Pruebas físicas después de Lesiones, solo para el entrenador y ocultas hasta conocer la sesión (CA-LAY-002, HU-17, HU-18) | Falló |
| FRONT-R8c 2 | Los formularios de medición, prueba, filtro y periodo tienen exactamente los campos de su endpoint; la fecha es opcional y no se envía vacía; peso, estatura y resultado son texto decimal (CA-FOR-001, HU-17, HU-18) | Falló |
| FRONT-R8c 3 | El equipo se elige entre los del jugador que ve el entrenador, y el tipo entre los de `GET /tipos-prueba` (plan R8c) | Falló |
| FRONT-R8c 4 | Con 409 `medicion_ya_registrada` o `prueba_ya_registrada` se ofrece corregir, se pide el motivo y se reenvía el mismo cuerpo con `es_correccion` y `motivo`; el botón sigue ocupado hasta la última respuesta (§4.1, HU-17, DA-64) | Falló |
| FRONT-R8c 5 | `Avisos.confirmar` con `motivo` pide el motivo, no acepta uno vacío y resuelve con el texto o `null`; sin `motivo`, `true` o `false` (plan §3 y R8c) | Falló |
| FRONT-R8c 6 | Las cinco tablas muestran campos de su endpoint, no ordenan por la API y ofrecen descarga (CA-TAB-001 a 004, HU-17, HU-18, HU-26) | Falló |
| FRONT-R8c 7 | La vista de un periodo pide `filtro[periodo]` y muestra una fila por tipo; el tipo sin prueba dice «Sin dato» (HU-18) | Falló |
| FRONT-R8c 8 | El historial muestra «campo: antes → después», con el equipo y el tipo por su nombre, sin el jugador ni el registrante (HU-17, HU-26) | Falló |
| FRONT-R8c 9 | Los textos de condición física salen de `lang/es/interfaz.php` | Falló |

**Logs antes de implementar**
- **`front-r8c-pruebas-antes.log`:** 10 fallos y 131 pruebas que pasaban.
  - Las 9 nuevas fallaron por la razón correcta: faltaban los elementos, el bloque del script y las claves.
  - El décimo es FRONT-R8b 1 (`SaludTest.php:85`). Su lista exacta de pestañas ya llevaba las dos nuevas, y la vista todavía no.
- **Ajustes después de ese log,** sin debilitar:
  - **FRONT-R8c 4** contaba un solo `Formularios.liberar(boton)` en todo el bloque. Pero el bloque tiene dos: el de `registrarConCorreccion` y el del formulario del periodo (`cargarPeriodo`). Ahora extrae `registrarConCorreccion` y exige exactamente uno ahí, y además que la función exista.
  - **FRONT-R8c 7** esperaba la URL armada con el valor del campo en línea. El código la arma en `cargarPeriodo(periodo)`, que también usa la recarga tras guardar. Ahora exige la URL con `periodo` y, además, que el envío del formulario lea `filtro[periodo]` del campo y llame a `cargarPeriodo(periodo)`.

**Enmienda de FRONT-R3 9** (contrato de vistas; aprobada por el responsable el 04/12/2026)
- La respuesta 200 de `GET /jugadores/{jugador}/pruebas-fisicas` es un `oneOf`: el listado o, con `filtro[periodo]`, la vista del periodo. La función que leía el esquema esperaba `datos` en la raíz y fallaba (`backend/build/front-r8c-contrato-con-oneof.log`, `ContratoDeVistasTest.php:106`).
- Ahora `esquemasDeDatos` devuelve el esquema de cada alternativa, y exige que cada una tenga `datos`. Un `data-campo` pasa si está en alguna de ellas. Sin `oneOf`, se comporta igual que antes.
- **Sigue detectando campos inventados.** Puse un `data-campo` inexistente en la vista del periodo y la prueba falló: «… no tiene …inventado» (`front-r8c-oneof-campo-inventado.log`). Luego lo quité.

**Contrato de vistas:** la ficha ya está en `paginasConContrato()`. Así, FRONT-R3 9, 10 y 11 y FRONT-R6 10 comparan con `docs/api/openapi.yaml` los `data-endpoint`, `data-campo` y controles nuevos.

**`make verificar`** (`docs/reportes/logs/front-r8c/front-r8c-verificar.log`): **pasó**, con código 0.
- Pint: 1053 archivos. PHPStan, sin errores.
- 2552 pruebas (19 505 aserciones), en 366 s: las 2543 de R8b y las 9 nuevas.
- Cobertura: Dominio 100,0 %, Aplicación 99,7 % e Infraestructura y HTTP 99,5 %.
- Sin avisos de seguridad.

**Comprobación previa:** antes de la corrida, `docker compose -p gestordep top app` y `docker compose -p gestordep-front top app` no mostraban `pest` ni `phpunit`.

**CI de la rebanada anterior:** FRONT-R8b (`3a2bcc9`) pasó en las dos corridas del #38: 47336818141 (`pull_request`) y 47336810516 (`push`).

## Comprobación en navegador (verificado)

Playwright contra `http://127.0.0.1:8001`, el 04/12/2026 (hora local). Datos inventados.
- Como `entrenador1@example.test`: Prueba 1004, del «Equipo de prueba B».
- Como `docente@example.test`: Prueba 0001, del «Equipo de prueba A».

| N.º | Paso | Resultado observado | Captura |
|---|---|---|---|
| 1 | Abrir la pestaña Mediciones | Formulario con «Equipo de prueba B» ya elegido; tabla e historial vacíos, con sus descargas | `r8c-01-mediciones-vacia.png` |
| 2 | Enviar peso «abc» y estatura vacía | 422 junto a cada campo, con el mensaje de la API | `r8c-02-medicion-invalida-422.png` |
| 3 | Peso 70.50, estatura 175.2, sin fecha | «Medición registrada.»; periodo 2026-12, fecha de hoy, IMC 22.97; historial «Alta» | `r8c-03-medicion-registrada.png` |
| 4 | Peso 71.00 en el mismo periodo; «Sí, corregir» sin motivo | 409 y «¿Corregir la medición de ese periodo?»; con el motivo vacío no avanza y dice «Escriba el motivo de la corrección.»; el botón de fondo sigue en «Procesando…» | `r8c-04-corregir-sin-motivo.png` |
| 5 | Escribir el motivo y aceptar | «Medición corregida.»; 71.00 e IMC 23.13; historial «Peso (kg): 70.50 → 71.00» con el motivo | `r8c-05-medicion-corregida-e-historial.png` |
| 6 | Otra vez 71.00 en el mismo periodo, y «Cancelar» | 409 sin reenvío (petición 67 de la red); el botón se libera y los valores siguen escritos (comprobado en el DOM) | — |
| 7 | Pestaña Pruebas físicas | Tipos con su unidad; registrar Velocidad 4.35 (hoy) y Resistencia 2400 (2026-11-20): dos 201 | — |
| 8 | Velocidad 4.20 en el mismo periodo, con motivo | 409 y «¿Corregir la prueba de ese periodo?» con el motivo escrito; al aceptar, 200 y «Prueba corregida.» | `r8c-06-corregir-prueba-con-motivo.png` |
| 9 | Filtrar por Velocidad, y periodos 2026-12 y 2026-11 | El filtro pide `filtro[tipo_prueba_id]` (petición 84). En 2026-12, Velocidad 4.20 s; Resistencia y Tiempo de prueba, «Sin dato». En 2026-11, Resistencia 2400.00 m y los otros dos «Sin dato». Historial «Resultado: 4.35 → 4.20» con el motivo | `r8c-07-pruebas-periodo-e-historial.png` |
| 10 | Descargar la vista del periodo en Excel | El archivo `pruebas-del-periodo-2026-12-04.xlsx` lleva el título «Prueba 1004, Jugador · 2026-11», y la fecha se guarda con formato de fecha (`numFmtId` 14). Lo revisé fuera del repositorio | — |
| 11 | Docente, 0001 | Sin las pestañas Mediciones ni Pruebas físicas; la red del docente no pide nada de condición física | `r8c-08-docente-sin-condicion-fisica.png` |

- **«Tiempo de prueba»** es un tipo sembrado (`TiposPruebaSeeder.php:23`), no un dato de esta comprobación.
- **La captura 07 es de página completa.** La cabecera y el menú, que son fijos, aparecen a media página por cómo Playwright compone la imagen; en la pantalla están arriba.

**Consola:** ninguna página dio errores de JavaScript.
- `r8c-consola-entrenador.log`: solo los errores de recurso de las respuestas provocadas: un 422 (paso 2) y tres 409 (pasos 4, 6 y 8).
- `r8c-consola-docente.log`: abarca toda la sesión del navegador, también la parte del entrenador. Del docente (desde la línea 10) solo hay los avisos de Boost.

**Red:** `r8c-red-entrenador.log` y `r8c-red-docente.log`.
- Las escrituras a la API son el ingreso y las de la tabla, sin otras.
- En el del docente, desde la petición 101: ingreso, sesión y `GET /jugadores/{0001}`, nada más.
- Además hay `POST /_boost/browser-logs`: es el registro de consola de Laravel Boost en desarrollo, no de la aplicación.

Al terminar se cerró la sesión de la aplicación y el navegador.

**Datos que quedan en el entorno** (Prueba 1004, equipo B), todos inventados y creados por la API:
- medición de 2026-12: 71.00 kg y 175.2 cm, corregida desde 70.50;
- prueba de Velocidad de 2026-12: 4.20 s, corregida desde 4.35;
- prueba de Resistencia de 2026-11: 2400 m.

## Criterios

- **Cumplidos:** CA-GEN-001, 003 y 005; CA-TAB-001 a 004; CA-FOR-001 a 003; CA-LAY-002. Por historia:
  - HU-17: registrar y corregir mediciones, con el IMC de la API.
  - HU-18: registrar y corregir pruebas físicas; la vista de un periodo.
  - HU-26: los historiales de mediciones y pruebas físicas.

## Lo que no se hizo

- Nada de lo que pide el plan para R8c.

## Fuera de alcance

- **Mensajes de validación del backend.** El peso «abc» devuelve `validation.regex`, sin traducir, y la estatura vacía, «El campo estatura cm es obligatorio.» (paso 2). Faltan esa regla y esos atributos en la traducción de validación del backend. Es lo mismo que anoté en R8b. No lo cambié.
- **Pestañas en dos líneas.** Con las dos nuevas, la ficha del entrenador tiene once pestañas y, a 1520 px de ancho, «Pruebas físicas» y «Gráficos» pasan a una segunda línea (captura 01). Funciona, pero si molesta habría que cambiar el diseño de la ficha. No lo toqué.
- **Historial con funciones parecidas.** `textoDeCambiosFisicos` repite la forma de los historiales de R5b y R8b con otros nombres de campos. No las uní, para no tocar esas rebanadas.

## Desviaciones

- **Ubicación:**
  - Todo va en la ficha (`views/modulos/jugadores/ver.blade.php` y `assets/js/modulos/jugadores/ver.js`). El plan habla de `Web/RendimientoController.php`, `views/rendimiento/*.blade.php` y `paginas/*.js`, pero las pantallas de R8c son todas «en la ficha» (`front-plan-rebanadas.md:263`). Es la estructura `modulos/` que ordenó el responsable el 24/11 a las 14:15.
  - Las pruebas van en `CondicionFisicaTest.php`, no en `RendimientoTest.php`, como R8b usó `SaludTest.php`.
- **Dos pruebas existentes cambian,** las dos por la ampliación de la ficha:
  - FRONT-R8b 1 suma las dos pestañas a su lista exacta.
  - FRONT-R3 9 admite el `oneOf`, con la enmienda aprobada.
- **Historiales:** cada uno va en la pestaña de lo que registra, como en R8b.
