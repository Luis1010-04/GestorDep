<?php

use Illuminate\Support\Facades\File;
use Src\Compartido\Dominio\Identificador;
use Src\Identidad\Infraestructura\Modelos\UsuarioModelo;
use Tests\TestCase;

/** Páginas nuevas de FRONT-R8a: ruta => script de módulo. */
const PAGINAS_DE_RENDIMIENTO = [
    '/rendimiento/pendientes' => '/assets/js/modulos/pendientes/index.js',
    '/rendimiento/plantillas' => '/assets/js/modulos/plantillas/index.js',
];

function usuarioDeRendimiento(TestCase $prueba): void
{
    $usuario = new UsuarioModelo;
    $usuario->id = Identificador::generar()->valor();
    $prueba->actingAs($usuario, 'web');
}

function documentoDeRendimiento(string $html): DOMXPath
{
    $documento = new DOMDocument;
    libxml_use_internal_errors(true);
    $documento->loadHTML('<?xml encoding="utf-8"?>'.$html);
    libxml_clear_errors();

    return new DOMXPath($documento);
}

function nodoDeRendimiento(DOMXPath $xpath, string $consulta, ?DOMNode $contexto = null): DOMElement
{
    $resultado = $xpath->query($consulta, $contexto);
    $nodo = $resultado === false ? null : $resultado->item(0);
    expect($nodo)->toBeInstanceOf(DOMElement::class, $consulta);

    /** @var DOMElement $nodo */
    return $nodo;
}

/** Cuántos nodos devuelve la consulta; una consulta inválida cuenta 0. */
function cuentaDeRendimiento(DOMXPath $xpath, string $consulta, ?DOMNode $contexto = null): int
{
    $resultado = $xpath->query($consulta, $contexto);

    return $resultado === false ? 0 : $resultado->length;
}

/**
 * Valor de un atributo en cada nodo de la consulta, en orden.
 *
 * @return list<string>
 */
function atributosDeRendimiento(DOMXPath $xpath, string $consulta, string $atributo, ?DOMNode $contexto = null): array
{
    $valores = [];
    foreach ($xpath->query($consulta, $contexto) ?: [] as $nodo) {
        /** @var DOMElement $nodo */
        $valores[] = $nodo->getAttribute($atributo);
    }

    return $valores;
}

/**
 * Controles de un formulario, en orden, como [name, tipo]; el tipo es el de input, o select o textarea.
 *
 * @return list<array{0: string, 1: string}>
 */
function controlesDeRendimiento(DOMXPath $xpath, string $id): array
{
    $formulario = nodoDeRendimiento($xpath, '//form[@id="'.$id.'"]');
    $controles = [];
    foreach ($xpath->query('.//input|.//select|.//textarea', $formulario) ?: [] as $control) {
        /** @var DOMElement $control */
        $controles[] = [$control->getAttribute('name'), $control->nodeName === 'input' ? ($control->getAttribute('type') ?: 'text') : $control->nodeName];
    }

    return $controles;
}

function paginaDeRendimiento(TestCase $prueba, string $ruta): string
{
    return (string) $prueba->get($ruta)->assertOk()->getContent();
}

function scriptDeRendimiento(string $archivo): string
{
    return File::get(public_path('assets/js/'.$archivo));
}

test('FRONT-R8a 1: /rendimiento/pendientes y /rendimiento/plantillas sin sesión redirigen a /ingreso sin contenido privado; con sesión responden 200 con el layout (CA-GEN-005)', function () {
    /** @var TestCase $this */
    $rutas = array_keys(PAGINAS_DE_RENDIMIENTO);
    foreach ($rutas as $ruta) {
        $respuesta = $this->get($ruta)->assertRedirect('/ingreso');
        expect(str_contains((string) $respuesta->getContent(), 'data-endpoint'))->toBeFalse($ruta);
    }

    usuarioDeRendimiento($this);
    foreach ($rutas as $ruta) {
        $this->get($ruta)->assertOk()
            ->assertSee('id="header"', false)->assertSee('id="sidebar"', false)->assertSee('id="footer"', false);
    }
});

