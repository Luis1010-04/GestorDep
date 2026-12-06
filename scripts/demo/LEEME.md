# Datos de demostración

Datos para grabar la demostración en el entorno **gestordep-front**: la «Academia Deportiva Halcones del Valle», con dos equipos, cuatro cuentas y siete escenarios preparados: cinco de jugadores, una alineación y una plantilla de evaluación propia. La web es la del entorno; con el override local del front, `http://127.0.0.1:8001`.

**Solo desarrollo:**
- los nombres son ficticios: nombres y apellidos mexicanos comunes combinados al azar;
- las contraseñas son de demostración y no se usan en ningún otro lado.

## Reiniciar los datos

Requisitos:
- el entorno del front levantado (`make levantar`);
- Git Bash. El guion se ubica solo en la raíz del repositorio.

```bash
bash scripts/demo/reiniciar.sh
```

> **Borra todos los datos de gestordep-front.** El guion lee el nombre del proyecto con `docker compose config` y se detiene si no es `gestordep-front`, así que nunca toca el proyecto `gestordep`. `datos-demo.php` tiene además su propia guardia: si se corre a mano y la base (`db`) no es el contenedor `gestordep-front-db-1`, se detiene sin escribir nada.

El guion hace cinco pasos:
1. Detiene el worker y el scheduler.
2. Corre `make fresh`: reconstruye la base con los datos de fábrica (catálogos, parámetros y las cuentas `@example.test`).
3. Corre `scripts/demo/datos-demo.php crear` dentro del contenedor `app`, con el worker apagado:
   - crea las cuatro cuentas con `php artisan usuarios:crear`;
   - crea todo lo demás por la API (`/api/v1`), con la sesión de cada cuenta. Nunca escribe en la base.
4. Recrea y enciende el worker y el scheduler. **Quedan encendidos**, para que las alertas y el resumen académico se recalculen mientras se graba. Para apagarlos: `docker compose stop worker scheduler`.
5. Corre `scripts/demo/datos-demo.php comprobar`:
   - espera a que el worker vacíe la cola;
   - corre `php artisan alertas:recalcular`;
   - comprueba los escenarios por la API. Si algo no quedó como se espera, termina con error y dice qué.

¿Por qué el worker se enciende después de crear los datos? Una alerta abierta conserva la causa con que se activó (DA-87). Con el worker encendido desde el principio, la alerta académica se abriría con la primera materia reprobada, y su causa no mostraría las demás.

Tarda unos 6 minutos y medio: unos 5 en crear los datos (más de 2300 peticiones a la API) y el resto en reconstruir la base, vaciar la cola y comprobar. Al final imprime:
- los escenarios;
- las cuentas;
- la ruta de la ficha del jugador dado de baja. Ningún listado lleva a ella y su identificador cambia en cada reinicio;
- la ruta del partido con la alineación (`/partidos/…`). También se llega desde la pestaña «Partidos» del equipo.

**Fechas.** Se calculan desde el día en que corre el guion (zona America/Mexico_City). Así el periodo y la temporada son los vigentes, los partidos jugados quedan en el pasado y los próximos, en el futuro. Si se graba otro día, conviene reiniciar ese mismo día.

## Cuentas

La contraseña de las cuatro es `halcones-demo-2026`.

| Nombre | Rol | Correo | Qué ve |
|---|---|---|---|
| Arturo Méndez Villalobos | Entrenador | `arturo.mendez@halcones.test` | Halcones del Valle Sub-17: tres escenarios con alerta, la alineación del último partido jugado y su plantilla propia |
| Gabriela Ríos Cervantes | Entrenadora | `gabriela.rios@halcones.test` | Halcones del Valle Sub-15: el lesionado y el dado de baja |
| Laura Domínguez Ibarra | Docente | `laura.dominguez@halcones.test` | Matemáticas II, Física I y Química: los 32 jugadores |
| Héctor Navarro Salgado | Docente | `hector.navarro@halcones.test` | Inglés, Historia de México y Lectura y Redacción: los 32 jugadores |

