<?php

use Illuminate\Support\Facades\File;
use Src\Compartido\Dominio\Identificador;
use Src\Identidad\Infraestructura\Modelos\UsuarioModelo;
use Tests\TestCase;

function usuarioDeEntrenamientos(TestCase $prueba): void
{
    $usuario = new UsuarioModelo;
    $usuario->id = Identificador::generar()->valor();
    $prueba->actingAs($usuario, 'web');
}

function documentoDeEntrenamientos(string $html): DOMXPath
{
    $documento = new DOMDocument;
    libxml_use_internal_errors(true);
    $documento->loadHTML('<?xml encoding="utf-8"?>'.$html);
    libxml_clear_errors();

    return new DOMXPath($documento);
}

function nodoDeEntrenamientos(DOMXPath $xpath, string $consulta, ?DOMNode $contexto = null): DOMElement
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
function atributosDeEntrenamientos(DOMXPath $xpath, string $consulta, string $atributo, ?DOMNode $contexto = null): array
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
function controlesDeEntrenamientos(DOMXPath $xpath, string $id): array
{
    $formulario = nodoDeEntrenamientos($xpath, '//form[@id="'.$id.'"]');
    $controles = [];
    foreach ($xpath->query('.//input|.//select|.//textarea', $formulario) ?: [] as $control) {
        /** @var DOMElement $control */
        $controles[] = [$control->getAttribute('name'), $control->nodeName === 'input' ? ($control->getAttribute('type') ?: 'text') : $control->nodeName];
    }

    return $controles;
}

function paginaDelEquipoDeEntrenamientos(TestCase $prueba): string
{
    return (string) $prueba->get('/plantel/equipos/'.Identificador::generar()->valor())->assertOk()->getContent();
}

function paginaDelEntrenamiento(TestCase $prueba): string
{
    return (string) $prueba->get('/entrenamientos/'.Identificador::generar()->valor())->assertOk()->getContent();
}

test('FRONT-R7b 1: /entrenamientos/{entrenamiento} sin sesión redirige a /ingreso sin contenido privado; con sesión responde 200 con el layout y pasa a la página el identificador y la zona; uno que no es UUID responde 404 (CA-GEN-005, DAF-18)', function () {
    /** @var TestCase $this */
    $identificador = Identificador::generar()->valor();
    $respuesta = $this->get('/entrenamientos/'.$identificador)->assertRedirect('/ingreso');
    expect(str_contains((string) $respuesta->getContent(), 'data-endpoint'))->toBeFalse();

    usuarioDeEntrenamientos($this);
    $html = (string) $this->get('/entrenamientos/'.$identificador)->assertOk()
        ->assertSee('id="header"', false)->assertSee('id="sidebar"', false)->assertSee('id="footer"', false)
        ->getContent();
    $seccion = nodoDeEntrenamientos(documentoDeEntrenamientos($html), '//section[@id="entrenamiento"]');

    expect($seccion->getAttribute('data-entrenamiento'))->toBe($identificador)
        ->and($seccion->getAttribute('data-zona'))->toBe(config('app.zona_presentacion'));

    $this->get('/entrenamientos/no-es-uuid')->assertNotFound();
});

