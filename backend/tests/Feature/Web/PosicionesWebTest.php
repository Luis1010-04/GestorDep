<?php

use cebe\openapi\Reader;
use cebe\openapi\spec\MediaType;
use cebe\openapi\spec\Operation;
use cebe\openapi\spec\PathItem;
use cebe\openapi\spec\RequestBody;
use cebe\openapi\spec\Schema;
use Illuminate\Support\Facades\File;
use Src\Compartido\Dominio\Identificador;
use Src\Identidad\Infraestructura\Modelos\UsuarioModelo;
use Tests\TestCase;

/*
 * FRONT-POSICIONES: lo que esperaba el catálogo de posiciones (PB-01, PT-17), por la orden del responsable del 05/12/2026,
 * 08:09: la alineación (R7c), crear plantillas y el selector de plantilla del umbral (R8a), y las métricas de la posición
 * del jugador en la captura de rendimiento.
 */

function usuarioDePosicionesWeb(TestCase $prueba): void
{
    $usuario = new UsuarioModelo;
    $usuario->id = Identificador::generar()->valor();
    $prueba->actingAs($usuario, 'web');
}

function paginaDePosicionesWeb(TestCase $prueba, string $ruta): string
{
    return (string) $prueba->get($ruta)->assertOk()->getContent();
}

function documentoDePosicionesWeb(string $html): DOMXPath
{
    $documento = new DOMDocument;
    libxml_use_internal_errors(true);
    $documento->loadHTML('<?xml encoding="utf-8"?>'.$html);
    libxml_clear_errors();

    return new DOMXPath($documento);
}

function nodoDePosicionesWeb(DOMXPath $xpath, string $consulta, ?DOMNode $contexto = null): DOMElement
{
    $resultado = $xpath->query($consulta, $contexto);
    $nodo = $resultado === false ? null : $resultado->item(0);
    expect($nodo)->toBeInstanceOf(DOMElement::class, $consulta);

    /** @var DOMElement $nodo */
    return $nodo;
}

/**
 * Valor de un atributo en cada nodo de la consulta, en orden.
 *
 * @return list<string>
 */
function atributosDePosicionesWeb(DOMXPath $xpath, string $consulta, string $atributo, ?DOMNode $contexto = null): array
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
function controlesDePosicionesWeb(DOMXPath $xpath, string $id): array
{
    $formulario = nodoDePosicionesWeb($xpath, '//form[@id="'.$id.'"]');
    $controles = [];
    foreach ($xpath->query('.//input|.//select|.//textarea', $formulario) ?: [] as $control) {
        /** @var DOMElement $control */
        $controles[] = [$control->getAttribute('name'), $control->nodeName === 'input' ? ($control->getAttribute('type') ?: 'text') : $control->nodeName];
    }

    return $controles;
}

function scriptDePosicionesWeb(string $archivo): string
{
    return File::get(public_path('assets/js/'.$archivo));
}

/**
 * Los valores del enum rol_alineacion en el cuerpo de PUT /partidos/{partido}/alineacion.
 *
 * @return list<string>
 */
function rolesDeAlineacionDelContrato(): array
{
    $ruta = Reader::readFromYamlFile(base_path('../docs/api/openapi.yaml'))->paths['/partidos/{partido}/alineacion'] ?? null;
    expect($ruta)->toBeInstanceOf(PathItem::class);
    /** @var PathItem $ruta */
    $operacion = $ruta->put;
    $cuerpo = $operacion instanceof Operation ? $operacion->requestBody : null;
    $contenido = $cuerpo instanceof RequestBody ? ($cuerpo->content['application/json'] ?? null) : null;
    $esquema = $contenido instanceof MediaType ? $contenido->schema : null;
    $lista = $esquema instanceof Schema ? ($esquema->properties['alineacion'] ?? null) : null;
    $elemento = $lista instanceof Schema ? $lista->items : null;
    $rol = $elemento instanceof Schema ? ($elemento->properties['rol_alineacion'] ?? null) : null;
    expect($rol)->toBeInstanceOf(Schema::class);

    /** @var Schema $rol */
    return array_values(array_map('strval', $rol->enum));
}

