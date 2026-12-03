# F1-H7: decisiones del agente

Son decisiones que el agente tomó durante H7 y que no estaban escritas en la especificación ni en el registro. Se anotan aquí para que el responsable las confirme o las cambie. Ninguna cambia un requisito, una regla ni un valor de fábrica.

La numeración empieza en DA-134 (orden del responsable del 23/11/2026 a las 13:52). DA-123 a DA-133 están en `docs/decisiones/registro-decisiones.md`, sección 11. Antes del 23/11/2026, H7 no tenía decisiones del agente aparte de esas: este archivo, que `docs/hitos/f1-h7.md` §0 cita, no existía hasta ahora.

## Actividad 1.1: especificación v0.6 (PR #35)

| # | Decisión | Por qué | Dónde está |
|---|---|---|---|
| DA-134 | §12 conserva los riesgos aceptados que ya listaba la v0.5 (autor visible por D-3, `TipoDePrueba.codigo` como `enum` cerrado y la fórmula de DD-51 duplicada) y les suma los del 23/11/2026 | La orden enumera los riesgos del cierre, pero no dice que se quiten los que ya estaban aceptados. Quitarlos cambiaría decisiones del responsable | `docs/hitos/f1-h7.md` v0.6, §12 |
| DA-135 | En §12, los riesgos D1, D2 y D3 del informe de conciliación se describen por su contenido, con sus IDs de la auditoría (A6-11, A6-12, A6-07 y A6-08), y no como «D1», «D2» y «D3» | En `docs/hitos/f1-h7.md` §3.1, D-1 a D-3 ya nombran otras decisiones (rutas, campos sensibles y autor) | `docs/hitos/f1-h7.md` v0.6, §12 |
| DA-136 | Las pruebas de RN-13 de T06b se ciñen a la visibilidad de §5.3, sin reglas nuevas, e incluyen un usuario con los dos roles que da clase a F sin entrenarlo | RN-13 es «[Decisión por defecto]» y §5.3 ya fija qué ve cada perfil. El usuario con los dos roles cubre el hueco que dejó la mutación 3.05 (`docs/reportes/f1-h7-t05.md`, «Fuera de alcance») | `docs/hitos/f1-h7.md` v0.6, §8 (T06b) |
| DA-137 | T06b lleva «Lote B» y T06c «antes de T09» en sus títulos de §8. No se tocaron la tabla de lotes de §0 ni el objetivo de §1, que no menciona AB-31 | La orden limitaba los cambios de §0 a los commits y no incluía §1. Quedan para que el responsable los revise | `docs/hitos/f1-h7.md` v0.6, §8; PR #35 |

## Actividad 1.2: T06c (PR #36)

| # | Decisión | Por qué | Dónde está |
|---|---|---|---|
| DA-138 | El arreglo de `make levantar` es `export BUILDX_BAKE_ENTITLEMENTS_FS := 0` en el `Makefile`. No se cambian `docker-compose.yml` ni las políticas de reinicio | La causa es que bake compara con distinción de mayúsculas la unidad del contexto (`c:`) y la del Dockerfile (`C:`). Compose no ofrece una opción para conceder el permiso, y esta variable es la vía que el propio bake indica. Funciona con cualquier intérprete de las recetas. Quitar `--build` dejaría de reconstruir la imagen. La política de reinicio no es imprescindible para `make levantar` | `Makefile`; `docs/reportes/f1-h7-t06c.md` §2 |

## Actividad 1.3: plan formal de T06