test('FRONT-R7b 2: la página del equipo suma las pestañas Entrenamientos y Asistencia, entre Jugadores y Gráficos, solo para el entrenador y ocultas hasta conocer la sesión (CA-LAY-002)', function () {
    /** @var TestCase $this */
    usuarioDeEntrenamientos($this);
    $xpath = documentoDeEntrenamientos(paginaDelEquipoDeEntrenamientos($this));

    expect(atributosDeEntrenamientos($xpath, '//ul[@role="tablist"]//button', 'id'))->toBe([
        'boton-jugadores-equipo', 'boton-entrenamientos-equipo', 'boton-asistencia-equipo', 'boton-partidos-equipo', 'boton-convocar-equipo',
        'boton-graficos-equipo',
    ]);

    foreach (['entrenamientos', 'asistencia'] as $pestana) {
        $boton = nodoDeEntrenamientos($xpath, '//button[@id="boton-'.$pestana.'-equipo"]');
        $item = $boton->parentNode;
        $panel = nodoDeEntrenamientos($xpath, '//div[@id="pestana-'.$pestana.'-equipo"]');

        expect($item instanceof DOMElement ? $item->getAttribute('data-roles') : '')->toBe('entrenador', $pestana)
            ->and($item instanceof DOMElement && $item->hasAttribute('hidden'))->toBeTrue($pestana)
            ->and($boton->getAttribute('data-bs-target'))->toBe('#pestana-'.$pestana.'-equipo')
            ->and($panel->getAttribute('class'))->toBe('tab-pane fade');
    }
});

test('FRONT-R7b 3: los formularios de entrenamientos tienen exactamente los campos de su endpoint: programar pide inicio y fin con fecha y hora, lugar y responsable (el propio usuario, PB-03); modificar, inicio, fin y lugar; los filtros, desde y hasta; corregir una asistencia, el estado; y la captura arma sus controles con los jugadores del entrenamiento (CA-FOR-001)', function () {
    /** @var TestCase $this */
    usuarioDeEntrenamientos($this);
    $equipo = documentoDeEntrenamientos(paginaDelEquipoDeEntrenamientos($this));
    $entrenamiento = documentoDeEntrenamientos(paginaDelEntrenamiento($this));

    expect(nodoDeEntrenamientos($equipo, '//form[@id="formulario-entrenamiento"]')->getAttribute('data-endpoint'))->toBe('POST /equipos/{equipo}/entrenamientos')
        ->and(controlesDeEntrenamientos($equipo, 'formulario-entrenamiento'))->toBe([
            ['inicia_en', 'datetime-local'], ['termina_en', 'datetime-local'], ['lugar_id', 'select'], ['responsable_id', 'hidden'],
        ])
        ->and(nodoDeEntrenamientos($equipo, '//form[@id="filtros-entrenamientos"]')->getAttribute('data-endpoint'))->toBe('GET /equipos/{equipo}/entrenamientos')
        ->and(controlesDeEntrenamientos($equipo, 'filtros-entrenamientos'))->toBe([['filtro[desde]', 'date'], ['filtro[hasta]', 'date']])
        ->and(nodoDeEntrenamientos($entrenamiento, '//form[@id="formulario-modificar"]')->getAttribute('data-endpoint'))->toBe('PATCH /entrenamientos/{entrenamiento}')
        ->and(controlesDeEntrenamientos($entrenamiento, 'formulario-modificar'))->toBe([['inicia_en', 'datetime-local'], ['termina_en', 'datetime-local'], ['lugar_id', 'select']])
        ->and(nodoDeEntrenamientos($entrenamiento, '//form[@id="formulario-captura"]')->getAttribute('data-endpoint'))->toBe('POST /entrenamientos/{entrenamiento}/asistencias')
        ->and(controlesDeEntrenamientos($entrenamiento, 'formulario-captura'))->toBe([])
        ->and(nodoDeEntrenamientos($entrenamiento, '//form[@id="formulario-correccion"]')->getAttribute('data-endpoint'))->toBe('PATCH /asistencias-entrenamiento/{asistencia}')
        ->and(controlesDeEntrenamientos($entrenamiento, 'formulario-correccion'))->toBe([['estado', 'select']]);
});

