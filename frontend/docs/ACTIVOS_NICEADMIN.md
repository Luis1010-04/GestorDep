# Activos de NiceAdmin

Registro de la plantilla NiceAdmin y de los activos que el frontend puede usar. Decisiones del responsable del 18/11/2026. Este documento no cambia el código: describe qué se versiona, bajo qué licencia y qué se usa en cada rebanada.

## 1. Plantilla, versión y licencia

| Dato | Valor |
|---|---|
| Plantilla | NiceAdmin, de BootstrapMade.com (`https://bootstrapmade.com/nice-admin-bootstrap-admin-html-template/`) |
| Versión | Actualizada el 20/04/2024 con Bootstrap v5.3.3 (encabezado de `main.js` y de `style.css`) |
| Licencia | Gratuita de BootstrapMade (`https://bootstrapmade.com/license/`). El texto vinculante es el de esa dirección. Uso en este proyecto: académico, no comercial. |
| Bootstrap | v5.3.3, licencia MIT. Los archivos `bootstrap.min.css` y `bootstrap.bundle.min.js` de la plantilla tienen los mismos SHA-256 que los del paquete oficial de npm `bootstrap@5.3.3` (ver `docs/reportes/pt-12-reporte.md`). |
| Bootstrap Icons | v1.11.3, licencia MIT. |

**Obligaciones de la licencia gratuita que aplican a este proyecto**
- Se conserva el crédito «Designed by BootstrapMade», con su enlace a `https://bootstrapmade.com/`, en el pie de cada página que use la plantilla.
- Se conservan el archivo de licencia y los encabezados de cada archivo de la plantilla (`Template Name`, `Template URL`, `Updated`, `Author`, `License`).
- No se usa el formulario de contacto PHP/AJAX, que pertenece a la versión Pro (`php-email-form/validate.js` queda sin uso).
- No se usan los archivos SCSS (`assets/scss/`).
- El enlace del crédito es la única URL externa permitida en las vistas, porque es un hipervínculo y no un recurso que se carga.

## 2. Carpeta de destino

La plantilla se versiona en `backend/public/NiceAdmin/`, con la misma estructura que `frontend/NiceAdmin/` (`assets/css`, `assets/js`, `assets/img`, `assets/scss` y `assets/vendor`), salvo la carpeta `forms/` y las páginas de ejemplo `*.html`, que no se copian (§6). Se conservan sin cambios los encabezados de licencia de cada archivo. `main.js` se incluye sin modificar.

`frontend/NiceAdmin/` es la copia de origen y no se versiona. Las vistas Blade apuntan a `/NiceAdmin/...`, servido desde `backend/public/`.

## 3. Activos usados en la rebanada 1 (ingreso, layout, panel y salida)

| Activo | Ruta dentro de `NiceAdmin/` | Uso |
|---|---|---|
| Hoja de estilos de la plantilla | `assets/css/style.css` | Estructura de cabecera, menú lateral, panel y pie |
| Script de la plantilla | `assets/js/main.js` | Botón del menú lateral, barra de búsqueda y tooltips |
| Bootstrap CSS | `assets/vendor/bootstrap/css/bootstrap.min.css` | Base de estilos |
| Bootstrap JS | `assets/vendor/bootstrap/js/bootstrap.bundle.min.js` | Componentes (menús desplegables, tooltips) |
| Bootstrap Icons | `assets/vendor/bootstrap-icons/bootstrap-icons.css` y `fonts/bootstrap-icons.woff2` y `.woff` | Íconos de la cabecera y del menú |
| Logo y favicon | `assets/img/logo.png`, `favicon.png`, `apple-touch-icon.png` | Marca de la cabecera y de la pestaña |

La lista exacta de archivos por vista se fija en la enmienda a PT-12 y puede crecer en rebanadas posteriores, cada vez con tarea aprobada.

## 3 bis. ApexCharts, usado desde la rebanada 9 (gráficos)

Decisiones F1, DAF-04 y DAF-08 del plan del front (`docs/reportes/front-plan-rebanadas.md`). La copia de la plantilla es **ApexCharts 4.4.0, licencia MIT**, igual byte a byte que el paquete npm oficial (integridad `sha512-JGsHeQEKDlQh1rob8aBai9/HKvXIpbZ83TnobKZAcdOELf+oQZaxZyAnbbldr6PPBdCgG2zzzLaP1dtEsJxzWw==`, verificada contra el registro). **No se actualiza:** desde la 5.3.0 la licencia es la «ApexCharts License». Se queda en `assets/vendor/apexcharts/` de la plantilla, sin moverse a `/assets/vendor/`.

