# Auditoría de sistema, compuerta de H7 (§10, punto 10)

Hay cinco hallazgos abiertos que no están aceptados, así que **hoy bloquean la etiqueta**. Ninguno es de severidad alta, y cuatro de los cinco se cierran solo con texto.

## 1. Metadatos

- **Hash auditado:** `6b275c7664f557a2c18f3b937b228e8812e6026b`, rama `main`, fusión de #44, del 27/11/2026 a las 08:40 −06:00. Auditoría hecha el 27/11/2026.
- **Diferencias con lo que verificó el agente:**
  - Entre `d37c590` (su `make verificar`) y `6b275c7` solo cambian documentos.
  - Entre `51ad9c6` (sus `fresh`, humo y `rollback`) y `6b275c7` no cambia nada en `backend/`, `scripts/`, `Makefile` ni `docker-compose.yml`.
- **Solo lectura:** no toqué archivos del repositorio, ramas, commits ni migraciones, ni corrí `fresh`.
- **Única ejecución:** un `make verificar`. Antes comprobé que el `app` del front no corría `pest` ni `phpunit`, y volví a comprobarlo al terminar: 0 procesos las dos veces.
  - Resultado: código 0, 2440 pruebas con 15892 aserciones.
  - Cobertura: Dominio 100 %, Aplicación 99,7 %, Infraestructura y HTTP 99,5 %.
  - `composer audit`: sin avisos.
  - Log, fuera del repositorio: `C:\Users\LOQ\AppData\Local\Temp\claude\59d4d7ccca79abaf\431bbb5c-2ac4-4347-80dc-21de864f4353\scratchpad\auditoria-verificar.log`
- **Lo que leí:**
  - Documentos:
    - completos: `f1-h7.md`, `f1-h7-reporte.md`, `etapa-0-conciliacion.md`, `proceso-general-sistema-web.md` y `alcance-fases.md`;
    - por secciones: `criterios-aceptacion-fase-1.md` §2 y §6, y `arquitectura.md` §8.4 y §9.2;
    - del registro: DD-29, DD-30, DD-33, DD-35, DD-50, DD-52, las filas AB de T06, §11 y §12.
  - Código: el diff de `57e434d` (base de la auditoría del 23/11) a `6b275c7`, y además:
    - rutas: `routes/api.php` y `routes/web.php`;
    - historial: los tres controladores, su SQL y sus casos de uso;
    - alcance y concurrencia: `AlcanceDeJugadoresSql` y el candado con sus 15 casos de uso;
    - acceso: el inicio de sesión, el cambio de contraseña y el comando de consola;
    - el `authorize()` de los 43 `FormRequest`, los seeders, las macros y disparadores de las migraciones, el middleware y `bootstrap/app.php`.
  - Evidencias de la compuerta: logs de H7, CI con `gh` (solo lectura) y trazabilidad.
- **No disponible:**
  - El informe original de la auditoría A6 del 23/11 no está en el repositorio. Reconstruí cada A6-nn a partir de sus citas en la conciliación, la especificación y el registro.
  - `frontend/NiceAdmin/` está sin rastrear: no forma parte del hash y no lo audité.

## 2. Hallazgos nuevos

