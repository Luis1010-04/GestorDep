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

    expect($avisos)->toMatch("/if \(detalle && detalle\.status === 419\) \{\s*return mostrar\(\{ icon: 'error', text: textos\.sesion_vencida, allowOutsideClick: false \}\)\.then\(function \(\) \{\s*window\.location\.assign\('\/ingreso\?expirada=1'\);\s*\}\);\s*\}/")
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

test('FRONT-AUDITORIA AF-05: «Generado el…» y la fecha del nombre del archivo de las descargas salen en la zona de presentación (data-zona del layout), no en la del navegador (DAF-18)', function () {
    $tabla = scriptDeAuditoria('comun/tabla.js');

    expect($tabla)->toContain("function zona() {\n        return document.body.dataset.zona;\n    }")
        ->and($tabla)->toContain("return window.Fechas.aEntrada(new Date(), zona()).slice(0, 10);")
        ->and($tabla)->toContain('return window.Fechas.mostrar(new Date(), zona());')
        ->and($tabla)->not->toContain('toLocaleString')
        ->and($tabla)->not->toContain('getFullYear')
        ->and(File::get(resource_path('views/layouts/app.blade.php')))->toContain('data-zona="{{ config(\'app.zona_presentacion\') }}"');

    foreach (File::allFiles(resource_path('views/modulos')) as $vista) {
        $contenido = File::get($vista->getPathname());
        if (! str_contains($contenido, 'dataTables.buttons.min.js')) {
            continue;
        }
        // tabla.js usa Fechas solo al descargar, así que basta con que la página lo cargue.
        expect(str_contains($contenido, '/assets/js/comun/fechas.js'))->toBeTrue($vista->getRelativePathname());
    }
});

test('FRONT-AUDITORIA AF-06: «Descargar todo» de las pruebas físicas usa el tipo de prueba del filtro aplicado, no el que quedó elegido sin aplicar', function () {
    $ficha = scriptDeAuditoria('modulos/jugadores/ver.js');

    expect($ficha)->toMatch("/filtrosPruebas\.addEventListener\('submit', function \(evento\) \{\s*evento\.preventDefault\(\);\s*tipoDePruebaAplicado = filtrosPruebas\.elements\['filtro\[tipo_prueba_id\]'\]\.value;/")
        ->and($ficha)->toContain("return { 'filtro[tipo_prueba_id]': tipoDePruebaAplicado };")
        ->and($ficha)->not->toContain("return { 'filtro[tipo_prueba_id]': filtrosPruebas.elements");
});

test('FRONT-AUDITORIA AF-15: las descargas piden el dato «exportar» de cada columna; una columna puede dar su propio texto para la descarga y la pantalla no cambia', function () {
    $tabla = scriptDeAuditoria('comun/tabla.js');

    expect($tabla)->toContain("exportOptions: { columns: exportable, orthogonal: 'exportar' }")
        ->and($tabla)->toMatch("/var valor = tipo === 'exportar' && columna\.exportar \? columna\.exportar\(dato, fila\) : columna\.texto\(dato, fila\);\s*return tipo === 'display' \|\| tipo === 'exportar' \? escapar\(valor\) : valor;/")
        ->and($tabla)->toContain("var texto = window.DataTable.render.text();\n            definicion.render = Object.assign({ exportar: texto.display }, texto);");
});

test('FRONT-AUDITORIA AF-15: el estatus descarga la disponibilidad solo como «Disponible» o «No disponible» (con molestia cuenta como disponible) y no descarga el aviso pendiente', function () {
    $estatus = scriptDeAuditoria('comun/estatus.js');
    $pagina = scriptDeAuditoria('modulos/estatus/index.js');

    expect($estatus)->toMatch("/function textoParaDescargar\(estado\) \{\s*return estado\.estado === 'lesionado' \? te\.no_disponible : te\.disponible;\s*\}/")
        ->and($estatus)->toContain('textoParaDescargar: textoParaDescargar')
        ->and($pagina)->toContain("{ data: 'estado_oficial', texto: window.Estatus.textoDeEstado, exportar: window.Estatus.textoParaDescargar },")
        ->and($pagina)->toContain("{ data: 'aviso_pendiente', clase: 'no-exportar', texto: function (pendiente) { return pendiente ? tj.si : tj.no; } },")
        ->and(__('interfaz.js.estatus.disponible'))->toBe('Disponible')
        ->and(__('interfaz.js.estatus.no_disponible'))->toBe('No disponible');
});

test('FRONT-AUDITORIA AF-15: «para convocar» y los convocados descargan la disponibilidad solo como «Disponible» o «No disponible» y el estado físico sin peso, estatura ni IMC; la pantalla sigue igual', function () {
    $convocar = scriptDeAuditoria('comun/convocar.js');

    expect($convocar)->toMatch("/disponibilidad: function \(valor\) \{ return window\.Estatus\.textoParaDescargar\(valor\); \},\s*estado_fisico: function \(valor, zona\) \{ return textoDeEstadoFisico\(valor, zona, false\); \}/")
        ->and($convocar)->toMatch("/function textoDeEstadoFisico\(estado, zona, conMedicion\) \{\s*var partes = \[\];\s*var medicion = estado\.ultima_medicion;\s*if \(conMedicion !== false\) \{/")
        ->and($convocar)->toMatch("/if \(paraDescargar\[dimension\]\) \{\s*columna\.exportar = function \(valor\) \{ return paraDescargar\[dimension\]\(valor, zona\); \};\s*\}/")
        ->and(__('interfaz.js.convocar.sin_pruebas'))->not->toBe('interfaz.js.convocar.sin_pruebas');

    foreach (['modulos/equipos/ver.blade.php', 'modulos/partidos/ver.blade.php', 'modulos/jugadores/ver.blade.php'] as $archivo) {
        $vista = File::get(resource_path('views/'.$archivo));
        $estatus = strpos($vista, '/assets/js/comun/estatus.js');
        expect($estatus)->not->toBeFalse($archivo)
            ->and($estatus)->toBeLessThan(strpos($vista, '/assets/js/comun/convocar.js'));
    }
});

test('FRONT-AUDITORIA AF-07: ningún script sustituye marcadores con String.replace (interpreta $& y similares en los valores de la API); todos usan Tabla.reemplazar, y cada página que lo usa carga tabla.js', function () {
    $conReplace = collect(File::allFiles(public_path('assets/js')))
        ->filter(fn ($archivo) => str_contains(File::get($archivo->getPathname()), ".replace(':"))
        ->map(fn ($archivo) => $archivo->getRelativePathname())
        ->values()
        ->all();

    expect($conReplace)->toBe([])
        ->and(scriptDeAuditoria('comun/tabla.js'))->toContain('window.Tabla = { crear: crear, todas: todas, escapar: escapar, reemplazar: reemplazar };');

    foreach (File::allFiles(resource_path('views')) as $vista) {
        preg_match_all('~<script src="(/assets/js/[^"]+)"~', File::get($vista->getPathname()), $scripts);
        $usaReemplazar = collect($scripts[1])->contains(fn (string $script) => str_contains(File::get(public_path($script)), 'window.Tabla.reemplazar('));
        if ($usaReemplazar) {
            expect(in_array('/assets/js/comun/tabla.js', $scripts[1], true))->toBeTrue($vista->getRelativePathname());
        }
    }
});
