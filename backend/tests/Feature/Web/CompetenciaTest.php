<?php

use Illuminate\Support\Facades\File;
use Src\Compartido\Dominio\Identificador;
use Src\Identidad\Infraestructura\Modelos\UsuarioModelo;
use Tests\TestCase;

/** Páginas de FRONT-R7a: catálogo => [id de su formulario, id de su tabla, script de módulo]. */
const PAGINAS_DE_COMPETENCIA = [
    'lugares' => ['formulario-lugar', 'tabla-lugares', '/assets/js/modulos/lugares/index.js'],
    'rivales' => ['formulario-rival', 'tabla-rivales', '/assets/js/modulos/rivales/index.js'],
    'temporadas' => ['formulario-temporada', 'tabla-temporadas', '/assets/js/modulos/temporadas/index.js'],
    'torneos' => ['formulario-torneo', 'tabla-torneos', '/assets/js/modulos/torneos/index.js'],
];

function usuarioDeCompetencia(TestCase $prueba): void
{
    $usuario = new UsuarioModelo;
    $usuario->id = Identificador::generar()->valor();
    $prueba->actingAs($usuario, 'web');
}

/**
 * Controles de un formulario, en orden, como [name, tipo]; el tipo es el de input, o select o textarea.
 *
 * @return list<array{0: string, 1: string}>
 */
function controlesDeCompetencia(string $html, string $id): array
{
    preg_match('/<form\b[^>]*id="'.preg_quote($id, '/').'".*?<\/form>/s', $html, $formulario);
    preg_match_all('/<(input|select|textarea)\b([^>]*)>/', $formulario[0] ?? '', $controles, PREG_SET_ORDER);

    return array_map(function (array $control): array {
        preg_match('/\bname="([^"]*)"/', $control[2], $nombre);
        preg_match('/\btype="([^"]*)"/', $control[2], $tipo);

        return [$nombre[1] ?? '', $control[1] === 'input' ? ($tipo[1] ?? 'text') : $control[1]];
    }, $controles);
}

test('FRONT-R7a 1: las páginas de competencia sin sesión redirigen a /ingreso sin contenido privado (CA-GEN-005)', function () {
    /** @var TestCase $this */
    $prueba = $this;

    foreach (array_keys(PAGINAS_DE_COMPETENCIA) as $catalogo) {
        $respuesta = $prueba->get('/competencia/'.$catalogo)->assertRedirect('/ingreso');

        expect(str_contains((string) $respuesta->getContent(), 'data-endpoint'))->toBeFalse($catalogo);
    }
});

test('FRONT-R7a 2: con sesión responden 200 con el layout', function () {
    /** @var TestCase $this */
    usuarioDeCompetencia($this);

    foreach (array_keys(PAGINAS_DE_COMPETENCIA) as $catalogo) {
        $this->get('/competencia/'.$catalogo)->assertOk()->assertSee('id="header"', false)->assertSee('id="sidebar"', false)->assertSee('id="footer"', false);
    }
});

test('FRONT-R7a 3: el menú agrupa «Competencia» con Lugares, Rivales, Temporadas y Torneos solo para el entrenador, ocultos hasta conocer la sesión, y marca la sección activa (CA-LAY-002, CA-GEN-005)', function () {
    /** @var TestCase $this */
    usuarioDeCompetencia($this);
    preg_match('/<aside id="sidebar".*?<\/aside>/s', (string) $this->get('/competencia/temporadas')->getContent(), $menu);

    expect($menu[0] ?? '')
        ->toMatch('/<li class="nav-heading" data-roles="entrenador" hidden>'.preg_quote(__('interfaz.menu.competencia'), '/').'<\/li>/')
        ->toMatch('/<li class="nav-item" data-roles="entrenador" hidden>\s*<a class="nav-link collapsed" href="\/competencia\/lugares">/')
        ->toMatch('/<li class="nav-item" data-roles="entrenador" hidden>\s*<a class="nav-link collapsed" href="\/competencia\/rivales">/')
        ->toMatch('/<li class="nav-item" data-roles="entrenador" hidden>\s*<a class="nav-link" href="\/competencia\/temporadas" aria-current="page">/')
        ->toMatch('/<li class="nav-item" data-roles="entrenador" hidden>\s*<a class="nav-link collapsed" href="\/competencia\/torneos">/');
});

test('FRONT-R7a 4: cada formulario de competencia tiene exactamente los campos de su endpoint, con el tipo de control adecuado (CA-FOR-001)', function () {
    /** @var TestCase $this */
    usuarioDeCompetencia($this);
    $esperados = [
        'lugares' => [['nombre', 'text']],
        'rivales' => [['nombre', 'text']],
        'temporadas' => [['nombre', 'text'], ['fecha_inicio', 'date'], ['fecha_fin', 'date']],
        'torneos' => [['nombre', 'text'], ['temporada_id', 'select']],
    ];

    foreach (PAGINAS_DE_COMPETENCIA as $catalogo => [$formulario]) {
        expect(controlesDeCompetencia((string) $this->get('/competencia/'.$catalogo)->getContent(), $formulario))->toBe($esperados[$catalogo], $catalogo);
    }
});

