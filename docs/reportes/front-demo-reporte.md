# FRONT-DEMO: datos de demostración

Rama `frontend/blade-niceadmin`, commit `b559b4c` (04/12/2026, 19:09), sobre `37d0ab8` (FRONT-PULIDO).
- **Orden:** del responsable, del 04/12/2026: datos para grabar la demostración en el entorno `gestordep-front`.
- **Este reporte:** faltaba (FRONT-AUDITORIA, AF-09). Lo escribo el 05/12/2026 por la orden del responsable del 05/12/2026, 10:58. No copia el reporte que se entregó en el chat el 04/12/2026, porque ese texto no está en el repositorio. Se arma con lo que sí está:
  - el commit `b559b4c` y su mensaje;
  - `scripts/demo/LEEME.md`;
  - los dos logs de `docs/reportes/logs/front-demo/`;
  - las cinco capturas de `docs/reportes/capturas/front-demo/`.
- **Entorno:** proyecto Docker `gestordep-front`, con la web en `http://127.0.0.1:8001`.

## Resumen

- **Qué se creó:** la «Academia Deportiva Halcones del Valle»:
  - dos equipos (Sub-15 y Sub-17) con 16 jugadores cada uno;
  - cuatro cuentas, dos entrenadores y dos docentes, con correos `@halcones.test`;
  - cinco escenarios preparados: riesgo académico, acumulación de tarjetas, riesgo de baja deportiva, lesionado y dado de baja.
- **Cómo:** `scripts/demo/reiniciar.sh` reconstruye la base con `make fresh` y corre `scripts/demo/datos-demo.php`:
  - las cuentas, con `php artisan usuarios:crear`;
  - todo lo demás, por la API, con la sesión de cada cuenta. El guion nunca escribe en la base.
- **Comprobación:** la fase `comprobar` revisa los cinco escenarios por la API y termina con error si alguno no quedó como se espera. La corrida final terminó con código 0.
- **`make verificar`:** código 0, con 2582 pruebas y sin avisos de seguridad.
- **Worker y scheduler:** el guion los deja encendidos. Contradecía DAF-01 (AF-09). El 05/12/2026 el responsable decidió dejarlos así, y DAF-01 ya lo dice.

## Archivos

**Creados en `b559b4c`**
- `scripts/demo/reiniciar.sh`:
  - se niega a correr si el proyecto de Docker Compose no es `gestordep-front`, o si `app` no está corriendo;
  - detiene el worker y el scheduler y corre `make fresh`;
  - crea los datos con el worker apagado;
  - recrea y enciende el worker y el scheduler, que quedan encendidos;
  - recalcula las alertas y comprueba los escenarios.
- `scripts/demo/datos-demo.php`: las fases `crear` y `comprobar`.
- `scripts/demo/LEEME.md`: cómo reiniciar, las cuentas y su contraseña de desarrollo, qué se crea y dónde se ve cada escenario.
- `docs/reportes/logs/front-demo/front-demo-reiniciar.log` y `front-demo-verificar.log`.
- `docs/reportes/capturas/front-demo/`: cinco capturas (ver «Capturas»).

**Después de `b559b4c`**
- `e0edd20` (FRONT-AUDITORIA, AF-08): `datos-demo.php` tiene su propia guardia. Si la base (`db`) no es el contenedor `gestordep-front-db-1`, se detiene antes de crear nada. `LEEME.md` lo menciona.
- Este reporte y la actualización de DAF-01 en `front-plan-rebanadas.md` (AF-09).

## Por qué el worker se enciende después de crear los datos

Una alerta abierta conserva la causa con que se activó (DA-87). Con el worker encendido desde el principio, la alerta académica se abriría con la primera materia reprobada, y su causa no mostraría las demás. Por eso:
- `crear` corre con el worker apagado;
- después se encienden el worker y el scheduler;
- `comprobar` espera a que la cola quede vacía, corre `alertas:recalcular` y revisa los escenarios.

## Escenarios comprobados

Del final de `front-demo-reiniciar.log`. La semilla es fija: cada reinicio produce los mismos jugadores.