test('FRONT-R8a 2: el menú agrupa «Rendimiento» con Pendientes de captura y Plantillas y métricas solo para el entrenador, ocultos hasta conocer la sesión, y marca la sección activa (CA-LAY-002)', function () {
    /** @var TestCase $this */
    usuarioDeRendimiento($this);
    preg_match('/<aside id="sidebar".*?<\/aside>/s', paginaDeRendimiento($this, '/rendimiento/plantillas'), $menu);

    expect($menu[0] ?? '')
        ->toMatch('/<li class="nav-heading" data-roles="entrenador" hidden>'.preg_quote(__('interfaz.menu.rendimiento'), '/').'<\/li>/')
        ->toMatch('/<li class="nav-item" data-roles="entrenador" hidden>\s*<a class="nav-link collapsed" href="\/rendimiento\/pendientes">/')
        ->toMatch('/<li class="nav-item" data-roles="entrenador" hidden>\s*<a class="nav-link" href="\/rendimiento\/plantillas" aria-current="page">/');
});

test('FRONT-R8a 3: los pendientes muestran fecha, equipo (por su nombre) y convocados sin rendimiento, en el orden de la API, con descarga y un enlace a la pestaña Rendimientos del partido; la acción no se exporta (HU-14 c3, CA-TAB-001 a 004)', function () {
    /** @var TestCase $this */
    usuarioDeRendimiento($this);
    $xpath = documentoDeRendimiento(paginaDeRendimiento($this, '/rendimiento/pendientes'));
    $tabla = nodoDeRendimiento($xpath, '//table[@id="tabla-pendientes"]');
    $script = scriptDeRendimiento('modulos/pendientes/index.js');

    expect($tabla->getAttribute('data-endpoint'))->toBe('GET /partidos/pendientes-de-rendimiento')
        ->and(atributosDeRendimiento($xpath, './/th', 'data-campo', $tabla))->toBe(['inicia_en', 'equipo_id', 'convocados_sin_rendimiento', 'partido_id'])
        ->and(atributosDeRendimiento($xpath, './/*[@data-orden]', 'data-orden', $tabla))->toBe([])
        ->and(atributosDeRendimiento($xpath, './/th[@class="no-exportar"]', 'data-campo', $tabla))->toBe(['partido_id'])
        ->and($script)->toContain("window.Tabla.todas('/equipos', { orden: 'nombre' }, Infinity)")
        ->and($script)->toContain("'/partidos/' + encodeURIComponent(partido) + '#rendimientos'")
        ->and($script)->not->toContain('orden: \'inicia_en\'')
        ->and($script)->not->toContain('descargas: false');
});

test('FRONT-R8a 4: las plantillas muestran nombre, posición, calificación mínima, ventana y si son de fábrica, con descarga; el único formulario es el de crearlas (enmienda FRONT-POSICIONES: llegó el catálogo de posiciones, PB-01); las métricas son un catálogo de consulta en modo cliente sin descarga (HU-15, plan R8a)', function () {
    /** @var TestCase $this */
    usuarioDeRendimiento($this);
    $html = paginaDeRendimiento($this, '/rendimiento/plantillas');
    $xpath = documentoDeRendimiento($html);
    $plantillas = nodoDeRendimiento($xpath, '//table[@id="tabla-plantillas"]');
    $metricas = nodoDeRendimiento($xpath, '//table[@id="tabla-metricas"]');
    $script = scriptDeRendimiento('modulos/plantillas/index.js');

    expect($plantillas->getAttribute('data-endpoint'))->toBe('GET /plantillas-evaluacion')
        ->and(atributosDeRendimiento($xpath, './/th', 'data-campo', $plantillas))->toBe(['nombre', 'posicion_id', 'calificacion_minima', 'ventana_partidos', 'es_de_fabrica'])
        ->and(atributosDeRendimiento($xpath, './/*[@data-orden]', 'data-orden', $plantillas))->toBe([])
        ->and($metricas->getAttribute('data-endpoint'))->toBe('GET /metricas')
        ->and(atributosDeRendimiento($xpath, './/th', 'data-campo', $metricas))->toBe(['nombre', 'tipo_dato', 'minimo', 'maximo'])
        ->and(atributosDeRendimiento($xpath, '//form', 'id'))->toBe(['formulario-plantilla'])
        ->and(substr_count($script, 'descargas: false'))->toBe(1)
        ->and($script)->toMatch("/window\.Tabla\.crear\(document\.getElementById\('tabla-metricas'\), \{[^}]*datos: metricas,[^}]*descargas: false/")
        ->and($script)->toMatch("/window\.Tabla\.crear\(document\.getElementById\('tabla-plantillas'\), \{\s*ruta: '\/plantillas-evaluacion',/");
});

