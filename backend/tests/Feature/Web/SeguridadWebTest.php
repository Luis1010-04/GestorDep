<?php

use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use Src\Compartido\Dominio\Identificador;
use Src\Identidad\Infraestructura\Modelos\UsuarioModelo;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/*
 * PB-09: encabezados de seguridad en las respuestas web. PB-10: cada página web exige el rol que la API exige para sus
 * datos (plantel, competencia, rendimiento y salud, el entrenador; académico, el docente); otro rol recibe 403 con una
 * página clara en español. Los usuarios se guardan en la base con sus roles, como en producción.
 */

/** @param  list<string>  $roles */
function entrarConRoles(TestCase $prueba, array $roles): void
{
    $id = sesionesCrearUsuario(implode('-', $roles).'@example.test', $roles);
    $prueba->actingAs(UsuarioModelo::findOrFail($id), 'web');
}

/**
 * Páginas web por perfil (PB-10), con identificadores de ejemplo. Las comunes abren con cualquier rol.
 *
 * @return array{comunes: list<string>, entrenador: list<string>, docente: list<string>}
 */
function paginasPorPerfil(): array
{
    $id = Identificador::generar()->valor();

    return [
        'comunes' => ['/panel', '/contrasena', '/jugadores', '/jugadores/'.$id, '/estatus'],
        'entrenador' => [
            '/jugadores/crear', '/jugadores/'.$id.'/editar',
            '/plantel/categorias', '/plantel/equipos', '/plantel/equipos/'.$id,
            '/competencia/lugares', '/competencia/rivales', '/competencia/temporadas', '/competencia/torneos',
            '/entrenamientos/'.$id, '/partidos/'.$id,
            '/rendimiento/pendientes', '/rendimiento/plantillas',
        ],
        'docente' => ['/academico/periodos', '/academico/asignaturas', '/academico/materias', '/academico/materias/'.$id],
    ];
}

/** @param  TestResponse<Response>  $respuesta */
function comprobarPaginaSinAcceso(TestResponse $respuesta, string $ruta): void
{
    $respuesta->assertForbidden();
    $html = (string) $respuesta->getContent();

    expect(str_contains($html, e(__('interfaz.sin_acceso.titulo'))))->toBeTrue($ruta)
        ->and(str_contains($html, e(__('interfaz.sin_acceso.texto'))))->toBeTrue($ruta);
}

/** @param  TestResponse<Response>  $respuesta */
function comprobarEncabezadosDeSeguridad(TestResponse $respuesta, string $ruta): void
{
    expect($respuesta->headers->get('X-Frame-Options'))->toBe('DENY', $ruta)
        ->and($respuesta->headers->get('X-Content-Type-Options'))->toBe('nosniff', $ruta)
        ->and($respuesta->headers->get('Content-Security-Policy'))->toBe("script-src 'self'", $ruta);
}

test("PB-09 1: las respuestas web llevan X-Frame-Options: DENY, X-Content-Type-Options: nosniff y Content-Security-Policy: script-src 'self' (ingreso, panel, redirección de la raíz y página 403)", function () {
    /** @var TestCase $this */
    sesionesPrepararBase();

    comprobarEncabezadosDeSeguridad($this->get('/ingreso')->assertOk(), '/ingreso');

    entrarConRoles($this, ['docente']);
    comprobarEncabezadosDeSeguridad($this->get('/panel')->assertOk(), '/panel');
    comprobarEncabezadosDeSeguridad($this->get('/')->assertRedirect('/panel'), '/');
    comprobarEncabezadosDeSeguridad($this->get('/plantel/equipos')->assertForbidden(), '/plantel/equipos');
});

test("PB-09 2: ninguna vista tiene scripts en línea, manejadores de eventos en atributos (on…=) ni enlaces javascript:, que la CSP con script-src 'self' bloquearía", function () {
    $vistas = File::allFiles(resource_path('views'));

    expect($vistas)->not->toBeEmpty();

    foreach ($vistas as $vista) {
        $nombre = $vista->getRelativePathname();
        $contenido = File::get($vista->getPathname());
        preg_match_all('/<script\b[^>]*>/i', $contenido, $etiquetas);

        foreach ($etiquetas[0] as $etiqueta) {
            expect(str_contains($etiqueta, ' src="'))->toBeTrue($nombre.': '.$etiqueta);
        }

        expect(preg_match('/\son[a-z]+\s*=/i', $contenido))->toBe(0, $nombre)
            ->and(str_contains(strtolower($contenido), 'javascript:'))->toBeFalse($nombre);
    }
});

test('PB-10 1: el docente recibe 403 con la página clara en cada página del entrenador: alta y edición de jugadores, plantel, competencia, entrenamientos, partidos y rendimiento', function () {
    /** @var TestCase $this */
    sesionesPrepararBase();
    entrarConRoles($this, ['docente']);

    foreach (paginasPorPerfil()['entrenador'] as $ruta) {
        comprobarPaginaSinAcceso($this->get($ruta), $ruta);
    }
});

test('PB-10 2: el entrenador recibe 403 con la página clara en cada página académica del docente', function () {
    /** @var TestCase $this */
    sesionesPrepararBase();
    entrarConRoles($this, ['entrenador']);

    foreach (paginasPorPerfil()['docente'] as $ruta) {
        comprobarPaginaSinAcceso($this->get($ruta), $ruta);
    }
});

test('PB-10 3: cada perfil abre sus páginas y las comunes (panel, contraseña, jugadores, ficha y estatus); quien tiene los dos roles abre todas', function () {
    /** @var TestCase $this */
    sesionesPrepararBase();
    $paginas = paginasPorPerfil();
    $casos = [
        [['entrenador'], [...$paginas['comunes'], ...$paginas['entrenador']]],
        [['docente'], [...$paginas['comunes'], ...$paginas['docente']]],
        [['docente', 'entrenador'], [...$paginas['comunes'], ...$paginas['entrenador'], ...$paginas['docente']]],
    ];

    foreach ($casos as [$roles, $rutas]) {
        entrarConRoles($this, $roles);

        foreach ($rutas as $ruta) {
            expect($this->get($ruta)->status())->toBe(200, implode(',', $roles).': '.$ruta);
        }
    }
});

test('PB-10 4: la página 403 explica en español que la página es de otro perfil y lleva al panel; no es la página de Laravel en inglés ni carga los scripts de la página pedida', function () {
    /** @var TestCase $this */
    sesionesPrepararBase();
    entrarConRoles($this, ['docente']);

    $html = (string) $this->get('/plantel/equipos')->assertForbidden()->getContent();

    expect($html)->toContain('<html lang="es">')
        ->and($html)->toContain(e(__('interfaz.sin_acceso.titulo')))
        ->and($html)->toContain(e(__('interfaz.sin_acceso.texto')))
        ->and($html)->toContain('href="/panel"')
        ->and($html)->toContain(e(__('interfaz.sin_acceso.volver')))
        ->and($html)->not->toContain('Forbidden')
        ->and($html)->not->toContain('/assets/js/modulos/');
});

test('PB-10 5: sin sesión, una página de un perfil lleva al ingreso, como las demás, y no a la página 403', function () {
    /** @var TestCase $this */
    $paginas = paginasPorPerfil();

    foreach ([$paginas['entrenador'][3], $paginas['docente'][0]] as $ruta) {
        $this->get($ruta)->assertRedirect('/ingreso');
    }
});