| # | Decisión | Por qué | Dónde está |
|---|---|---|---|
| DA-139 | Un solo puerto, `CandadoDeJugadores`, en `src/Compartido/Aplicacion/`, con un método que sirve para uno o varios jugadores. Lo implementa Plantel, y la consulta `FOR SHARE` vive en `RepositorioDeJugadoresEloquent` | Es lo que aprobó S3: un puerto para todas las capturas. Los lotes (asistencias de entrenamiento y alineación) necesitan bloquear varios jugadores. Ese repositorio ya está en la lista cerrada del detector de RNF-01 y ya bloquea en la baja; una clase nueva obligaría a ampliar la lista | `docs/reportes/f1-h7-plan-t06.md` §3 |
| DA-140 | El predicado del candado es `eliminado_en is null and estatus_deportivo <> 'baja'` | Es el mismo de `AlcanceDeJugadoresSql`, así que la comprobación rápida y la del candado no pueden discrepar. La baja cambia los dos estatus a la vez | Plan §3 |
| DA-141 | Cada caso de uso conserva su comprobación rápida y su excepción. El puerto recibe una función que construye la excepción a partir de los jugadores inactivos | No cambia ningún código ni texto de error, ni OpenAPI, ni `lang/es` | Plan §3 |
| DA-142 | AB-17 se corrige bloqueando la fila del usuario con `FOR UPDATE`, solo en el camino del fallo, y la regla de reinicio y bloqueo se queda en `Usuario`. No se usa un incremento atómico en SQL | El incremento en SQL obligaría a duplicar en SQL la regla del dominio. La comparación del hash queda fuera del candado. El acceso correcto no cambia: su carrera residual es un riesgo aceptado | Plan §4.1 |
| DA-143 | AB-21: los instantes de `usuarios` (`actualizado_en` al cambiar la contraseña, `creado_en` y `actualizado_en` al crear, y `bloqueado_hasta`) salen de `Reloj`, truncados a segundos | Es lo que hace el resto de las tablas desde `F1-H1-FIX` (PT-04) | Plan §4.2 |
| DA-144 | Quedan fuera del candado `CambiarPosicionDeJugador` y la actualización del expediente (DD-40); `DarDeAlta`, `DescartarAviso` y `CorregirLesion` (DA-12 de H5); la corrección de rendimiento y `FijarUmbral`, que no excluyen las bajas (DA-12 de H4); `CorregirAsistencia` de Competencia; y `ProgramarEntrenamiento` y `ModificarEntrenamiento`, que solo listan jugadores | Esas operaciones se permiten con el jugador en baja o no escriben un registro del jugador, así que no hay carrera que corregir | Plan §10 |
| DA-145 | El ayudante de concurrencia lanza un proceso aparte con PDO. Ese proceso sostiene la transacción de «la otra petición», espera a ver una sesión bloqueada por él (`pg_blocking_pids`, máximo 3 s) y confirma. Cada prueba exige `hubo_espera` | Reproduce cada carrera de forma determinista sin depender de tiempos. Usa `Illuminate\Support\Facades\Process`, que ya está en `laravel/framework` | Plan §5 |
| DA-146 | `DefinirAlineacion` bloquea solo a los jugadores a los que la alineación da un rol | Quitar el rol a un convocado no crea un registro de un jugador en baja | Plan §3 |
| DA-147 | Las pruebas de concurrencia van en `tests/Feature/Seguridad/` (`AccesoConcurrenteTest.php` y `BajaConcurrenteTest.php`), y las de AB-21 en `tests/Feature/Identidad/RelojDeUsuariosTest.php` | Es donde están las pruebas de seguridad de H7 (T05) y las de Identidad | Plan §7 |

## Corrección de T06 (orden del 24/11/2026, 09:31)

| # | Decisión | Por qué | Dónde está |
|---|---|---|---|
| DA-148 | Donde el caso de uso ya abre su `Transaccion` (`ConfirmarAviso`, `CambiarEstado`, `RegistrarMedicion`, `RegistrarPrueba` y `CapturarRendimiento`), el puerto se llama como guarda con una escritura vacía, justo después de la comprobación rápida de la baja, y no envuelve el resto del caso de uso | El puerto abre un punto de guardado; al liberarse, PostgreSQL conserva el candado hasta que termina la transacción externa. Así el cambio es mínimo y el orden de los errores no cambia (DA-33, DA-38, DA-58 y DA-11 de H4) | Esos cinco casos de uso |
| DA-149 | El puerto acepta una lista vacía de jugadores: no bloquea nada y ejecuta la escritura en la transacción. Corrige la anotación `non-empty-list` de DA-139 | Una alineación sin jugadores (todos quedan sin rol) o un lote vacío no deben exigir un caso aparte; con `whereIn` vacío la consulta no devuelve filas y no hay inactivos | `src/Compartido/Aplicacion/CandadoDeJugadores.php`; `RepositorioDeJugadores::bloquearActivos` |
| DA-150 | En la asistencia de entrenamiento, un jugador que queda en baja durante la captura responde el mismo 422 `jugador_no_pertenece_al_equipo` que hoy, en el campo `registros.N.jugador_id` del primer registro afectado | Es la respuesta que ya da la captura con un jugador en baja (§7.3 fila 5 de H3). Los inactivos que devuelve el puerto vienen en el orden de la lista, así que el primero es el primer registro afectado | `src/Competencia/Aplicacion/RegistrarAsistencias.php` |