test('FRONT-POSICIONES 1: comun/posiciones.js pide GET /posiciones una sola vez y traduce el código de la posición del jugador en un equipo (Jugador.equipos[].posicion) a posicion_id; las páginas del partido, del equipo y de plantillas lo cargan antes de sus scripts, que no piden el catálogo por su cuenta (PB-01, PT-17)', function () {
    /** @var TestCase $this */
    usuarioDePosicionesWeb($this);
    $comun = scriptDePosicionesWeb('comun/posiciones.js');
    $casos = [
        '/partidos/'.Identificador::generar()->valor() => ['/assets/js/comun/tabla.js', '/assets/js/comun/posiciones.js', '/assets/js/modulos/partidos/ver.js', '/assets/js/modulos/partidos/rendimientos.js'],
        '/plantel/equipos/'.Identificador::generar()->valor() => ['/assets/js/comun/tabla.js', '/assets/js/comun/posiciones.js', '/assets/js/modulos/equipos/ver.js', '/assets/js/modulos/equipos/rendimiento.js'],
        '/rendimiento/plantillas' => ['/assets/js/comun/formularios.js', '/assets/js/comun/tabla.js', '/assets/js/comun/posiciones.js', '/assets/js/modulos/plantillas/index.js'],
    ];

    expect(substr_count($comun, "window.Api.solicitar('GET', '/posiciones')"))->toBe(1)
        ->and($comun)->toMatch('/function cargar\(\) \{\s*if \(!catalogo\) \{\s*catalogo = window\.Api\.solicitar\(\'GET\', \'\/posiciones\'\)/')
        ->and($comun)->toContain('porCodigo[posicion.codigo] = posicion;')
        ->and($comun)->toContain('idDeCodigo: function (codigo) { return porCodigo[codigo] ? porCodigo[codigo].id : null; }')
        ->and($comun)->toContain('return membresia ? membresia.posicion : null;')
        ->and($comun)->toContain('window.Posiciones = { cargar: cargar, codigoEnEquipo: codigoEnEquipo };');
    $usos = [];
    foreach (['modulos/partidos/ver.js', 'modulos/partidos/rendimientos.js', 'modulos/equipos/rendimiento.js', 'modulos/plantillas/index.js'] as $archivo) {
        $script = scriptDePosicionesWeb($archivo);
        $usos[$archivo] = ['pide_el_catalogo' => str_contains($script, "'/posiciones'"), 'usa_el_comun' => str_contains($script, 'window.Posiciones.cargar()')];
    }
    expect($usos)->toBe(array_fill_keys(array_keys($usos), ['pide_el_catalogo' => false, 'usa_el_comun' => true]));
    foreach ($casos as $ruta => $archivos) {
        $html = paginaDePosicionesWeb($this, $ruta);
        $orden = array_map(fn (string $archivo) => strpos($html, '<script src="'.$archivo.'"></script>'), $archivos);

        expect(in_array(false, $orden, true))->toBeFalse($ruta)
            ->and($orden)->toBe(collect($orden)->sort()->values()->all(), $ruta);
    }
});

test('FRONT-POSICIONES 2: la pestaña Partido tiene la tarjeta de la alineación, oculta hasta saber que el partido está programado, con el formulario de PUT /partidos/{partido}/alineacion y sin controles fijos (hay una fila por convocado); la tabla de convocados suma la posición y el rol (R7c, HU-13, DA-31, DA-32)', function () {
    /** @var TestCase $this */
    usuarioDePosicionesWeb($this);
    $xpath = documentoDePosicionesWeb(paginaDePosicionesWeb($this, '/partidos/'.Identificador::generar()->valor()));
    $panel = nodoDePosicionesWeb($xpath, '//div[@id="pestana-partido"]');
    $tarjeta = nodoDePosicionesWeb($xpath, './/div[@id="tarjeta-alineacion"]', $panel);
    $formulario = nodoDePosicionesWeb($xpath, './/form[@id="formulario-alineacion"]', $tarjeta);

    expect($tarjeta->hasAttribute('hidden'))->toBeTrue()
        ->and($formulario->getAttribute('data-endpoint'))->toBe('PUT /partidos/{partido}/alineacion')
        ->and(controlesDePosicionesWeb($xpath, 'formulario-alineacion'))->toBe([])
        ->and(atributosDePosicionesWeb($xpath, './/div[@id="filas-alineacion"]', 'id', $formulario))->toBe(['filas-alineacion'])
        ->and(atributosDePosicionesWeb($xpath, './/*[@data-error-de]', 'data-error-de', $formulario))->toBe(['alineacion'])
        ->and(nodoDePosicionesWeb($xpath, './/p[@id="alineacion-sin-convocados"]', $formulario)->hasAttribute('hidden'))->toBeFalse()
        ->and(atributosDePosicionesWeb($xpath, '//table[@id="tabla-convocatoria"]//th', 'data-campo'))->toBe(['jugador_id', 'posicion_id', 'rol_alineacion', 'actualizado_en', 'id']);
});

