<?php

declare(strict_types=1);

/**
 * Datos de demostración de la «Academia Deportiva Halcones del Valle» (orden del responsable del 04/12/2026).
 *
 * - Las cuentas se crean con `php artisan usuarios:crear`; todo lo demás, por la API (`/api/v1`), con sesión de cada
 *   cuenta, como lo haría la interfaz. El guion nunca escribe en la base. Solo la lee al final, para esperar a que la
 *   cola quede vacía.
 * - Corre dentro del contenedor `app` del entorno gestordep-front, sobre una base recién reconstruida, en dos fases que
 *   lanza scripts/demo/reiniciar.sh después de `make fresh` (ver scripts/demo/LEEME.md):
 *   - `crear`, con el worker apagado;
 *   - `comprobar`, con el worker y el scheduler ya encendidos.
 * - El worker se enciende entre las dos fases porque una alerta abierta conserva la causa con que se activó (DA-87).
 *   Así los trabajos de la cola corren con todos los datos ya capturados, y la causa de cada alerta es la final.
 * - Las fechas se calculan desde el día en que corre (America/Mexico_City). Así el periodo escolar y la temporada son
 *   los vigentes, los partidos jugados quedan en el pasado y el próximo, en el futuro.
 * - Nombres ficticios: nombres y apellidos mexicanos comunes combinados al azar con una semilla fija. Cada reinicio
 *   produce los mismos. Solo desarrollo: la contraseña es de demostración.
 * - Tiene su propia guardia (FRONT-AUDITORIA, AF-08), además de la de reiniciar.sh: antes de hacer nada, se detiene si
 *   no corre en el entorno gestordep-front (ver exigirEntornoDelFront()).
 */

const RAIZ_APP = '/var/www/html';
const PUERTO = 8098;
const BASE = 'http://127.0.0.1:8098';
// Dominio con estado de Sanctum, como en scripts/humo/lib.sh: sin Origin o Referer de uno no se abre sesión.
const ORIGEN = 'http://localhost';
const ZONA = 'America/Mexico_City';
const SEMILLA_NOMBRES = 2026;
const SEMILLA_DATOS = 1204;

/** Contraseña de demostración de las cuatro cuentas (mínimo 10 caracteres, RNF-10). Solo desarrollo. */
const CONTRASENA = 'halcones-demo-2026';

/** Lo que la fase `crear` deja a la fase `comprobar` (identificadores de los jugadores de cada escenario y totales). */
const ARCHIVO_ESTADO = '/tmp/datos-demo-estado.json';

/** El contenedor de la base del entorno gestordep-front, con el nombre que le da Docker Compose (proyecto-servicio-1). */
const CONTENEDOR_DE_LA_BASE = 'gestordep-front-db-1';

const CUENTAS = [
    'entrenador_sub17' => ['correo' => 'arturo.mendez@halcones.test', 'nombre' => 'Arturo Méndez Villalobos', 'rol' => 'entrenador'],
    'entrenador_sub15' => ['correo' => 'gabriela.rios@halcones.test', 'nombre' => 'Gabriela Ríos Cervantes', 'rol' => 'entrenador'],
    'docente_ciencias' => ['correo' => 'laura.dominguez@halcones.test', 'nombre' => 'Laura Domínguez Ibarra', 'rol' => 'docente'],
    'docente_humanidades' => ['correo' => 'hector.navarro@halcones.test', 'nombre' => 'Héctor Navarro Salgado', 'rol' => 'docente'],
];

const NOMBRES = [
    'Diego', 'Emiliano', 'Santiago', 'Mateo', 'Sebastián', 'Leonardo', 'Daniel', 'Alejandro', 'Ángel', 'Fernando',
    'Ricardo', 'Eduardo', 'Iván', 'Jesús', 'José Luis', 'Juan Pablo', 'Miguel Ángel', 'Óscar', 'Rodrigo', 'Brandon',
    'Kevin', 'Axel', 'Uriel', 'Alan', 'Bruno', 'Gael', 'Isaac', 'Joel', 'Saúl', 'Adrián', 'Emmanuel', 'Erick',
    'Christian', 'Jonathan', 'Aldo', 'Omar', 'Marco Antonio', 'Julio César', 'Rafael', 'Héctor',
];

const APELLIDOS = [
    'García', 'Hernández', 'Martínez', 'López', 'González', 'Pérez', 'Rodríguez', 'Sánchez', 'Ramírez', 'Cruz',
    'Flores', 'Gómez', 'Morales', 'Vázquez', 'Reyes', 'Jiménez', 'Torres', 'Díaz', 'Gutiérrez', 'Ruiz', 'Mendoza',
    'Aguilar', 'Ortiz', 'Moreno', 'Castillo', 'Romero', 'Álvarez', 'Chávez', 'Rivera', 'Juárez', 'Ramos', 'Herrera',
    'Medina', 'Castro', 'Vargas', 'Guzmán', 'Velázquez', 'Rojas', 'Contreras', 'Salazar', 'Luna', 'Ortega', 'Soto',
    'Delgado', 'Fuentes', 'Espinoza', 'Cortés', 'Lara', 'Padilla', 'Acosta',
];

/**
 * Nombre y primer apellido de personas conocidas (futbolistas, entrenadores, políticos, artistas y empresarios) que
 * pueden salir de las listas de arriba. Se comparan en minúsculas y sin acentos; una combinación de esta lista se
 * descarta.
 */
const COMBINACIONES_BLOQUEADAS = [
    'javier hernandez', 'rafael marquez', 'andres guardado', 'carlos vela', 'raul jimenez', 'hugo sanchez',
    'luis hernandez', 'carlos salcido', 'hector herrera', 'hector moreno', 'edson alvarez', 'santiago gimenez',
    'alexis vega', 'luis chavez', 'cesar montes', 'jesus corona', 'diego lainez', 'diego reyes', 'jesus gallardo',
    'erick gutierrez', 'erick sanchez', 'jonathan gonzalez', 'kevin alvarez', 'jorge sanchez', 'israel reyes',
    'carlos rodriguez', 'luis romo', 'roberto alvarado', 'alan pulido', 'omar bravo', 'miguel herrera',
    'ricardo pelaez', 'julio cesar chavez', 'saul alvarez', 'omar chavez', 'fernando gutierrez', 'jose luis gonzalez',
    'diego luna', 'gael garcia', 'alejandro gonzalez', 'alejandro fernandez', 'ricardo salinas', 'carlos salinas',
    'miguel angel mancera', 'marco antonio solis', 'alejandro moreno', 'ricardo anaya', 'santiago creel',
    'adrian uribe', 'eduardo verastegui', 'mateo garcia', 'angel sepulveda', 'jesus angulo', 'rodrigo huescas',
    'brandon vazquez', 'uriel antuna', 'emilio lara', 'fernando beltran', 'oscar perez', 'ivan alonso',
    'sebastian cordova', 'rafael navarro', 'jose luis cuevas', 'jesus ortiz', 'jesus rodriguez', 'eduardo ramirez',
    'angel salazar', 'oscar ramirez', 'kevin lopez', 'sebastian perez', 'rodrigo ruiz', 'christian romero',
];

const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