| Archivo | SHA-256 | Uso |
|---|---|---|
| `assets/vendor/apexcharts/apexcharts.min.js` | `f4f5a1cf…0990` | Dibujo de las gráficas |
| `assets/vendor/apexcharts/apexcharts.css` | `277b0315…8589` | Estilos de leyenda y tooltip |
| `assets/vendor/apexcharts/LICENSE` | `4db98d10…2241` | Nuevo en FRONT-R9: la plantilla no lo traía; es el del paquete npm |

- **Vistas que lo cargan:** `modulos/jugadores/ver` y `modulos/equipos/ver`, antes de `comun/graficas.js` y del script de la página (prueba FRONT-R9 2). La prueba FRONT-R9 1 fija los tres SHA-256.
- **Idioma:** el contenido de `assets/vendor/apexcharts/locales/es.json` se copió a `lang/es/interfaz.php` (`js.graficas.locale`) y llega por `data-textos`; no se carga el archivo por red (DAF-11).
- **Barra de descarga apagada** (`toolbar: { show: false }`): la descarga de F4 es de tablas.
- **Escape:** ApexCharts escribe la leyenda y el tooltip con `innerHTML`, así que `comun/graficas.js` escapa todo texto que viene de la API antes de pasárselo.
- Los demás archivos de la carpeta (`apexcharts.js`, `.amd.js`, `.common.js`, `.esm.js` y los otros idiomas) no se cargan.

## 4. Activos inactivos

Se versionan por decisión del responsable, pero **ninguna vista los carga ni los referencia**:

- **Quill** (`assets/vendor/quill/`): editor de texto.
- **TinyMCE** (`assets/vendor/tinymce/`): editor de texto.
- **ECharts** (`assets/vendor/echarts/`) y **Chart.js** (`assets/vendor/chart.js/`): gráficas. La biblioteca de gráficas es ApexCharts desde la rebanada 9 (§3 bis). Ninguna vista usa la clase `.echart`, porque `main.js` llamaría a ECharts sin cargarlo (prueba FRONT-R2 10).
- Sin uso, y no pedidos como inactivos por el responsable: **simple-datatables** (la biblioteca de tablas es DataTables 3 desde FRONT-R3, por decisión F2 del responsable del 24/11/2026; ver §4 bis), **Boxicons**, **Remix Icon** y **php-email-form** (Pro, prohibido por la licencia gratuita).

## 4 bis. Bibliotecas fuera de la plantilla

Decisiones F2 y F3 del responsable (24/11/2026) y DAF-05, DAF-07 y DAF-08 del plan del front (`docs/reportes/front-plan-rebanadas.md`). Cada biblioteca se copia sin cambios de su paquete npm, después de verificar la integridad `sha512` del tarball contra el registro, en `backend/public/assets/vendor/{biblioteca}/`, junto con su licencia. Se carga solo en las vistas que la usan, con `@push('estilos')` y `@push('scripts')`. Sin CDN, sin jQuery y sin Node en el proyecto. La prueba `BibliotecasLocalesTest` fija el SHA-256 de cada archivo.