## T06b (PR #39, orden del 24/11/2026, 09:31)

| # | Decisión | Por qué | Dónde está |
|---|---|---|---|
| DA-151 | Ante el cambio de digest de `composer:2`, el entorno se levanta con los pasos de `make levantar` pero sin `--build`, sobre la imagen ya construida (`9ed434f7b27a`, la misma de T06) | Si la construcción terminaba, la versión de Composer cambiaría a mitad de la tarea y las corridas de T06b no serían comparables con las de T06. Un cambio de herramienta no pedido no debe entrar a mitad de una tarea | `docs/reportes/f1-h7-t06b.md` §6 y §8 |
| DA-152 | La prueba de c2 de los estados se retiró del commit, con su log de falla, en lugar de marcarla como omitida o de corregir `src/Salud/**`. **Superada** por la orden del responsable del 25/11/2026, 10:08 (opción a): la prueba vuelve y `RepositorioDeEstadosSql::vigentes()` excluye el borrado lógico (`0402f07`; logs `f1-h7-t06b-c2-estado-sin-filtro.log` y `f1-h7-t06b-c2-estado-con-filtro.log`) | La corrección estaba fuera de las rutas permitidas de T06b; una prueba omitida o debilitada iría contra la regla del encargo | `docs/reportes/f1-h7-t06b.md` §4 y §8 |

## T07 (PR #40, orden del 24/11/2026, 09:31)

| # | Decisión | Por qué | Dónde está |
|---|---|---|---|
| DA-153 | La nota de `docs/arquitectura.md` §4.1 no sube la versión del documento (1.5.7) ni agrega fila en §14 | La ruta permitida de T07 es «§4.1 (solo una nota)»; el encabezado y §14 quedan fuera. Propuesta: que T09, o una tarea DOC, suba a 1.5.8 con la fila «§4.1: nota que distingue `CalculoDeDesempeno` de `CalculadorDeDesempeno` (T07)» | `docs/reportes/f1-h7-t07.md` §5 y §7 |

## T06c, reinicio e `init` (PR #41, orden del 25/11/2026, 10:08)

| # | Decisión | Por qué | Dónde está |
|---|---|---|---|
| DA-154 | T06c (reinicio e `init`) no corre `make verificar`; la comprobación es la secuencia de `make bajar` y `make levantar` y el CI del PR | La orden pide esa secuencia y prohíbe `make verificar` mientras el agente del front corre el suyo, y su pila estaba arriba. El cambio no toca código. El responsable aceptó el 143 el 26/11/2026 a las 22:38 y dejó `pcntl` y la versión fija de `composer:2` como deuda posterior a H7 | `docs/reportes/f1-h7-t06c.md` §8.3, §8.4 y §8.6 |

## T08, capacidad (orden del 26/11/2026, 22:38)

| # | Decisión | Por qué | Dónde está |
|---|---|---|---|
| DA-155 | «Pasando por los candados de T06» se lee así: las escrituras por jugador de `VolumenSeeder` (membresía, inscripción, calificación, medición, aviso, convocatoria, asistencia a entrenamiento y rendimiento) usan los casos de uso que toman `CandadoDeJugadores`. Los catálogos y las entidades base (usuarios, equipos, jugadores, periodo, materias, partidos y entrenamientos) se insertan directo, como en los demás seeders | Es la forma de que la prueba de volumen ejercite los candados sin crear rutas ni casos de uso. La mutación 9.01 (el candado rechaza a todos) mata la prueba | `backend/database/seeders/VolumenSeeder.php`; `docs/reportes/f1-h7-t08.md` §2 y §3 |
| DA-156 | Cada una de las dos pruebas de capacidad siembra su propio volumen, aunque cueste el doble de tiempo | Así ninguna depende del orden ni de los datos que dejó la otra, como el resto de la suite. El costo está medido en el reporte | `backend/tests/Feature/Volumen/CapacidadTest.php`; `docs/reportes/f1-h7-t08.md` §4 |

## T09, cierre (orden del 26/11/2026, 22:38)