test('FRONT-R7a 5: las tablas de competencia solo ordenan por el campo que admite su endpoint y su columna de acciones no se exporta (CA-TAB-003, F4)', function () {
    /** @var TestCase $this */
    usuarioDeCompetencia($this);
    $ordenes = ['lugares' => ['nombre'], 'rivales' => ['nombre'], 'temporadas' => ['fecha_inicio'], 'torneos' => ['nombre']];

    foreach (PAGINAS_DE_COMPETENCIA as $catalogo => [, $tabla]) {
        preg_match('/<table id="'.$tabla.'".*?<\/table>/s', (string) $this->get('/competencia/'.$catalogo)->getContent(), $encontrada);
        preg_match_all('/data-orden="([^"]+)"/', $encontrada[0] ?? '', $encontradas);

        expect($encontradas[1])->toBe($ordenes[$catalogo], $tabla)
            ->and($encontrada[0] ?? '')->toContain('<th class="no-exportar"');
    }
});

test('FRONT-R7a 6: los textos de competencia salen de lang/es/interfaz.php', function () {
    /** @var TestCase $this */
    usuarioDeCompetencia($this);

    foreach (['lugares' => 'nuevo', 'rivales' => 'nuevo', 'temporadas' => 'nueva', 'torneos' => 'nuevo'] as $catalogo => $nuevo) {
        $this->get('/competencia/'.$catalogo)->assertOk()
            ->assertSee(__('interfaz.'.$catalogo.'.titulo'))
            ->assertSee(__('interfaz.'.$catalogo.'.'.$nuevo));
    }

    $claves = [
        'interfaz.js.competencia.lugar_creado', 'interfaz.js.competencia.lugar_eliminado', 'interfaz.js.competencia.eliminar_lugar_titulo',
        'interfaz.js.competencia.rival_creado', 'interfaz.js.competencia.rival_eliminado', 'interfaz.js.competencia.eliminar_rival_titulo',
        'interfaz.js.competencia.temporada_creada', 'interfaz.js.competencia.temporada_eliminada', 'interfaz.js.competencia.eliminar_temporada_titulo',
        'interfaz.js.competencia.torneo_creado', 'interfaz.js.competencia.torneo_eliminado', 'interfaz.js.competencia.eliminar_torneo_titulo',
        'interfaz.js.competencia.eliminar', 'interfaz.js.competencia.eliminar_texto', 'interfaz.js.competencia.eliminar_boton',
        'interfaz.js.competencia.temporada_no_disponible',
    ];
    foreach ($claves as $clave) {
        expect(__($clave))->not->toBe($clave);
    }
});

test('FRONT-R7a 7: cada página de competencia carga SweetAlert2, avisos, formularios, DataTables, tabla.js y su script de módulo, en ese orden (DAF-07)', function () {
    /** @var TestCase $this */
    usuarioDeCompetencia($this);

    foreach (PAGINAS_DE_COMPETENCIA as $catalogo => [, , $script]) {
        $html = (string) $this->get('/competencia/'.$catalogo)->getContent();
        $archivos = ['/assets/js/sesion.js', '/assets/vendor/sweetalert2/sweetalert2.min.js', '/assets/js/comun/avisos.js', '/assets/js/comun/formularios.js', '/assets/vendor/datatables/js/dataTables.min.js', '/assets/js/comun/tabla.js', $script];
        $orden = array_map(fn (string $archivo) => strpos($html, '<script src="'.$archivo.'"></script>'), $archivos);

        expect(in_array(false, $orden, true))->toBeFalse($catalogo)
            ->and($orden)->toBe(collect($orden)->sort()->values()->all(), $catalogo);
    }
});

test('FRONT-R7a 8: eliminar un lugar, un rival, una temporada o un torneo pide confirmación de peligro antes del DELETE, porque es un borrado lógico sin forma de restaurarlo (CA-FOR-003) (enmienda FRONT-AUDITORIA, AF-07: el objeto de la confirmación puede llevar dentro el de Tabla.reemplazar)', function () {
    $rutas = ['lugares' => 'lugares', 'rivales' => 'rivales', 'temporadas' => 'temporadas', 'torneos' => 'torneos'];

    foreach ($rutas as $catalogo => $ruta) {
        expect(File::get(public_path('assets/js/modulos/'.$catalogo.'/index.js')))
            ->toMatch("/window\.Avisos\.confirmar\(\{(?:[^{}]|\{[^{}]*\})*peligro: true(?:[^{}]|\{[^{}]*\})*\}\)\.then\(function \(confirmado\) \{\s*if \(!confirmado\) \{\s*return;\s*\}[\s\S]*?'DELETE', '\/".$ruta."\/'/");
    }
});
