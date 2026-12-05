<?php

use Illuminate\Support\Facades\File;
use Src\Compartido\Dominio\Identificador;
use Src\Identidad\Infraestructura\Modelos\UsuarioModelo;
use Tests\TestCase;

function usuarioDePartidos(TestCase $prueba): void
{
    $usuario = new UsuarioModelo;
    $usuario->id = Identificador::generar()->valor();
    $prueba->actingAs($usuario, 'web');
}

function documentoDePartidos(string $html): DOMXPath
{
    $documento = new DOMDocument;
    libxml_use_internal_errors(true);
    $documento->loadHTML('<?xml encoding="utf-8"?>'.$html);
    libxml_clear_errors();

    return new DOMXPath($documento);
}

function nodoDePartidos(DOMXPath $xpath, string $consulta, ?DOMNode $contexto = null): DOMElement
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
function atributosDePartidos(DOMXPath $xpath, string $consulta, string $atributo, ?DOMNode $contexto = null): array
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
function controlesDePartidos(DOMXPath $xpath, string $id): array
{
    $formulario = nodoDePartidos($xpath, '//form[@id="'.$id.'"]');
    $controles = [];
    foreach ($xpath->query('.//input|.//select|.//textarea', $formulario) ?: [] as $control) {
        /** @var DOMElement $control */
        $controles[] = [$control->getAttribute('name'), $control->nodeName === 'input' ? ($control->getAttribute('type') ?: 'text') : $control->nodeName];
    }

    return $controles;
}

function paginaDelEquipoDePartidos(TestCase $prueba): string
{
    return (string) $prueba->get('/plantel/equipos/'.Identificador::generar()->valor())->assertOk()->getContent();
}

function paginaDelPartido(TestCase $prueba): string
{
    return (string) $prueba->get('/partidos/'.Identificador::generar()->valor())->assertOk()->getContent();
}

function fichaDePartidos(TestCase $prueba): string
{
    return (string) $prueba->get('/jugadores/'.Identificador::generar()->valor())->assertOk()->getContent();
}

function scriptDePartidos(string $archivo): string
{
    return File::get(public_path('assets/js/'.$archivo));
}

test('FRONT-R7c 1: /partidos/{partido} sin sesión redirige a /ingreso sin contenido privado; con sesión responde 200 con el layout y pasa a la página el identificador y la zona; uno que no es UUID responde 404 (CA-GEN-005, DAF-18)', function () {
    /** @var TestCase $this */
    $identificador = Identificador::generar()->valor();
    $respuesta = $this->get('/partidos/'.$identificador)->assertRedirect('/ingreso');
    expect(str_contains((string) $respuesta->getContent(), 'data-endpoint'))->toBeFalse();

    usuarioDePartidos($this);
    $html = (string) $this->get('/partidos/'.$identificador)->assertOk()
        ->assertSee('id="header"', false)->assertSee('id="sidebar"', false)->assertSee('id="footer"', false)
        ->getContent();
    $seccion = nodoDePartidos(documentoDePartidos($html), '//section[@id="partido"]');

    expect($seccion->getAttribute('data-partido'))->toBe($identificador)
        ->and($seccion->getAttribute('data-zona'))->toBe(config('app.zona_presentacion'));

    $this->get('/partidos/no-es-uuid')->assertNotFound();
});

test('FRONT-R7c 2: la página del equipo suma las pestañas Partidos y Para convocar entre Asistencia y Gráficos, y la ficha suma Vista para convocar después de Pruebas físicas; todas solo para el entrenador y ocultas hasta conocer la sesión (CA-LAY-002, HU-12, HU-24)', function () {
    /** @var TestCase $this */
    usuarioDePartidos($this);
    $equipo = documentoDePartidos(paginaDelEquipoDePartidos($this));
    $ficha = documentoDePartidos(fichaDePartidos($this));

    expect(atributosDePartidos($equipo, '//ul[@role="tablist"]//button', 'id'))->toBe([
        'boton-jugadores-equipo', 'boton-entrenamientos-equipo', 'boton-asistencia-equipo', 'boton-partidos-equipo',
        'boton-convocar-equipo', 'boton-graficos-equipo',
    ])
        ->and(atributosDePartidos($ficha, '//ul[@role="tablist"]//button', 'id'))->toBe([
            'boton-datos', 'boton-academica', 'boton-asistencia', 'boton-alertas', 'boton-disponibilidad', 'boton-avisos',
            'boton-lesiones', 'boton-mediciones', 'boton-pruebas', 'boton-convocar', 'boton-historial', 'boton-graficos',
        ]);

    foreach ([[$equipo, 'partidos-equipo'], [$equipo, 'convocar-equipo'], [$ficha, 'convocar']] as [$xpath, $pestana]) {
        $boton = nodoDePartidos($xpath, '//button[@id="boton-'.$pestana.'"]');
        $item = $boton->parentNode;
        $panel = nodoDePartidos($xpath, '//div[@id="pestana-'.$pestana.'"]');

        expect($item instanceof DOMElement ? $item->getAttribute('data-roles') : '')->toBe('entrenador', $pestana)
            ->and($item instanceof DOMElement && $item->hasAttribute('hidden'))->toBeTrue($pestana)
            ->and($boton->getAttribute('data-bs-target'))->toBe('#pestana-'.$pestana)
            ->and($panel->getAttribute('class'))->toBe('tab-pane fade');
    }
});

