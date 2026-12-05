<?php

use Illuminate\Support\Facades\DB;
use Osteel\OpenApi\Testing\ValidatorBuilder;
use Src\Compartido\Dominio\Identificador;
use Tests\TestCase;

/*
 * PT-20 (PB-04 del frontend): GET /equipos/{equipo}, la cabecera de la página del equipo. Mismo alcance que el
 * listado de equipos: solo los equipos con asignación vigente del entrenador (RN-22).
 */

test('PT-20 (PB-04): un entrenador consulta su equipo con su categoría, igual que en el listado', function () {
    /** @var TestCase $this */
    $m = mundoDeJugadores();
    $sesion = sesionesIniciar($this, 'a@x.com');

    $respuesta = sesionesPeticion($this, 'GET', "/api/v1/equipos/{$m['ea']}", idDeSesion: $sesion)->assertOk();
    $listado = sesionesPeticion($this, 'GET', '/api/v1/equipos', idDeSesion: $sesion)->assertOk();

    expect(array_keys($respuesta->json()))->toBe(['datos'])
        ->and($respuesta->json('datos'))->toBe($listado->json('datos.0'))
        ->and($respuesta->json('datos'))->toMatchArray(['id' => $m['ea'], 'nombre' => 'EA', 'categoria' => ['id' => $m['categoria'], 'nombre' => 'Sub-17']]);
});

test('PT-20 (HU-28): la categoría eliminada se sigue mostrando', function () {
    /** @var TestCase $this */
    $m = mundoDeJugadores();
    DB::connection('propietario')->table('categorias')->where('id', $m['categoria'])->update(['eliminado_en' => '2026-12-01 10:00:00+00']);

    sesionesPeticion($this, 'GET', "/api/v1/equipos/{$m['ea']}", idDeSesion: sesionesIniciar($this, 'a@x.com'))
        ->assertOk()
        ->assertJsonPath('datos.categoria.nombre', 'Sub-17');
});

test('PT-20 (RNF-01): un equipo ajeno, uno eliminado, uno con la asignación cerrada, uno inexistente y un UUID que no es v7 dan el mismo 404', function () {
    /** @var TestCase $this */
    $m = mundoDeJugadores();
    $eliminado = mundoEquipo('Eliminado', $m['categoria'], $m['a']);
    DB::connection('propietario')->table('equipos')->where('id', $eliminado)->update(['eliminado_en' => '2026-12-01 10:00:00+00']);
    $cerrado = mundoEquipo('Cerrado', $m['categoria'], $m['a']);
    DB::connection('propietario')->table('entrenador_equipo')->where('equipo_id', $cerrado)->update(['hasta' => '2026-11-30']);
    $sesion = sesionesIniciar($this, 'a@x.com');

    $referencia = sesionesPeticion($this, 'GET', '/api/v1/equipos/'.Identificador::generar()->valor(), idDeSesion: $sesion)
        ->assertNotFound()
        ->assertJsonPath('codigo', 'recurso_no_encontrado');

    foreach ([$m['eb'], $eliminado, $cerrado, '0198f6a0-0000-4000-8000-000000000001'] as $equipo) {
        expect(sesionesPeticion($this, 'GET', "/api/v1/equipos/$equipo", idDeSesion: $sesion)->assertNotFound()->getContent())
            ->toBe($referencia->getContent());
    }
});

test('PT-20: un docente recibe 403 sin_permiso y sin sesión 401', function () {
    /** @var TestCase $this */
    $m = mundoDeJugadores();
    $docente = sesionesIniciar($this, 'd@x.com');

    sesionesPeticion($this, 'GET', "/api/v1/equipos/{$m['ea']}")->assertUnauthorized();
    sesionesPeticion($this, 'GET', "/api/v1/equipos/{$m['ea']}", idDeSesion: $docente)->assertForbidden()->assertJsonPath('codigo', 'sin_permiso');
});

test('PT-20: las respuestas de GET /equipos/{equipo} cumplen el contrato', function () {
    /** @var TestCase $this */
    $validador = ValidatorBuilder::fromYamlFile(base_path('../docs/api/openapi.yaml'))->getValidator();
    $m = mundoDeJugadores();
    $entrenador = sesionesIniciar($this, 'a@x.com');
    $docente = sesionesIniciar($this, 'd@x.com');

    $respuestas = [
        sesionesPeticion($this, 'GET', "/api/v1/equipos/{$m['ea']}", idDeSesion: $entrenador)->assertOk(),
        sesionesPeticion($this, 'GET', "/api/v1/equipos/{$m['eb']}", idDeSesion: $entrenador)->assertNotFound(),
        sesionesPeticion($this, 'GET', "/api/v1/equipos/{$m['ea']}")->assertUnauthorized(),
        sesionesPeticion($this, 'GET', "/api/v1/equipos/{$m['ea']}", idDeSesion: $docente)->assertForbidden(),
    ];

    foreach ($respuestas as $respuesta) {
        expect($validador->validate($respuesta->baseResponse, '/equipos/{equipo}', 'get'))->toBeTrue();
    }
});
