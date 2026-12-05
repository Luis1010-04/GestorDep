<?php

use Illuminate\Support\Facades\File;
use Src\Compartido\Dominio\Identificador;
use Src\Identidad\Infraestructura\Modelos\UsuarioModelo;
use Tests\TestCase;

function fichaDeCondicion(TestCase $prueba): DOMXPath
{
    $usuario = new UsuarioModelo;
    $usuario->id = Identificador::generar()->valor();
    $prueba->actingAs($usuario, 'web');

    $documento = new DOMDocument;
    libxml_use_internal_errors(true);
    $documento->loadHTML('<?xml encoding="utf-8"?>'.(string) $prueba->get('/jugadores/'.Identificador::generar()->valor())->assertOk()->getContent());
    libxml_clear_errors();

    return new DOMXPath($documento);
}

function nodoDeCondicion(DOMXPath $xpath, string $consulta): DOMElement
{
    $resultado = $xpath->query($consulta);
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
function atributosDeCondicion(DOMXPath $xpath, string $consulta, string $atributo): array
{
    $valores = [];
    foreach ($xpath->query($consulta) ?: [] as $nodo) {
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
function controlesDeCondicion(DOMXPath $xpath, string $id): array
{
    $controles = [];
    foreach ($xpath->query('//form[@id="'.$id.'"]//input|//form[@id="'.$id.'"]//select|//form[@id="'.$id.'"]//textarea') ?: [] as $control) {
        /** @var DOMElement $control */
        $controles[] = [$control->getAttribute('name'), $control->nodeName === 'input' ? ($control->getAttribute('type') ?: 'text') : $control->nodeName];
    }

    return $controles;
}

/** El bloque de condición física del script de la ficha: desde su comentario hasta el del historial académico. */
function scriptDeCondicion(): string
{
    $script = File::get(public_path('assets/js/modulos/jugadores/ver.js'));
    preg_match('/Condición física \(FRONT-R8c.*?(?=\/\*\s*\n\s*\* Historial académico \(FRONT-R5b)/s', $script, $bloque);

    return $bloque[0] ?? '';
}

test('FRONT-R8c 1: la ficha suma las pestañas Mediciones y Pruebas físicas después de Lesiones, solo para el entrenador y ocultas hasta conocer la sesión: al docente la API le responde 403 (CA-LAY-002, HU-17, HU-18)', function () {
    /** @var TestCase $this */
    $xpath = fichaDeCondicion($this);

    expect(atributosDeCondicion($xpath, '//ul[@role="tablist"]//button', 'id'))->toBe([
        'boton-datos', 'boton-academica', 'boton-asistencia', 'boton-alertas', 'boton-disponibilidad', 'boton-avisos',
        'boton-lesiones', 'boton-mediciones', 'boton-pruebas', 'boton-convocar', 'boton-historial', 'boton-graficos',
    ]);
    foreach (['mediciones', 'pruebas'] as $pestana) {
        $boton = nodoDeCondicion($xpath, '//button[@id="boton-'.$pestana.'"]');
        $item = $boton->parentNode;

        expect($item instanceof DOMElement ? $item->getAttribute('data-roles') : '')->toBe('entrenador', $pestana)
            ->and($item instanceof DOMElement && $item->hasAttribute('hidden'))->toBeTrue($pestana)
            ->and($boton->getAttribute('data-bs-target'))->toBe('#pestana-'.$pestana)
            ->and(nodoDeCondicion($xpath, '//div[@id="pestana-'.$pestana.'"]')->getAttribute('class'))->toBe('tab-pane fade');
    }
});

test('FRONT-R8c 2: los formularios de medición, prueba física, filtro y periodo tienen exactamente los campos de su endpoint; la fecha es opcional y no se envía vacía; peso, estatura y resultado se escriben como texto decimal, porque el contrato los pide como cadena (CA-FOR-001, HU-17, HU-18)', function () {
    /** @var TestCase $this */
    $xpath = fichaDeCondicion($this);
    $formularios = [
        'formulario-medicion' => ['POST /jugadores/{jugador}/mediciones', [['equipo_id', 'select'], ['peso_kg', 'text'], ['estatura_cm', 'text'], ['fecha', 'date']]],
        'formulario-prueba' => ['POST /jugadores/{jugador}/pruebas-fisicas', [['equipo_id', 'select'], ['tipo_prueba_id', 'select'], ['resultado', 'text'], ['fecha', 'date']]],
        'filtros-pruebas' => ['GET /jugadores/{jugador}/pruebas-fisicas', [['filtro[tipo_prueba_id]', 'select']]],
        'formulario-periodo' => ['GET /jugadores/{jugador}/pruebas-fisicas', [['filtro[periodo]', 'month']]],
    ];

    foreach ($formularios as $id => [$endpoint, $controles]) {
        expect(nodoDeCondicion($xpath, '//form[@id="'.$id.'"]')->getAttribute('data-endpoint'))->toBe($endpoint, $id)
            ->and(controlesDeCondicion($xpath, $id))->toBe($controles, $id);
    }
    expect(atributosDeCondicion($xpath, '//form[@id="formulario-medicion"]//*[@data-opcional]', 'name'))->toBe(['fecha'])
        ->and(atributosDeCondicion($xpath, '//form[@id="formulario-prueba"]//*[@data-opcional]', 'name'))->toBe(['fecha'])
        ->and(atributosDeCondicion($xpath, '//form[@id="formulario-medicion" or @id="formulario-prueba"]//input[@inputmode="decimal"]', 'name'))
        ->toBe(['peso_kg', 'estatura_cm', 'resultado']);
});

test('FRONT-R8c 3: el equipo se elige entre los equipos del jugador que ve el entrenador (GET /jugadores/{jugador}) y el tipo, entre los de GET /tipos-prueba (plan R8c)', function () {
    $bloque = scriptDeCondicion();

    expect($bloque)->toMatch('/function opcionesDeEquipo\(select\) \{[\s\S]*?equiposDelJugador\.forEach\(/')
        ->and($bloque)->toMatch('/datosDelJugador\.then\(function \(\) \{\s*opcionesDeEquipo\(formularioMedicion\.elements\.equipo_id\);/')
        ->and($bloque)->toMatch('/datosDelJugador\.then\(function \(\) \{\s*opcionesDeEquipo\(formularioPrueba\.elements\.equipo_id\);/')
        ->and($bloque)->toContain("window.Api.solicitar('GET', '/tipos-prueba')")
        ->and(File::get(public_path('assets/js/modulos/jugadores/ver.js')))->toContain('var datosDelJugador = cargarDatos();');
});

test('FRONT-R8c 4: si la API responde 409 medicion_ya_registrada o prueba_ya_registrada, se ofrece corregir, se pide el motivo y se reenvía el mismo cuerpo con es_correccion y motivo; el botón sigue ocupado hasta la última respuesta (docs/convenciones-api.md §4.1, HU-17, DA-64)', function () {
    $bloque = scriptDeCondicion();
    preg_match('/\n    function registrarConCorreccion\(.*?\n    \}\n/s', $bloque, $funcion);

    expect($bloque)->toMatch('/if \(error\.status !== 409 \|\| error\.codigo !== mensajes\.codigo\) \{\s*return window\.Formularios\.mostrarError\(formulario, aviso, error\);\s*\}\s*return window\.Avisos\.confirmar\(\{[^}]*motivo: true[^}]*\}\)\.then\(function \(motivo\) \{\s*if \(motivo === null\) \{\s*return null;\s*\}\s*return window\.Api\.solicitar\(\'POST\', ruta \+ sufijo, Object\.assign\(\{\}, datos, \{ es_correccion: true, motivo: motivo \}\)\)/')
        ->and($bloque)->toMatch('/function registrarConCorreccion\([\s\S]*?\}\)\s*\.then\(function \(\) \{\s*window\.Formularios\.liberar\(boton\);\s*\}\);\s*\}/')
        ->and($funcion[0] ?? '')->not->toBe('')
        ->and(substr_count($funcion[0] ?? '', 'window.Formularios.liberar(boton);'))->toBe(1)
        ->and($bloque)->toMatch("/registrarConCorreccion\(formularioMedicion, avisoMedicion, '\/mediciones', \{\s*codigo: 'medicion_ya_registrada'/")
        ->and($bloque)->toMatch("/registrarConCorreccion\(formularioPrueba, avisoPrueba, '\/pruebas-fisicas', \{\s*codigo: 'prueba_ya_registrada'/");
});

test('FRONT-R8c 5: Avisos.confirmar con motivo pide el motivo en un área de texto, no acepta uno vacío y resuelve con el texto, o con null si se cancela; sin motivo sigue resolviendo true o false (plan §3 y R8c)', function () {
    $avisos = File::get(public_path('assets/js/comun/avisos.js'));

    expect($avisos)->toContain("input: 'textarea'")
        ->and($avisos)->toContain('inputLabel: textos.motivo')
        ->and($avisos)->toMatch('/inputValidator: function \(valor\) \{\s*return valor && valor\.trim\(\) !== \'\' \? null : textos\.motivo_obligatorio;\s*\}/')
        ->and($avisos)->toMatch('/if \(opciones\.motivo\) \{\s*return resultado\.isConfirmed === true \? resultado\.value\.trim\(\) : null;\s*\}\s*return resultado\.isConfirmed === true;/');
});

test('FRONT-R8c 6: mediciones, pruebas, la vista del periodo y los dos historiales muestran campos de su endpoint, no ordenan por la API y ofrecen descarga (plan R8c; CA-TAB-001 a 004, HU-17, HU-18, HU-26)', function () {
    /** @var TestCase $this */
    $xpath = fichaDeCondicion($this);
    $bloque = scriptDeCondicion();
    $historial = ['ocurrido_en', 'operacion', 'datos_anteriores datos_nuevos', 'motivo'];
    $tablas = [
        'tabla-mediciones' => ['GET /jugadores/{jugador}/mediciones', ['periodo', 'fecha', 'peso_kg', 'estatura_cm', 'imc', 'equipo_id']],
        'tabla-pruebas' => ['GET /jugadores/{jugador}/pruebas-fisicas', ['periodo', 'fecha', 'tipo_prueba_id', 'resultado', 'equipo_id']],
        'tabla-periodo' => ['GET /jugadores/{jugador}/pruebas-fisicas', ['tipo_prueba_id', 'prueba.resultado', 'prueba.fecha']],
        'tabla-historial-mediciones' => ['GET /jugadores/{jugador}/historial/mediciones', $historial],
        'tabla-historial-pruebas' => ['GET /jugadores/{jugador}/historial/pruebas-fisicas', $historial],
    ];

    foreach ($tablas as $id => [$endpoint, $campos]) {
        expect(nodoDeCondicion($xpath, '//table[@id="'.$id.'"]')->getAttribute('data-endpoint'))->toBe($endpoint, $id)
            ->and(atributosDeCondicion($xpath, '//table[@id="'.$id.'"]//*[@data-campo]', 'data-campo'))->toBe($campos, $id)
            ->and(atributosDeCondicion($xpath, '//table[@id="'.$id.'"]//*[@data-orden]', 'data-orden'))->toBe([], $id);
    }
    expect($bloque)->not->toBe('')
        ->and($bloque)->not->toContain('descargas: false')
        ->and($bloque)->not->toContain('orden:')
        ->and($bloque)->toContain("historialFisico('tabla-historial-mediciones', '/historial/mediciones', 'historial-de-mediciones')")
        ->and($bloque)->toContain("historialFisico('tabla-historial-pruebas', '/historial/pruebas-fisicas', 'historial-de-pruebas-fisicas')");
});

test('FRONT-R8c 7: la vista de un periodo pide filtro[periodo] y muestra un elemento por tipo; el tipo sin prueba en el periodo aparece «Sin dato», sin suponer un valor (HU-18)', function () {
    $bloque = scriptDeCondicion();

    expect($bloque)->toContain("'/pruebas-fisicas?' + new URLSearchParams({ 'filtro[periodo]': periodo })")
        ->and($bloque)->toMatch("/var periodo = formularioPeriodo\.elements\['filtro\[periodo\]'\]\.value;[\s\S]*?cargarPeriodo\(periodo\);/")
        ->and($bloque)->toMatch('/data: \'prueba\', texto: function \(prueba\) \{\s*return prueba === null \? tj\.sin_dato/')
        ->and($bloque)->toContain('tablaDelPeriodo.dt.clear().rows.add(respuesta.datos).draw();');
});

test('FRONT-R8c 8: el historial muestra los cambios como «campo: antes → después», con el nombre del equipo y del tipo de prueba en vez de su identificador, y sin el jugador ni el registrante (HU-17, HU-26)', function () {
    $bloque = scriptDeCondicion();

    expect($bloque)->toMatch("/function textoDeCambiosFisicos\(datosNuevos, entrada\) \{[\s\S]*?tc\.campos_historial\[campo\][\s\S]*?' → '/")
        ->and($bloque)->toContain("var camposOcultosDelHistorial = ['id', 'jugador_id', 'registrado_por'];")
        ->and($bloque)->toMatch("/if \(campo === 'equipo_id'\) \{\s*return nombreDeEquipo\(valor\);/")
        ->and($bloque)->toMatch("/if \(campo === 'tipo_prueba_id'\) \{\s*return nombreDeTipo\(valor\);/");
});

test('FRONT-R8c 9: los textos de condición física salen de lang/es/interfaz.php', function () {
    /** @var TestCase $this */
    fichaDeCondicion($this);
    $this->get('/jugadores/'.Identificador::generar()->valor())->assertOk()
        ->assertSee(__('interfaz.jugadores.pestanas.mediciones'))
        ->assertSee(__('interfaz.jugadores.pestanas.pruebas'))
        ->assertSee(__('interfaz.condicion.mediciones_titulo'))
        ->assertSee(__('interfaz.condicion.pruebas_titulo'))
        ->assertSee(__('interfaz.condicion.periodo_titulo'));

    $claves = [
        'interfaz.condicion.nueva_medicion', 'interfaz.condicion.nueva_prueba', 'interfaz.condicion.historial_mediciones_titulo',
        'interfaz.condicion.historial_pruebas_titulo', 'interfaz.js.motivo', 'interfaz.js.motivo_obligatorio',
        'interfaz.js.condicion.medicion_registrada', 'interfaz.js.condicion.medicion_corregida',
        'interfaz.js.condicion.prueba_registrada', 'interfaz.js.condicion.prueba_corregida',
        'interfaz.js.condicion.corregir_medicion_titulo', 'interfaz.js.condicion.corregir_prueba_titulo',
        'interfaz.js.condicion.corregir_texto', 'interfaz.js.condicion.corregir_boton', 'interfaz.js.condicion.tipo_no_disponible',
        'interfaz.js.condicion.campos_historial.peso_kg', 'interfaz.js.condicion.campos_historial.estatura_cm',
        'interfaz.js.condicion.campos_historial.resultado', 'interfaz.js.condicion.campos_historial.equipo_id',
        'interfaz.js.condicion.campos_historial.tipo_prueba_id', 'interfaz.js.condicion.campos_historial.fecha',
        'interfaz.js.condicion.campos_historial.periodo',
    ];
    foreach ($claves as $clave) {
        expect(__($clave))->not->toBe($clave);
    }
});