| ID | Severidad | Archivo:línea | Observado o inferido | Descripción | Evidencia | Corrección sugerida |
|---|---|---|---|---|---|---|
| AS-01 | Media | `backend/database/seeders/VolumenSeeder.php:66` (`run`), `:94-108` (`usuarios`), `:55` (`CLAVE`) | Falta de guarda observada; consecuencia inferida | `VolumenSeeder` (T08) no tiene lista blanca de entornos. Si se ejecuta `db:seed --class=VolumenSeeder` en `staging` (sin confirmación) o en `production` (con `--force`), crea 25 usuarios activos con una contraseña que está en el repositorio. Es la misma clase de problema que A6-16, que H7 corrigió solo en `UsuariosDemoSeeder`. Sumado a los riesgos 7 y 8, una de esas cuentas de entrenador puede asignarse a cualquier jugador real por matrícula y obtener acceso completo. Además, no es idempotente: inserta correos fijos sin comprobarlos (`uq_usuarios_correo`), y `docs/arquitectura.md:290` exige seeders idempotentes | El archivo no contiene `environment(`. `DatabaseSeeder.php:25` y `UsuariosDemoSeeder.php:42` sí tienen la guarda | Que el seeder se niegue a correr fuera de `testing` (o de `local` y `testing`), con la prueba «con `APP_ENV=staging` no siembra». O aceptarlo por escrito como riesgo 16 |
| AS-02 | Media | `backend/routes/api.php:124` y `:74`; `src/Competencia/Infraestructura/TemporadaDeFechaSql.php:19`; `src/Alertas/Aplicacion/RecalcularAlertasDeportivasDeMembresia.php:44` y `:51`; `src/Academico/Infraestructura/RepositorioDePeriodosEloquent.php:113`; `src/Academico/Infraestructura/RiesgoAcademicoDelJugadorAcademico.php:29` | Código observado; efecto en las alertas inferido (no lo ejecuté) | **El riesgo 10 describe menos de lo que pasa.** Ver el detalle debajo de la tabla | Ver el detalle debajo de la tabla | Ampliar el texto del riesgo 10 antes de la firma. Corregirlo (no dejar borrar la temporada ni el periodo vigentes) choca con HU-28 c4 y necesita una decisión |
| AS-03 | Baja | `backend/bootstrap/app.php:23` | Observado | Ninguna ruta tiene límite de tasa: no hay `throttle` ni `RateLimiter` en `bootstrap/`, `app/`, `routes/` ni `config/`. El riesgo 1 solo nombra `POST /sesion`; los riesgos 3, 7 y 13 cubren otras rutas por partes. Quedan sin nombrar las rutas autenticadas costosas: estatus, gráficos y vista para convocar | Búsqueda en `bootstrap/`, `app/`, `routes/` y `config/` sin resultados | Una frase en el riesgo 1, «ninguna ruta tiene límite de tasa», o aceptarlo |
| AS-04 | Baja | `docs/reportes/etapa-0-conciliacion.md:32` y `:149`; `docs/hitos/f1-h7.md:432`; `docs/reportes/f1-h7-reporte.md:108` | Observado (documental) | **A6-09 no tiene destino formal.** Ver el detalle debajo de la tabla | Ver el detalle debajo de la tabla | Agregar A6-09 a «Evaluados y sin cambio» de §12 y del reporte |
| AS-05 | Baja | `docs/reportes/f1-h7-reporte.md:3`, `:10`, `:35`, `:61-62` | Observado (documental) | El reporte de cierre está desactualizado. Ver el detalle debajo de la tabla | Ver el detalle debajo de la tabla | Actualizar el encabezado, §2 punto 1 y §3 del reporte |

**Detalle de AS-02: qué pasa al borrar la temporada o el periodo vigentes.**
- **Temporada vigente.**
  - Cualquier entrenador puede borrarla (borrado lógico).
  - `TemporadaDeFechaSql` ignora las temporadas borradas.
  - En el siguiente recálculo, las tarjetas de todos los jugadores de todos los equipos dejan de contar para la acumulación de sanciones (RN-09). Por dependencia, también para el riesgo de baja deportiva (RN-10).
  - Esas alertas se cierran hasta que alguien cree otra temporada.
- **Periodo vigente.**
  - Cualquier docente puede borrarlo.
  - `PeriodoVigente` devuelve nulo y `RiesgoAcademico` también.
  - La alerta de riesgo académico (RN-21) se cierra para todos los jugadores.
  - La vista para convocar se queda sin situación académica.
- **Qué falta en el texto.** El riesgo 10 solo dice «puede eliminar un catálogo compartido aunque esté en uso o sea el periodo vigente». No dice que eso apaga las tres alertas del MVP en todos los equipos.

**Detalle de AS-04: A6-09 sin destino formal.**
- **Qué es.** El alcance de varias escrituras se comprueba en el `authorize()` del `FormRequest` y no en el caso de uso. Por ejemplo, `DarDeBajaAJugador` no comprueba el alcance; lo hace `SolicitudDeBajaDeJugador.php:20`.
- **Por qué no tiene destino.**
  - No se corrigió y no está entre los riesgos aceptados ni en «Evaluados y sin cambio».
  - La conciliación lo matizó como «no es un defecto», y la orden del 23/11 (punto 5) lo sacó de T06b, pero nadie le dio destino.
- **Riesgo hoy.** No hay fuga: cada ruta tiene su `FormRequest`.

