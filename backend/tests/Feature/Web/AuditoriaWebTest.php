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
        $enlaces = $xpath->query('.//a', $nodo);
        $enlace = $enlaces === false ? null : $enlaces->item(0);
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
        ->and($tabla)->toContain('return window.Fechas.aEntrada(new Date(), zona()).slice(0, 10);')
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
        $convocarEnLaVista = strpos($vista, '/assets/js/comun/convocar.js');
        expect($estatus)->not->toBeFalse($archivo)
            ->and($convocarEnLaVista)->not->toBeFalse($archivo)
            ->and($estatus)->toBeLessThan((int) $convocarEnLaVista);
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

test('FRONT-AUDITORIA AF-11: un error 422 marca su campo con aria-invalid, lo enlaza con su mensaje por aria-describedby y lleva el foco al primer campo con error; limpiar quita las dos marcas', function () {
    $formularios = scriptDeAuditoria('comun/formularios.js');

    expect($formularios)->toMatch("/control\.classList\.add\('is-invalid'\);\s*control\.setAttribute\('aria-invalid', 'true'\);\s*control\.setAttribute\('aria-describedby', idDelError\(formulario, nodo, detalle\.campo\)\);/")
        ->and($formularios)->toMatch("/function idDelError\(formulario, nodo, campo\) \{\s*if \(!nodo\.id\) \{\s*nodo\.id = \(formulario\.id \|\| 'formulario'\) \+ '-error-' \+ campo\.replace\(\/\[\^A-Za-z0-9_-\]\/g, '-'\);\s*\}\s*return nodo\.id;\s*\}/")
        ->and($formularios)->toMatch("/if \(primero\) \{\s*primero\.focus\(\);\s*\}\s*return sinCampo;/")
        ->and($formularios)->toMatch("/nodo\.classList\.remove\('is-invalid'\);\s*nodo\.removeAttribute\('aria-invalid'\);\s*nodo\.removeAttribute\('aria-describedby'\);/");
});

test('FRONT-AUDITORIA AF-12: el botón del menú lateral es un button con nombre de lang/es, que se alcanza con teclado; una hoja propia devuelve el foco visible a .btn-close', function () {
    /** @var TestCase $this */
    usuarioDeAuditoria($this);
    $html = (string) $this->get('/panel')->assertOk()->getContent();
    $layout = File::get(resource_path('views/layouts/app.blade.php'));
    $hojaDeLaPlantilla = strpos($layout, '/NiceAdmin/assets/css/style.css');

    expect($html)->toContain('<button type="button" class="toggle-sidebar-btn" aria-label="'.e(__('interfaz.menu.alternar')).'" aria-controls="sidebar">')
        ->and($html)->toContain('<i class="bi bi-list" aria-hidden="true"></i>')
        ->and($html)->not->toContain('<i class="bi bi-list toggle-sidebar-btn">')
        ->and(__('interfaz.menu.alternar'))->not->toBe('interfaz.menu.alternar')
        ->and($hojaDeLaPlantilla)->not->toBeFalse()
        ->and(strpos($layout, '/assets/css/comun/foco.css'))->toBeGreaterThan((int) $hojaDeLaPlantilla)
        ->and(File::get(public_path('assets/css/comun/foco.css')))->toMatch('/\.btn-close:focus-visible \{\s*box-shadow: var\(--bs-btn-close-focus-shadow\);\s*opacity: var\(--bs-btn-close-focus-opacity\);\s*\}/');
});