| Biblioteca | Versión | Licencia | Integridad npm | Archivos (SHA-256) | Entra en | Vistas que la cargan |
|---|---|---|---|---|---|---|
| SweetAlert2 | 11.26.26 | MIT | `sha512-ihhDJ/0wA+jpuakxnD5CTBzhos96NVSnt7iHoIS6IaqHFwkQNQ2Q4BJwXeHARfsCvhVH4o1GMm80LZRWN9ST6g==` | `sweetalert2.min.js` (`f4bfbd11…ccd3`), `sweetalert2.min.css` (`a1173e56…1743`), `LICENSE` (`879aa33f…c4b4`) | FRONT-R2 | Las 18 vistas con tablas (ver DataTables) y `modulos/contrasena/editar`, `modulos/jugadores/crear` y `modulos/jugadores/editar` |
| DataTables | 3.1.6 | MIT | `sha512-gHQ2TCiDmN7t5FajFAnCiT8AYxLOtmVaDZELedy79mStrRqxJM7yIU/suknM77b5FeqXrHEYDsitAz8jZGJ1Dw==` | `datatables/js/dataTables.min.js` (`7d0e64e8…1887`) | FRONT-R3 | Las 18 vistas con tablas: `modulos/asignaturas/index`, `categorias/index`, `entrenamientos/ver`, `equipos/index`, `equipos/ver`, `estatus/index`, `jugadores/index`, `jugadores/ver`, `lugares/index`, `materias/index`, `materias/ver`, `partidos/ver`, `pendientes/index`, `periodos/index`, `plantillas/index`, `rivales/index`, `temporadas/index` y `torneos/index` |
| DataTables para Bootstrap 5 | 3.1.6 | MIT | `sha512-1ajIPTG2t7SdKh4ggd1hPtfpjubDDor2V2g3tunQ1fN9VYIQV7hyBQcy1p8DOF5JwXUAAe/iiPRBvNMJaNS9uw==` | `datatables/js/dataTables.bootstrap5.min.js` (`f21ebd37…6503`), `datatables/css/dataTables.bootstrap5.min.css` (`5ff84d55…aa05`) | FRONT-R3 | Las mismas |
| Buttons | 4.1.4 | MIT | `sha512-OvJ9q1u3OSuZP+9WXQPFrWMbeOaG2BZ5YgbtYMnAg5dQNlivZ6Xi0r/Ugvu0XFvbpiTftG+GD8tndpcTug33kA==` | `datatables/js/dataTables.buttons.min.js` (`274d1189…ebe1`) | FRONT-R3 | Las mismas |
| Buttons para Bootstrap 5 | 4.1.4 | MIT | `sha512-e0LDHUUKtuqiyrvZx6eYcDknciGL3sQucIGRZ5p0GYqfICbM1fG2ye8Y5jZUDY3PDW0CQaA7JS7ENHNe+YM9gQ==` | `datatables/js/buttons.bootstrap5.min.js` (`0fea4aa0…51b4`), `datatables/css/buttons.bootstrap5.min.css` (`d226de22…3b3a`) | FRONT-R3 | Las mismas |
| Licencia de los cuatro paquetes de DataTables | — | MIT | — | `datatables/License.txt` (`62b5fdd5…5382`, idéntica en los cuatro paquetes) | FRONT-R3 | — |
| JSZip (Excel) | 3.10.2 | MIT o GPL-3.0-or-later; **se usa bajo MIT** | `sha512-3l+rb15IOWtUhU0H5MFqES/T6Kh7abYwjosBey/vD6hDt8zoEffkSC5Ws5SGtgVw3gBx2NEbhTeSW1+kWkpyTQ==` | `jszip/jszip.min.js` (`7f839b2d…d2c1`), `jszip/LICENSE.markdown` (`566c953c…a9c4`) | FRONT-R3 | Las 18 vistas con tablas |
| pdfmake (PDF) | 0.3.15 | MIT | `sha512-szzvtHyDEf8N/ZSPKy2t41fCiGnZgwaFXdZqAl6MhBj3O5l36/MDEq4GJRjIojdvgC2ICb3lrSO5LDDhuf3njg==` | `pdfmake/pdfmake.min.js` (`a3453acc…e0f6`), `pdfmake/vfs_fonts.js` (`f3db5ac3…d5c4`), `pdfmake/LICENSE` (`ab919430…c954`) y `pdfmake/OFL.txt` (`06140232…9c41`, ver abajo) | FRONT-R3 | Las 18 vistas con tablas |

- **SweetAlert2:** se usan los archivos separados `.min.js` y `.min.css`, no la variante `all`, que inyecta estilos al ejecutarse (DAF-05). La 11.4.9 tenía código que dependía del idioma del navegador y del dominio; la 11.26.26 no contiene `location` (prueba FRONT-R2 9). Solo `backend/public/assets/js/comun/avisos.js` llama a `Swal` (prueba FRONT-R2 13).
- **DataTables 3 sin jQuery (DAF-03):** DataTables 3 no declara dependencias y usa jQuery solo si ya está cargado; Buttons 4.1.4 y las integraciones de Bootstrap 5 tampoco lo piden. Ningún archivo ni vista carga jQuery (prueba FRONT-R3 14). Consecuencia comprobada en navegador: los pseudoselectores de jQuery, como `:visible`, no sirven en las opciones de DataTables, y `comun/tabla.js` usa una función para elegir las columnas exportables. En Buttons 4, `buttons.html5.min.js` es un envoltorio vacío: la exportación HTML5 vive en `dataTables.buttons.min.js`, y no se copia.
- **pdfmake 0.3.15 con Buttons 4.1.4 (DAF-06):** compatibles, comprobado en navegador en FRONT-R3 (PDF de 7 filas y de 1000 filas en 46 páginas). `vfs_fonts.js` se registra solo con `addVirtualFileSystem` y pesa 854 773 bytes. Incrusta la fuente **Roboto 3.016**, que según los metadatos de sus TTF se licencia bajo la **SIL Open Font License 1.1** (`https://openfontlicense.org`); el paquete npm no trae ese archivo de licencia, así que se agregó aparte (siguiente punto).
- **Roboto y su licencia (FRONT-AUDITORIA, AF-04):** `pdfmake/OFL.txt` es el texto de la SIL Open Font License 1.1 con el aviso de copyright de las cuatro Roboto que incrusta `vfs_fonts.js` («Copyright 2011 The Roboto Project Authors»). Se copió sin cambios del proyecto de la fuente (`googlefonts/roboto-classic`, el que nombra ese aviso). La prueba FRONT-AUDITORIA AF-04 fija su SHA-256 y comprueba que el aviso coincide con el de la fuente incrustada.
- **Hojas propias, en `backend/public/assets/css/comun/`.** No son de ninguna biblioteca:

