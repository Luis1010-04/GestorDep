<?php

use Database\Seeders\PosicionesSeeder;
use Illuminate\Support\Facades\DB;
use Osteel\OpenApi\Testing\ValidatorBuilder;
use Tests\TestCase;

/*
 * PT-17 (PB-01 del frontend): catálogo de posiciones. La alineación, las plantillas de evaluación y el filtro de
 * métricas piden el `posicion_id`, y el jugador solo trae el código de su posición en el equipo.
 */

beforeEach(function () {
    sesionesPrepararBase();
    (new PosicionesSeeder)->run();
    sesionesCrearUsuario('e@x.com', ['entrenador']);
    sesionesCrearUsuario('d@x.com', ['docente']);
});

test('PT-17 (PB-01): GET /posiciones trae las cuatro posiciones de fábrica por código, con id y nombre, sin paginar', function () {
    /** @var TestCase $this */
    $ids = DB::table('posiciones')->pluck('id', 'codigo');

    $respuesta = sesionesPeticion($this, 'GET', '/api/v1/posiciones?por_pagina=1', idDeSesion: sesionesIniciar($this, 'e@x.com'))->assertOk();

    expect(array_keys($respuesta->json()))->toBe(['datos'])
        ->and(array_column($respuesta->json('datos'), 'codigo'))->toBe(['defensa', 'delantero', 'medio', 'portero'])
        ->and(array_column($respuesta->json('datos'), 'id'))->toBe([$ids['defensa'], $ids['delantero'], $ids['medio'], $ids['portero']])
        ->and(array_column($respuesta->json('datos'), 'nombre'))->toBe(['Defensa', 'Delantero', 'Medio', 'Portero'])
        ->and(array_keys($respuesta->json('datos.0')))->toBe(['id', 'codigo', 'nombre']);
});

test('PT-17 (PB-01): el nombre sale de la tabla y una posición con borrado lógico no aparece', function () {
    /** @var TestCase $this */
    DB::connection('propietario')->table('posiciones')->where('codigo', 'medio')->update(['nombre' => 'Mediocampista']);
    DB::connection('propietario')->table('posiciones')->where('codigo', 'portero')->update(['eliminado_en' => '2026-12-01 10:00:00+00']);

    $respuesta = sesionesPeticion($this, 'GET', '/api/v1/posiciones', idDeSesion: sesionesIniciar($this, 'e@x.com'))->assertOk();

    expect(array_column($respuesta->json('datos'), 'codigo'))->toBe(['defensa', 'delantero', 'medio'])
        ->and($respuesta->json('datos.2.nombre'))->toBe('Mediocampista');
});

test('PT-17 (PB-01): sin sesión responde 401 y un docente recibe 403 sin_permiso', function () {
    /** @var TestCase $this */
    $docente = sesionesIniciar($this, 'd@x.com');

    sesionesPeticion($this, 'GET', '/api/v1/posiciones')->assertUnauthorized()->assertJsonPath('codigo', 'no_autenticado');
    sesionesPeticion($this, 'GET', '/api/v1/posiciones', idDeSesion: $docente)
        ->assertForbidden()
        ->assertJsonPath('codigo', 'sin_permiso');
});

test('PT-17 (PB-01): las respuestas de GET /posiciones cumplen el contrato', function () {
    /** @var TestCase $this */
    $validador = ValidatorBuilder::fromYamlFile(base_path('../docs/api/openapi.yaml'))->getValidator();
    $entrenador = sesionesIniciar($this, 'e@x.com');
    $docente = sesionesIniciar($this, 'd@x.com');

    $respuestas = [
        sesionesPeticion($this, 'GET', '/api/v1/posiciones', idDeSesion: $entrenador)->assertOk(),
        sesionesPeticion($this, 'GET', '/api/v1/posiciones')->assertUnauthorized(),
        sesionesPeticion($this, 'GET', '/api/v1/posiciones', idDeSesion: $docente)->assertForbidden(),
    ];

    foreach ($respuestas as $respuesta) {
        expect($validador->validate($respuesta->baseResponse, '/posiciones', 'get'))->toBeTrue();
    }
});