test('FRONT-AUDITORIA AF-13: los ocho colores de serie de las gráficas tienen contraste de al menos 3:1 sobre el fondo blanco (WCAG 1.4.11)', function () {
    preg_match('/var COLORES = \[([^\]]+)\];/', scriptDeAuditoria('comun/graficas.js'), $lista);
    preg_match_all("/'(#[0-9a-f]{6})'/", $lista[1] ?? '', $colores);
    $luminancia = function (string $hex): float {
        $canales = array_map(function (string $par): float {
            $valor = hexdec($par) / 255;

            return $valor <= 0.04045 ? $valor / 12.92 : (($valor + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));

        return 0.2126 * $canales[0] + 0.7152 * $canales[1] + 0.0722 * $canales[2];
    };

    expect($colores[1])->toHaveCount(8);
    foreach ($colores[1] as $color) {
        expect(1.05 / ($luminancia($color) + 0.05))->toBeGreaterThanOrEqual(3.0, $color);
    }
});

test('FRONT-AUDITORIA AF-14: al cerrar una tarjeta en línea el foco vuelve al botón que la abrió, si sigue en la página; el aviso breve dura 5 s y se pausa con el cursor', function () {
    $formularios = scriptDeAuditoria('comun/formularios.js');
    $avisos = scriptDeAuditoria('comun/avisos.js');

    expect($formularios)->toContain('var abridores = new WeakMap();')
        ->and($formularios)->toMatch("/function recordarAbridor\(tarjeta\) \{\s*abridores\.set\(tarjeta, document\.activeElement\);\s*\}/")
        ->and($formularios)->toMatch("/function devolverFoco\(tarjeta\) \{\s*var abridor = abridores\.get\(tarjeta\);\s*abridores\.delete\(tarjeta\);\s*if \(abridor && abridor\.isConnected && abridor\.getClientRects\(\)\.length > 0\) \{\s*abridor\.focus\(\);\s*\}\s*\}/")
        ->and($avisos)->toContain('timer: 5000,')
        ->and($avisos)->not->toContain('timer: 1500')
        ->and($avisos)->toMatch("/didOpen: function \(ventana\) \{\s*ventana\.addEventListener\('mouseenter', window\.Swal\.stopTimer\);\s*ventana\.addEventListener\('mouseleave', window\.Swal\.resumeTimer\);\s*\}/");

    $tarjetas = [
        'modulos/entrenamientos/ver.js' => [['tarjetaCorreccion', 'tarjetaCorreccion']],
        'modulos/equipos/ver.js' => [['tarjetaPosicion', 'tarjetaPosicion']],
        'modulos/equipos/rendimiento.js' => [['tarjeta', 'tarjeta']],
        'modulos/materias/ver.js' => [['tarjetaCorreccionCalificacion', 'tarjetaCorreccionCalificacion'], ['tarjetaCorreccionAsistencia', 'tarjetaCorreccionAsistencia']],
        'modulos/partidos/rendimientos.js' => [['formularioRendimiento', 'formularioRendimiento']],
        'modulos/jugadores/ver.js' => [['tarjetaBaja', 'tarjetaBaja'], ['document.getElementById(id)', 'tarjeta'], ['tarjetaLesion', 'tarjeta']],
    ];
    foreach ($tarjetas as $archivo => $pares) {
        $script = scriptDeAuditoria($archivo);
        foreach ($pares as [$alAbrir, $alCerrar]) {
            expect(str_contains($script, 'window.Formularios.recordarAbridor('.$alAbrir.');'))->toBeTrue($archivo.': abre '.$alAbrir)
                ->and(str_contains($script, 'window.Formularios.devolverFoco('.$alCerrar.');'))->toBeTrue($archivo.': cierra '.$alCerrar);
        }
    }
});

test('FRONT-AUDITORIA, orden anterior: en las páginas del equipo, del entrenamiento y del partido, el lugar, el rival, el torneo y el responsable se declaran por el nombre que muestran (lugar.nombre, rival.nombre, torneo.nombre, responsable.nombre), no por su identificador', function () {
    /** @var TestCase $this */
    usuarioDeAuditoria($this);
    $paginas = [
        '/plantel/equipos/'.Identificador::generar()->valor() => [
            'tabla-entrenamientos' => ['lugar.nombre', 'responsable.nombre'],
            'tabla-partidos' => ['rival.nombre', 'lugar.nombre', 'torneo.nombre'],
        ],
        '/entrenamientos/'.Identificador::generar()->valor() => ['datos-entrenamiento' => ['lugar.nombre', 'responsable.nombre']],
        '/partidos/'.Identificador::generar()->valor() => ['datos-partido' => ['rival.nombre', 'lugar.nombre', 'torneo.nombre']],
    ];

    foreach ($paginas as $ruta => $bloques) {
        $documento = new DOMDocument;
        @$documento->loadHTML('<?xml encoding="utf-8"?>'.$this->get($ruta)->assertOk()->getContent());
        $xpath = new DOMXPath($documento);
        foreach ($bloques as $id => $nombres) {
            $campos = [];
            foreach ($xpath->query('//*[@id="'.$id.'"]//*[@data-campo]') ?: [] as $nodo) {
                $campos[] = $nodo instanceof DOMElement ? $nodo->getAttribute('data-campo') : '';
            }
            expect(array_values(array_intersect($campos, ['lugar_id', 'rival_id', 'torneo_id', 'responsable_id'])))->toBe([], $ruta.' #'.$id)
                ->and(array_values(array_intersect($campos, $nombres)))->toBe($nombres, $ruta.' #'.$id);
        }
    }
});

/** Dentro del contenedor los guiones se montan en /scripts; fuera (integración continua), están junto a backend/. */
function guionDeDemo(): string
{
    $carpeta = is_dir('/scripts/demo') ? '/scripts/demo' : dirname(__DIR__, 4).'/scripts/demo';

    return File::get($carpeta.'/datos-demo.php');
}

test('FRONT-AUDITORIA AF-08: datos-demo.php tiene su propia guardia: antes de crear cuentas o llamar a la API, se detiene si la base (db) no es el contenedor de gestordep-front', function () {
    $guion = guionDeDemo();
    $llamada = strpos($guion, "\nexigirEntornoDelFront();\n");

    expect($guion)->toContain("const CONTENEDOR_DE_LA_BASE = 'gestordep-front-db-1';")
        ->and($guion)->toMatch('/function exigirEntornoDelFront\(\): void\s*\{\s*\$base = gethostbyname\(\'db\'\);\s*\$delFront = gethostbyname\(CONTENEDOR_DE_LA_BASE\);\s*if \(\$delFront === CONTENEDOR_DE_LA_BASE \|\| \$base !== \$delFront\) \{\s*fallar\(/')
        ->and($llamada)->not->toBeFalse()
        ->and($llamada)->toBeLessThan((int) strpos($guion, "match (\$argv[1] ?? '')"));
});

test('FRONT-AUDITORIA AF-04: el texto de la SIL Open Font License 1.1 acompaña a vfs_fonts.js de pdfmake, con el aviso de copyright de las Roboto que incrusta, tal como lo distribuye su proyecto (googlefonts/roboto-classic)', function () {
    $licencia = public_path('assets/vendor/pdfmake/OFL.txt');
    $aviso = 'Copyright 2011 The Roboto Project Authors (https://github.com/googlefonts/roboto-classic)';
    preg_match('/"Roboto-Regular\.ttf"\s*:\s*"([A-Za-z0-9+\/=]+)"/', File::get(public_path('assets/vendor/pdfmake/vfs_fonts.js')), $fuente);

    expect(File::exists($licencia))->toBeTrue()
        ->and(hash_file('sha256', $licencia))->toBe('061402327a96aadb0bfb694a960ed289ecd38d383e396243831ab81feb109c41')
        ->and(File::get($licencia))->toStartWith($aviso."\n")
        ->and(File::get($licencia))->toContain('SIL OPEN FONT LICENSE Version 1.1 - 26 February 2007')
        ->and($fuente)->toHaveCount(2)
        ->and(str_contains((string) base64_decode($fuente[1] ?? ''), mb_convert_encoding($aviso, 'UTF-16BE', 'UTF-8')))->toBeTrue();
});