test('FRONT-R7b 4: la tabla de entrenamientos solo ordena por inicia_en; la de asistencias del entrenamiento y la de asistencia por jugador no ordenan por la API; las columnas de acciones no se exportan (CA-TAB-003, F4)', function () {
    /** @var TestCase $this */
    usuarioDeEntrenamientos($this);
    $equipo = documentoDeEntrenamientos(paginaDelEquipoDeEntrenamientos($this));
    $entrenamiento = documentoDeEntrenamientos(paginaDelEntrenamiento($this));
    $tablaEntrenamientos = nodoDeEntrenamientos($equipo, '//table[@id="tabla-entrenamientos"]');
    $tablaAsistencias = nodoDeEntrenamientos($entrenamiento, '//table[@id="tabla-asistencias-entrenamiento"]');
    $tablaPorJugador = nodoDeEntrenamientos($equipo, '//table[@id="tabla-asistencia-equipo"]');

    expect($tablaEntrenamientos->getAttribute('data-endpoint'))->toBe('GET /equipos/{equipo}/entrenamientos')
        ->and(atributosDeEntrenamientos($equipo, './/*[@data-orden]', 'data-orden', $tablaEntrenamientos))->toBe(['inicia_en'])
        ->and(atributosDeEntrenamientos($equipo, './/th[@class="no-exportar"]', 'data-campo', $tablaEntrenamientos))->toBe(['id'])
        ->and($tablaAsistencias->getAttribute('data-endpoint'))->toBe('GET /entrenamientos/{entrenamiento}/asistencias')
        ->and(atributosDeEntrenamientos($entrenamiento, './/*[@data-orden]', 'data-orden', $tablaAsistencias))->toBe([])
        ->and(atributosDeEntrenamientos($entrenamiento, './/th[@class="no-exportar"]', 'data-campo', $tablaAsistencias))->toBe(['id'])
        ->and(atributosDeEntrenamientos($equipo, './/*[@data-orden]', 'data-orden', $tablaPorJugador))->toBe([]);
});

test('FRONT-R7b 5: la pestaña Asistencia muestra el resumen del equipo y el detalle por jugador de GET /equipos/{equipo}/asistencia-entrenamientos (HU-11)', function () {
    /** @var TestCase $this */
    usuarioDeEntrenamientos($this);
    $xpath = documentoDeEntrenamientos(paginaDelEquipoDeEntrenamientos($this));
    $panel = nodoDeEntrenamientos($xpath, '//div[@id="pestana-asistencia-equipo"]');

    expect($panel->getAttribute('data-endpoint'))->toBe('GET /equipos/{equipo}/asistencia-entrenamientos')
        ->and(atributosDeEntrenamientos($xpath, './/*[@data-campo]', 'data-campo', $panel))->toBe([
            'porcentaje', 'presentes', 'faltas', 'faltas_justificadas',
            'por_jugador.apellidos', 'por_jugador.nombres', 'por_jugador.porcentaje', 'por_jugador.presentes', 'por_jugador.faltas', 'por_jugador.faltas_justificadas',
        ]);
});

test('FRONT-R7b 6: la página del entrenamiento muestra los datos de GET /entrenamientos/{entrenamiento}; marcarlo realizado o cancelado (irreversible; cancelar, de peligro) y corregir una asistencia piden confirmación antes del PATCH (CA-FOR-003) (enmienda FRONT-AUDITORIA, AF-07: el título y el texto de corregir se arman con Tabla.reemplazar) (enmienda FRONT-AUDITORIA, orden anterior: el lugar y el responsable se declaran como lugar.nombre y responsable.nombre, lo que muestran)', function () {
    /** @var TestCase $this */
    usuarioDeEntrenamientos($this);
    $xpath = documentoDeEntrenamientos(paginaDelEntrenamiento($this));
    $datos = nodoDeEntrenamientos($xpath, '//div[@id="datos-entrenamiento"]');
    $script = File::get(public_path('assets/js/modulos/entrenamientos/ver.js'));

    expect($datos->getAttribute('data-endpoint'))->toBe('GET /entrenamientos/{entrenamiento}')
        ->and(atributosDeEntrenamientos($xpath, './/*[@data-campo]', 'data-campo', $datos))->toBe(['inicia_en', 'termina_en', 'lugar.nombre', 'responsable.nombre', 'estado'])
        ->and(atributosDeEntrenamientos($xpath, '//button[@data-estado]', 'data-estado'))->toBe(['realizado', 'cancelado'])
        ->and($script)->toMatch("/window\.Avisos\.confirmar\(\{[^}]*peligro: estado === 'cancelado'[^}]*\}\)\.then\(function \(confirmado\) \{\s*if \(!confirmado\) \{\s*return;\s*\}[^}]*?'PATCH', ruta, \{ estado: estado \}/")
        ->and($script)->toMatch("/window\.Avisos\.confirmar\(\{\s*titulo: window\.Tabla\.reemplazar\(tc\.corregir_titulo(?:[^{}]|\{[^{}]*\})*\}\)\.then\(function \(confirmado\) \{\s*if \(!confirmado\) \{\s*return;\s*\}[^}]*?'PATCH', '\/asistencias-entrenamiento\/'/");
});