**Detalle de AS-05: reporte de cierre desactualizado.**
- El reporte dice que #43 y el PR de T09 están en borrador y sin fusionar. En la punta los dos están fusionados: #43 el 27/11 a las 14:29 UTC y #44 a las 14:40 UTC.
- El CI de `main` en `6b275c7` pasó (corrida 46018050460), y el reporte lo deja como «lo informa el mensaje de cierre».
- La fusión se hizo antes de lo que fija §10 punto 11 (después de la auditoría y la aprobación). Es decisión tuya; solo hay que dejarla escrita.

**Revisado y sin hallazgo:**
- **Autorización por rol:** cada grupo de rutas lleva su middleware y `ExigirRol` responde 401 o 403.
- **Alcance:** las 7 rutas de historial reproducen la visibilidad de su lectura. DA-18 se aplica igual en `nota`, `nota_descarte` y `lesion_id`.
- **Orden de los errores:** todas las lecturas con parámetro de ruta y los 43 `authorize()` dan el 404 antes que el 422. Los controladores de A6-10 lo comprueban en `VistaParaConvocarController.php:31`, `:56` y `:80`, y en `GraficosController.php:35`.
- **Historial de solo inserción en la base:** las 29 tablas `_historial` se crean con la macro, que agrega el disparador y revoca `UPDATE` y `DELETE`.
- **Borrado físico:** el único `delete()` es sobre la tabla de sesiones.
- **Candados de T06:** todo caso de uso que rechaza bajas toma el candado (`FOR SHARE` en `RepositorioDeJugadoresEloquent.php:64`). Los que no lo toman admiten bajas por decisión (DD-40, DA-12, F1-H4-FIX). Los candados con escritura vacía están dentro de la transacción que escribe. No hay ciclo de interbloqueo: la baja solo escribe `jugadores` y `bajas_jugador`.
- **RNF-09:** los umbrales de cálculo se leen de `parametros_institucionales` y `criterios_aprobacion`.
- **Fase 2:** no se construyó nada; no hay tokens, exportación, árbitros, notificaciones ni subida de archivos.
- **Cumplimiento con el PDF:** cada punto marcado «Fase 1» en `alcance-fases.md` §3 tiene sus rutas. HU-26 queda acotada por DA-123 y DA-125, que son desviaciones documentadas.

## 3. Contraste

### 3.1 A6-01 a A6-19

| A6 | Tema | Estado | Evidencia |
|---|---|---|---|
| 01 | Contador de intentos no atómico (AB-17) | **Corregido** | `IniciarSesion.php:47` cuenta el fallo dentro de `modificarAccesoConCandado`, que bloquea la fila con `lockForUpdate` (`RepositorioDeUsuariosEloquent.php:91`). Tiene las dos pruebas «AB-17». Lo que queda es el riesgo 14 |
| 02 | El 429 de una cuenta bloqueada revela el correo | **Aceptado** (riesgo 2) | Se responde 429 antes de comparar el hash |
| 03 | Sin límite por IP; búsqueda sin límite | **Aceptado** (riesgos 1 y 7) | Ver AS-03 |
| 04 y 05 | Carreras con la baja (no puedo separar los dos IDs sin el informe original) | **Corregido** (AB-20, AB-26, AB-29 y AB-31) | `CandadoDeJugaroresPlantel` frente al `FOR UPDATE` de la baja (`RepositorioDeJugadoresEloquent.php:135`). Pruebas: AB-20 (1), AB-26 (5), AB-29 (5) y AB-31 (4) |
| 06 | Borrar un catálogo compartido | **Aceptado** (riesgo 10), con alcance mayor | AS-02 |
| 07 | Tablas con `eliminado_en` sin `_historial` | **Aceptado** (riesgo 9) | Son exactamente las 8 tablas que nombra la conciliación |
| 08 | Seeders sin historial | **Aceptado** (riesgo 9) | También aplica a `VolumenSeeder` |
| 09 | Alcance comprobado en `authorize()` | **Sigue abierto, sin destino** | AS-04 |
| 10 | 404 antes de 422 en cuatro lecturas | **Corregido** (`30fea88`) | Controladores citados en §2; las cuatro pruebas «RNF-01 (A6-10)» |
| 11 | Búsqueda por matrícula sin alcance | **Aceptado** (riesgo 7) | — |
| 12 | Autoconcesión | **Aceptado** (riesgo 8) | — |
| 13 | Periodos que se solapan | **Aceptado** (riesgo 11) | — |
| 14 | DA-20, sección 5 | **Evaluado y sin cambio** (§12; orden del 23/11, punto 13) | — |
| 15 | DD-35 | **Evaluado y sin cambio** | — |
| 16 | Usuarios de demostración fuera de `local` y `testing` | **Corregido** (`97c7628`) | `DatabaseSeeder.php:25` y tres pruebas. El patrón reaparece en `VolumenSeeder` (AS-01) |
| 17 | `--contrasena=` en la consola | **Aceptado** (riesgo 12) | — |
| 18 | Cambio de contraseña sin límite de intentos | **Aceptado** (riesgo 13) | — |
| 19 | `convenciones-api.md` §2 | **Evaluado y sin cambio** | — |

