<?php

use Illuminate\Support\Facades\File;
use Src\Compartido\Dominio\Identificador;
use Src\Identidad\Infraestructura\Modelos\UsuarioModelo;
use Tests\TestCase;

function usuarioDeSalud(TestCase $prueba): void
{
    $usuario = new UsuarioModelo;
    $usuario->id = Identificador::generar()->valor();
    $prueba->actingAs($usuario, 'web');
}

function fichaDeSalud(TestCase $prueba): DOMXPath
{
    $documento = new DOMDocument;
    libxml_use_internal_errors(true);
    $documento->loadHTML('<?xml encoding="utf-8"?>'.(string) $prueba->get('/jugadores/'.Identificador::generar()->valor())->assertOk()->getContent());
    libxml_clear_errors();

    return new DOMXPath($documento);
}

function nodoDeSalud(DOMXPath $xpath, string $consulta): DOMElement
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
function atributosDeSalud(DOMXPath $xpath, string $consulta, string $atributo): array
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
function controlesDeSalud(DOMXPath $xpath, string $id): array
{
    $controles = [];
    foreach ($xpath->query('//form[@id="'.$id.'"]//input|//form[@id="'.$id.'"]//select|//form[@id="'.$id.'"]//textarea') ?: [] as $control) {
        /** @var DOMElement $control */
        $controles[] = [$control->getAttribute('name'), $control->nodeName === 'input' ? ($control->getAttribute('type') ?: 'text') : $control->nodeName];
    }

    return $controles;
}

/**
 * La acción confirma con ese título y, solo si el usuario acepta, envía la solicitud (sin otro bloque en medio). Enmienda
 * FRONT-AUDITORIA, AF-07: el título puede armarse con Tabla.reemplazar, que lleva un objeto dentro de la confirmación.
 */
function confirmaAntesDeEnviar(string $script, string $titulo, string $solicitud): bool
{
    return preg_match('/titulo: (?:window\.Tabla\.reemplazar\()?'.$titulo.'(?:[^{}]|\{[^{}]*\})*\}\)\.then\(function \(confirmado\) \{\s*if \(!confirmado\) \{\s*return;\s*\}[^}]*?'.$solicitud.'/', $script) === 1;
}

function scriptDeLaFicha(): string
{
    return File::get(public_path('assets/js/modulos/jugadores/ver.js'));
}

test('FRONT-R8b 1: la ficha suma la pestaña Lesiones después de Avisos, solo para el entrenador y oculta hasta conocer la sesión; Avisos y Disponibilidad siguen para docente y entrenador (CA-LAY-002, RN-15)', function () {
    /** @var TestCase $this */
    usuarioDeSalud($this);
    $xpath = fichaDeSalud($this);
    $boton = nodoDeSalud($xpath, '//button[@id="boton-lesiones"]');
    $item = $boton->parentNode;

    expect(atributosDeSalud($xpath, '//ul[@role="tablist"]//button', 'id'))->toBe([
        'boton-datos', 'boton-academica', 'boton-asistencia', 'boton-alertas', 'boton-disponibilidad', 'boton-avisos',
        'boton-lesiones', 'boton-mediciones', 'boton-pruebas', 'boton-convocar', 'boton-historial', 'boton-graficos',
    ])
        ->and($item instanceof DOMElement ? $item->getAttribute('data-roles') : '')->toBe('entrenador')
        ->and($item instanceof DOMElement && $item->hasAttribute('hidden'))->toBeTrue()
        ->and($boton->getAttribute('data-bs-target'))->toBe('#pestana-lesiones')
        ->and(nodoDeSalud($xpath, '//div[@id="pestana-lesiones"]')->getAttribute('class'))->toBe('tab-pane fade');
});