/** Plantilla de cada equipo: 16 jugadores. */
const POSICIONES = [
    'portero', 'portero',
    'defensa', 'defensa', 'defensa', 'defensa', 'defensa',
    'medio', 'medio', 'medio', 'medio', 'medio',
    'delantero', 'delantero', 'delantero', 'delantero',
];

/** Asignatura => [clave, grado, cuenta del docente]. Las seis materias de bachillerato de la orden. */
const ASIGNATURAS = [
    'Matemáticas II' => ['MAT-II', 10, 'docente_ciencias'],
    'Física I' => ['FIS-I', 11, 'docente_ciencias'],
    'Química' => ['QUI', 10, 'docente_ciencias'],
    'Inglés' => ['ING', 10, 'docente_humanidades'],
    'Historia de México' => ['HMX', 11, 'docente_humanidades'],
    'Lectura y Redacción' => ['LYR', 10, 'docente_humanidades'],
];

const LUGARES = [
    'principal' => 'Cancha principal Halcones del Valle',
    'entrenamiento' => 'Cancha de entrenamiento Halcones del Valle',
    'municipal' => 'Unidad Deportiva Municipal',
    'valle_verde' => 'Campo Deportivo Valle Verde',
];

const RIVALES = [
    'Club Deportivo Arroyo Seco', 'Academia Linces del Bajío', 'Deportivo Colinas del Sur', 'Atlético Valle Verde',
    'Club Juvenil Cerro Alto', 'Escuela de Fútbol Los Fresnos',
];

/** Por equipo: hora local de los partidos, días y horario de entrenamiento, rivales, condición y resultados. */
const EQUIPOS = [
    'sub15' => [
        'categoria' => 'Sub-15',
        'nombre' => 'Halcones del Valle Sub-15',
        'entrenador' => 'entrenador_sub15',
        'edad' => 14,
        'hora_partido' => '10:00',
        'dias_entrenamiento' => [2, 4],
        'horario_entrenamiento' => ['16:00', '17:30'],
        'rivales' => [0, 1, 2, 3],
        'condiciones' => ['local', 'visitante', 'local', 'visitante'],
        'resultados' => [[3, 1], [1, 1], [0, 2]],
    ],
    'sub17' => [
        'categoria' => 'Sub-17',
        'nombre' => 'Halcones del Valle Sub-17',
        'entrenador' => 'entrenador_sub17',
        'edad' => 16,
        'hora_partido' => '12:30',
        'dias_entrenamiento' => [1, 3],
        'horario_entrenamiento' => ['17:00', '18:30'],
        'rivales' => [2, 3, 4, 5],
        'condiciones' => ['visitante', 'local', 'visitante', 'local'],
        'resultados' => [[2, 0], [1, 2], [2, 2]],
    ],
];

/**
 * Los cinco escenarios de la orden: equipo y posición del jugador, y su número dentro de esa posición (0 = el
 * primero). Las alertas de tarjetas y de desempeño solo las ve el entrenador del equipo; la académica, también los
 * docentes del jugador.
 */
const ESCENARIOS = [
    'riesgo_academico' => ['sub17', 'medio', 2],
    'tarjetas' => ['sub17', 'defensa', 1],
    'riesgo_deportivo' => ['sub17', 'delantero', 0],
    'lesionado' => ['sub15', 'medio', 1],
    'baja' => ['sub15', 'defensa', 2],
];

/** Calificación general del jugador en riesgo de baja deportiva en los tres partidos (umbral propio: 6.00, ventana 3). */
const CALIFICACIONES_EN_RIESGO = [5, 4, 5];

/**
 * Escenarios de la orden del 05/12/2026, además de los cinco de jugadores: la alineación del último partido jugado de
 * este equipo y una plantilla de evaluación propia de su entrenador. Los valores de la plantilla son de demostración:
 * ninguno de los jugadores la tiene como umbral, así que no cambia ninguna alerta.
 */
const EQUIPO_CON_ALINEACION = 'sub17';
const PLANTILLA_PROPIA = ['nombre' => 'Competencia Sub-17', 'posicion' => 'delantero', 'calificacion_minima' => '6.50', 'ventana_partidos' => 3];

function informar(string $mensaje): void
{
    fwrite(STDOUT, $mensaje.PHP_EOL);
}

function fallar(string $mensaje): never
{
    fwrite(STDERR, 'ERROR: '.$mensaje.PHP_EOL);
    exit(1);
}

/**
 * Guardia del entorno (FRONT-AUDITORIA, AF-08). La aplicación escribe en la base del servicio `db`. En la red de Docker
 * Compose del proyecto gestordep-front, `db` y el contenedor CONTENEDOR_DE_LA_BASE tienen la misma dirección; en la de
 * gestordep (o de cualquier otro proyecto) ese nombre no resuelve. Si no coinciden, se detiene sin escribir nada.
 */
function exigirEntornoDelFront(): void
{
    $base = gethostbyname('db');
    $delFront = gethostbyname(CONTENEDOR_DE_LA_BASE);
    if ($delFront === CONTENEDOR_DE_LA_BASE || $base !== $delFront) {
        fallar('este guion solo corre en el entorno gestordep-front, y aquí la base (db) no es el contenedor '.CONTENEDOR_DE_LA_BASE.'. No se escribió nada.');
    }
}

/** Ejecuta un comando de Artisan en la aplicación, sin shell, y devuelve su código de salida. */
function artisan(array $argumentos): int
{
    $proceso = proc_open(['php', 'artisan', ...$argumentos], [0 => ['file', '/dev/null', 'r'], 1 => STDOUT, 2 => STDERR], $tuberias, RAIZ_APP);
    if (! is_resource($proceso)) {
        fallar('no se pudo ejecutar php artisan '.$argumentos[0]);
    }

    return proc_close($proceso);
}

/** Levanta el servidor de desarrollo de PHP para la API y espera a que responda. Se detiene al terminar el guion. */
function levantarServidor(): void
{
    $proceso = proc_open(
        ['php', '-S', '127.0.0.1:'.PUERTO, '-t', 'public'],
        [0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
        $tuberias,
        RAIZ_APP,
    );
    if (! is_resource($proceso)) {
        fallar('no se pudo levantar el servidor de desarrollo');
    }
    register_shutdown_function(static function () use ($proceso): void {
        proc_terminate($proceso);
    });

    for ($intento = 0; $intento < 40; $intento++) {
        $curl = curl_init(BASE.'/api/v1/salud');
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 2]);
        curl_exec($curl);
        if (curl_getinfo($curl, CURLINFO_RESPONSE_CODE) === 200) {
            return;
        }
        usleep(250_000);
    }
    fallar('el servidor de desarrollo no respondió en '.BASE);
}

/** Cliente de la API con la sesión de una cuenta (Sanctum SPA: cookie de sesión y cabecera X-XSRF-TOKEN). */
final class ClienteApi
{
    private CurlHandle $curl;

    public int $peticiones = 0;