### 3.2 Los 15 riesgos

| # | ¿Fiel? | Nota |
|---|---|---|
| 1 | **Alcance real mayor** | Ninguna ruta tiene límite de tasa (AS-03) |
| 2 | Fiel | La referencia al `UPDATE` de `guardarAcceso` quedó vieja. Desde T06, un fallo abre una transacción, bloquea la fila, la relee y la actualiza; la diferencia de tiempo sigue ahí y probablemente es mayor (inferido, no medido) |
| 3 | Fiel | La lista de páginas está fija en `IniciarSesionSinGuardarAnonimas.php:21`. No lo comprobé en ejecución |
| 4 | Fiel, y el alcance real es menor | Solo el docente dueño captura (DD-50) y el historial solo entrega sus propias materias, así que en la práctica el autor que se ve es el propio lector o nulo (inferido) |
| 5 | Fiel | — |
| 6 | Fiel | `ConsultaDeVistaParaConvocarSql.php:292` |
| 7 | Fiel | `BusquedaDeJugadorPorMatricula.php:19`. La ruta (`api.php:55`) está fuera de los grupos de rol |
| 8 | Fiel | Junto con el 7, cualquier entrenador puede tomar a cualquier jugador |
| 9 | Fiel | Las 8 tablas coinciden |
| 10 | **Alcance real mayor** | AS-02 |
| 11 | Fiel | No lo comprobé en ejecución |
| 12 | Fiel | `CrearUsuarioComando.php:11`; si se omite la opción, pide la contraseña con `secret()` |
| 13 | Fiel | `CambiarContrasena.php:31`. Sí cierra las demás sesiones |
| 14 | Fiel | `IniciarSesion.php:58-59` guarda el acceso correcto sin bloquear la fila |
| 15 | Fiel | Los únicos disparadores son los de historial y el de `alertas` |

## 4. Puntos 1 a 8 de §10

| # | Resultado | Evidencia |
|---|---|---|
| 1 | **Cumplido** | Mi `make verificar` en `6b275c7` dio código 0 (§1). El CI de `6b275c7` pasó (corrida 46018050460, que ejecuta `verificar` y `mutacion`). Mutación: 999 de 999 mutantes muertos, MSI 100 % |
| 2 | **Cumplido** | `trazabilidad.md:40`, `:66` y `:83` |
| 3 | **Cumplido** | Las 106 rutas de `api.php` están en OpenAPI. Están las 7 rutas de historial y las 4 descripciones de orden (`openapi.yaml:4102`, `:6189`, `:6238` y `:6545`). Hay tres pruebas de contrato |
| 4 | **Cumplido**, según los logs; no lo repetí porque era solo lectura | `rollback`: de `Ran=76` a `Ran=0`, código 0. `migrar`: `Pending=0`. Todo en `51ad9c6`, con el mismo código que la punta |
| 5 | **Cumplido** | Cada fila de §7.1 y §7.2 tiene su prueba con el número de fila. La fila 11 se cubre en las siete rutas con la paridad de T05, donde el usuario E4 corresponde al E3 de §7.1 |
| 6 | **Cumplido**, según el log | Desde `HUMO H0 OK` hasta `HUMO H7 OK: 9 pasos`, código 0, en `51ad9c6` |
| 7 | **Cumplido, salvo** «revisión de seguridad sin hallazgos abiertos» | Siguen abiertos AS-01 a AS-05 |
| 8 | **Cumplido** | Registro §12 (valores de fábrica, todos pendientes), filas AB marcadas «Atendida por F1-H7-T06», y DA-157 a DA-161 en las líneas 404 a 408 |

## 5. Veredicto