Cada perfil abre solo sus páginas: si una cuenta docente abre una página del entrenador (por ejemplo, `/plantel/equipos`), o una de entrenador abre una académica, ve la página «No tiene acceso a esta página» con el botón «Volver al panel».

`make fresh` también deja las cuentas de fábrica (`docente@example.test`, `docente2@example.test`, `entrenador1@example.test` y `entrenador2@example.test`, con la contraseña `demo-clave-1234`). No tienen datos.

## Qué se crea

**Plantel**
- Categorías Sub-15 y Sub-17, con un equipo cada una.
- Cada equipo lo crea su entrenador, que queda asignado a él.
- 16 jugadores por equipo: 2 porteros, 5 defensas, 5 medios y 4 delanteros. Las matrículas van de `HV-2026-001` a `HV-2026-032`; las de la Sub-15 son las primeras 16.

**Académico**
- Un periodo vigente (por ejemplo, «Semestre agosto 2026 – enero 2027»).
- Seis asignaturas, cada una con su materia en el periodo:
  - Laura Domínguez: Matemáticas II, Física I y Química;
  - Héctor Navarro: Inglés, Historia de México y Lectura y Redacción.
- Los 32 jugadores inscritos en las seis materias.
- Calificaciones de los parciales 1 y 2. Todavía no hay final.
- Asistencias de una clase por semana en cada materia, durante las últimas seis semanas.
- Criterio de aprobación: el general de fábrica, 7.00.

**Competencia**
- Cuatro lugares, seis rivales, una temporada y un torneo («Liga Juvenil del Valle»).
- Partidos: cada equipo tiene tres jugados (los tres sábados anteriores) y uno próximo (dos sábados después del último jugado). Todos son del torneo.
  - Cada partido jugado tiene convocatoria, resultado y el rendimiento de cada convocado, con las métricas de su posición.
  - El próximo queda programado sin convocatoria, para convocar en vivo.
  - El último partido jugado de la Sub-17 tiene además alineación: los 15 convocados con la posición de su ficha, 11 titulares y 4 suplentes.
- Entrenamientos de las últimas cinco semanas, realizados y con asistencia, y los dos siguientes, programados:
  - Sub-15: martes y jueves;
  - Sub-17: lunes y miércoles.

**Rendimiento**
- La calificación general y las métricas de cada convocado en los partidos jugados (ver «Competencia»).
- El umbral propio del jugador en riesgo de baja deportiva (ver «Escenarios»).
- Una plantilla de evaluación propia de Arturo Méndez: «Competencia Sub-17» (delantero, calificación mínima 6.50, ventana de 3 partidos). Son valores de demostración: ningún jugador la tiene como umbral, así que no cambia ninguna alerta.

**Condición física**
- Para cada jugador, una medición (peso y estatura) y las tres pruebas (velocidad, resistencia y tiempo de prueba) en dos periodos: el día 12 de cada uno de los dos meses anteriores.

## Escenarios

Siete escenarios: cinco de jugadores, la alineación y la plantilla propia. La semilla es fija, así que cada reinicio produce los mismos jugadores y los mismos valores.

| Escenario | Jugador | Matrícula | Posición | Equipo (entrenador) |
|---|---|---|---|---|
| Riesgo académico | Mendoza Fuentes, Uriel | `HV-2026-026` | Medio | Halcones del Valle Sub-17 (Arturo Méndez) |
| Acumulación de tarjetas | Contreras Acosta, Daniel | `HV-2026-020` | Defensa | Halcones del Valle Sub-17 (Arturo Méndez) |
| Riesgo de baja deportiva | Lara Chávez, Gael | `HV-2026-029` | Delantero | Halcones del Valle Sub-17 (Arturo Méndez) |
| Lesionado | Salazar Luna, Rafael | `HV-2026-009` | Medio | Halcones del Valle Sub-15 (Gabriela Ríos) |
| Dado de baja | Reyes Medina, Sebastián | `HV-2026-005` | Defensa | Halcones del Valle Sub-15 (Gabriela Ríos) |
| Alineación | Los 15 convocados del último partido jugado | — | La de su ficha | Halcones del Valle Sub-17 (Arturo Méndez) |
| Plantilla de evaluación propia | Ninguno (no es el umbral de nadie) | — | Delantero | Halcones del Valle Sub-17 (Arturo Méndez) |