test('FRONT-R7c 3: los formularios de partidos tienen exactamente los campos de su endpoint: programar y modificar piden fecha y hora, lugar, rival, torneo, tipo y condición (al programar, el torneo vacío no se envía; al modificar sí, para poder quitarlo); los filtros, temporada y estado; el resultado, los goles de cada lado; convocar, el jugador; y la vista de la ficha, el equipo (CA-FOR-001, HU-12, HU-13, HU-24)', function () {
    /** @var TestCase $this */
    usuarioDePartidos($this);
    $equipo = documentoDePartidos(paginaDelEquipoDePartidos($this));
    $partido = documentoDePartidos(paginaDelPartido($this));
    $ficha = documentoDePartidos(fichaDePartidos($this));
    $datosDelPartido = [['inicia_en', 'datetime-local'], ['lugar_id', 'select'], ['rival_id', 'select'], ['torneo_id', 'select'], ['tipo', 'select'], ['condicion', 'select']];

    expect(nodoDePartidos($equipo, '//form[@id="formulario-partido"]')->getAttribute('data-endpoint'))->toBe('POST /equipos/{equipo}/partidos')
        ->and(controlesDePartidos($equipo, 'formulario-partido'))->toBe($datosDelPartido)
        ->and(atributosDePartidos($equipo, '//form[@id="formulario-partido"]//*[@data-opcional]', 'name'))->toBe(['torneo_id'])
        ->and(nodoDePartidos($equipo, '//form[@id="filtros-partidos"]')->getAttribute('data-endpoint'))->toBe('GET /equipos/{equipo}/partidos')
        ->and(controlesDePartidos($equipo, 'filtros-partidos'))->toBe([['filtro[temporada_id]', 'select'], ['filtro[estado]', 'select']])
        ->and(nodoDePartidos($partido, '//form[@id="formulario-modificar-partido"]')->getAttribute('data-endpoint'))->toBe('PATCH /partidos/{partido}')
        ->and(controlesDePartidos($partido, 'formulario-modificar-partido'))->toBe($datosDelPartido)
        ->and(atributosDePartidos($partido, '//form[@id="formulario-modificar-partido"]//*[@data-opcional]', 'name'))->toBe([])
        ->and(nodoDePartidos($partido, '//form[@id="formulario-resultado"]')->getAttribute('data-endpoint'))->toBe('PUT /partidos/{partido}/resultado')
        ->and(controlesDePartidos($partido, 'formulario-resultado'))->toBe([['goles_favor', 'number'], ['goles_contra', 'number']])
        ->and(nodoDePartidos($partido, '//form[@id="formulario-convocar"]')->getAttribute('data-endpoint'))->toBe('POST /partidos/{partido}/convocatoria')
        ->and(controlesDePartidos($partido, 'formulario-convocar'))->toBe([['jugador_id', 'select']])
        ->and(nodoDePartidos($ficha, '//form[@id="formulario-vista-convocar"]')->getAttribute('data-endpoint'))->toBe('GET /jugadores/{jugador}/vista-para-convocar')
        ->and(controlesDePartidos($ficha, 'formulario-vista-convocar'))->toBe([['filtro[equipo_id]', 'select']]);
});