| # | Decisión | Por qué | Dónde está |
|---|---|---|---|
| DA-162 | Las cinco decisiones de `docs/hitos/f1-h7.md` §3.3 se registran como DA-157 a DA-161, no «a continuación de DA-124» | DA-125 a DA-133 ya están en el registro y DA-134 a DA-156 en este archivo. Repetir un número crearía otro caso como el DA-20 duplicado | `docs/decisiones/registro-decisiones.md` §11 |
| DA-163 | La tabla de valores de fábrica registra AB-28 con sus dos usos, la pregunta del aviso reportado por el jugador y los rangos de condición física, sin renumerar | La sección 2 del registro define AB-28 como la pregunta. `docs/arquitectura.md`, DA-85 y P-12 lo usan para los rangos. Darles un identificador nuevo no le toca al agente | `docs/decisiones/registro-decisiones.md` §12 |

## T09b, hallazgos de la auditoría de sistema (orden del 03/12/2026)

| # | Decisión | Por qué | Dónde está |
|---|---|---|---|
| DA-165 | La auditoría se guarda a partir del original en markdown de la sesión que la hizo, no del texto pegado en la orden. Se omite la línea inicial «Escrito para», que era del mensaje y no del documento | Es el mismo texto: las 2102 palabras del texto pegado están en el original, en el mismo orden. Al pegarlo se perdieron solo el formato de las tablas y 9 marcas (números de sección y de lista, y dos `#` de encabezado de tabla). Guardar el texto pegado habría dejado las tablas ilegibles | `docs/reportes/f1-h7-auditoria-sistema.md` |
| DA-166 | Fuera de `testing`, `VolumenSeeder` lanza `RuntimeException` con un mensaje de `lang/es`, antes de sembrar nada, incluidos los catálogos. No termina en silencio | Igual que `UsuariosDemoSeeder` en producción. Un `db:seed --class=VolumenSeeder` en `staging` termina con un error visible, en vez de «DONE» sin datos. La guarda es solo `testing`, como aprobó el responsable: ninguna prueba lo corre en `local` | `backend/database/seeders/VolumenSeeder.php`; `backend/lang/es/identidad.php` |
| DA-167 | Las excepciones se llaman `PeriodoVigenteNoEliminable` y `TemporadaVigenteNoEliminable`. Un id inexistente o ya eliminado sigue respondiendo 404: nunca es el vigente, así que la comprobación del 409 no lo cambia | `PeriodoVigente` ya es el nombre del servicio de DD-45 que la comprobación usa | `backend/src/Academico/Aplicacion/`, `backend/src/Competencia/Aplicacion/` |
| DA-168 | Cinco pruebas existentes se adaptan fijando el reloj, para que el registro que borran no sea el vigente. Ninguna pierde aserciones. Cuatro fallaban con AS-02: «DD-45: un periodo eliminado no puede ser el vigente», «HU-06 (§7.3 fila 8)», «DD-07: una temporada eliminada no cuenta para el cruce» y el contrato de periodos escolares. La quinta es el contrato de catálogos de Competencia: usaba el reloj real y su temporada de 2027 sería la vigente desde el 1/1/2027 | La fila 8 de `docs/hitos/f1-h2.md` §7.3 solo habla de la asignatura; el borrado del periodo lo agregó la prueba. DD-45 y DD-07 siguen probando lo mismo: un periodo o una temporada borrados no cuentan | Mensaje del commit `d34829e` |
| DA-169 | Donde la auditoría dice más que el resumen de la orden, se sigue la auditoría, como pidió el responsable. **AS-03:** el riesgo 1 nombra las rutas costosas que cita la auditoría. **AS-04:** A6-09 entra en «Evaluados y sin cambio» de §12 y del reporte. **AS-05:** se actualizan el punto 1 de §2, que pide la auditoría, y también los puntos 7, 9, 10 y 11, porque la orden dice «§2». El texto nuevo del riesgo 10 agrega lo que queda: un periodo o una temporada que aún no empieza sí se puede borrar. `docs/hitos/f1-h7.md` pasa a la v0.7, con su fila en §13 | Así el riesgo 10 no vuelve a describir menos de lo que pasa, que es lo que señaló AS-02. Subir la versión evita repetir lo de DA-153 | `docs/hitos/f1-h7.md` §12 y §13; `docs/reportes/f1-h7-reporte.md` |