test('FRONT-R7b 7: las advertencias de la API (empalme_de_lugar al programar, modificar o cambiar el estado; jugador_lesionado al registrar asistencia, con el nombre del jugador que señala su campo registros.N) se muestran con Avisos.advertencias después de guardar, porque la API guarda igual: sin advertencias, el aviso breve de éxito; con ellas, una ventana de advertencia con el éxito de título y los mensajes como texto (plan §3)', function () {
    /** @var TestCase $this */
    usuarioDeEntrenamientos($this);
    $avisos = File::get(public_path('assets/js/comun/avisos.js'));
    preg_match('/\n    function advertencias\(lista, textoDeExito\) \{\n.*?\n    \}\n/s', $avisos, $funcion);
    $programar = File::get(public_path('assets/js/modulos/equipos/entrenamientos.js'));
    $ver = File::get(public_path('assets/js/modulos/entrenamientos/ver.js'));
    $paginas = paginaDelEquipoDeEntrenamientos($this).paginaDelEntrenamiento($this);

    expect($funcion[0] ?? '')->toMatch('/if \(!lista \|\| lista\.length === 0\) \{\s*return aviso\(textoDeExito\);\s*\}/')
        ->and($funcion[0] ?? '')->toContain("icon: 'warning'")
        ->and($funcion[0] ?? '')->toContain('titleText: textoDeExito')
        ->and($funcion[0] ?? '')->toContain('return advertencia.mensaje;')
        ->and($programar)->toContain('window.Avisos.advertencias(respuesta.advertencias, tc.entrenamiento_programado);')
        ->and($ver)->toContain("window.Avisos.advertencias(respuesta.advertencias, tc['entrenamiento_' + estado]);")
        ->and($ver)->toContain('window.Avisos.advertencias(respuesta.advertencias, tc.entrenamiento_modificado);')
        ->and($ver)->toContain('window.Avisos.advertencias(conJugador(respuesta.advertencias, registros), tc.asistencia_registrada);')
        ->and($ver)->toContain('/^registros\.(\d+)\./')
        ->and(str_contains($programar.$ver, 'Formularios.advertencias'))->toBeFalse()
        ->and(str_contains($paginas, 'id="advertencias-'))->toBeFalse();
});