test('FRONT-R7c 4: la tabla de partidos solo ordena por inicia_en y su columna de acciones no se exporta; para convocar, la convocatoria y su vista no ordenan por la API, porque el orden por desempeño es el de la API; todas ofrecen descarga (plan R7c; CA-TAB-001 a 004, HU-24 c3)', function () {
    /** @var TestCase $this */
    usuarioDePartidos($this);
    $equipo = documentoDePartidos(paginaDelEquipoDePartidos($this));
    $partido = documentoDePartidos(paginaDelPartido($this));
    $tablaPartidos = nodoDePartidos($equipo, '//table[@id="tabla-partidos"]');
    $tablaParaConvocar = nodoDePartidos($equipo, '//table[@id="tabla-para-convocar"]');
    $tablaConvocatoria = nodoDePartidos($partido, '//table[@id="tabla-convocatoria"]');
    $tablaVista = nodoDePartidos($partido, '//table[@id="tabla-vista-convocatoria"]');
    $scripts = scriptDePartidos('modulos/equipos/partidos.js').scriptDePartidos('modulos/partidos/ver.js').scriptDePartidos('comun/convocar.js');

    expect($tablaPartidos->getAttribute('data-endpoint'))->toBe('GET /equipos/{equipo}/partidos')
        ->and(atributosDePartidos($equipo, './/*[@data-orden]', 'data-orden', $tablaPartidos))->toBe(['inicia_en'])
        ->and(atributosDePartidos($equipo, './/th[@class="no-exportar"]', 'data-campo', $tablaPartidos))->toBe(['id'])
        ->and($tablaParaConvocar->getAttribute('data-endpoint'))->toBe('GET /equipos/{equipo}/jugadores/para-convocar')
        ->and(atributosDePartidos($equipo, './/*[@data-orden]', 'data-orden', $tablaParaConvocar))->toBe([])
        ->and($tablaConvocatoria->getAttribute('data-endpoint'))->toBe('GET /partidos/{partido}/convocatoria')
        ->and(atributosDePartidos($partido, './/*[@data-orden]', 'data-orden', $tablaConvocatoria))->toBe([])
        ->and(atributosDePartidos($partido, './/th[@class="no-exportar"]', 'data-campo', $tablaConvocatoria))->toBe(['id'])
        ->and($tablaVista->getAttribute('data-endpoint'))->toBe('GET /partidos/{partido}/convocatoria/vista')
        ->and(atributosDePartidos($partido, './/*[@data-orden]', 'data-orden', $tablaVista))->toBe([])
        ->and(str_contains($scripts, 'descargas: false'))->toBeFalse()
        ->and(preg_match_all("/\{ data: '[^']*', orden: '/", $scripts))->toBe(1)
        ->and(preg_match_all("/orden: '/", $scripts))->toBe(1 + preg_match_all("/window\.Tabla\.todas\('[^']*', \{[^}]*orden: '/", $scripts))
        ->and(scriptDePartidos('modulos/equipos/partidos.js'))->toContain("{ data: 'inicia_en', orden: 'inicia_en',");
});

test('FRONT-R7c 5: la convocatoria no trae datos del jugador: sus nombres salen de la vista de la convocatoria, y uno que no está en ella se muestra «no disponible»; para convocar se ofrecen los jugadores del equipo que aún no están convocados (DA-29, HU-12)', function () {
    $script = scriptDePartidos('modulos/partidos/ver.js');

    expect($script)->toContain("window.Tabla.todas(ruta + '/convocatoria/vista', {}, Infinity)")
        ->and($script)->toMatch('/function nombreDeConvocado\(id\) \{\s*return conNombre\(nombresDeConvocado, id, tc\.jugador_no_disponible\);\s*\}/')
        ->and($script)->toContain("{ data: 'jugador_id', texto: nombreDeConvocado }")
        ->and($script)->toContain("window.Tabla.todas('/jugadores', { 'filtro[equipo_id]': partido.equipo_id, orden: 'apellidos' }, Infinity)")
        ->and($script)->toContain("window.Tabla.todas(ruta + '/convocatoria', {}, Infinity)")
        ->and($script)->toMatch('/\.filter\(function \(jugador\) \{\s*return !convocados\[jugador\.id\];\s*\}\)/');
});

