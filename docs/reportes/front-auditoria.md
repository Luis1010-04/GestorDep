# Auditoría del front de GestorDep (PR #38)

## 1. Metadatos

- **Repositorio y rama:** `Luis1010-04/GestorDep`, `frontend/blade-niceadmin`.
- **Hash auditado:** `e9cc7e3c46aaed2de3c184609a7cd40816a3e73f`. Es la punta de la rama e igual a `refs/pull/38/head`, con commit del 2026-12-05 09:55:45 -0600. Lleva 33 commits sobre `main` (base `edfb490`).
- **Fecha de la auditoría:** 2026-12-05.
- **Copia de trabajo:** `GestorDep-front`, limpia salvo `docker-compose.override.yml` sin versionar. Ese archivo es local por DAF-01.
- **Qué leí:**
  - **JS común:** `api.js`, `sesion.js`, `ingreso.js` y todo `comun/` (avisos, tabla, formularios, fechas, graficas, estatus, convocar, partidos, posiciones).
  - **Módulos JS:** todos los de R2 a R9 y los de FRONT-PULIDO, POSICIONES, NOMBRES y PESTANAS.
  - **Vistas:** layouts, parciales, panel y todas las vistas de módulo.
  - **Servidor:** `routes/web.php`, `routes/api.php` y `lang/es/interfaz.php`.
  - **Documentación:** `frontend/docs/*` y `docs/reportes/front-*.md`, con el plan de rebanadas y la tabla DAF. También `docs/trazabilidad.md`, en su parte de rutas web.
  - **Demo:** `scripts/demo/*` y el log `docs/reportes/logs/front-demo/`.
  - **Entorno y bibliotecas:** Makefile, `docker-compose.yml` y las cabeceras y licencias de las bibliotecas.
- **Comprobaciones en vivo:**
  - Solo con `curl` contra `127.0.0.1:8001`, entrando con la cuenta docente de la demo.
  - No usé Playwright porque lo tenía ocupado otra sesión.
  - Para simular una sesión vencida mandé un `PUT /api/v1/contrasena` sin cookie de sesión. El servidor lo rechazó con 419 antes de llegar al caso de uso.
  - El ingreso y el cierre de la sesión de prueba (204) abren y cierran una sesión; ese es su único efecto. No cambié datos de negocio.
  - No ejecuté `make fresh` ni migraciones, y borré los archivos temporales de cookies.

Abreviaturas que uso abajo: `js/` es `backend/public/assets/js/`, `vistas/` es `backend/resources/views/` y `lang/` es `backend/lang/es/`.

## 2. Hallazgos

No hay ninguno de severidad alta. Hay 4 de severidad media y 12 de severidad baja.