test('FRONT-R8a 5: la página del partido separa en pestañas «Partido» (lo de FRONT-R7c, abierta) y «Rendimientos»; esta tiene la captura con exactamente los datos comunes del cuerpo y un bloque de métricas, y la tabla de los rendimientos que capturó el usuario, sin orden por la API (HU-14 c1, CA-FOR-001, CA-TAB-001)', function () {
    /** @var TestCase $this */
    usuarioDeRendimiento($this);
    $xpath = documentoDeRendimiento(paginaDeRendimiento($this, '/partidos/'.Identificador::generar()->valor()));
    $tabla = nodoDeRendimiento($xpath, '//table[@id="tabla-rendimientos"]');
    $panelPartido = nodoDeRendimiento($xpath, '//div[@id="pestana-partido"]');
    $panelRendimientos = nodoDeRendimiento($xpath, '//div[@id="pestana-rendimientos"]');

    expect(atributosDeRendimiento($xpath, '//ul[@role="tablist"]//button', 'id'))->toBe(['boton-partido', 'boton-rendimientos'])
        ->and($panelPartido->getAttribute('class'))->toBe('tab-pane fade show active')
        ->and($panelRendimientos->getAttribute('class'))->toBe('tab-pane fade')
        ->and(cuentaDeRendimiento($xpath, './/div[@id="datos-partido"]', $panelPartido))->toBe(1)
        ->and(cuentaDeRendimiento($xpath, './/table[@id="tabla-convocatoria"]', $panelPartido))->toBe(1)
        ->and(cuentaDeRendimiento($xpath, './/form[@id="formulario-rendimiento"]', $panelRendimientos))->toBe(1)
        ->and(nodoDeRendimiento($xpath, '//form[@id="formulario-rendimiento"]')->getAttribute('data-endpoint'))->toBe('POST /partidos/{partido}/rendimientos')
        ->and(controlesDeRendimiento($xpath, 'formulario-rendimiento'))->toBe([
            ['jugador_id', 'select'], ['minutos', 'number'], ['fue_titular', 'checkbox'], ['tarjetas_amarillas', 'number'],
            ['tarjetas_rojas', 'number'], ['calificacion_general', 'number'], ['observacion', 'textarea'],
        ])
        ->and(cuentaDeRendimiento($xpath, '//form[@id="formulario-rendimiento"]//div[@id="metricas-rendimiento"]'))->toBe(1)
        ->and(cuentaDeRendimiento($xpath, '//form[@id="formulario-rendimiento"]//*[@data-error-de="metricas"]'))->toBe(1)
        ->and($tabla->getAttribute('data-endpoint'))->toBe('GET /partidos/{partido}/rendimientos')
        ->and(atributosDeRendimiento($xpath, './/th', 'data-campo', $tabla))->toBe([
            'jugador_id', 'minutos', 'fue_titular', 'tarjetas_amarillas', 'tarjetas_rojas', 'calificacion_general', 'categoria_calificacion',
            'observacion', 'metricas', 'actualizado_en', 'id',
        ])
        ->and(atributosDeRendimiento($xpath, './/*[@data-orden]', 'data-orden', $tabla))->toBe([])
        ->and(atributosDeRendimiento($xpath, './/th[@class="no-exportar"]', 'data-campo', $tabla))->toBe(['id']);
});

test('FRONT-R8a 6: la captura arma un campo por métrica del catálogo y envía solo las que tienen valor, como metrica_id y valor entero; la observación vacía va como null (HU-14) (enmienda FRONT-POSICIONES: solo se ven las métricas de la posición del jugador, PB-01, orden del responsable del 05/12/2026)', function () {
    $script = scriptDeRendimiento('modulos/partidos/rendimientos.js');

    expect($script)->toContain("window.Api.solicitar('GET', '/metricas')")
        ->and($script)->toMatch('/function metricasConValor\(\) \{\s*return controlesDeMetrica\.filter\(function \(control\) \{\s*return control\.value !== \'\';\s*\}\);\s*\}/')
        ->and($script)->toContain('return { metrica_id: control.dataset.metrica, valor: Number(control.value) };')
        ->and($script)->toContain('datos.observacion = datos.observacion || null;')
        ->and($script)->toContain('campos.push({ control: control, columna: columna, posiciones: metrica.posiciones });');
});