test('FRONT-R7c 6: la página del partido muestra los datos de GET /partidos/{partido}; cancelarlo (de peligro), registrar el resultado (pasa a jugado y no se corrige) y quitar a un jugador de la convocatoria (de peligro) piden confirmación antes de enviar (CA-FOR-003, HU-12, HU-13) (enmienda FRONT-AUDITORIA, AF-07: el texto del resultado y el título de quitar se arman con Tabla.reemplazar) (enmienda FRONT-AUDITORIA, orden anterior: el rival, el lugar y el torneo se declaran como rival.nombre, lugar.nombre y torneo.nombre, lo que muestran)', function () {
    /** @var TestCase $this */
    usuarioDePartidos($this);
    $xpath = documentoDePartidos(paginaDelPartido($this));
    $datos = nodoDePartidos($xpath, '//div[@id="datos-partido"]');
    $script = scriptDePartidos('modulos/partidos/ver.js');

    expect($datos->getAttribute('data-endpoint'))->toBe('GET /partidos/{partido}')
        ->and(atributosDePartidos($xpath, './/*[@data-campo]', 'data-campo', $datos))->toBe([
            'inicia_en', 'rival.nombre', 'lugar.nombre', 'torneo.nombre', 'temporada_id', 'tipo', 'condicion', 'estado', 'goles_favor goles_contra',
        ])
        ->and($script)->toMatch("/window\.Avisos\.confirmar\(\{\s*titulo: tc\.cancelar_partido_titulo[^}]*peligro: true[^}]*\}\)\.then\(function \(confirmado\) \{\s*if \(!confirmado\) \{\s*return;\s*\}[^}]*?'PATCH', ruta, \{ estado: 'cancelado' \}/")
        ->and($script)->toMatch("/window\.Avisos\.confirmar\(\{\s*titulo: tc\.resultado_titulo(?:[^{}]|\{[^{}]*\})*\}\)\.then\(function \(confirmado\) \{\s*if \(!confirmado\) \{\s*return;\s*\}[^}]*?'PUT', ruta \+ '\/resultado'/")
        ->and($script)->toMatch("/window\.Avisos\.confirmar\(\{\s*titulo: window\.Tabla\.reemplazar\(tc\.quitar_titulo(?:[^{}]|\{[^{}]*\})*peligro: true(?:[^{}]|\{[^{}]*\})*\}\)\.then\(function \(confirmado\) \{\s*if \(!confirmado\) \{\s*return;\s*\}[^}]*?'DELETE', '\/convocatorias\/'/");
});

test('FRONT-R7c 7: modificar, cancelar, registrar el resultado, convocar y quitar solo se ofrecen mientras el partido está programado (HU-13, partido_no_programado)', function () {
    $script = scriptDePartidos('modulos/partidos/ver.js');

    expect($script)->toContain("var programado = partido.estado === 'programado';")
        ->and($script)->toContain('accionesDePartido.hidden = !programado;')
        ->and($script)->toContain('tarjetaModificar.hidden = !programado;')
        ->and($script)->toContain('tarjetaResultado.hidden = !programado;')
        ->and($script)->toContain('formularioConvocar.hidden = !programado;')
        ->and($script)->toMatch("/partido\.estado === 'programado'\s*\?\s*'<button type=\"button\" class=\"btn btn-sm btn-outline-danger boton-quitar\">'/");
});

test('FRONT-R7c 8: al convocar, la advertencia jugador_lesionado sale con Avisos.advertencias después de guardar y con el nombre del jugador, porque la API guarda igual (HU-12 c3, RN-18, plan §3); programar y modificar también muestran las advertencias que lleguen', function () {
    $ver = scriptDePartidos('modulos/partidos/ver.js');
    $equipo = scriptDePartidos('modulos/equipos/partidos.js');

    expect($ver)->toMatch("/function conJugador\(advertencias, nombre\) \{\s*return \(advertencias \|\| \[\]\)\.map\(function \(advertencia\) \{\s*return \{ mensaje: nombre \+ ': ' \+ advertencia\.mensaje \};/")
        ->and($ver)->toContain('window.Avisos.advertencias(conJugador(respuesta.advertencias, nombre), tc.jugador_convocado);')
        ->and($ver)->toContain('window.Avisos.advertencias(respuesta.advertencias, tc.partido_modificado);')
        ->and($equipo)->toContain('window.Avisos.advertencias(respuesta.advertencias, tc.partido_programado);');
});