| Hoja | Uso | Vistas que la cargan |
|---|---|---|
| `tablas.css` | Desplazamiento horizontal de la celda de la tabla en pantallas angostas (CA-GEN-006) | Las 18 vistas con tablas |
| `pestanas.css` | Barras de pestañas en una sola línea, con desplazamiento horizontal (FRONT-PULIDO) | `modulos/equipos/ver`, `jugadores/ver` y `partidos/ver` |
| `paneles.css` | Panel lateral de una inscripción más ancho que el de Bootstrap, sin pasar del ancho de la pantalla (FRONT-R5b) | `modulos/materias/ver` |
| `foco.css` | Foco visible en `.btn-close`, que la plantilla quita, y en el botón del menú lateral (FRONT-AUDITORIA, AF-12) | `layouts/app`, es decir, todas las páginas con sesión |

## 5. Regla de no usar CDN

- Las vistas y los scripts propios no cargan nada desde una red externa: ni CDN, ni Google Fonts, ni imágenes remotas. Todo recurso se sirve desde `/NiceAdmin/` o desde `/assets/`.
- Una prueba o una búsqueda con `grep` sobre `backend/resources/views/` y los scripts propios no debe encontrar `http://` ni `https://`, salvo el enlace del crédito de BootstrapMade.
- Las páginas de ejemplo `*.html` de la plantilla sí contienen enlaces a Google Fonts y a otros sitios. No se versionan en `backend/public/NiceAdmin/` (§6, punto abierto 2): solo quedan en la copia de origen, `frontend/NiceAdmin/`, que no se versiona.

## 6. Decisiones aplicadas y puntos abiertos

**Decisiones del responsable (18/11/2026)**
1. **`main.js` se incluye sin modificar y se evita su fallo con un script propio.** En la línea 190, `main.js` llama a `tinymce.init({...})` sin comprobar que TinyMCE esté cargado; sin TinyMCE lanza `ReferenceError: tinymce is not defined` en cada página y no ejecuta lo que sigue (validación `.needs-validation` y redimensionado de ECharts). El script propio `backend/public/assets/js/tinymce-vacio.js` define `window.tinymce = { init: function () {} }` y se carga antes de `main.js`. Una prueba (`PT-12 19`) fija ese orden. Si algún día se activa TinyMCE, este script se retira.
2. **La carpeta `forms/` no se copia.** Contiene `contact.php`, el formulario PHP de la versión Pro, que el servidor ejecutaría desde `public/`. Una prueba (`PT-12 18`) exige que no exista `forms/` ni ningún archivo `.php` en `public/NiceAdmin/`.
3. **Estructura.** La plantilla vive en `backend/public/NiceAdmin/`; los scripts propios, en `backend/public/assets/js/`. No se mezcla código propio con archivos de la plantilla. Desde FRONT-R2 (orden del responsable del 24/11/2026, 14:15), los scripts comunes van en `assets/js/comun/` y los de cada módulo en `assets/js/modulos/{modulo}/`; las bibliotecas ajenas a la plantilla, en `assets/vendor/` (§4 bis).
4. **`backend/public/NiceAdmin/LICENCIA.md`** enlaza la licencia oficial (`https://bootstrapmade.com/license/`), recuerda la obligación del pie y declara el uso: **académico, no comercial**.
5. **Bootstrap.** Se usan los archivos de la plantilla, idénticos a los del paquete oficial de npm. Se añadió `assets/vendor/bootstrap/LICENSE` (MIT) del paquete oficial, que la plantilla no trae.

**Puntos abiertos**
1. **Tipografías.** `style.css` pide «Open Sans», «Nunito» y «Poppins», y la plantilla las carga desde Google Fonts. Con la regla de no usar CDN, la interfaz usa la tipografía de reserva del sistema (`sans-serif`) hasta que se decida alojar esas fuentes en local.
2. **Páginas de ejemplo retiradas.** Las 34 páginas `*.html` de la plantilla no se versionan en `backend/public/NiceAdmin/`: con el servidor `php -S` de desarrollo eran públicas, y una dirección inexistente bajo `/NiceAdmin/` respondía con `index.html`. Se conservan `Readme.txt`, `LICENCIA.md` y `assets/`. Una prueba (`PT-12 22`) falla si existe cualquier `.html` o `.htm` dentro de `public/NiceAdmin/`.
3. **Tamaño.** La plantilla pesa unos 88 MB (46 MB solo de ECharts, 11 MB de Remix Icon, 8,8 MB de TinyMCE) y entra al historial de git.