test('FRONT-POSICIONES 3: la alineación arma una fila por convocado con su posición (del catálogo) y su rol (los del contrato); envía solo los convocados con posición o rol, como jugador_id, posicion_id y rol_alineacion, y quien queda sin ninguno sale de la alineación; los errores alineacion.N van en la fila N; tras guardar se pintan la convocatoria que responde la API y la tabla; solo mientras está programado (R7c, HU-13, partido_no_programado)', function () {
    $script = scriptDePosicionesWeb('modulos/partidos/ver.js');

    expect($script)->toContain('tarjetaAlineacion.hidden = !programado;')
        ->and($script)->toContain('pintarAlineacion(listas[1]);')
        ->and($script)->toContain('fila.dataset.jugador = convocatoria.jugador_id;')
        ->and($script)->toContain('posiciones.lista.map(function (posicion) { return [posicion.id, posicion.nombre]; })')
        ->and($script)->toContain("['titular', 'suplente'].map(function (rol) { return [rol, tc.roles_alineacion[rol]]; })")
        ->and(rolesDeAlineacionDelContrato())->toBe(['titular', 'suplente'])
        ->and($script)->toContain("selector.value = convocatoria[campo] || '';")
        ->and($script)->toContain("return campoDeFila(fila, 'posicion_id').value !== '' || campoDeFila(fila, 'rol_alineacion').value !== '';")
        ->and($script)->toContain("return { jugador_id: fila.dataset.jugador, posicion_id: campoDeFila(fila, 'posicion_id').value, rol_alineacion: campoDeFila(fila, 'rol_alineacion').value };")
        ->and($script)->toContain("window.Api.solicitar('PUT', ruta + '/alineacion', { alineacion: enviadas.map(entradaDeAlineacion) })")
        ->and($script)->toContain("var indice = /^alineacion\\.(\\d+)\\.(jugador_id|posicion_id|rol_alineacion)$/.exec(detalle.campo || '');")
        ->and($script)->toContain('var fila = indice ? enviadas[Number(indice[1])] : null;')
        ->and($script)->toMatch('/\.then\(function \(respuesta\) \{\s*pintarAlineacion\(respuesta\.datos\);\s*tablaConvocatoria\.recargar\(\);\s*window\.Avisos\.aviso\(tc\.alineacion_guardada\);/')
        ->and($script)->toContain("{ data: 'posicion_id', texto: function (id) { return id === null ? tc.sin_alineacion : posiciones.nombre(id); } }")
        ->and($script)->toContain("{ data: 'rol_alineacion', texto: function (rol) { return rol === null ? tc.sin_alineacion : tc.roles_alineacion[rol] || rol; } }");
});