test('FRONT-R8a 7: los errores de las métricas se muestran junto a la métrica enviada en esa posición (metricas.N.valor y metricas.N.metrica_id) y la obligatoria faltante junto al bloque de métricas; el resto, como en los demás formularios (CA-FOR-002, metrica_no_aplica_a_posicion, metrica_obligatoria_faltante)', function () {
    $script = scriptDeRendimiento('modulos/partidos/rendimientos.js');

    expect($script)->toContain("var indice = /^metricas\\.(\\d+)\\.(valor|metrica_id)$/.exec(detalle.campo || '');")
        ->and($script)->toContain('var control = indice ? enviadas[Number(indice[1])] : null;')
        ->and($script)->toContain("detalle.campo === 'metricas'")
        ->and($script)->toContain('window.Formularios.mostrarError(formularioRendimiento, avisoRendimiento, { status: error.status, mensaje: error.mensaje, errores: restantes });');
});

test('FRONT-R8a 8: solo se captura en un partido jugado; se ofrecen los convocados a los que el usuario aún no les capturó, con el nombre de la vista de la convocatoria (HU-14, partido_no_jugado, DA-29)', function () {
    $script = scriptDeRendimiento('modulos/partidos/rendimientos.js');

    expect($script)->toContain("var jugado = partido.estado === 'jugado';")
        ->and($script)->toContain('formularioRendimiento.hidden = !jugado;')
        ->and($script)->toContain('mensajeRendimiento.hidden = jugado;')
        ->and($script)->toContain("window.Tabla.todas(ruta + '/convocatoria/vista', {}, Infinity)")
        ->and($script)->toContain("window.Tabla.todas(ruta + '/rendimientos', {}, Infinity)")
        ->and($script)->toMatch('/\.filter\(function \(convocado\) \{\s*return !capturados\[convocado\.jugador\.id\];\s*\}\)/');
});

test('FRONT-R8a 9: corregir un rendimiento pide confirmación antes del PATCH, no envía jugador_id (el control queda deshabilitado) y reemplaza la lista completa de métricas (HU-14, CA-FOR-003, contrato de corregirRendimiento) (enmienda FRONT-AUDITORIA, AF-07: el título se arma con Tabla.reemplazar)', function () {
    $script = scriptDeRendimiento('modulos/partidos/rendimientos.js');

    expect($script)->toMatch("/window\.Avisos\.confirmar\(\{\s*titulo: window\.Tabla\.reemplazar\(tr\.corregir_titulo(?:[^{}]|\{[^{}]*\})*\}\)\.then\(function \(confirmado\) \{\s*if \(!confirmado\) \{[^}]*\}[^}]*?'PATCH', '\/rendimientos\/' \+ encodeURIComponent\(enCorreccion\.id\)/")
        ->and($script)->toContain('formularioRendimiento.elements.jugador_id.disabled = true;')
        ->and($script)->toContain('datos.metricas = metricasConValor().map(');
});

test('FRONT-R8a 10: la tabla de rendimientos muestra el jugador por su nombre, titular, la categoría y las métricas por su nombre del catálogo; no recalcula la categoría (HU-14, RN-06)', function () {
    $script = scriptDeRendimiento('modulos/partidos/rendimientos.js');

    expect($script)->toContain("{ data: 'jugador_id', texto: nombreDeJugador }")
        ->and($script)->toContain("{ data: 'categoria_calificacion', texto: function (categoria) { return tr.categorias[categoria] || categoria; } }")
        ->and($script)->toContain("{ data: 'metricas', texto: textoDeMetricas }")
        ->and($script)->not->toMatch('/\{ data: \'[^\']*\', orden: \'/');
});