**Sí hay hallazgos abiertos que no están aceptados, y bloquean la etiqueta `f1-h7`:**

1. **AS-01 (media):** `VolumenSeeder` sin guarda de entorno. Se cierra con una guarda de una línea y su prueba, o aceptándolo por escrito.
2. **AS-02 (media):** el riesgo 10 no dice que apaga las alertas del MVP en todos los equipos. Se cierra ampliando el texto antes de firmar.
3. **AS-03 (baja):** el riesgo 1 no dice que ninguna ruta tiene límite de tasa. Se cierra con texto.
4. **AS-04 (baja):** A6-09 no tiene destino. Se cierra con texto.
5. **AS-05 (baja):** el reporte de cierre está desactualizado. Se cierra con texto.

No hay hallazgos altos. Las correcciones de T06 y T06b, y la seguridad de HU-26, se sostienen con lo que revisé y con las pruebas.

Si te sirve, publico esta auditoría como una página privada para archivarla con la compuerta.

---

## Anexo: verificación del auditor del 03/12/2026 sobre `2ee1359`

Texto del auditor, sin cambios. Es la única verificación posterior a la auditoría; el responsable indicó anexar solo esta (03/12/2026).

# Verificación de AS-01 a AS-05 sobre `main` en `2ee1359`

AS-01 a AS-05 quedaron cerrados. Al verificarlos encontré **dos hallazgos nuevos que no están aceptados**, AS-06 y AS-07. Los dos se cierran con texto.

Trabajé solo en lectura: `git show` y `git diff` sobre el commit, y `gh run list` para el CI. No modifiqué archivos ni corrí `make`.

## 1. AS-01 a AS-05

| Hallazgo | Estado | Evidencia |
|---|---|---|
| **AS-01** `VolumenSeeder` sin guarda de entorno | **Cerrado** | `VolumenSeeder.php:74`: lanza `RuntimeException` si `APP_ENV` no es `testing`, antes de escribir nada (ni siquiera los catálogos). El mensaje está en `lang/es`. Prueba «AS-01: con APP_ENV=staging, VolumenSeeder no siembra» (`CapacidadTest.php:89`): comprueba la excepción y que `usuarios`, `equipos`, `jugadores` y `roles` quedan en 0. Que no sea idempotente quedó anotado como «fuera de alcance» en `f1-h7-t09b.md` §6. Mi criterio de cierre era solo la guarda con su prueba, así que no lo cuento como abierto |
| **AS-02** Riesgo 10 incompleto | **Cerrado** para el borrado (ver AS-06) | Se borra con `EliminarPeriodo.php:26` y `EliminarTemporada.php:29`, que responden 409 si el registro es el vigente. Usan la misma definición que las alertas: `PeriodoVigente` y `TemporadaDeFecha` con el día de negocio. `FormatoDeError` los convierte en 409, los mensajes están en `lang/es/errores.php` y OpenAPI documenta los dos 409. Hay seis pruebas «AS-02»: `PeriodosEscolaresTest.php:245` y `:258`, `CatalogosTest.php:332` y `:345`, y una de contrato en cada archivo de contrato. El texto del riesgo 10 está ampliado en `f1-h7.md:425-428` y en la fila 10 del reporte (línea 102), y dice lo que queda: se puede borrar un periodo o una temporada que aún no empieza |
| **AS-03** Riesgo 1 sin «ninguna ruta» | **Cerrado** | `f1-h7.md:414` y fila 1 del reporte (línea 93): «Ninguna ruta tiene límite de tasa», con estatus, gráficos y vista para convocar |
| **AS-04** A6-09 sin destino | **Cerrado** | Está en «Evaluados y sin cambio» de la especificación (`f1-h7.md:435`) y del reporte (línea 114) |
| **AS-05** Reporte de cierre desactualizado | **Cerrado** en lo que señalé (ver AS-07) | El encabezado se corrigió (línea 3) y el párrafo «Fusiones antes de la auditoría» quedó registrado (línea 13). El punto 1 cita los CI de `e03e520` y `6b275c7`, y §3 da las fusiones de #43 y #44 con hora y corrida |

## 2. Las cinco pruebas que T09b adaptó

Ninguno de los archivos de prueba tocados tiene líneas borradas: solo se agregaron líneas. Ninguna aserción se quitó ni se cambió.