| ID | Sev. | Archivo:línea | Obs./Inf. | Descripción | Evidencia | Corrección sugerida |
|---|---|---|---|---|---|---|
| AF-01 | media | [js/comun/avisos.js:42-44](../GestorDep-front/backend/public/assets/js/comun/avisos.js#L42-L44), [avisos.js:59-68](../GestorDep-front/backend/public/assets/js/comun/avisos.js#L59-L68), [js/sesion.js:79-85](../GestorDep-front/backend/public/assets/js/sesion.js#L79-L85), [lang/interfaz.php:668](../GestorDep-front/backend/lang/es/interfaz.php#L668) | Observado (curl y código) | Cuando la sesión vence, cualquier escritura recibe **419** y no 401. El front muestra «No se pudo abrir la sesión desde este origen…», que confunde, y no lleva a `/ingreso`. «Cerrar sesión» con 419 vuelve a habilitar el botón sin decir nada, así que no pasa nada. | Sin cookie de sesión: `GET /api/v1/sesion` da 401 `no_autenticado` y `PUT /api/v1/contrasena` da 419 `solicitud_no_valida`. `error()` solo redirige con 401. | Tratar el 419 como sesión vencida: mostrar un mensaje claro en `lang/es` y redirigir a `/ingreso`. Al cerrar sesión, si llega 401 o 419, ir a `/ingreso`. |
| AF-02 | media | [lang/interfaz.php:658](../GestorDep-front/backend/lang/es/interfaz.php#L658), [vistas/panel.blade.php:12](../GestorDep-front/backend/resources/views/panel.blade.php#L12) | Observado (HTML en 8001) | El panel dice «Aún no hay secciones habilitadas en esta versión.». Es falso desde R2, choca con CA-PAN-001 (texto no engañoso) y es la primera pantalla de la demo. | El HTML de `/panel`, entrando como docente, contiene esa frase. | Cambiar el texto en `lang/es` o quitar el párrafo. |
| AF-03 | media | [ESPECIFICACION_FUNCIONAL.md:76](../GestorDep-front/frontend/docs/ESPECIFICACION_FUNCIONAL.md#L76), [:121](../GestorDep-front/frontend/docs/ESPECIFICACION_FUNCIONAL.md#L121), [:123](../GestorDep-front/frontend/docs/ESPECIFICACION_FUNCIONAL.md#L123), [CRITERIOS_ACEPTACION.md:74](../GestorDep-front/frontend/docs/CRITERIOS_ACEPTACION.md#L74), [REGLAS_AGENTE_IA.md:72](../GestorDep-front/frontend/docs/REGLAS_AGENTE_IA.md#L72) | Observado | `frontend/docs` no describe el front actual en tres puntos (ver la lista después de la tabla). Estaba pendiente desde §10.9 del plan. | curl: `POST /api/v1/sesion` sin `Origin` da 403. | Actualizar las cinco líneas. La regla del agente la cambia el responsable. |
| AF-04 | baja | [ACTIVOS_NICEADMIN.md:72-79](../GestorDep-front/frontend/docs/ACTIVOS_NICEADMIN.md#L72-L79), [:83](../GestorDep-front/frontend/docs/ACTIVOS_NICEADMIN.md#L83), [:84](../GestorDep-front/frontend/docs/ACTIVOS_NICEADMIN.md#L84), [:90](../GestorDep-front/frontend/docs/ACTIVOS_NICEADMIN.md#L90) contra [:103-104](../GestorDep-front/frontend/docs/ACTIVOS_NICEADMIN.md#L103-L104) | Observado | El inventario de activos está desfasado en cuatro puntos (ver la lista después de la tabla). | Lectura del documento y de los archivos presentes. | Rehacer la lista de vistas, registrar las dos hojas, resolver la contradicción y añadir `OFL.txt` junto a `vfs_fonts`. |
| AF-05 | baja | [js/comun/tabla.js:125-140](../GestorDep-front/backend/public/assets/js/comun/tabla.js#L125-L140) | Observado | En PDF y Excel, «Generado el…» usa `new Date().toLocaleString('es-MX')` y el nombre del archivo usa `fechaDeHoy()`. Los dos toman la zona del navegador, no `data-zona`, como pide DAF-18. | Lectura del código. | Usar `Fechas.mostrar(…, zona)` y sacar la fecha del nombre en la misma zona. |
| AF-06 | baja | [js/modulos/jugadores/ver.js:886-891](../GestorDep-front/backend/public/assets/js/modulos/jugadores/ver.js#L886-L891), [:957-959](../GestorDep-front/backend/public/assets/js/modulos/jugadores/ver.js#L957-L959) | Inferido | En pruebas físicas, «Descargar todo» toma el valor actual del selector de filtro aunque no se haya aplicado. El archivo puede no coincidir con la tabla en pantalla. | Lectura del código; no lo ejecuté en navegador. | Guardar el filtro aplicado y usar ese en la descarga. |
| AF-07 | baja | [js/comun/convocar.js:44](../GestorDep-front/backend/public/assets/js/comun/convocar.js#L44) y 53 usos más en 20 archivos | Observado (código) | `texto.replace(':marcador', valor)` recibe muchos valores que vienen de la API. Con una cadena como reemplazo, JS interpreta `$&`, `` $` ``, `$'` y `$$`, así que un nombre o una nota con `$&` se ve alterado. No es XSS porque se pinta con `textContent`. `Tabla.reemplazar` ya usa split/join y no tiene este problema. | `grep "\.replace(':"`: 54 llamadas en 20 archivos. | Usar `Tabla.reemplazar`, o una función como reemplazo, en todas. |
| AF-08 | media | [scripts/demo/datos-demo.php:921](../GestorDep-front/scripts/demo/datos-demo.php#L921), [reiniciar.sh:20-21](../GestorDep-front/scripts/demo/reiniciar.sh#L20-L21), [docker-compose.yml:12](../GestorDep-front/docker-compose.yml#L12) | Inferido (no lo ejecuté porque escribiría en la base) | La guardia contra el proyecto `gestordep` existe solo en `reiniciar.sh`. `datos-demo.php` no revisa el entorno, y `/scripts` también se monta en el compose base. Si alguien lo corre dentro del contenedor `app` de `gestordep`, crearía las cuentas demo con la contraseña publicada en `LEEME.md` y los datos en la base del backend. Así no se cumple del todo «no se puede correr contra gestordep». | Lectura del código. | Repetir la comprobación dentro de `datos-demo.php`, contra `APP_URL` o una variable que solo tenga el entorno front, y abortar si no coincide. |
| AF-09 | baja | [reiniciar.sh:41](../GestorDep-front/scripts/demo/reiniciar.sh#L41), [front-plan-rebanadas.md:359](../GestorDep-front/docs/reportes/front-plan-rebanadas.md#L359) | Observado | `reiniciar.sh` enciende `worker` y `scheduler` y los deja encendidos, pero DAF-01 dice que en el entorno front van apagados por orden del responsable. Tampoco hay reporte de FRONT-DEMO en `docs/reportes/`; solo existe el log. | `docker ps` muestra `gestordep-front-worker-1` y `-scheduler-1` encendidos desde hace 15 h. En `docs/reportes` no hay ningún archivo con «demo». | Decisión del responsable: actualizar DAF-01 o apagarlos al final del guion. Agregar el reporte. |
| AF-10 | baja | Encabezados HTTP de `/ingreso` y del resto de páginas; es backend o infraestructura, fuera de las rutas del front | Observado (`curl -I`) | No hay `Content-Security-Policy`, `X-Frame-Options` ni `X-Content-Type-Options`. Como todo el JS es local y no hay scripts en línea, `script-src 'self'` sería viable. | Encabezados de 8001. | Abrir una petición al backend. |
| AF-11 | baja | [js/comun/formularios.js:20-33](../GestorDep-front/backend/public/assets/js/comun/formularios.js#L20-L33) | Observado | Los errores 422 solo ponen `is-invalid` y el texto, sin `aria-invalid` ni `aria-describedby`. Un lector de pantalla no los liga al campo. Afecta a todos los formularios. | Lectura del código. | Poner `aria-invalid="true"`, enlazar el id del mensaje y llevar el foco al primer campo inválido. |
| AF-12 | baja | [vistas/parciales/cabecera.blade.php:7](../GestorDep-front/backend/resources/views/parciales/cabecera.blade.php#L7), [NiceAdmin/assets/css/style.css:269-272](../GestorDep-front/backend/public/NiceAdmin/assets/css/style.css#L269-L272) | Observado | El botón del menú lateral es un `<i>` sin `tabindex`, sin rol y sin nombre, así que no se alcanza con teclado. Con pantalla angosta o zoom al 200 %, la navegación queda inaccesible. Además, `.btn-close:focus { outline: 0; box-shadow: none; }` quita el foco visible, también en el offcanvas de `materias/ver.blade.php:111`. | Lectura del código. | Usar `<button type="button" aria-label="…">` con el texto en `lang/es`. Devolver el foco visible desde una hoja propia. |
| AF-13 | baja | [js/comun/graficas.js:19](../GestorDep-front/backend/public/assets/js/comun/graficas.js#L19) | Inferido (contraste calculado a mano) | Cuatro de los ocho colores de serie quedan bajo 3:1 sobre blanco: `#f2a600` ≈ 2,0, `#00b894` ≈ 2,5, `#ee7fac` ≈ 2,5 y `#f47230` ≈ 2,9 (WCAG 1.4.11). | Cálculo de luminancia relativa. | Oscurecer esos tonos o añadir marcadores. |
| AF-14 | baja | [js/comun/avisos.js:70-80](../GestorDep-front/backend/public/assets/js/comun/avisos.js#L70-L80), [js/modulos/jugadores/ver.js:188](../GestorDep-front/backend/public/assets/js/modulos/jugadores/ver.js#L188) y similares | Observado (código) | Al abrir una tarjeta en línea, el foco va al primer campo. Al cerrarla o guardar, no vuelve al botón que la abrió, y el foco cae en `body`. El aviso de éxito es un toast de 1,5 s sin pausa (WCAG 2.2.1). | 10 llamadas a `.focus()` y ninguna que devuelva el foco; `timer: 1500`. | Devolver el foco al botón que abrió la tarjeta, y alargar el toast o pausarlo al pasar el cursor. |
| AF-15 | baja (decisión) | [js/comun/estatus.js:45-49](../GestorDep-front/backend/public/assets/js/comun/estatus.js#L45-L49), [js/comun/convocar.js:58-62](../GestorDep-front/backend/public/assets/js/comun/convocar.js#L58-L62), [:106](../GestorDep-front/backend/public/assets/js/comun/convocar.js#L106) | Observado | Las descargas de estatus, «para convocar» y convocados incluyen datos derivados de salud y de condición física (detalle en la lista después de la tabla). El plan lo aprobó, pero DAF-16 prohíbe descargar salud. | Lectura del código. | Que el responsable confirme. Si no lo aprueba, marcar esas columnas como `no-exportar`. |
| AF-16 | baja | [backend/routes/web.php](../GestorDep-front/backend/routes/web.php): las 23 rutas solo piden `auth:web` | Observado (curl como docente) | Si un docente escribe a mano `/plantel/equipos`, `/competencia/lugares`, `/rendimiento/pendientes` o `/jugadores/crear`, recibe 200: formularios vacíos y luego un modal 403. No se filtran datos. Es lo que decidió DAF-10. | Las cuatro páginas dan 200 sin datos (0 coincidencias de nombres o claves); la API responde 403 `sin_permiso`. | Opcional: una petición al backend para agregar un middleware de rol en las rutas web. |

**Detalle de AF-03.** Los tres puntos desactualizados:
- Dice que el front no consume `GET /sesion`, pero `sesion.js` sí lo consume.
- Dice que `POST /sesion` sin `Origin` responde 500; hoy responde 403 `origen_no_permitido`.
- La tabla de visibilidad sigue con «No asumir» y habla de «desactivar», aunque el front ya implementa la baja (`api.php:116`, `jugadores/ver.js:188`).

**Detalle de AF-04.** Los cuatro desfases del inventario:
- «Vistas que la cargan» lista solo `jugadores/index`, `ver` y `contrasena`.
- Registra solo `tablas.css`; faltan `pestanas.css` y `paneles.css`.
- §5 dice que los `*.html` de ejemplo existen y §6 dice que se borraron.
- Roboto se distribuye bajo OFL sin el texto de la licencia en el repositorio.

**Detalle de AF-15.** Los datos que van en esas descargas: el estado oficial de disponibilidad, la fecha estimada de regreso, el aviso de lesión pendiente, y peso, estatura e IMC.

## 3. Errores de patrón

1. **El 419 no se trata como sesión vencida (AF-01).**
   - Origen: `avisos.js` (`mensajeDeError` y `error()`) y el cierre de sesión en `sesion.js`.
   - Lo heredan todos los módulos que escriben y llaman a `Avisos.error`, es decir, todas las altas, ediciones, bajas, correcciones y capturas.
2. **`.replace(':x', valor)` con cadena como reemplazo (AF-07).**
   - Son 54 llamadas en 20 archivos. Algunos ejemplos:
     - `avisos.js:47`
     - `convocar.js:44, 49, 59, 69, 79, 106`
     - `estatus.js:49`
   - Lista completa: `grep -rn "\.replace(':" backend/public/assets/js`.
3. **Errores 422 sin ARIA (AF-11).** Está en `formularios.js` (`mostrarErrores`) y lo usan todos los formularios.
4. **Fechas de exportación fuera de la zona configurada (AF-05).** Están en `tabla.js` (`generado()` y `fechaDeHoy()`) y afectan a todas las tablas con descargas.
5. **El foco no vuelve al cerrar una tarjeta (AF-14).** Afecta, entre otros, a:
   - `entrenamientos/ver.js:308`
   - `equipos/rendimiento.js:188`
   - `equipos/ver.js:89`
   - `jugadores/ver.js:188, 482, 485, 912`
   - `materias/ver.js:297`

## 4. Revisado y sin hallazgos

- **XSS (solo por lectura de código).**
  - No hay `{!! !!}` ni scripts en línea, y `data-textos` se arma con `json_encode` escapado.
  - Las tablas pintan por defecto con `DataTable.render.text()`. Los renderers `html:` solo producen botones o enlaces, con `Tabla.escapar` y `encodeURIComponent`.
  - Los módulos usan `textContent`, `new Option` y `createElement`, y SweetAlert recibe `titleText`/`text`.
  - En las gráficas, las leyendas y los tooltips pasan por `escapar`, y las etiquetas de los ejes se pintan con `createTextNode`.
- **CSRF.**
  - `api.js` pone `X-XSRF-TOKEN` en cada solicitud, `statefulApi` está activo y la cookie CSRF se pide antes de entrar.
  - Las 23 rutas web son GET que solo devuelven la vista, y el front escribe solo con POST, PUT, PATCH o DELETE.
  - Un 401 en una lectura redirige a `/ingreso`.
- **Mínimo privilegio sobre los datos.** La API niega por rol: el docente recibe 403 en equipos, categorías y lugares, y 200 en jugadores dentro de su alcance. El HTML de las páginas de otro rol no trae datos.
- **Descargas.**
  - Tope de 1000 filas con confirmación en «Descargar todo».
  - `exportable()` excluye las columnas ocultas y las marcadas `no-exportar`.
  - Las tablas de salud no tienen descargas (`jugadores/ver.js:315, 422, 661`), y tampoco las métricas de plantillas.
- **Bibliotecas.**
  - Todas son locales y no hay jQuery.
  - Versiones: DataTables 3.1.6, Buttons 4.1.4, JSZip 3.10.2, pdfmake 0.3.15, SweetAlert2 11.26.26, ApexCharts 4.4.0, Bootstrap 5.3.3 y Bootstrap Icons 1.11.3.
  - Licencias presentes en el repositorio o en las cabeceras, salvo lo que señala AF-04.
  - No encontré vistas que carguen bibliotecas que no usan.
- **Archivos comunes.** `api.js` normaliza los errores en un solo lugar, `fechas.js` usa la zona en `mostrar`, `aEntrada` y `aInstante`, y `estatus`, `convocar`, `partidos` y `posiciones` pintan solo texto. Las excepciones son los patrones de la sección 3.
- **Textos.** No encontré textos visibles escritos en el código fuera de `lang/es`. El crédito «Designed by BootstrapMade» (`pie.blade.php` y `autenticacion.blade.php:32`) lo exige la licencia de la plantilla.
- **Datos de la demo.**
  - Los nombres son ficticios, con una lista que bloquea combinaciones de personas famosas.
  - Los correos son `.test` y la contraseña es solo de demo.
  - Los datos se crean por la API, y las cuentas con el comando `usuarios:crear` del proyecto.
  - `reiniciar.sh` se niega a correr fuera de `gestordep-front` o con `app` apagado.
  - El log termina con código 0 y con los 5 escenarios comprobados.
- **Documentación de rutas.** Las 23 rutas web están en `docs/trazabilidad.md`, en «Rutas web».

**No verificado:**
- XSS ejecutado con datos maliciosos: no lo probé porque habría que cambiar datos.
- Todo lo que requiere navegador (no usé Playwright porque estaba ocupado): teclado, lector de pantalla, descargas reales y AF-06.
- Que los nombres de las cuatro cuentas del personal no coincidan con personas reales.
- Ejecutar `datos-demo.php` contra `gestordep` (AF-08): no lo hice porque escribiría en la base.

## 5. Veredicto

No hay nada de severidad alta ni fugas de datos. Esto es lo que corregiría, por prioridad:

**Antes de grabar la demo**
1. **AF-02:** el texto falso del panel, que es la primera pantalla.
2. **AF-01:** el 419 que confunde y el cierre de sesión que no hace nada. Es poco probable que salga en la grabación, pero es un error real del producto.

**Antes de fusionar #38**
3. **AF-08:** guardia propia en `datos-demo.php`. Es una exigencia explícita de la revisión.
4. **AF-03:** actualizar `frontend/docs`.
5. **AF-09 y AF-15:** dos decisiones del responsable. La primera es DAF-01 frente al guion de la demo, y además falta el reporte de FRONT-DEMO. La segunda es si DAF-16 admite esos datos en las descargas.
6. **AF-04:** el inventario de activos.

**Deuda que puede quedar registrada:** AF-05, AF-06, AF-07, AF-11, AF-12, AF-13 y AF-14. AF-10 y AF-16 serían peticiones al backend.