test('FRONT-R8a 11: en la página del equipo, cada jugador tiene «Rendimiento», que muestra su desempeño y su umbral y permite fijar el umbral con una plantilla de su posición o con valores propios (HU-15, HU-16) (enmienda FRONT-POSICIONES: con el catálogo de posiciones hay selector de plantilla, PB-01)', function () {
    /** @var TestCase $this */
    usuarioDeRendimiento($this);
    $xpath = documentoDeRendimiento(paginaDeRendimiento($this, '/plantel/equipos/'.Identificador::generar()->valor()));
    $desempeno = nodoDeRendimiento($xpath, '//dl[@id="desempeno-jugador"]');
    $umbral = nodoDeRendimiento($xpath, '//dl[@id="umbral-jugador"]');
    $formulario = nodoDeRendimiento($xpath, '//form[@id="formulario-umbral"]');

    expect(nodoDeRendimiento($xpath, '//div[@id="tarjeta-rendimiento-jugador"]')->hasAttribute('hidden'))->toBeTrue()
        ->and($desempeno->getAttribute('data-endpoint'))->toBe('GET /equipos/{equipo}/jugadores/{jugador}/desempeno')
        ->and(atributosDeRendimiento($xpath, './/dd[@data-campo]', 'data-campo', $desempeno))->toBe([
            'resultado', 'promedio', 'calificacion_minima', 'ventana_partidos', 'partidos_considerados', 'calculado_en',
        ])
        ->and($umbral->getAttribute('data-endpoint'))->toBe('GET /equipos/{equipo}/jugadores/{jugador}/umbral')
        ->and(atributosDeRendimiento($xpath, './/dd[@data-campo]', 'data-campo', $umbral))->toBe([
            'origen', 'plantilla_id', 'calificacion_minima', 'ventana_partidos', 'vigente_desde',
        ])
        ->and($formulario->getAttribute('data-endpoint'))->toBe('PUT /equipos/{equipo}/jugadores/{jugador}/umbral')
        ->and(controlesDeRendimiento($xpath, 'formulario-umbral'))->toBe([['', 'select'], ['plantilla_id', 'select'], ['calificacion_minima', 'text'], ['ventana_partidos', 'number']])
        ->and(atributosDeRendimiento($xpath, '//select[@id="modo-umbral"]/option', 'value'))->toBe(['plantilla', 'propio'])
        ->and(nodoDeRendimiento($xpath, '//input[@name="calificacion_minima"]')->getAttribute('inputmode'))->toBe('decimal')
        ->and(scriptDeRendimiento('modulos/equipos/ver.js'))->toContain('<button type="button" class="btn btn-sm btn-outline-secondary boton-rendimiento"');
});

test('FRONT-R8a 12: con la plantilla de fábrica se envía el cuerpo vacío (los valores propios quedan deshabilitados); fijar el umbral pide confirmación porque cierra el vigente, y después se recargan el umbral y el desempeño; sin umbral aplicable o sin posición se avisa en su lugar (HU-15, HU-16, sin_umbral_aplicable) (enmienda FRONT-AUDITORIA, AF-07: el título se arma con Tabla.reemplazar)', function () {
    $script = scriptDeRendimiento('modulos/equipos/rendimiento.js');

    expect($script)->toMatch("/function alCambiarModo\(\) \{\s*var propio = modo\.value === 'propio';\s*formularioUmbral\.elements\.calificacion_minima\.disabled = !propio;\s*formularioUmbral\.elements\.ventana_partidos\.disabled = !propio;/")
        ->and($script)->toMatch("/window\.Avisos\.confirmar\(\{\s*titulo: window\.Tabla\.reemplazar\(tr\.fijar_titulo(?:[^{}]|\{[^{}]*\})*\}\)\.then\(function \(confirmado\) \{\s*if \(!confirmado\) \{[^}]*\}[^}]*?'PUT', rutaDelJugador\(\) \+ '\/umbral', window\.Formularios\.datos\(formularioUmbral\)/")
        ->and($script)->toMatch('/\.then\(function \(\) \{\s*window\.Avisos\.aviso\(tr\.umbral_fijado\);\s*cargarCriterio\(\);/')
        ->and($script)->toContain("window.Api.solicitar('GET', rutaDelJugador() + '/umbral')")
        ->and($script)->toContain("window.Api.solicitar('GET', rutaDelJugador() + '/desempeno')")
        ->and($script)->toContain('error.status === 404 ? tr.sin_posicion : error.mensaje');
});