test('FRONT-R8b 2: cada formulario de salud tiene exactamente los campos de su endpoint; la nota, la fecha de alta y la nota de la lesión son opcionales y no se envían vacías (CA-FOR-001, HU-20, HU-30)', function () {
    /** @var TestCase $this */
    usuarioDeSalud($this);
    $xpath = fichaDeSalud($this);
    $formularios = [
        'formulario-confirmar-aviso' => ['POST /avisos-lesion/{aviso}/confirmacion', [
            ['estado', 'select'], ['tipo', 'text'], ['zona', 'text'], ['causa', 'select'], ['fecha_estimada_regreso', 'date'], ['nota', 'textarea'],
        ]],
        'formulario-descartar-aviso' => ['POST /avisos-lesion/{aviso}/descarte', [['nota_descarte', 'textarea']]],
        'formulario-estado' => ['PATCH /jugadores/{jugador}/estado-disponibilidad', [['estado', 'select'], ['fecha_estimada_regreso', 'date']]],
        'formulario-alta' => ['POST /jugadores/{jugador}/estado-disponibilidad/alta', [['fecha_alta', 'date']]],
        'formulario-lesion' => ['PATCH /lesiones/{lesion}', [['tipo', 'text'], ['zona', 'text'], ['causa', 'select'], ['nota', 'textarea']]],
    ];

    foreach ($formularios as $id => [$endpoint, $controles]) {
        expect(nodoDeSalud($xpath, '//form[@id="'.$id.'"]')->getAttribute('data-endpoint'))->toBe($endpoint, $id)
            ->and(controlesDeSalud($xpath, $id))->toBe($controles, $id);
    }
    $opcionales = ['formulario-confirmar-aviso' => ['nota'], 'formulario-descartar-aviso' => [], 'formulario-estado' => [], 'formulario-alta' => ['fecha_alta'], 'formulario-lesion' => ['nota']];
    foreach ($opcionales as $id => $nombres) {
        expect(atributosDeSalud($xpath, '//form[@id="'.$id.'"]//*[@data-opcional]', 'name'))->toBe($nombres, $id);
    }
});

test('FRONT-R8b 3: al confirmar un aviso como apto, el formulario deshabilita tipo, zona, causa, fecha estimada de regreso y nota, que el contrato prohíbe con apto, y Formularios.datos no envía los controles deshabilitados (DD-57)', function () {
    $script = scriptDeLaFicha();

    expect($script)->toContain("var camposDelDetalle = ['tipo', 'zona', 'causa', 'fecha_estimada_regreso', 'nota'];")
        ->and($script)->toMatch("/var apto = formularioConfirmar\.elements\.estado\.value === 'apto';\s*camposDelDetalle\.forEach\(function \(campo\) \{\s*formularioConfirmar\.elements\[campo\]\.disabled = apto;/")
        ->and($script)->toContain("formularioConfirmar.elements.estado.addEventListener('change', ajustarConfirmacion);")
        ->and(File::get(public_path('assets/js/comun/formularios.js')))->toContain('if (!control.name || control.disabled) {');
});

test('FRONT-R8b 4: las tablas de lesiones y de los tres historiales de salud no ordenan por la API ni ofrecen descargas (DAF-16); las columnas de acciones no se exportan (CA-TAB-003)', function () {
    /** @var TestCase $this */
    usuarioDeSalud($this);
    $xpath = fichaDeSalud($this);
    $script = scriptDeLaFicha();
    $tablas = [
        'tabla-lesiones' => 'GET /jugadores/{jugador}/lesiones',
        'tabla-historial-avisos' => 'GET /jugadores/{jugador}/historial/avisos-lesion',
        'tabla-historial-estados' => 'GET /jugadores/{jugador}/historial/estados-disponibilidad',
        'tabla-historial-lesiones' => 'GET /jugadores/{jugador}/historial/lesiones',
    ];

    foreach ($tablas as $id => $endpoint) {
        expect(nodoDeSalud($xpath, '//table[@id="'.$id.'"]')->getAttribute('data-endpoint'))->toBe($endpoint)
            ->and(atributosDeSalud($xpath, '//table[@id="'.$id.'"]//*[@data-orden]', 'data-orden'))->toBe([], $id);
    }
    expect(atributosDeSalud($xpath, '//table[@id="tabla-avisos"]//th[@class="no-exportar"]', 'data-campo'))->toBe(['id'])
        ->and(atributosDeSalud($xpath, '//table[@id="tabla-lesiones"]//th[@class="no-exportar"]', 'data-campo'))->toBe(['id'])
        ->and($script)->toMatch("/ruta: ruta \+ '\/lesiones',[\s\S]*?descargas: false/")
        ->and($script)->toMatch('/function historialDeSalud\(tabla, sufijo, archivo\) \{[\s\S]*?ruta: ruta \+ sufijo,[\s\S]*?descargas: false/')
        ->and($script)->toContain("historialDeSalud('tabla-historial-avisos', '/historial/avisos-lesion', 'historial-de-avisos-de-lesion')")
        ->and($script)->toContain("historialDeSalud('tabla-historial-estados', '/historial/estados-disponibilidad', 'historial-del-estado-oficial')")
        ->and($script)->toContain("historialDeSalud('tabla-historial-lesiones', '/historial/lesiones', 'historial-de-lesiones')");
});