test('FRONT-R7b 8: comun/fechas.js muestra y pide las fechas con hora en la zona de presentación (data-zona), no en la del navegador (DAF-18), y las dos páginas lo cargan con DataTables, tabla.js y antes de sus scripts (DAF-07)', function () {
    /** @var TestCase $this */
    usuarioDeEntrenamientos($this);
    $fechas = File::get(public_path('assets/js/comun/fechas.js'));
    $comunes = ['/assets/js/sesion.js', '/assets/vendor/sweetalert2/sweetalert2.min.js', '/assets/js/comun/avisos.js', '/assets/js/comun/formularios.js', '/assets/vendor/datatables/js/dataTables.min.js', '/assets/js/comun/tabla.js', '/assets/js/comun/fechas.js'];
    $paginas = [
        [paginaDelEquipoDeEntrenamientos($this), [...$comunes, '/assets/js/modulos/equipos/ver.js', '/assets/js/modulos/equipos/entrenamientos.js']],
        [paginaDelEntrenamiento($this), [...$comunes, '/assets/js/modulos/entrenamientos/ver.js']],
    ];

    expect($fechas)->toContain('timeZone: zona')
        ->and($fechas)->toContain('window.Fechas = { mostrar: mostrar, aEntrada: aEntrada, aInstante: aInstante };')
        ->and(str_contains($fechas, 'getTimezoneOffset'))->toBeFalse('la zona del navegador no cuenta');

    foreach ($paginas as [$html, $archivos]) {
        $orden = array_map(fn (string $archivo) => strpos($html, '<script src="'.$archivo.'"></script>'), $archivos);

        expect(in_array(false, $orden, true))->toBeFalse()
            ->and($orden)->toBe(collect($orden)->sort()->values()->all());
    }
});

test('FRONT-R7b 9: los textos de entrenamientos salen de lang/es/interfaz.php (enmienda FRONT-AUDITORIA, orden anterior: lugar_no_disponible y responsable_otro ya no se usan y salen de lang/es)', function () {
    /** @var TestCase $this */
    usuarioDeEntrenamientos($this);
    $this->get('/entrenamientos/'.Identificador::generar()->valor())->assertOk()
        ->assertSee(__('interfaz.entrenamientos.ficha_titulo'))
        ->assertSee(__('interfaz.entrenamientos.asistencia_titulo'));

    $claves = [
        'interfaz.equipos.pestanas.entrenamientos', 'interfaz.equipos.pestanas.asistencia', 'interfaz.entrenamientos.programar',
        'interfaz.entrenamientos.responsable_ayuda', 'interfaz.entrenamientos.modificar', 'interfaz.entrenamientos.registrar_asistencia',
        'interfaz.estados_de_entrenamiento.programado', 'interfaz.estados_de_entrenamiento.realizado', 'interfaz.estados_de_entrenamiento.cancelado',
        'interfaz.js.competencia.entrenamiento_programado', 'interfaz.js.competencia.entrenamiento_modificado',
        'interfaz.js.competencia.realizado_titulo', 'interfaz.js.competencia.realizado_texto', 'interfaz.js.competencia.realizado_boton',
        'interfaz.js.competencia.cancelado_titulo', 'interfaz.js.competencia.cancelado_texto', 'interfaz.js.competencia.cancelado_boton',
        'interfaz.js.competencia.entrenamiento_realizado', 'interfaz.js.competencia.entrenamiento_cancelado',
        'interfaz.js.competencia.asistencia_registrada', 'interfaz.js.competencia.corregir', 'interfaz.js.competencia.corregir_titulo',
        'interfaz.js.competencia.corregir_texto', 'interfaz.js.competencia.corregir_boton', 'interfaz.js.competencia.asistencia_corregida',
        'interfaz.js.competencia.jugador_no_disponible',
        'interfaz.js.competencia.entrenamiento_no_disponible', 'interfaz.js.competencia.ver', 'interfaz.js.competencia.todos_registrados',
        'interfaz.js.competencia.asistencia_programado', 'interfaz.js.competencia.asistencia_cancelado',
        'interfaz.js.competencia.estados_entrenamiento.programado', 'interfaz.js.competencia.estados_asistencia.falta_justificada',
    ];
    foreach ($claves as $clave) {
        expect(__($clave))->not->toBe($clave);
    }
    foreach (['interfaz.js.competencia.lugar_no_disponible', 'interfaz.js.competencia.responsable_otro'] as $retirada) {
        expect(__($retirada))->toBe($retirada);
    }
});