test('FRONT-R7c 9: la vista para convocar muestra la disponibilidad (con el aviso pendiente) y las cinco dimensiones, cada una con su fecha de actualización y, si la API la marca, «posiblemente desactualizado»; no recalcula ni reordena (HU-24, RNF-04, DA-98) (enmienda FRONT-AUDITORIA, AF-07: la fecha se pone con Tabla.reemplazar)', function () {
    /** @var TestCase $this */
    usuarioDePartidos($this);
    $equipo = documentoDePartidos(paginaDelEquipoDePartidos($this));
    $partido = documentoDePartidos(paginaDelPartido($this));
    $ficha = documentoDePartidos(fichaDePartidos($this));
    $convocar = scriptDePartidos('comun/convocar.js');
    $dimensiones = [
        'disponibilidad.estado disponibilidad.fecha_estimada_regreso disponibilidad.aviso_pendiente disponibilidad.actualizado_en disponibilidad.posiblemente_desactualizado',
        'rendimiento_reciente.promedio rendimiento_reciente.resultado rendimiento_reciente.actualizado_en rendimiento_reciente.posiblemente_desactualizado',
        'situacion_academica.periodo.nombre situacion_academica.promedio situacion_academica.porcentaje_asistencia situacion_academica.nivel_riesgo situacion_academica.materias_reprobadas situacion_academica.materias_sin_calificar situacion_academica.dato_incompleto situacion_academica.actualizado_en situacion_academica.posiblemente_desactualizado',
        'asistencia.equipo.porcentaje asistencia.equipo.actualizado_en asistencia.equipo.posiblemente_desactualizado asistencia.de_mis_capturas.porcentaje asistencia.de_mis_capturas.actualizado_en asistencia.de_mis_capturas.posiblemente_desactualizado',
        'estado_fisico.ultima_medicion.peso_kg estado_fisico.ultima_medicion.estatura_cm estado_fisico.ultima_medicion.imc estado_fisico.pruebas.tipo_prueba_id estado_fisico.pruebas.resultado estado_fisico.actualizado_en estado_fisico.posiblemente_desactualizado',
        'progreso.primero.fecha progreso.primero.valor progreso.ultimo.fecha progreso.ultimo.valor progreso.actualizado_en progreso.posiblemente_desactualizado',
    ];
    $columnas = ['jugador.apellidos jugador.nombres', 'jugador.matricula', ...$dimensiones];
    $panel = nodoDePartidos($ficha, '//div[@id="pestana-convocar"]');

    expect(atributosDePartidos($equipo, './/th', 'data-campo', nodoDePartidos($equipo, '//table[@id="tabla-para-convocar"]')))->toBe($columnas)
        ->and(atributosDePartidos($partido, './/th', 'data-campo', nodoDePartidos($partido, '//table[@id="tabla-vista-convocatoria"]')))->toBe($columnas)
        ->and($panel->getAttribute('data-endpoint'))->toBe('GET /jugadores/{jugador}/vista-para-convocar')
        ->and(atributosDePartidos($ficha, './/dd', 'data-campo', $panel))->toBe($dimensiones)
        ->and($convocar)->toMatch('/if \(dimension\.posiblemente_desactualizado\) \{\s*partes\.push\(tv\.desactualizado\);\s*\}/')
        ->and($convocar)->toMatch('/dimension\.actualizado_en \? window\.Tabla\.reemplazar\(tv\.actualizado, \{ fecha: window\.Fechas\.mostrar\(dimension\.actualizado_en, zona\) \}\) : tv\.sin_actualizacion/')
        ->and($convocar)->toMatch('/if \(disponibilidad\.aviso_pendiente\) \{\s*partes\.push\(tv\.aviso_pendiente\);\s*\}/')
        ->and(str_contains($convocar, '.sort('))->toBeFalse('el orden es el de la API')
        ->and(str_contains($convocar, 'orden:'))->toBeFalse('ninguna columna de la vista ordena');
});

test('FRONT-R7c 10: las tres páginas cargan comun/fechas.js y comun/convocar.js, y las dos de partidos comun/partidos.js, después de tabla.js y antes de sus scripts (DAF-07, DAF-18)', function () {
    /** @var TestCase $this */
    usuarioDePartidos($this);
    $comunes = ['/assets/js/sesion.js', '/assets/vendor/sweetalert2/sweetalert2.min.js', '/assets/js/comun/avisos.js', '/assets/js/comun/formularios.js', '/assets/vendor/datatables/js/dataTables.min.js', '/assets/js/comun/tabla.js', '/assets/js/comun/fechas.js'];
    $paginas = [
        [paginaDelEquipoDePartidos($this), [...$comunes, '/assets/js/comun/partidos.js', '/assets/js/comun/convocar.js', '/assets/js/modulos/equipos/ver.js', '/assets/js/modulos/equipos/entrenamientos.js', '/assets/js/modulos/equipos/partidos.js']],
        [paginaDelPartido($this), [...$comunes, '/assets/js/comun/partidos.js', '/assets/js/comun/convocar.js', '/assets/js/modulos/partidos/ver.js']],
        [fichaDePartidos($this), [...$comunes, '/assets/js/comun/convocar.js', '/assets/js/modulos/jugadores/ver.js']],
    ];

    foreach ($paginas as [$html, $archivos]) {
        $orden = array_map(fn (string $archivo) => strpos($html, '<script src="'.$archivo.'"></script>'), $archivos);

        expect(in_array(false, $orden, true))->toBeFalse()
            ->and($orden)->toBe(collect($orden)->sort()->values()->all());
    }
});