    public function __construct(public readonly string $cuenta)
    {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [CURLOPT_COOKIEFILE => '', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60]);
    }

    /** @return array<string, mixed> el usuario de la sesión */
    public function iniciarSesion(string $correo, string $contrasena): array
    {
        $this->pedir('GET', '/sanctum/csrf-cookie', null, [204]);

        return $this->pedir('POST', '/api/v1/sesion', ['correo' => $correo, 'contrasena' => $contrasena], [200])['datos'];
    }

    /**
     * @param  array<string, mixed>|null  $cuerpo
     * @param  list<int>  $esperados
     * @return array<string, mixed>
     */
    public function pedir(string $metodo, string $ruta, ?array $cuerpo = null, array $esperados = [200, 201]): array
    {
        $cabeceras = ['Accept: application/json', 'Origin: '.ORIGEN, 'Referer: '.ORIGEN.'/', 'X-XSRF-TOKEN: '.$this->xsrf()];
        curl_setopt($this->curl, CURLOPT_HTTPGET, true);
        if ($cuerpo !== null) {
            $cabeceras[] = 'Content-Type: application/json';
            curl_setopt($this->curl, CURLOPT_POSTFIELDS, json_encode($cuerpo, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        }
        curl_setopt_array($this->curl, [CURLOPT_URL => BASE.$ruta, CURLOPT_CUSTOMREQUEST => $metodo, CURLOPT_HTTPHEADER => $cabeceras]);

        $respuesta = curl_exec($this->curl);
        $codigo = curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE);
        $this->peticiones++;
        if ($respuesta === false || ! in_array($codigo, $esperados, true)) {
            fallar(sprintf("%s %s %s (%s) -> HTTP %d, se esperaba %s\n%s", $this->cuenta, $metodo, $ruta,
                json_encode($cuerpo, JSON_UNESCAPED_UNICODE), $codigo, implode(' o ', $esperados),
                $respuesta === false ? curl_error($this->curl) : $respuesta));
        }

        return $respuesta === '' ? [] : json_decode($respuesta, true, 512, JSON_THROW_ON_ERROR);
    }

    /** @return string el identificador del recurso creado (`datos.id`) */
    public function crear(string $ruta, array $cuerpo): string
    {
        return $this->pedir('POST', $ruta, $cuerpo, [201])['datos']['id'];
    }

    /** @return list<array<string, mixed>> todas las filas de un listado paginado */
    public function todas(string $ruta): array
    {
        $filas = [];
        $separador = str_contains($ruta, '?') ? '&' : '?';
        for ($pagina = 1; ; $pagina++) {
            $respuesta = $this->pedir('GET', $ruta.$separador.'por_pagina=100&pagina='.$pagina, null, [200]);
            array_push($filas, ...$respuesta['datos']);
            if ($pagina >= $respuesta['meta']['total_paginas']) {
                return $filas;
            }
        }
    }

    private function xsrf(): string
    {
        foreach (curl_getinfo($this->curl, CURLINFO_COOKIELIST) ?: [] as $linea) {
            $campos = explode("\t", $linea);
            if (($campos[5] ?? '') === 'XSRF-TOKEN') {
                return rawurldecode($campos[6]);
            }
        }

        return '';
    }
}