| Escenario | Jugador | Equipo |
|---|---|---|
| Riesgo académico (`riesgo_baja_academica`) | Mendoza Fuentes, Uriel (`HV-2026-026`) | Sub-17 |
| Acumulación de tarjetas: 3 amarillas (`acumulacion_sanciones_deportivas` y `riesgo_baja_deportiva`) | Contreras Acosta, Daniel (`HV-2026-020`) | Sub-17 |
| Riesgo de baja deportiva por desempeño (`riesgo_baja_deportiva`) | Lara Chávez, Gael (`HV-2026-029`) | Sub-17 |
| Lesionado (estado oficial `lesionado`) | Salazar Luna, Rafael (`HV-2026-009`) | Sub-15 |
| Dado de baja | Reyes Medina, Sebastián (`HV-2026-005`) | Sub-15 |

**Resumen impreso por el guion:** 2 equipos, 32 jugadores, 6 materias, 20 entrenamientos realizados y 4 programados, 6 partidos jugados y 2 próximos.

**El dado de baja** no sale en el estatus (RN-23). Por decisión del responsable, se comprueba en su ficha y en la búsqueda por matrícula.

## Corridas

| Corrida | Log | Resultado |
|---|---|---|
| `bash scripts/demo/reiniciar.sh` | `docs/reportes/logs/front-demo/front-demo-reiniciar.log` | Código 0, de 00:49:59 a 00:56:06 UTC del 05/12/2026 (18:49 a 18:56 del 04/12/2026 en Ciudad de México) |
| `make verificar` | `docs/reportes/logs/front-demo/front-demo-verificar.log` | Código 0, de 01:01:25 a 01:08:30 UTC. 2582 pruebas (20 789 aserciones), cobertura total de 99.6 % y sin avisos de seguridad |

Los dos logs no abren con el commit base, porque son anteriores a esa costumbre. El commit es `b559b4c`.

## Pruebas

- **En `b559b4c`:** ninguna prueba automatizada nueva. La comprobación de los datos es la fase `comprobar`, que revisa los cinco escenarios por la API.
- **Después:** FRONT-AUDITORIA AF-08 revisa que `datos-demo.php` llame a su guardia antes de todo (`AuditoriaWebTest`).

## Capturas

En `docs/reportes/capturas/front-demo/`:
1. `demo-01-estatus-entrenador-sub17.png`: estatus de Arturo Méndez, primera página (15 de 16). Muestra los tres escenarios de la Sub-17: Contreras Acosta con las dos alertas de tarjetas, Lara Chávez con riesgo de baja deportiva y Mendoza Fuentes con riesgo de baja académica.
2. `demo-02-estatus-entrenadora-sub15.png`: estatus de Gabriela Ríos (Sub-15). Salazar Luna aparece «Lesionado · regreso estimado 2026-12-19», y la lista tiene 15 jugadores, porque el dado de baja no sale.
3. `demo-03-ficha-dado-de-baja.png`: ficha del jugador dado de baja.
4. `demo-04-busqueda-dado-de-baja.png`: búsqueda por matrícula del dado de baja.
5. `demo-05-estatus-docente-alerta-academica.png`: estatus de Laura Domínguez, filtrado por «Riesgo de baja académica». Muestra a Mendoza Fuentes con sus tres materias reprobadas.

## Lo que no se hizo

- **Pruebas automatizadas del guion completo:** el guion borra la base del entorno con `make fresh`. No se corre en la suite.
- **Guardia en `datos-demo.php`:** no estaba en `b559b4c`; la agregó `e0edd20` (AF-08).

## Desviaciones

- **Worker y scheduler encendidos:** contradecía DAF-01, que los tenía apagados. Lo resolvió la decisión del responsable del 05/12/2026 (AF-09).

## Dudas

- **El override local sigue diciendo «apagados»:** `docker-compose.override.yml`, que no se versiona, pone el worker y el scheduler en el perfil `apagado`, con el comentario «apagados por orden del responsable (24/11/2026)». No impide que `reiniciar.sh` los encienda, porque los nombra. Pero ahora contradice DAF-01, y no lo cambié porque la orden no lo nombra. ¿Quito el perfil y el comentario?
