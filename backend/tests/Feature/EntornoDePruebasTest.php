<?php

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;

test('F1-H0-T03 (DA-101): las pruebas usan la base de pruebas, o la de su proceso en paralelo, y nunca la de desarrollo', function () {
    // En serie no hay `TEST_TOKEN` y la base es `gestordep_pruebas`. En paralelo, paratest numera cada proceso desde 1
    // y a cada uno le toca `gestordep_pruebas_N`.
    $proceso = getenv('TEST_TOKEN');
    $esperada = $proceso === false || $proceso === '' ? 'gestordep_pruebas' : 'gestordep_pruebas_'.$proceso;

    expect($esperada)->toMatch('/^gestordep_pruebas(_[1-8])?$/')
        ->and(DB::connection()->getDatabaseName())->toBe($esperada)
        ->and(DB::connection('propietario')->getDatabaseName())->toBe($esperada)
        ->and((string) DB::connection()->scalar('select current_database()'))->toBe($esperada)
        ->and((string) DB::connection('propietario')->scalar('select current_database()'))->toBe($esperada);
});

test('F1-H0-T03: toda ruta registrada esta bajo /api/v1 o es la cookie csrf de Sanctum (DD-28, excepcion de DA-122 para las rutas web del frontend)', function () {
    $rutas = collect(app('router')->getRoutes()->getRoutes())
        ->map(fn (Route $ruta) => $ruta->uri())
        ->reject(fn (string $uri) => str_starts_with($uri, 'api/v1/'))
        ->sort()
        ->values()
        ->all();

    // Fuera de /api/v1 solo se permiten la cookie csrf (DD-28) y las rutas web aprobadas del frontend (DA-122): las tres de
    // PT-12, la de FRONT-R2, las dos de FRONT-R3, las cinco de FRONT-R6, la de FRONT-R4, las cuatro de FRONT-R5a, las cuatro de FRONT-R7a
    // y las de FRONT-R7b, FRONT-R7c y FRONT-R8a (ampliacion autorizada por el responsable el 24/11/2026 y para cada rebanada nueva el 25/11/2026); cualquier otra
    // falla.
    expect($rutas)->toBe([
        '/', 'academico/asignaturas', 'academico/materias', 'academico/materias/{materia}', 'academico/periodos', 'competencia/lugares',
        'competencia/rivales', 'competencia/temporadas', 'competencia/torneos', 'contrasena', 'entrenamientos/{entrenamiento}', 'estatus', 'ingreso',
        'jugadores', 'jugadores/crear', 'jugadores/{jugador}', 'jugadores/{jugador}/editar', 'panel', 'partidos/{partido}',
        'plantel/categorias', 'plantel/equipos', 'plantel/equipos/{equipo}', 'rendimiento/pendientes', 'rendimiento/plantillas', 'sanctum/csrf-cookie',
    ]);
});