test('FRONT-R8b 5: descartar un aviso (de peligro), confirmarlo, cambiar el estado oficial, dar de alta y corregir una lesión piden confirmación antes de enviar (CA-FOR-003, HU-20, HU-30) (enmienda FRONT-AUDITORIA, AF-07: los títulos de descartar y cambiar el estado se arman con Tabla.reemplazar)', function () {
    $script = scriptDeLaFicha();

    expect(confirmaAntesDeEnviar($script, 'te\.descartar_titulo', "'POST', '\/avisos-lesion\/' \+ encodeURIComponent\(avisoElegido\.id\) \+ '\/descarte'"))->toBeTrue('descartar')
        ->and($script)->toMatch('/titulo: window\.Tabla\.reemplazar\(te\.descartar_titulo(?:[^{}]|\{[^{}]*\})*peligro: true/')
        ->and(confirmaAntesDeEnviar($script, 'te\.confirmar_aviso_titulo', "'POST', '\/avisos-lesion\/' \+ encodeURIComponent\(avisoElegido\.id\) \+ '\/confirmacion'"))->toBeTrue('confirmar')
        ->and(confirmaAntesDeEnviar($script, 'te\.cambiar_estado_titulo', "'PATCH', ruta \+ '\/estado-disponibilidad'"))->toBeTrue('cambiar estado')
        ->and(confirmaAntesDeEnviar($script, 'te\.alta_titulo', "'POST', ruta \+ '\/estado-disponibilidad\/alta'"))->toBeTrue('alta')
        ->and(confirmaAntesDeEnviar($script, 'te\.corregir_lesion_titulo', "'PATCH', '\/lesiones\/' \+ encodeURIComponent\(lesionElegida\)"))->toBeTrue('corregir lesión');
});

test('FRONT-R8b 6: el 403 no_es_registrante (cambiar el estado o dar de alta sin ser quien lo registró) muestra el mensaje de la API, y no el aviso general de autorización (HU-20, RN-16)', function () {
    expect(File::get(public_path('assets/js/comun/avisos.js')))
        ->toMatch("/if \(detalle\.status === 403\) \{\s*return detalle\.codigo === 'no_es_registrante' && detalle\.mensaje \? detalle\.mensaje : textos\.sin_autorizacion;\s*\}/");
});

test('FRONT-R8b 7: las acciones sobre los avisos solo se ofrecen al entrenador y en los avisos pendientes; las del estado oficial, solo al entrenador y si el estado no es apto (HU-20, HU-30, CA-LAY-002)', function () {
    /** @var TestCase $this */
    usuarioDeSalud($this);
    $xpath = fichaDeSalud($this);
    $acciones = nodoDeSalud($xpath, '//div[@id="acciones-de-disponibilidad"]');
    $script = scriptDeLaFicha();

    expect($acciones->getAttribute('data-roles'))->toBe('entrenador')
        ->and($acciones->hasAttribute('hidden'))->toBeTrue()
        ->and(nodoDeSalud($xpath, '//div[@id="cambios-de-estado"]')->getAttribute('class'))->toContain('d-none')
        ->and(nodoDeSalud($xpath, '//div[@id="tarjeta-confirmar-aviso"]')->hasAttribute('hidden'))->toBeTrue()
        ->and(nodoDeSalud($xpath, '//div[@id="tarjeta-descartar-aviso"]')->hasAttribute('hidden'))->toBeTrue()
        ->and(nodoDeSalud($xpath, '//div[@id="tarjeta-lesion"]')->hasAttribute('hidden'))->toBeTrue()
        ->and($script)->toContain("if (!esEntrenador || aviso.estado !== 'pendiente') {")
        ->and($script)->toContain("cambiosDeEstado.classList.toggle('d-none', estado.estado === 'apto');");
});

test('FRONT-R8b 8: la tabla y el detalle de la lesión y los tres historiales muestran los campos de su endpoint; los cambios se leen como «campo: antes → después» con los nombres de lang (HU-26, RN-15)', function () {
    /** @var TestCase $this */
    usuarioDeSalud($this);
    $xpath = fichaDeSalud($this);
    $historial = ['ocurrido_en', 'operacion', 'datos_anteriores datos_nuevos', 'motivo'];

    expect(atributosDeSalud($xpath, '//table[@id="tabla-lesiones"]//*[@data-campo]', 'data-campo'))
        ->toBe(['tipo', 'zona', 'causa', 'fecha_inicio', 'fecha_estimada_regreso', 'fecha_alta', 'id'])
        ->and(nodoDeSalud($xpath, '//div[@id="datos-lesion"]')->getAttribute('data-endpoint'))->toBe('GET /lesiones/{lesion}')
        ->and(atributosDeSalud($xpath, '//div[@id="datos-lesion"]//*[@data-campo]', 'data-campo'))
        ->toBe(['tipo', 'zona', 'causa', 'fecha_inicio', 'fecha_estimada_regreso', 'fecha_alta', 'nota', 'actualizado_en']);
    foreach (['tabla-historial-avisos', 'tabla-historial-estados', 'tabla-historial-lesiones'] as $tabla) {
        expect(atributosDeSalud($xpath, '//table[@id="'.$tabla.'"]//*[@data-campo]', 'data-campo'))->toBe($historial, $tabla);
    }
    expect(scriptDeLaFicha())->toMatch("/function textoDeCambiosDeSalud\(datosNuevos, entrada\) \{[\s\S]*?te\.campos_historial\[campo\][\s\S]*?' → '/");
});

