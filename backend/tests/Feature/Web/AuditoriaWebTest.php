<?php

use Illuminate\Support\Facades\File;
use Src\Compartido\Dominio\Identificador;
use Src\Identidad\Infraestructura\Modelos\UsuarioModelo;
use Tests\TestCase;

/*
 * FRONT-AUDITORIA: correcciones de la auditoría del front sobre e9cc7e3 (docs/reportes/front-auditoria.md), por la orden
 * del responsable del 05/12/2026, 10:58. Cada prueba lleva el identificador del hallazgo (AF-NN).
 */

function scriptDeAuditoria(string $archivo): string
{
    return File::get(public_path('assets/js/'.$archivo));
}

function usuarioDeAuditoria(TestCase $prueba): void
{
    $usuario = new UsuarioModelo;
    $usuario->id = Identificador::generar()->valor();
    $prueba->actingAs($usuario, 'web');
}

/**
 * Pares «ruta => roles» de los enlaces con data-roles dentro de un nodo.
 *
 * @return array<string, string>
 */
function accesosPorRol(string $html, string $consulta): array
{
    $documento = new DOMDocument;
    @$documento->loadHTML('<?xml encoding="utf-8"?>'.$html);
    $xpath = new DOMXPath($documento);
    $pares = [];
    foreach ($xpath->query($consulta) ?: [] as $nodo) {
        if (! $nodo instanceof DOMElement) {
            continue;
        }
        $enlace = $xpath->query('.//a', $nodo)?->item(0);
        if ($enlace instanceof DOMElement) {
            $pares[$enlace->getAttribute('href')] = $nodo->getAttribute('data-roles').($nodo->hasAttribute('hidden') ? ' (oculto)' : '');
        }
    }

    return $pares;
}

test('FRONT-AUDITORIA AF-01: un 419 es una sesión vencida: Avisos.error muestra un mensaje claro de lang/es y lleva al ingreso; ya no dice que la sesión no se pudo abrir desde este origen', function () {
    $avisos = scriptDeAuditoria('comun/avisos.js');

    expect($avisos)->toMatch("/if \(detalle && detalle\.status === 419\) \{\s*return mostrar\(\{ icon: 'warning', text: textos\.sesion_vencida, allowOutsideClick: false \}\)\.then\(function \(\) \{\s*window\.location\.assign\('\/ingreso\?expirada=1'\);\s*\}\);\s*\}/")
        ->and($avisos)->not->toContain('error_de_sesion')
        ->and(__('interfaz.js.sesion_vencida'))->not->toBe('interfaz.js.sesion_vencida')
        ->and(__('interfaz.js.sesion_vencida'))->not->toContain('origen');
});

test('FRONT-AUDITORIA AF-01: «Cerrar sesión» con un 401 o un 419 lleva al ingreso en vez de dejar el botón como estaba', function () {
    $sesion = scriptDeAuditoria('sesion.js');

    expect($sesion)->toMatch("/window\.Api\.solicitar\('DELETE', '\/sesion'\)\s*\.then\(function \(\) \{ irAlIngreso\(false\); \}\)\s*\.catch\(function \(error\) \{\s*(?:\/\/[^\\n]*\s*)?if \(error\.status === 401 \|\| error\.status === 419\) \{\s*irAlIngreso\(true\);\s*return;\s*\}\s*boton\.disabled = false;/");
});

test('FRONT-AUDITORIA AF-02: el panel ya no dice que no hay secciones; da la bienvenida con los accesos de cada rol, los mismos del menú y con sus mismos data-roles (CA-PAN-001)', function () {
    /** @var TestCase $this */
    usuarioDeAuditoria($this);
    $html = (string) $this->get('/panel')->assertOk()->getContent();

    preg_match('/<aside id="sidebar".*?<\/aside>/s', $html, $menu);
    preg_match('/<main\b.*?<\/main>/s', $html, $principal);
    $delMenu = accesosPorRol($menu[0] ?? '', '//li[@data-roles][contains(@class, "nav-item")]');
    $delPanel = accesosPorRol($principal[0] ?? '', '//nav[@id="accesos"]//li[@data-roles]');

    expect($delPanel)->not->toBeEmpty()
        ->and($delPanel)->toBe($delMenu)
        ->and($principal[0] ?? '')->toMatch('/<nav id="accesos" aria-labelledby="accesos-titulo" data-roles="docente entrenador" hidden>/')
        ->and($principal[0] ?? '')->toContain(e(__('interfaz.panel.accesos')))
        ->and(File::get(resource_path('views/panel.blade.php')))->not->toContain('sin_secciones')
        ->and(__('interfaz.panel.sin_secciones'))->toBe('interfaz.panel.sin_secciones');
});