| Prueba | Cambio | ¿Mide lo mismo? |
|---|---|---|
| «DD-45: un periodo eliminado no puede ser el vigente» (`PeriodosEscolaresTest.php:148`) | Borra P1 con el reloj en 2026-01-05, antes de que empiece, y lo devuelve a 2026-03-10 | Sí. Afirma `toBeNull()` en el mismo instante que antes |
| «HU-06 (§7.3 fila 8)» (`MateriasTest.php`) | Fija el reloj en 2026-07-15 antes de borrar el periodo | Sí. Las cuatro aserciones que siguen no dependen de la fecha |
| «DD-07: una temporada eliminada no cuenta para el cruce» (`CatalogosTest.php:105`) | Borra T1 con el reloj en 2026-07-15, antes de que empiece | Sí. El cruce se prueba con fechas fijas |
| Contrato de periodos escolares (`ContratoDeAcademicoTest.php`) | Reloj en 2026-07-15 | Sí. Valida las mismas respuestas |
| Contrato de catálogos de Competencia (`ContratoDeCompetenciaTest.php`) | Reloj fijo en `beforeEach`, que aplica a las tres pruebas del archivo | Sí. Las dos pruebas que ya existían validan las mismas rutas y respuestas |

## 3. Laravel 13.43.0 (#46)

- **El commit:** `2e2791a` (padre `6b275c7`) y su fusión `2179d90` cambian un solo archivo, `backend/composer.lock`: 7 líneas agregadas y 6 quitadas.
- **El contenido del cambio:** solo `laravel/framework`, de v13.42.0 a v13.43.0. Cambian su referencia, su URL, sus fechas y un conflicto nuevo con `laravel/horizon <5.47.0`.
- **`composer.json`:** no cambia.
- **Después de #46:** el lock de `2ee1359` es idéntico al de #46; actualizar T09b con `main` no le agregó nada.
- **CI en verde:** en `2e2791a` (PR), en `2179d90` (`main`) y en `2ee1359` (`main`, corrida 47158241031).

## 4. Veredicto

**Sí quedan dos hallazgos nuevos que no están aceptados**, y los dos se cierran con texto:

| ID | Severidad | Archivo:línea | Observado o inferido | Descripción | Corrección |
|---|---|---|---|---|---|
| AS-06 | Media | `CrearPeriodo.php:23-34`; `RepositorioDePeriodosEloquent.php:104`; `RecalcularAlertaAcademicaDeJugador.php:30` | El código lo observé; el cierre de las alertas lo infiero (no lo ejecuté) | **Hay un rodeo de AS-02 por el lado de crear.** Ver el detalle debajo de la tabla | Ampliar el texto del riesgo 11. Impedir el solape sería un cambio de regla y necesita una decisión |
| AS-07 | Baja | `f1-h7-reporte.md:9`, `:40`, `:68`, y §3 | Observado | **El reporte de cierre está desactualizado otra vez, ahora por #45 y #46.** Ver el detalle debajo de la tabla | Actualizar el encabezado, §2 punto 1 y §3 |

**Detalle de AS-06: rodeo por el lado de crear.**
- **Qué pasa.**
  - `CrearPeriodo` no impide que un periodo se solape con otro.
  - DD-45 toma como vigente el periodo de `fecha_inicio` más reciente.
  - Por eso, cualquier docente que cree un periodo que contenga hoy y empiece después que el vigente lo convierte en el vigente para todos.
- **Consecuencia.**
  - La alerta académica (RN-21) se calcula sobre ese periodo nuevo, que no tiene calificaciones, y se cierra en todos los equipos.
  - Después, el periodo anterior se puede borrar, porque ya no es el vigente.
- **Qué falta en el texto.** El riesgo 11 solo dice que «DD-45 y DA-89 pueden elegir periodos distintos».
- **La temporada no tiene este rodeo:** DD-07 impide que se solape.

**Detalle de AS-07: reporte de cierre desactualizado otra vez.**
- El encabezado dice «Punto 1 abierto de nuevo» porque `composer audit` falla. §2 punto 1 dice lo mismo.
- Ya no es así: #46 corrigió el aviso y el CI de `2ee1359` pasó.
- La fila de T09b en §3 dice «Su PR / Sin fusionar», pero ya se fusionó con #45.
- #46 no aparece en §3.

**Hash verificado:** `2ee1359c2a8a37a7a7a20f60fdd094ff94f30a15`