test('FRONT-POSICIONES 4: la página de plantillas permite crear una plantilla propia con nombre, posición (del catálogo), calificación mínima (texto decimal) y ventana, con POST /plantillas-evaluacion; la tabla muestra la posición por su nombre y se recarga al crear (R8a, HU-15, RN-07, plantilla_duplicada)', function () {
    /** @var TestCase $this */
    usuarioDePosicionesWeb($this);
    $xpath = documentoDePosicionesWeb(paginaDePosicionesWeb($this, '/rendimiento/plantillas'));
    $script = scriptDePosicionesWeb('modulos/plantillas/index.js');

    expect(nodoDePosicionesWeb($xpath, '//form[@id="formulario-plantilla"]')->getAttribute('data-endpoint'))->toBe('POST /plantillas-evaluacion')
        ->and(controlesDePosicionesWeb($xpath, 'formulario-plantilla'))->toBe([['nombre', 'text'], ['posicion_id', 'select'], ['calificacion_minima', 'text'], ['ventana_partidos', 'number']])
        ->and(atributosDePosicionesWeb($xpath, '//form[@id="formulario-plantilla"]//select[@name="posicion_id"]/option', 'value'))->toBe([''])
        ->and(nodoDePosicionesWeb($xpath, '//form[@id="formulario-plantilla"]//input[@name="calificacion_minima"]')->getAttribute('inputmode'))->toBe('decimal')
        ->and(atributosDePosicionesWeb($xpath, '//form[@id="formulario-plantilla"]//*[@data-error-de]', 'data-error-de'))->toBe(['nombre', 'posicion_id', 'calificacion_minima', 'ventana_partidos'])
        ->and(atributosDePosicionesWeb($xpath, '//table[@id="tabla-plantillas"]//th', 'data-campo'))->toBe(['nombre', 'posicion_id', 'calificacion_minima', 'ventana_partidos', 'es_de_fabrica'])
        ->and($script)->toMatch('/posiciones\.lista\.forEach\(function \(posicion\) \{\s*formulario\.elements\.posicion_id\.add\(new Option\(posicion\.nombre, posicion\.id\)\);/')
        ->and($script)->toContain("{ data: 'posicion_id', texto: function (id) { return posiciones.nombre(id); } }")
        ->and($script)->toContain("window.Api.solicitar('POST', '/plantillas-evaluacion', window.Formularios.datos(formulario))")
        ->and($script)->toMatch('/\.then\(function \(\) \{\s*formulario\.reset\(\);\s*tablaPlantillas\.recargar\(\);\s*window\.Avisos\.aviso\(tr\.plantilla_creada\);/')
        ->and($script)->toContain('return window.Formularios.mostrarError(formulario, aviso, error);');
});

test('FRONT-POSICIONES 5: al fijar el umbral con una plantilla se elige cuál: la de fábrica de su posición (opción vacía, cuerpo vacío) o una plantilla propia de la posición del jugador en el equipo (GET /plantillas-evaluacion con filtro[posicion_id]), como plantilla_id; con valores propios el selector queda oculto y deshabilitado (R8a, HU-15, plantilla_de_otra_posicion)', function () {
    /** @var TestCase $this */
    usuarioDePosicionesWeb($this);
    $xpath = documentoDePosicionesWeb(paginaDePosicionesWeb($this, '/plantel/equipos/'.Identificador::generar()->valor()));
    $grupo = nodoDePosicionesWeb($xpath, '//form[@id="formulario-umbral"]//div[@data-plantilla]');
    $selector = nodoDePosicionesWeb($xpath, './/select', $grupo);
    $script = scriptDePosicionesWeb('modulos/equipos/rendimiento.js');

    expect(controlesDePosicionesWeb($xpath, 'formulario-umbral'))->toBe([['', 'select'], ['plantilla_id', 'select'], ['calificacion_minima', 'text'], ['ventana_partidos', 'number']])
        ->and($grupo->hasAttribute('hidden'))->toBeFalse()
        ->and($selector->hasAttribute('data-opcional'))->toBeTrue()
        ->and($selector->hasAttribute('disabled'))->toBeFalse()
        ->and(atributosDePosicionesWeb($xpath, './/option', 'value', $selector))->toBe([''])
        ->and(atributosDePosicionesWeb($xpath, '//select[@id="modo-umbral"]/option', 'value'))->toBe(['plantilla', 'propio'])
        ->and($script)->toContain("var grupoPlantilla = formularioUmbral.querySelector('[data-plantilla]');")
        ->and($script)->toContain('posicion: window.Posiciones.codigoEnEquipo(fila, seccion.dataset.equipo)')
        ->and($script)->toContain("return posicionId === null ? [] : window.Tabla.todas('/plantillas-evaluacion', { 'filtro[posicion_id]': posicionId }, Infinity);")
        ->and($script)->toMatch('/\.filter\(function \(plantilla\) \{\s*return !plantilla\.es_de_fabrica;\s*\}\)\.forEach\(function \(plantilla\) \{\s*selector\.add\(new Option\(plantilla\.nombre, plantilla\.id\)\);/')
        ->and($script)->toMatch('/function alCambiarModo\(\) \{[^}]*\}\);\s*formularioUmbral\.elements\.plantilla_id\.disabled = propio;\s*grupoPlantilla\.hidden = propio;/');
});

