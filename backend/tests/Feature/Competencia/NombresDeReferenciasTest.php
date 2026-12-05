<?php

use Illuminate\Support\Facades\DB;
use Src\Compartido\Dominio\Reloj;
use Src\Compartido\Infraestructura\RelojFijo;
use Tests\TestCase;

/*
 * PT-21 (PB-02 del frontend): partidos y entrenamientos traen el nombre de su lugar, su rival, su torneo y su
 * responsable, como el equipo trae su categoría. Los listados de catálogos excluyen lo eliminado, así que sin esto el
 * frontend no puede nombrar un lugar, un rival o un torneo eliminado.
 */

beforeEach(function () {
    sesionesPrepararBase();
    app()->instance(Reloj::class, new RelojFijo(new DateTimeImmutable('2026-09-13 01:00:00', new DateTimeZone('UTC'))));
});

test('PT-21 (PB-02): el partido trae lugar, rival y torneo con su nombre en el alta, el detalle, el listado, el cambio y el resultado', function () {
    /** @var TestCase $this */
    $m = mundoDeCompetencia();
    $sesion = sesionesIniciar($this, 'e1@x.com');
    $esperado = [
        'lugar' => ['id' => $m['l1'], 'nombre' => 'Cancha norte'],
        'rival' => ['id' => $m['r1'], 'nombre' => 'R1'],
        'torneo' => ['id' => $m['to1'], 'nombre' => 'TO1'],
    ];

    $alta = sesionesPeticion($this, 'POST', "/api/v1/equipos/{$m['a']}/partidos", [
        'inicia_en' => '2026-09-12T23:00:00Z', 'lugar_id' => $m['l1'], 'rival_id' => $m['r1'], 'torneo_id' => $m['to1'],
        'tipo' => 'oficial', 'condicion' => 'local',
    ], $sesion)->assertCreated();
    $partido = (string) $alta->json('datos.id');

    expect($alta->json('datos'))->toMatchArray($esperado)
        ->and(sesionesPeticion($this, 'GET', "/api/v1/partidos/$partido", idDeSesion: $sesion)->assertOk()->json('datos'))->toMatchArray($esperado)
        ->and(sesionesPeticion($this, 'GET', "/api/v1/equipos/{$m['a']}/partidos", idDeSesion: $sesion)->assertOk()->json('datos.0'))->toMatchArray($esperado)
        ->and(sesionesPeticion($this, 'PATCH', "/api/v1/partidos/$partido", ['condicion' => 'visitante'], $sesion)->assertOk()->json('datos'))->toMatchArray($esperado)
        ->and(sesionesPeticion($this, 'PUT', "/api/v1/partidos/$partido/resultado", ['goles_favor' => 2, 'goles_contra' => 0], $sesion)->assertOk()->json('datos'))->toMatchArray($esperado);
});

test('PT-21 (PB-02): un amistoso sin torneo trae torneo nulo, y cambiar el lugar y el rival cambia sus nombres', function () {
    /** @var TestCase $this */
    $m = mundoDeCompetencia();
    $l2 = mundoInsertar('lugares', ['nombre' => 'Cancha sur']);
    $r2 = mundoInsertar('rivales', ['nombre' => 'R2']);
    $sesion = sesionesIniciar($this, 'e1@x.com');
    $alta = sesionesPeticion($this, 'POST', "/api/v1/equipos/{$m['a']}/partidos", [
        'inicia_en' => '2026-09-20T23:00:00Z', 'lugar_id' => $m['l1'], 'rival_id' => $m['r1'], 'tipo' => 'amistoso', 'condicion' => 'local',
    ], $sesion)->assertCreated();

    $cambio = sesionesPeticion($this, 'PATCH', '/api/v1/partidos/'.$alta->json('datos.id'), ['lugar_id' => $l2, 'rival_id' => $r2], $sesion)->assertOk();

    expect($alta->json('datos.torneo'))->toBeNull()
        ->and($cambio->json('datos'))->toMatchArray(['lugar' => ['id' => $l2, 'nombre' => 'Cancha sur'], 'rival' => ['id' => $r2, 'nombre' => 'R2'], 'torneo' => null]);
});