test('FRONT-R8a 13: un enlace con #rendimientos abre la pestaña Rendimientos del partido (desde los pendientes)', function () {
    expect(scriptDeRendimiento('modulos/partidos/rendimientos.js'))->toMatch("/if \(window\.location\.hash === '#rendimientos'\) \{\s*botonRendimientos\.click\(\);\s*\}/");
});

test('FRONT-R8a 14: cada página carga sus scripts en orden: las nuevas, tabla.js y fechas.js antes del suyo; la del partido, rendimientos.js después de ver.js; la del equipo, rendimiento.js después de ver.js (DAF-07, DAF-18) (enmienda FRONT-POSICIONES: plantillas carga formularios.js y posiciones.js, porque ahora crea plantillas)', function () {
    /** @var TestCase $this */
    usuarioDeRendimiento($this);
    $casos = [
        '/rendimiento/pendientes' => ['/assets/js/comun/avisos.js', '/assets/js/comun/tabla.js', '/assets/js/comun/fechas.js', '/assets/js/modulos/pendientes/index.js'],
        '/rendimiento/plantillas' => ['/assets/js/comun/avisos.js', '/assets/js/comun/formularios.js', '/assets/js/comun/tabla.js', '/assets/js/comun/posiciones.js', '/assets/js/modulos/plantillas/index.js'],
        '/partidos/'.Identificador::generar()->valor() => ['/assets/js/comun/fechas.js', '/assets/js/modulos/partidos/ver.js', '/assets/js/modulos/partidos/rendimientos.js'],
        '/plantel/equipos/'.Identificador::generar()->valor() => ['/assets/js/comun/fechas.js', '/assets/js/modulos/equipos/ver.js', '/assets/js/modulos/equipos/rendimiento.js'],
    ];

    foreach ($casos as $ruta => $archivos) {
        $html = paginaDeRendimiento($this, $ruta);
        $orden = array_map(fn (string $archivo) => strpos($html, '<script src="'.$archivo.'"></script>'), $archivos);

        expect(in_array(false, $orden, true))->toBeFalse($ruta)
            ->and($orden)->toBe(collect($orden)->sort()->values()->all(), $ruta);
    }
});

test('FRONT-R8a 15: los textos de rendimiento salen de lang/es/interfaz.php', function () {
    /** @var TestCase $this */
    usuarioDeRendimiento($this);
    $this->get('/rendimiento/pendientes')->assertOk()->assertSee(__('interfaz.pendientes.titulo'));
    $this->get('/rendimiento/plantillas')->assertOk()->assertSee(__('interfaz.plantillas.titulo'));

    $claves = [
        'interfaz.menu.rendimiento', 'interfaz.menu.pendientes', 'interfaz.menu.plantillas',
        'interfaz.pendientes.ayuda', 'interfaz.pendientes.convocados', 'interfaz.plantillas.plantillas_titulo', 'interfaz.plantillas.metricas_titulo',
        'interfaz.partidos.pestanas.partido', 'interfaz.partidos.pestanas.rendimientos', 'interfaz.rendimientos.captura_titulo',
        'interfaz.rendimientos.captura_ayuda', 'interfaz.rendimientos.solo_jugado', 'interfaz.rendimientos.registrados_titulo',
        'interfaz.equipos.rendimiento_titulo', 'interfaz.equipos.desempeno_titulo', 'interfaz.equipos.umbral_titulo', 'interfaz.equipos.umbral_ayuda',
        'interfaz.js.rendimiento.rendimiento_capturado', 'interfaz.js.rendimiento.corregir_titulo', 'interfaz.js.rendimiento.rendimiento_corregido',
        'interfaz.js.rendimiento.categorias.sobresaliente', 'interfaz.js.rendimiento.resultados.no_pasa', 'interfaz.js.rendimiento.origenes.plantilla',
        'interfaz.js.rendimiento.fijar_titulo', 'interfaz.js.rendimiento.umbral_fijado', 'interfaz.js.rendimiento.sin_posicion',
        'interfaz.js.rendimiento.tipos_dato.entero',
    ];
    foreach ($claves as $clave) {
        expect(__($clave))->not->toBe($clave);
    }
});