test('FRONT-R7c 11: los textos de partidos y de la vista para convocar salen de lang/es/interfaz.php (enmienda FRONT-AUDITORIA, orden anterior: rival_no_disponible y torneo_no_disponible ya no se usan y salen de lang/es)', function () {
    /** @var TestCase $this */
    usuarioDePartidos($this);
    $this->get('/partidos/'.Identificador::generar()->valor())->assertOk()
        ->assertSee(__('interfaz.partidos.ficha_titulo'))
        ->assertSee(__('interfaz.partidos.convocatoria_titulo'));

    $claves = [
        'interfaz.equipos.pestanas.partidos', 'interfaz.equipos.pestanas.convocar', 'interfaz.jugadores.pestanas.convocar',
        'interfaz.partidos.programar', 'interfaz.partidos.torneo_ayuda', 'interfaz.partidos.modificar', 'interfaz.partidos.resultado_titulo',
        'interfaz.partidos.convocar', 'interfaz.partidos.vista_convocatoria_titulo', 'interfaz.partidos.para_convocar_ayuda',
        'interfaz.tipos_de_partido.amistoso', 'interfaz.tipos_de_partido.oficial', 'interfaz.tipos_de_partido.interno', 'interfaz.tipos_de_partido.torneo',
        'interfaz.condiciones_de_partido.local', 'interfaz.condiciones_de_partido.visitante',
        'interfaz.estados_de_partido.programado', 'interfaz.estados_de_partido.jugado', 'interfaz.estados_de_partido.cancelado',
        'interfaz.convocar.disponibilidad', 'interfaz.convocar.progreso', 'interfaz.convocar.equipo_ayuda',
        'interfaz.js.competencia.titulo_partido', 'interfaz.js.competencia.partido_programado', 'interfaz.js.competencia.partido_modificado',
        'interfaz.js.competencia.cancelar_partido_titulo', 'interfaz.js.competencia.cancelar_partido_texto', 'interfaz.js.competencia.cancelar_partido_boton',
        'interfaz.js.competencia.partido_cancelado', 'interfaz.js.competencia.resultado_titulo', 'interfaz.js.competencia.resultado_texto',
        'interfaz.js.competencia.resultado_boton', 'interfaz.js.competencia.resultado_registrado', 'interfaz.js.competencia.quitar',
        'interfaz.js.competencia.quitar_titulo', 'interfaz.js.competencia.quitar_texto', 'interfaz.js.competencia.quitar_boton',
        'interfaz.js.competencia.jugador_quitado', 'interfaz.js.competencia.jugador_convocado', 'interfaz.js.competencia.partido_no_disponible',
        'interfaz.js.competencia.sin_torneo',
        'interfaz.js.competencia.tipos_partido.amistoso', 'interfaz.js.competencia.condiciones_partido.visitante', 'interfaz.js.competencia.estados_partido.jugado',
        'interfaz.js.convocar.actualizado', 'interfaz.js.convocar.sin_actualizacion', 'interfaz.js.convocar.desactualizado', 'interfaz.js.convocar.aviso_pendiente',
    ];
    foreach ($claves as $clave) {
        expect(__($clave))->not->toBe($clave);
    }
    foreach (['interfaz.js.competencia.rival_no_disponible', 'interfaz.js.competencia.torneo_no_disponible'] as $retirada) {
        expect(__($retirada))->toBe($retirada);
    }
});

test('FRONT-R7c 12: al modificar, «Sin torneo» envía torneo_id null, que quita el torneo; omitirlo lo dejaría igual y el aviso de éxito mentiría (contrato de modificarPartido, DA-25)', function () {
    $script = scriptDePartidos('modulos/partidos/ver.js');

    expect($script)->toMatch("/var cambios = window\.Formularios\.datos\(formularioModificar\);\s*cambios\.torneo_id = cambios\.torneo_id \|\| null;/");
});