test('PT-21 (PB-02): el lugar, el rival y el torneo eliminados de un partido se siguen nombrando', function () {
    /** @var TestCase $this */
    $m = mundoDeCompetencia();
    $partido = mundoInsertar('partidos', [
        'equipo_id' => $m['a'], 'temporada_id' => $m['t1'], 'torneo_id' => $m['to1'], 'rival_id' => $m['r1'], 'lugar_id' => $m['l1'],
        'inicia_en' => '2026-09-12 23:00:00+00', 'tipo' => 'oficial', 'condicion' => 'local', 'estado' => 'programado',
    ]);
    foreach (['lugares' => $m['l1'], 'rivales' => $m['r1'], 'torneos' => $m['to1']] as $tabla => $id) {
        DB::connection('propietario')->table($tabla)->where('id', $id)->update(['eliminado_en' => '2026-09-10 10:00:00+00']);
    }

    sesionesPeticion($this, 'GET', "/api/v1/partidos/$partido", idDeSesion: sesionesIniciar($this, 'e1@x.com'))
        ->assertOk()
        ->assertJsonPath('datos.lugar.nombre', 'Cancha norte')
        ->assertJsonPath('datos.rival.nombre', 'R1')
        ->assertJsonPath('datos.torneo.nombre', 'TO1');
});

test('PT-21 (PB-02): el entrenamiento trae lugar y responsable con su nombre en el alta, el detalle, el listado y el cambio', function () {
    /** @var TestCase $this */
    $m = mundoDeCompetencia();
    $l2 = mundoInsertar('lugares', ['nombre' => 'Cancha sur']);
    $sesion = sesionesIniciar($this, 'e1@x.com');
    $esperado = ['lugar' => ['id' => $m['l1'], 'nombre' => 'Cancha norte'], 'responsable' => ['id' => $m['e1'], 'nombre' => 'E1']];

    $alta = sesionesPeticion($this, 'POST', "/api/v1/equipos/{$m['a']}/entrenamientos", [
        'inicia_en' => '2026-09-15T22:00:00Z', 'termina_en' => '2026-09-15T23:30:00Z', 'lugar_id' => $m['l1'], 'responsable_id' => $m['e1'],
    ], $sesion)->assertCreated();
    $entrenamiento = (string) $alta->json('datos.id');

    expect($alta->json('datos'))->toMatchArray($esperado)
        ->and(sesionesPeticion($this, 'GET', "/api/v1/entrenamientos/$entrenamiento", idDeSesion: $sesion)->assertOk()->json('datos'))->toMatchArray($esperado)
        ->and(sesionesPeticion($this, 'GET', "/api/v1/equipos/{$m['a']}/entrenamientos", idDeSesion: $sesion)->assertOk()->json('datos.0'))->toMatchArray($esperado)
        ->and(sesionesPeticion($this, 'PATCH', "/api/v1/entrenamientos/$entrenamiento", ['lugar_id' => $l2], $sesion)->assertOk()->json('datos'))
        ->toMatchArray(['lugar' => ['id' => $l2, 'nombre' => 'Cancha sur'], 'responsable' => $esperado['responsable']]);
});

test('PT-21 (PB-02): el lugar eliminado de un entrenamiento se sigue nombrando', function () {
    /** @var TestCase $this */
    $m = mundoDeCompetencia();
    $entrenamiento = mundoEntrenamiento($m['a'], $m['l1'], $m['e1'], '2026-09-15 22:00:00+00', '2026-09-15 23:30:00+00');
    DB::connection('propietario')->table('lugares')->where('id', $m['l1'])->update(['eliminado_en' => '2026-09-10 10:00:00+00']);

    sesionesPeticion($this, 'GET', "/api/v1/entrenamientos/$entrenamiento", idDeSesion: sesionesIniciar($this, 'e1@x.com'))
        ->assertOk()
        ->assertJsonPath('datos.lugar.nombre', 'Cancha norte')
        ->assertJsonPath('datos.responsable.nombre', 'E1');
});

test('PT-21 (PB-02): el responsable desactivado de un entrenamiento se sigue nombrando en el detalle y en el listado', function () {
    /** @var TestCase $this */
    $m = mundoDeCompetencia();
    $entrenamiento = mundoEntrenamiento($m['a'], $m['l1'], $m['e3'], '2026-09-15 22:00:00+00', '2026-09-15 23:30:00+00');
    DB::connection('propietario')->table('usuarios')->where('id', $m['e3'])->update(['activo' => false]);
    $sesion = sesionesIniciar($this, 'e1@x.com');
    $esperado = ['id' => $m['e3'], 'nombre' => 'E3'];

    expect(sesionesPeticion($this, 'GET', "/api/v1/entrenamientos/$entrenamiento", idDeSesion: $sesion)->assertOk()->json('datos.responsable'))->toBe($esperado)
        ->and(sesionesPeticion($this, 'GET', "/api/v1/equipos/{$m['a']}/entrenamientos", idDeSesion: $sesion)->assertOk()->json('datos.0.responsable'))->toBe($esperado);
});