test('FRONT-R8b 9: los textos de salud salen de lang/es/interfaz.php', function () {
    /** @var TestCase $this */
    usuarioDeSalud($this);
    $this->get('/jugadores/'.Identificador::generar()->valor())->assertOk()
        ->assertSee(__('interfaz.jugadores.pestanas.lesiones'))
        ->assertSee(__('interfaz.lesiones.titulo'))
        ->assertSee(__('interfaz.avisos.confirmar_titulo'))
        ->assertSee(__('interfaz.disponibilidad.cambiar_titulo'));

    $claves = [
        'interfaz.avisos.descartar_titulo', 'interfaz.avisos.historial_titulo', 'interfaz.disponibilidad.alta_titulo',
        'interfaz.disponibilidad.historial_titulo', 'interfaz.lesiones.historial_titulo', 'interfaz.lesiones.corregir_titulo',
        'interfaz.js.estatus.confirmar', 'interfaz.js.estatus.descartar', 'interfaz.js.estatus.ver',
        'interfaz.js.estatus.descartar_titulo', 'interfaz.js.estatus.descartar_texto', 'interfaz.js.estatus.descartar_boton',
        'interfaz.js.estatus.confirmar_aviso_titulo', 'interfaz.js.estatus.confirmar_aviso_texto', 'interfaz.js.estatus.confirmar_aviso_boton',
        'interfaz.js.estatus.cambiar_estado_titulo', 'interfaz.js.estatus.cambiar_estado_texto', 'interfaz.js.estatus.cambiar_estado_boton',
        'interfaz.js.estatus.alta_titulo', 'interfaz.js.estatus.alta_texto', 'interfaz.js.estatus.alta_boton',
        'interfaz.js.estatus.corregir_lesion_titulo', 'interfaz.js.estatus.corregir_lesion_texto', 'interfaz.js.estatus.corregir_lesion_boton',
        'interfaz.js.estatus.aviso_confirmado', 'interfaz.js.estatus.aviso_descartado', 'interfaz.js.estatus.estado_cambiado',
        'interfaz.js.estatus.alta_registrada', 'interfaz.js.estatus.lesion_corregida', 'interfaz.js.estatus.lesion_no_disponible',
        'interfaz.js.estatus.causas.entrenamiento', 'interfaz.js.estatus.causas.partido', 'interfaz.js.estatus.causas.otra',
        'interfaz.js.estatus.campos_historial.estado', 'interfaz.js.estatus.campos_historial.fecha_estimada_regreso',
        'interfaz.js.estatus.campos_historial.nota_descarte', 'interfaz.js.estatus.campos_historial.vigente_hasta',
    ];
    foreach ($claves as $clave) {
        expect(__($clave))->not->toBe($clave);
    }
});

test('FRONT-R8b 10: después de guardar se recarga lo de salud que ya está a la vista (el estado oficial, los avisos, las lesiones y sus historiales); al registrar un aviso, también su historial (HU-26)', function () {
    $script = scriptDeLaFicha();

    expect($script)->toMatch('/function refrescarSalud\(\) \{\s*if \(disponibilidadCargada\) \{\s*cargarDisponibilidad\(\);\s*\}\s*\[tablaDeAvisos, historialDeAvisos, tablaDeLesiones, historialDeLesiones\]\.forEach\(function \(tabla\) \{\s*if \(tabla\) \{\s*tabla\.recargar\(\);/')
        ->and(preg_match_all('/window\.Avisos\.aviso\(te\.(?:aviso_confirmado|aviso_descartado|estado_cambiado|alta_registrada|lesion_corregida)\);\s*refrescarSalud\(\);/', $script))->toBe(5)
        ->and($script)->toMatch('/window\.Avisos\.aviso\(te\.aviso_creado\);\s*if \(tablaDeAvisos\) \{\s*tablaDeAvisos\.recargar\(\);\s*\}\s*if \(historialDeAvisos\) \{\s*historialDeAvisos\.recargar\(\);\s*\}/');
});