test('FRONT-POSICIONES 6: la captura muestra solo las métricas de la posición del jugador en el equipo del partido (Jugador.equipos[] de GET /jugadores), en el orden de esa posición; la corrección, las de la posición con que se capturó; sin jugador elegido, ninguna; las que se ocultan se vacían, así que no se envían (R8a, HU-14 c1, DD-05)', function () {
    /** @var TestCase $this */
    usuarioDePosicionesWeb($this);
    $xpath = documentoDePosicionesWeb(paginaDePosicionesWeb($this, '/partidos/'.Identificador::generar()->valor()));
    $script = scriptDePosicionesWeb('modulos/partidos/rendimientos.js');

    expect(nodoDePosicionesWeb($xpath, '//form[@id="formulario-rendimiento"]//div[@id="metricas-sin-jugador"]')->hasAttribute('hidden'))->toBeFalse()
        ->and($script)->toContain("window.Tabla.todas('/jugadores', { 'filtro[equipo_id]': equipoId }, Infinity)")
        ->and($script)->toContain('posicionDeJugador[jugadorDelEquipo.id] = resultados[0].idDeCodigo(window.Posiciones.codigoEnEquipo(jugadorDelEquipo, equipoId));')
        ->and($script)->toContain('Promise.all([cargarConvocados(), cargarPosicionesDelEquipo(partido.equipo_id)])')
        ->and($script)->toMatch('/var visible = !sinJugador && \(posicionId === null \|\| enLaPosicion !== undefined\);\s*campo\.columna\.hidden = !visible;\s*if \(!visible\) \{\s*campo\.control\.value = \'\';/')
        ->and($script)->toMatch('/visibles\.sort\(function \(a, b\) \{\s*return a\.orden - b\.orden;\s*\}\)\.forEach\(function \(visible\) \{\s*bloqueDeMetricas\.appendChild\(visible\.columna\);/')
        ->and($script)->toMatch("/formularioRendimiento\.elements\.jugador_id\.addEventListener\('change', function \(\) \{\s*mostrarMetricasDe\(posicionDelElegido\(\)\);/")
        ->and($script)->toContain('mostrarMetricasDe(rendimiento.posicion_id);')
        ->and($script)->toMatch('/formularioRendimiento\.reset\(\);\s*mostrarMetricasDe\(null\);/');
});

test('FRONT-POSICIONES 7: los textos nuevos salen de lang/es/interfaz.php', function () {
    $claves = [
        'interfaz.partidos.alineacion_titulo', 'interfaz.partidos.alineacion_ayuda', 'interfaz.partidos.alineacion_sin_convocados',
        'interfaz.partidos.guardar_alineacion', 'interfaz.partidos.posicion', 'interfaz.partidos.rol',
        'interfaz.plantillas.crear_titulo', 'interfaz.plantillas.crear_ayuda', 'interfaz.plantillas.posicion', 'interfaz.plantillas.crear',
        'interfaz.equipos.plantilla_umbral', 'interfaz.equipos.plantilla_de_fabrica', 'interfaz.rendimientos.metricas_sin_jugador',
        'interfaz.js.competencia.alineacion_guardada', 'interfaz.js.competencia.sin_alineacion', 'interfaz.js.competencia.sin_posicion',
        'interfaz.js.competencia.sin_rol', 'interfaz.js.competencia.roles_alineacion.titular', 'interfaz.js.competencia.roles_alineacion.suplente',
        'interfaz.js.competencia.campos_alineacion.posicion_id', 'interfaz.js.competencia.campos_alineacion.rol_alineacion',
        'interfaz.js.competencia.posicion_no_disponible', 'interfaz.js.rendimiento.plantilla_creada',
    ];
    foreach ($claves as $clave) {
        expect(__($clave))->not->toBe($clave);
    }
});