**Cómo se preparó cada escenario y dónde se ve**

| Escenario | Cómo se preparó | Dónde se ve |
|---|---|---|
| Riesgo académico | Parciales de 5.0 a 6.4 en Matemáticas II, Física I y Química, reprobadas con el criterio de 7.00; de 7.0 a 7.8 en las otras tres. Más faltas a clase que el resto | Estatus de Arturo Méndez, Laura Domínguez y Héctor Navarro: «Riesgo de baja académica» (promedio 6.68, nivel en riesgo, 3 reprobadas) |
| Acumulación de tarjetas | Una amarilla en cada uno de los tres partidos jugados; el umbral es 3 en la temporada | Estatus de Arturo Méndez: «Acumulación de sanciones deportivas» (3 amarillas) y «Riesgo de baja deportiva» |
| Riesgo de baja deportiva | Calificación general de 5, 4 y 5 en los tres partidos, con umbral propio (6.00, ventana de 3) | Estatus de Arturo Méndez: «Riesgo de baja deportiva» (promedio 4.67, no pasa). También con el botón «Rendimiento» de su fila, en la pestaña «Jugadores» del equipo |
| Lesionado | Salió al minuto 55 del último partido. Aviso de lesión confirmado como lesionado (esguince, tobillo derecho), con regreso estimado 21 días después del partido | Estatus de Gabriela Ríos: «Lesionado · regreso estimado …». En su ficha: Disponibilidad, Avisos de lesión y Lesiones |
| Dado de baja | Jugó los dos primeros partidos. Baja registrada tres días antes del último, con el motivo «La familia se mudó a otra ciudad.» | No sale en el estatus ni en «Mis jugadores» (RN-23). Su ficha (la ruta que imprime el guion) dice «Baja», y la búsqueda por matrícula de «Jugadores» lo encuentra |
| Alineación | En el más reciente de los tres partidos jugados, con el partido todavía programado: los 15 convocados con la posición de su ficha; 11 titulares (1 portero, 4 defensas, 4 medios y 2 delanteros) y 4 suplentes. Después se registró el resultado | Arturo Méndez: «Equipos», Halcones del Valle Sub-17, pestaña «Partidos», el partido jugado más reciente (o la ruta que imprime el guion). En «Convocados», la columna «Rol en la alineación» dice «Titular» o «Suplente» |
| Plantilla de evaluación propia | Creada por Arturo Méndez: «Competencia Sub-17», delantero, calificación mínima 6.50, ventana de 3 partidos | Arturo Méndez: «Plantillas y métricas». Sale junto a las cuatro de fábrica, con «De fábrica: No» |

**Quién ve cada alerta**
- **Alerta académica:** la ven los entrenadores del jugador y los docentes que le dan clase.
- **Alertas deportivas y de tarjetas:** solo las ve el entrenador del equipo.

**Notas sobre los escenarios**
- **Tarjetas:** el jugador también tiene `riesgo_baja_deportiva`, porque la acumulación de sanciones también es causa de riesgo de baja deportiva (RN-10).
- **Riesgo deportivo:** su umbral se fijó con valores propios (calificación mínima 6.00, ventana de 3 partidos). Los demás no tienen umbral propio, así que se les aplica la plantilla de fábrica de su posición (HU-15), que pide 5 partidos. Con tres jugados, su desempeño es «datos insuficientes» y no tienen alerta.
- **Baja:** el jugador dado de baja **no aparece en el estatus** ni en los listados (RN-23). Su ficha sigue abriendo, con estatus «baja», y la búsqueda por matrícula lo encuentra.