function sinAcentos(string $texto): string
{
    return strtr(mb_strtolower($texto), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
}

/**
 * Nombres ficticios: un nombre y dos apellidos distintos al azar, sin repetir nombre y primer apellido y sin las
 * combinaciones bloqueadas.
 *
 * @return list<array{nombres: string, apellidos: string}>
 */
function generarNombres(Random\Randomizer $azar, int $cantidad): array
{
    $vistos = [];
    $nombres = [];
    while (count($nombres) < $cantidad) {
        $nombre = NOMBRES[$azar->getInt(0, count(NOMBRES) - 1)];
        $paterno = APELLIDOS[$azar->getInt(0, count(APELLIDOS) - 1)];
        $materno = APELLIDOS[$azar->getInt(0, count(APELLIDOS) - 1)];
        $clave = sinAcentos($nombre.' '.$paterno);
        if ($paterno === $materno || isset($vistos[$clave]) || in_array($clave, COMBINACIONES_BLOQUEADAS, true)) {
            continue;
        }
        $vistos[$clave] = true;
        $nombres[] = ['nombres' => $nombre, 'apellidos' => $paterno.' '.$materno];
    }

    return $nombres;
}

/** Una cadena decimal a partir de un entero en centésimas (850 => "8.50"). */
function centesimas(int $valor): string
{
    return sprintf('%d.%02d', intdiv($valor, 100), $valor % 100);
}

/** Una cadena decimal a partir de un entero en décimas (1625 => "162.5"). */
function decimas(int $valor): string
{
    return sprintf('%d.%d', intdiv($valor, 10), $valor % 10);
}

function dia(DateTimeImmutable $fecha): string
{
    return $fecha->format('Y-m-d');
}

/** Instante ISO 8601 con desplazamiento, a la hora local indicada del día. */
function instante(DateTimeImmutable $fecha, string $hora): string
{
    return (new DateTimeImmutable(dia($fecha).' '.$hora, new DateTimeZone(ZONA)))->format(DATE_ATOM);
}

function nombreCompleto(array $jugador): string
{
    return $jugador['apellidos'].', '.$jugador['nombres'];
}

/** Elige una clave de un arreglo con pesos enteros. */
function elegirConPeso(Random\Randomizer $azar, array $pesos): string|int
{
    $tirada = $azar->getInt(1, array_sum($pesos));
    foreach ($pesos as $clave => $peso) {
        $tirada -= $peso;
        if ($tirada <= 0) {
            return $clave;
        }
    }

    return array_key_last($pesos);
}

/** Fase `crear`: cuentas y datos, con el worker apagado. Guarda en ARCHIVO_ESTADO lo que necesita la fase `comprobar`. */
function crearDatos(): void
{
    chdir(RAIZ_APP);
    $inicio = microtime(true);
    $azarNombres = new Random\Randomizer(new Random\Engine\Mt19937(SEMILLA_NOMBRES));
    $azar = new Random\Randomizer(new Random\Engine\Mt19937(SEMILLA_DATOS));

    $zona = new DateTimeZone(ZONA);
    $hoy = new DateTimeImmutable('today', $zona);

    // Calendario, relativo a hoy.
    $inicioPeriodo = $hoy->modify('-16 weeks')->modify('monday this week');
    $finPeriodo = $hoy->modify('+8 weeks')->modify('friday this week');
    $nombrePeriodo = sprintf('Semestre %s %s – %s %s', MESES[(int) $inicioPeriodo->format('n') - 1], $inicioPeriodo->format('Y'),
        MESES[(int) $finPeriodo->format('n') - 1], $finPeriodo->format('Y'));
    $parciales = [1 => $inicioPeriodo->modify('+6 weeks')->modify('friday this week'), 2 => $inicioPeriodo->modify('+12 weeks')->modify('friday this week')];
    $inicioTemporada = $hoy->modify('first day of -4 month');
    $finTemporada = $inicioTemporada->modify('+1 year')->modify('-1 day');
    $nombreTemporada = sprintf('Temporada %s-%s', $inicioTemporada->format('Y'), $finTemporada->format('Y'));
    $nombreTorneo = sprintf('Liga Juvenil del Valle %s-%s', $inicioTemporada->format('Y'), $finTemporada->format('Y'));
    $ultimoSabado = $hoy->modify('last saturday');
    $fechasPartidos = [$ultimoSabado->modify('-14 days'), $ultimoSabado->modify('-7 days'), $ultimoSabado, $ultimoSabado->modify('+14 days')];
    $fechaLesion = $fechasPartidos[2];
    $fechaBaja = $fechasPartidos[2]->modify('-3 days');
    $mesesFisicos = [$hoy->modify('first day of -2 month')->modify('+11 days'), $hoy->modify('first day of -1 month')->modify('+11 days')];

    informar('Datos de demostración: Academia Deportiva Halcones del Valle (hoy de negocio: '.dia($hoy).').');

    // 1. Cuentas, con el comando de consola.
    informar('1/9 Cuentas (usuarios:crear)...');
    foreach (CUENTAS as $cuenta) {
        if (artisan(['usuarios:crear', $cuenta['correo'], $cuenta['nombre'], '--rol='.$cuenta['rol'], '--contrasena='.CONTRASENA]) !== 0) {
            fallar('usuarios:crear falló para '.$cuenta['correo'].'. ¿Corrió make fresh antes?');
        }
    }

    levantarServidor();
    $api = [];
    $usuarios = [];
    foreach (CUENTAS as $clave => $cuenta) {
        $api[$clave] = new ClienteApi($clave);
        $usuarios[$clave] = $api[$clave]->iniciarSesion($cuenta['correo'], CONTRASENA);
    }
    $e15 = $api['entrenador_sub15'];
    $e17 = $api['entrenador_sub17'];

    // 2. Plantel: categorías, equipos y 16 jugadores por equipo.
    informar('2/9 Plantel: categorías, equipos y jugadores...');
    $categorias = [];
    foreach (EQUIPOS as $clave => $equipo) {
        $categorias[$clave] = $e17->crear('/api/v1/categorias', ['nombre' => $equipo['categoria']]);
    }
    $nombres = generarNombres($azarNombres, count(POSICIONES) * count(EQUIPOS));
    $equipos = [];
    $jugadores = [];
    $matricula = 0;
    foreach (EQUIPOS as $clave => $equipo) {
        $cliente = $api[$equipo['entrenador']];
        $equipos[$clave] = $cliente->crear('/api/v1/equipos', ['nombre' => $equipo['nombre'], 'categoria_id' => $categorias[$clave]]);
        $anioNacimiento = (int) $inicioTemporada->format('Y') - $equipo['edad'];
        foreach (POSICIONES as $posicion) {
            $persona = $nombres[$matricula];
            $matricula++;
            $nacimiento = (new DateTimeImmutable($anioNacimiento.'-01-01', $zona))->modify('+'.$azar->getInt(0, 364).' days');
            $datos = [
                'nombres' => $persona['nombres'],
                'apellidos' => $persona['apellidos'],
                'fecha_nacimiento' => dia($nacimiento),
                'matricula' => sprintf('HV-%s-%03d', $inicioTemporada->format('Y'), $matricula),
                'equipo_id' => $equipos[$clave],
                'posicion' => $posicion,
            ];
            $jugadores[$clave][] = [...$datos, 'id' => $cliente->crear('/api/v1/jugadores', $datos), 'equipo' => $clave];
        }
    }

    /** @var array<string, array<string, mixed>> $escenario jugador de cada escenario */
    $escenario = [];
    foreach (ESCENARIOS as $nombre => [$equipo, $posicion, $numero]) {
        $dePosicion = array_values(array_filter($jugadores[$equipo], fn (array $j): bool => $j['posicion'] === $posicion));
        $escenario[$nombre] = $dePosicion[$numero];
    }
    $todos = array_merge(...array_values($jugadores));
    $esEscenario = static fn (array $jugador, string $nombre): bool => $jugador['id'] === $escenario[$nombre]['id'];

    // 3. Académico: periodo vigente, asignaturas, materias, inscripciones, dos parciales y asistencias.
    informar('3/9 Académico: periodo, asignaturas, materias e inscripciones...');
    $periodo = $api['docente_ciencias']->crear('/api/v1/periodos-escolares',
        ['nombre' => $nombrePeriodo, 'fecha_inicio' => dia($inicioPeriodo), 'fecha_fin' => dia($finPeriodo)]);
    $materias = [];
    foreach (ASIGNATURAS as $nombre => [$clave, $grado, $docente]) {
        $asignatura = $api[$docente]->crear('/api/v1/asignaturas', ['clave' => $clave, 'nombre' => $nombre, 'grado' => $grado]);
        $materias[$nombre] = [
            'docente' => $docente,
            'id' => $api[$docente]->crear('/api/v1/materias', ['asignatura_id' => $asignatura, 'periodo_id' => $periodo]),
        ];
    }
    $inscripciones = [];
    foreach ($materias as $nombre => $materia) {
        foreach ($todos as $jugador) {
            $inscripciones[$nombre][$jugador['id']] = $api[$materia['docente']]->crear(
                '/api/v1/materias/'.$materia['id'].'/inscripciones', ['matricula' => $jugador['matricula']]);
        }
    }

    informar('4/9 Académico: calificaciones de dos parciales...');
    // En décimas. El criterio general es 7.00 y el riesgo empieza con promedio < 7.00 o dos reprobadas (RN-04). El resto
    // queda sin riesgo: su materia más baja promedia al menos 7.7.
    $nivelBase = [];
    foreach ($todos as $jugador) {
        $nivelBase[$jugador['id']] = $azar->getInt(82, 94);
    }
    foreach ($materias as $nombre => $materia) {
        $deCiencias = $materia['docente'] === 'docente_ciencias';
        foreach ($todos as $jugador) {
            $ajusteMateria = $azar->getInt(-3, 3);
            foreach ($parciales as $numero => $fecha) {
                $valor = $esEscenario($jugador, 'riesgo_academico')
                    ? ($deCiencias ? $azar->getInt(50, 64) : $azar->getInt(70, 78))
                    : min(100, $nivelBase[$jugador['id']] + $ajusteMateria + $azar->getInt(-2, 2));
                $api[$materia['docente']]->pedir('POST', '/api/v1/inscripciones/'.$inscripciones[$nombre][$jugador['id']].'/calificaciones',
                    ['tipo' => 'parcial', 'numero_parcial' => $numero, 'valor' => centesimas($valor * 10), 'fecha' => dia($fecha)], [201]);
            }
        }
    }

    informar('5/9 Académico: asistencias a clase de las últimas seis semanas...');
    $lunes = $hoy->modify('monday this week');
    $indiceMateria = 0;
    foreach ($materias as $nombre => $materia) {
        for ($semana = 6; $semana >= 1; $semana--) {
            $fecha = $lunes->modify('-'.$semana.' weeks')->modify('+'.($indiceMateria % 5).' days');
            foreach ($todos as $jugador) {
                if ($esEscenario($jugador, 'baja') && $fecha > $fechaBaja) {
                    continue;
                }
                $tirada = $azar->getInt(1, 100);
                $estado = match (true) {
                    $esEscenario($jugador, 'riesgo_academico') => $tirada <= 25 ? 'falta' : 'presente',
                    $tirada <= 4 => 'falta',
                    $tirada <= 7 => 'falta_justificada',
                    default => 'presente',
                };
                $api[$materia['docente']]->pedir('POST', '/api/v1/inscripciones/'.$inscripciones[$nombre][$jugador['id']].'/asistencias',
                    ['fecha' => dia($fecha), 'estado' => $estado], [201]);
            }
        }
        $indiceMateria++;
    }

    // 4. Competencia: catálogos, entrenamientos con asistencia y partidos.
    informar('6/9 Competencia: lugares, rivales, temporada, torneo y entrenamientos...');
    $lugares = [];
    foreach (LUGARES as $clave => $nombre) {
        $lugares[$clave] = $e17->crear('/api/v1/lugares', ['nombre' => $nombre]);
    }
    $rivales = array_map(fn (string $nombre): string => $e17->crear('/api/v1/rivales', ['nombre' => $nombre]), RIVALES);
    $temporada = $e17->crear('/api/v1/temporadas', ['nombre' => $nombreTemporada, 'fecha_inicio' => dia($inicioTemporada), 'fecha_fin' => dia($finTemporada)]);
    $torneo = $e17->crear('/api/v1/torneos', ['nombre' => $nombreTorneo, 'temporada_id' => $temporada]);

    $entrenamientos = ['realizados' => 0, 'programados' => 0];
    foreach (EQUIPOS as $clave => $equipo) {
        $cliente = $api[$equipo['entrenador']];
        $responsable = $usuarios[$equipo['entrenador']]['id'];
        $conFalta = [];
        $proximos = 0;
        for ($desfase = -35; $proximos < 2; $desfase++) {
            $fecha = $hoy->modify(($desfase >= 0 ? '+' : '').$desfase.' days');
            if (! in_array((int) $fecha->format('N'), $equipo['dias_entrenamiento'], true) || $desfase === 0) {
                continue;
            }
            $id = $cliente->crear('/api/v1/equipos/'.$equipos[$clave].'/entrenamientos', [
                'inicia_en' => instante($fecha, $equipo['horario_entrenamiento'][0]),
                'termina_en' => instante($fecha, $equipo['horario_entrenamiento'][1]),
                'lugar_id' => $lugares['entrenamiento'],
                'responsable_id' => $responsable,
            ]);
            if ($desfase > 0) {
                $proximos++;
                $entrenamientos['programados']++;

                continue;
            }
            $cliente->pedir('PATCH', '/api/v1/entrenamientos/'.$id, ['estado' => 'realizado'], [200]);
            $registros = [];
            foreach ($jugadores[$clave] as $jugador) {
                if ($esEscenario($jugador, 'baja') && $fecha > $fechaBaja) {
                    continue;
                }
                $tirada = $azar->getInt(1, 100);
                // A lo más una falta injustificada por jugador: el umbral de sanciones es 3 en 30 días (RN-09).
                $estado = match (true) {
                    $esEscenario($jugador, 'lesionado') && $fecha > $fechaLesion => 'falta_justificada',
                    $tirada <= 3 && ! isset($conFalta[$jugador['id']]) => 'falta',
                    $tirada <= 7 => 'falta_justificada',
                    default => 'presente',
                };
                if ($estado === 'falta') {
                    $conFalta[$jugador['id']] = true;
                }
                $registros[] = ['jugador_id' => $jugador['id'], 'estado' => $estado];
            }
            $cliente->pedir('POST', '/api/v1/entrenamientos/'.$id.'/asistencias', ['registros' => $registros], [201]);
            $entrenamientos['realizados']++;
        }
    }

    informar('7/9 Competencia: partidos, convocatorias, resultados y rendimientos...');
    // Métricas de cada posición, del catálogo: cada posición se reconoce por su métrica propia (MetricasSeeder).
    $metricasPorPosicionId = [];
    $idDeMetrica = [];
    foreach ($e17->pedir('GET', '/api/v1/metricas', null, [200])['datos'] as $metrica) {
        $idDeMetrica[$metrica['codigo']] = $metrica['id'];
        foreach ($metrica['posiciones'] as $relacion) {
            $metricasPorPosicionId[$relacion['posicion_id']][] = $metrica['codigo'];
        }
    }
    $propia = ['portero' => 'atajadas', 'defensa' => 'recuperaciones', 'medio' => 'pases_completados', 'delantero' => 'tiros_a_porteria'];
    $metricasDe = [];
    foreach ($propia as $posicion => $codigo) {
        foreach ($metricasPorPosicionId as $codigos) {
            if (in_array($codigo, $codigos, true)) {
                $metricasDe[$posicion] = $codigos;
            }
        }
        if (! isset($metricasDe[$posicion])) {
            fallar('el catálogo de métricas no tiene '.$codigo.' en ninguna posición');
        }
    }

    $idDePosicion = array_column($e17->pedir('GET', '/api/v1/posiciones', null, [200])['datos'], 'id', 'codigo');
    $partidoConAlineacion = null;
    $partidos = [];
    foreach (EQUIPOS as $clave => $equipo) {
        $cliente = $api[$equipo['entrenador']];
        $amonestados = [];
        foreach ($fechasPartidos as $numero => $fecha) {
            $condicion = $equipo['condiciones'][$numero];
            $partido = $cliente->crear('/api/v1/equipos/'.$equipos[$clave].'/partidos', [
                'inicia_en' => instante($fecha, $equipo['hora_partido']),
                'lugar_id' => $condicion === 'local' ? $lugares['principal'] : ($numero % 2 === 0 ? $lugares['municipal'] : $lugares['valle_verde']),
                'rival_id' => $rivales[$equipo['rivales'][$numero]],
                'torneo_id' => $torneo,
                'tipo' => 'torneo',
                'condicion' => $condicion,
            ]);
            $partidos[$clave][] = $partido;
            if ($numero === 3) {
                continue; // El próximo partido queda programado, sin convocatoria, para la demostración.
            }

            // Disponibles: el jugador dado de baja ya no juega el tercer partido.
            $disponibles = array_values(array_filter($jugadores[$clave],
                fn (array $j): bool => ! ($esEscenario($j, 'baja') && $fecha > $fechaBaja)));
            $porPosicion = [];
            foreach ($disponibles as $jugador) {
                $porPosicion[$jugador['posicion']][] = $jugador;
            }
            // Los jugadores de los escenarios deportivos juegan de titulares (el orden es estable para los demás).
            $prioritarios = array_map(fn (string $nombre): string => $escenario[$nombre]['id'], ['tarjetas', 'riesgo_deportivo', 'lesionado', 'baja']);
            foreach ($porPosicion as $posicion => $lista) {
                usort($lista, fn (array $a, array $b): int => in_array($b['id'], $prioritarios, true) <=> in_array($a['id'], $prioritarios, true));
                $porPosicion[$posicion] = $lista;
            }
            $portero = $porPosicion['portero'][$numero === 1 ? 1 : 0];
            $titulares = [$portero, ...array_slice($porPosicion['defensa'], 0, 4), ...array_slice($porPosicion['medio'], 0, 4),
                ...array_slice($porPosicion['delantero'], 0, 2)];
            $suplentes = [...array_slice($porPosicion['defensa'], 4), ...array_slice($porPosicion['medio'], 4),
                ...array_slice($porPosicion['delantero'], 2)];
            $idsTitulares = array_column($titulares, 'id');

            foreach ([...$titulares, ...$suplentes] as $jugador) {
                $cliente->pedir('POST', '/api/v1/partidos/'.$partido.'/convocatoria', ['jugador_id' => $jugador['id']], [201]);
            }
            // La alineación solo se define con el partido programado (409 partido_no_programado): va antes del resultado.
            if ($clave === EQUIPO_CON_ALINEACION && $numero === 2) {
                $alineacion = [];
                foreach ([...$titulares, ...$suplentes] as $jugador) {
                    $alineacion[] = [
                        'jugador_id' => $jugador['id'],
                        'posicion_id' => $idDePosicion[$jugador['posicion']],
                        'rol_alineacion' => in_array($jugador['id'], $idsTitulares, true) ? 'titular' : 'suplente',
                    ];
                }
                $cliente->pedir('PUT', '/api/v1/partidos/'.$partido.'/alineacion', ['alineacion' => $alineacion], [200]);
                $partidoConAlineacion = $partido;
            }
            [$golesFavor, $golesContra] = $equipo['resultados'][$numero];
            $cliente->pedir('PUT', '/api/v1/partidos/'.$partido.'/resultado', ['goles_favor' => $golesFavor, 'goles_contra' => $golesContra], [200]);

            // Minutos: cada suplente entra por un titular de campo; el lesionado sale primero, en el tercer partido.
            $minutos = [];
            foreach ([...$titulares, ...$suplentes] as $jugador) {
                $minutos[$jugador['id']] = 90;
            }
            $relevables = array_values(array_filter(array_slice($titulares, 1), fn (array $j): bool => ! $esEscenario($j, 'riesgo_deportivo')));
            usort($relevables, fn (array $a, array $b): int => ($esEscenario($b, 'lesionado') <=> $esEscenario($a, 'lesionado')));
            foreach ($suplentes as $indice => $suplente) {
                $sale = $relevables[$indice];
                $minuto = $esEscenario($sale, 'lesionado') && $numero === 2 ? 55 : $azar->getInt(58, 80);
                $minutos[$sale['id']] = $minuto;
                $minutos[$suplente['id']] = 90 - $minuto;
            }

            // Goles y asistencias del resultado, repartidos entre los jugadores de campo.
            $goles = [];
            $asistencias = [];
            $deCampo = array_values(array_filter([...$titulares, ...$suplentes], fn (array $j): bool => $j['posicion'] !== 'portero'));
            $pesoGol = array_map(fn (array $j): int => ['defensa' => 1, 'medio' => 3, 'delantero' => 6][$j['posicion']], $deCampo);
            for ($gol = 0; $gol < $golesFavor; $gol++) {
                $autor = elegirConPeso($azar, $pesoGol);
                $goles[$deCampo[$autor]['id']] = ($goles[$deCampo[$autor]['id']] ?? 0) + 1;
                if ($azar->getInt(1, 10) <= 7) {
                    $pesoAsistencia = $pesoGol;
                    $pesoAsistencia[$autor] = 0;
                    $asistente = elegirConPeso($azar, $pesoAsistencia);
                    $asistencias[$deCampo[$asistente]['id']] = ($asistencias[$deCampo[$asistente]['id']] ?? 0) + 1;
                }
            }
            // Una amarilla suelta por partido, a lo más una por jugador, además de las del jugador del escenario.
            $candidatos = array_values(array_filter(array_slice($titulares, 1),
                fn (array $j): bool => ! $esEscenario($j, 'tarjetas') && ! isset($amonestados[$j['id']])));
            $amonestado = $candidatos[$azar->getInt(0, count($candidatos) - 1)];
            $amonestados[$amonestado['id']] = true;

            foreach ([...$titulares, ...$suplentes] as $jugador) {
                $id = $jugador['id'];
                $proporcion = $minutos[$id] / 90;
                $valores = [
                    'goles' => $goles[$id] ?? 0,
                    'asistencias' => $asistencias[$id] ?? 0,
                    'atajadas' => $azar->getInt(2, 7),
                    'goles_recibidos' => $golesContra,
                    'recuperaciones' => (int) round($azar->getInt(3, 10) * $proporcion),
                    'faltas_cometidas' => (int) round($azar->getInt(0, 3) * $proporcion),
                    'pases_completados' => (int) round($azar->getInt(22, 55) * $proporcion),
                    'balones_perdidos' => (int) round($azar->getInt(2, 8) * $proporcion),
                    'tiros_a_porteria' => ($goles[$id] ?? 0) + (int) round($azar->getInt(0, 3) * $proporcion),
                ];
                $observacion = null;
                $calificacion = $azar->getInt(6, 9);
                if ($esEscenario($jugador, 'riesgo_deportivo')) {
                    $calificacion = CALIFICACIONES_EN_RIESGO[$numero];
                    $observacion = ['Poca participación en ataque.', 'Perdió la mayoría de los duelos.', 'Sin llegadas claras al área.'][$numero];
                } elseif ($esEscenario($jugador, 'tarjetas')) {
                    $observacion = 'Amonestado por falta táctica.';
                } elseif ($esEscenario($jugador, 'lesionado') && $numero === 2) {
                    $observacion = 'Salió al minuto 55 por un golpe en el tobillo derecho.';
                }
                $cliente->pedir('POST', '/api/v1/partidos/'.$partido.'/rendimientos', [
                    'jugador_id' => $id,
                    'minutos' => $minutos[$id],
                    'fue_titular' => in_array($id, $idsTitulares, true),
                    'tarjetas_amarillas' => ($esEscenario($jugador, 'tarjetas') || $id === $amonestado['id']) ? 1 : 0,
                    'tarjetas_rojas' => 0,
                    'calificacion_general' => $calificacion,
                    'observacion' => $observacion,
                    'metricas' => array_map(fn (string $codigo): array => ['metrica_id' => $idDeMetrica[$codigo], 'valor' => $valores[$codigo]],
                        $metricasDe[$jugador['posicion']]),
                ], [201]);
            }
        }
    }

    // 5. Condición física: medición y las tres pruebas en dos periodos (meses), de cada jugador.
    informar('8/9 Condición física: mediciones y pruebas en dos periodos...');
    $tiposPrueba = [];
    foreach ($e17->pedir('GET', '/api/v1/tipos-prueba', null, [200])['datos'] as $tipo) {
        $tiposPrueba[$tipo['codigo']] = $tipo['id'];
    }
    foreach (EQUIPOS as $clave => $equipo) {
        $cliente = $api[$equipo['entrenador']];
        $mayor = $clave === 'sub17';
        foreach ($jugadores[$clave] as $jugador) {
            $estatura = $mayor ? $azar->getInt(1620, 1820) : $azar->getInt(1500, 1700);
            $peso = $mayor ? $azar->getInt(5200, 7200) : $azar->getInt(4200, 6000);
            $velocidad = $mayor ? $azar->getInt(420, 500) : $azar->getInt(460, 540);
            $resistencia = $mayor ? $azar->getInt(2400, 3000) : $azar->getInt(2100, 2700);
            $agilidad = $azar->getInt(1600, 2100);
            foreach ($mesesFisicos as $mes => $fecha) {
                if ($mes === 1) {
                    $estatura += $azar->getInt(2, 8);
                    $peso += $azar->getInt(-80, 120);
                    $velocidad -= $azar->getInt(2, 12);
                    $resistencia += $azar->getInt(20, 120);
                    $agilidad -= $azar->getInt(10, 60);
                }
                $ruta = '/api/v1/jugadores/'.$jugador['id'];
                $cliente->pedir('POST', $ruta.'/mediciones',
                    ['equipo_id' => $equipos[$clave], 'peso_kg' => centesimas($peso), 'estatura_cm' => decimas($estatura), 'fecha' => dia($fecha)], [201]);
                foreach (['velocidad' => $velocidad, 'resistencia' => $resistencia * 100, 'tiempo_prueba' => $agilidad] as $codigo => $resultado) {
                    $cliente->pedir('POST', $ruta.'/pruebas-fisicas',
                        ['equipo_id' => $equipos[$clave], 'tipo_prueba_id' => $tiposPrueba[$codigo], 'resultado' => centesimas($resultado), 'fecha' => dia($fecha)], [201]);
                }
            }
        }
    }

    // 6. Escenarios que se preparan al final: lesión confirmada, umbral propio, baja y plantilla propia.
    informar('9/9 Escenarios: lesión, umbral propio, baja y plantilla propia...');
    $lesionado = $escenario['lesionado'];
    $aviso = $e15->crear('/api/v1/jugadores/'.$lesionado['id'].'/avisos-lesion',
        ['nota' => 'Dolor en el tobillo derecho tras una entrada en el partido.', 'fecha' => dia($fechaLesion), 'reportado_por_jugador' => false]);
    $e15->pedir('POST', '/api/v1/avisos-lesion/'.$aviso.'/confirmacion', [
        'estado' => 'lesionado',
        'tipo' => 'Esguince',
        'zona' => 'Tobillo derecho',
        'causa' => 'partido',
        'fecha_estimada_regreso' => dia($fechaLesion->modify('+21 days')),
        'nota' => 'Reposo y fisioterapia; revaloración en dos semanas.',
    ], [200]);
    $e17->pedir('PUT', '/api/v1/equipos/'.$equipos['sub17'].'/jugadores/'.$escenario['riesgo_deportivo']['id'].'/umbral',
        ['calificacion_minima' => '6.00', 'ventana_partidos' => 3], [200]);
    $e15->pedir('POST', '/api/v1/jugadores/'.$escenario['baja']['id'].'/baja',
        ['motivo' => 'La familia se mudó a otra ciudad.', 'fecha' => dia($fechaBaja)], [201]);
    $plantilla = $api[EQUIPOS[EQUIPO_CON_ALINEACION]['entrenador']]->crear('/api/v1/plantillas-evaluacion', [
        'nombre' => PLANTILLA_PROPIA['nombre'],
        'posicion_id' => $idDePosicion[PLANTILLA_PROPIA['posicion']],
        'calificacion_minima' => PLANTILLA_PROPIA['calificacion_minima'],
        'ventana_partidos' => PLANTILLA_PROPIA['ventana_partidos'],
    ]);

    $peticiones = array_sum(array_map(fn (ClienteApi $c): int => $c->peticiones, $api));
    informar(sprintf('Datos creados: %d peticiones a la API en %d s.', $peticiones, (int) (microtime(true) - $inicio)));

    $estado = [
        'escenario' => $escenario,
        'partido_con_alineacion' => $partidoConAlineacion,
        'plantilla' => $plantilla,
        'resumen' => [
            'jugadores' => count($todos),
            'materias' => count($materias),
            'entrenamientos_realizados' => $entrenamientos['realizados'],
            'entrenamientos_programados' => $entrenamientos['programados'],
        ],
    ];
    file_put_contents(ARCHIVO_ESTADO, json_encode($estado, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
}

/**
 * Fase `comprobar`, con el worker y el scheduler ya encendidos: espera a que la cola quede vacía, corre
 * `alertas:recalcular` y comprueba los escenarios por la API. Solo lee la base (tamaño de la cola y trabajos fallidos);
 * no escribe en ella.
 */
function recalcularYComprobar(): void
{
    if (! is_file(ARCHIVO_ESTADO)) {
        fallar('no está '.ARCHIVO_ESTADO.'; corre antes la fase crear.');
    }
    $estado = json_decode((string) file_get_contents(ARCHIVO_ESTADO), true, 512, JSON_THROW_ON_ERROR);
    $escenario = $estado['escenario'];
    $lesionado = $escenario['lesionado'];

    chdir(RAIZ_APP);
    levantarServidor();
    $api = [];
    foreach (CUENTAS as $clave => $cuenta) {
        $api[$clave] = new ClienteApi($clave);
        $api[$clave]->iniciarSesion($cuenta['correo'], CONTRASENA);
    }
    $e15 = $api['entrenador_sub15'];
    $e17 = $api['entrenador_sub17'];

    require RAIZ_APP.'/vendor/autoload.php';
    $aplicacion = require RAIZ_APP.'/bootstrap/app.php';
    $aplicacion->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    // El manejador de excepciones de Laravel termina con código 0: se reemplaza para que una excepción termine con 1.
    set_exception_handler(static function (Throwable $error): never {
        fallar($error::class.': '.$error->getMessage());
    });

    $esperarCola = static function (): void {
        $limite = time() + 900;
        $vacia = 0;
        while ($vacia < 2) {
            $pendientes = Illuminate\Support\Facades\Queue::size();
            if ($pendientes > 0 && time() > $limite) {
                fallar('la cola sigue con '.$pendientes.' trabajos tras 15 minutos. ¿Está encendido el worker?');
            }
            $vacia = $pendientes === 0 ? $vacia + 1 : 0;
            if ($pendientes > 0) {
                informar('   cola: '.$pendientes.' trabajos pendientes...');
            }
            sleep(3);
        }
        $tabla = Illuminate\Support\Facades\Config::get('queue.failed.table');
        $fallidos = Illuminate\Support\Facades\DB::table($tabla)->count();
        if ($fallidos > 0) {
            fallar($fallidos.' trabajos fallidos en la cola (tabla '.$tabla.').');
        }
    };

    informar('Esperando a que el worker vacíe la cola...');
    $esperarCola();
    informar('alertas:recalcular...');
    if (artisan(['alertas:recalcular']) !== 0) {
        fallar('alertas:recalcular salió con error; revisa storage/logs.');
    }
    $esperarCola();

    informar('Comprobando los escenarios por la API...');
    $alertasDe = static function (array $filas): array {
        $porJugador = [];
        foreach ($filas as $fila) {
            $porJugador[$fila['jugador']['id']] = [
                'alertas' => array_column($fila['alertas'], 'tipo'),
                'estado' => $fila['estado_oficial']['estado'],
            ];
        }

        return $porJugador;
    };
    $estatus = [
        'sub17' => $alertasDe($e17->todas('/api/v1/estatus-de-jugadores')),
        'sub15' => $alertasDe($e15->todas('/api/v1/estatus-de-jugadores')),
        'docente_ciencias' => $alertasDe($api['docente_ciencias']->todas('/api/v1/estatus-de-jugadores')),
        'docente_humanidades' => $alertasDe($api['docente_humanidades']->todas('/api/v1/estatus-de-jugadores')),
    ];
    $esperado = [
        'sub17' => [
            $escenario['riesgo_academico']['id'] => ['riesgo_baja_academica'],
            $escenario['tarjetas']['id'] => ['acumulacion_sanciones_deportivas', 'riesgo_baja_deportiva'],
            $escenario['riesgo_deportivo']['id'] => ['riesgo_baja_deportiva'],
        ],
        'sub15' => [],
        'docente_ciencias' => [$escenario['riesgo_academico']['id'] => ['riesgo_baja_academica']],
        'docente_humanidades' => [$escenario['riesgo_academico']['id'] => ['riesgo_baja_academica']],
    ];
    $errores = [];
    foreach ($esperado as $vista => $conAlerta) {
        foreach ($estatus[$vista] as $id => $fila) {
            $obtenidas = $fila['alertas'];
            $deseadas = $conAlerta[$id] ?? [];
            sort($obtenidas);
            sort($deseadas);
            if ($obtenidas !== $deseadas) {
                $errores[] = sprintf('estatus de %s, jugador %s: alertas [%s], se esperaba [%s]', $vista, $id, implode(', ', $obtenidas), implode(', ', $deseadas));
            }
        }
    }
    if (count($estatus['sub17']) !== 16) {
        $errores[] = 'el estatus del entrenador Sub-17 tiene '.count($estatus['sub17']).' jugadores, se esperaban 16';
    }
    if (count($estatus['sub15']) !== 15 || isset($estatus['sub15'][$escenario['baja']['id']])) {
        $errores[] = 'el estatus del entrenador Sub-15 debe tener 15 jugadores, sin el dado de baja (RN-23)';
    }
    if (($estatus['sub15'][$lesionado['id']]['estado'] ?? null) !== 'lesionado') {
        $errores[] = 'el jugador lesionado no aparece con estado oficial lesionado en el estatus del entrenador Sub-15';
    }
    $ficha = $e15->pedir('GET', '/api/v1/jugadores/'.$escenario['baja']['id'], null, [200])['datos'];
    if ($ficha['estatus_academico'] !== 'baja' || $ficha['estatus_deportivo'] !== 'baja') {
        $errores[] = 'la ficha del jugador dado de baja no tiene estatus baja';
    }
    $e17->pedir('GET', '/api/v1/jugadores/busqueda?matricula='.rawurlencode($escenario['baja']['matricula']), null, [200]);

    // Alineación del último partido jugado y plantilla propia, con la sesión del entrenador de ese equipo.
    $entrenadorDeLaAlineacion = $api[EQUIPOS[EQUIPO_CON_ALINEACION]['entrenador']];
    $rutaDelPartido = '/api/v1/partidos/'.$estado['partido_con_alineacion'];
    $roles = array_count_values(array_map(
        fn (array $convocado): string => $convocado['posicion_id'] === null ? 'sin_posicion' : (string) $convocado['rol_alineacion'],
        $entrenadorDeLaAlineacion->todas($rutaDelPartido.'/convocatoria')));
    // Todos los convocados con posición y rol: 11 titulares y el resto suplentes (el segundo portero no se convoca).
    if ($entrenadorDeLaAlineacion->pedir('GET', $rutaDelPartido, null, [200])['datos']['estado'] !== 'jugado'
        || isset($roles['sin_posicion']) || ($roles['titular'] ?? 0) !== 11 || ($roles['suplente'] ?? 0) === 0) {
        $errores[] = 'el último partido jugado de '.EQUIPOS[EQUIPO_CON_ALINEACION]['nombre'].' no tiene la alineación completa: '.json_encode($roles);
    }
    $propias = array_filter($entrenadorDeLaAlineacion->todas('/api/v1/plantillas-evaluacion'),
        fn (array $plantilla): bool => $plantilla['id'] === $estado['plantilla'] && $plantilla['es_de_fabrica'] === false);
    if (count($propias) !== 1) {
        $errores[] = 'la plantilla «'.PLANTILLA_PROPIA['nombre'].'» no aparece como propia entre las plantillas de su entrenador';
    }
    if ($errores !== []) {
        fallar("los escenarios no quedaron como se esperaba:\n - ".implode("\n - ", $errores));
    }

    $descripciones = [
        'riesgo_academico' => 'Riesgo académico (alerta riesgo_baja_academica)',
        'tarjetas' => 'Acumulación de tarjetas: 3 amarillas (acumulacion_sanciones_deportivas y riesgo_baja_deportiva)',
        'riesgo_deportivo' => 'Riesgo de baja deportiva por desempeño (riesgo_baja_deportiva)',
        'lesionado' => 'Lesionado (estado oficial lesionado)',
        'baja' => 'Dado de baja (no sale en el estatus, RN-23; se ve en su ficha y en la búsqueda por matrícula)',
    ];
    informar('');
    informar('Listo. Escenarios comprobados:');
    foreach ($escenario as $nombre => $jugador) {
        informar(sprintf(' - %s: %s (%s, %s).', $descripciones[$nombre], nombreCompleto($jugador), $jugador['matricula'], EQUIPOS[$jugador['equipo']]['nombre']));
    }
    $entrenadorConAlineacion = CUENTAS[EQUIPOS[EQUIPO_CON_ALINEACION]['entrenador']]['nombre'];
    informar(sprintf(' - Alineación: último partido jugado de %s, con %d titulares y %d suplentes (pestaña «Partidos» del equipo).',
        EQUIPOS[EQUIPO_CON_ALINEACION]['nombre'], $roles['titular'], $roles['suplente']));
    informar(sprintf(' - Plantilla propia de %s: «%s» (%s, calificación mínima %s, ventana de %d partidos), en «Plantillas y métricas».',
        $entrenadorConAlineacion, PLANTILLA_PROPIA['nombre'], PLANTILLA_PROPIA['posicion'], PLANTILLA_PROPIA['calificacion_minima'],
        PLANTILLA_PROPIA['ventana_partidos']));
    // Ningún listado lleva a la ficha del dado de baja y su identificador cambia en cada reinicio.
    informar('Ficha del jugador dado de baja, en la web del entorno: /jugadores/'.$escenario['baja']['id']);
    informar('Partido con la alineación, en la web del entorno: /partidos/'.$estado['partido_con_alineacion']);
    informar('');
    informar('Cuentas (contraseña de demostración para las cuatro: '.CONTRASENA.'):');
    foreach (CUENTAS as $cuenta) {
        informar(sprintf(' - %s (%s): %s', $cuenta['nombre'], $cuenta['rol'], $cuenta['correo']));
    }
    $resumen = $estado['resumen'];
    informar(sprintf('Resumen: 2 equipos, %d jugadores, %d materias, %d entrenamientos realizados y %d programados, 6 partidos jugados y 2 próximos.',
        $resumen['jugadores'], $resumen['materias'], $resumen['entrenamientos_realizados'], $resumen['entrenamientos_programados']));
}

// ---------------------------------------------------------------------------------------------------------------------

exigirEntornoDelFront();

match ($argv[1] ?? '') {
    'crear' => crearDatos(),
    'comprobar' => recalcularYComprobar(),
    default => fallar('uso: php scripts/demo/datos-demo.php crear|comprobar (ver scripts/demo/LEEME.md)'),
};
