<?php

use Illuminate\Support\Facades\File;
use Src\Compartido\Dominio\Identificador;
use Src\Identidad\Infraestructura\Modelos\UsuarioModelo;
use Tests\TestCase;

/** ApexCharts de la plantilla (F1, DAF-04): versión 4.4.0, MIT. Los SHA-256 son los del paquete npm oficial. */
const APEXCHARTS = [
    'apexcharts.min.js' => 'f4f5a1cfe4f5a5f9092968b011eb26d775f69289285ec2a8d9003be067780990',
    'apexcharts.css' => '277b0315e6d3c081622b04bba0ee162a40b928845fd8da233404e41609918589',
    'LICENSE' => '4db98d106f5a157d60b24d49a4852156542ef58e08f1034e8a3b6d63e53e2241',
];

function usuarioDeGraficos(TestCase $prueba): void
{
    $usuario = new UsuarioModelo;
    $usuario->id = Identificador::generar()->valor();
    $prueba->actingAs($usuario, 'web');
}

function documentoDeGraficos(string $html): DOMXPath
{
    $documento = new DOMDocument;
    libxml_use_internal_errors(true);
    $documento->loadHTML('<?xml encoding="utf-8"?>'.$html);
    libxml_clear_errors();

    return new DOMXPath($documento);
}

function nodoDeGraficos(DOMXPath $xpath, string $consulta, ?DOMNode $contexto = null): DOMElement
{
    $resultado = $xpath->query($consulta, $contexto);
    $nodo = $resultado === false ? null : $resultado->item(0);
    expect($nodo)->toBeInstanceOf(DOMElement::class, $consulta);

    /** @var DOMElement $nodo */
    return $nodo;
}

/**
 * @return list<string> el atributo de cada nodo que cumple la consulta, en orden
 */
function atributosDeGraficos(DOMXPath $xpath, string $consulta, string $atributo, DOMNode $contexto): array
{
    $valores = [];
    foreach ($xpath->query($consulta, $contexto) ?: [] as $nodo) {
        /** @var DOMElement $nodo */
        $valores[] = $nodo->getAttribute($atributo);
    }

    return $valores;
}

test('FRONT-R9 1: ApexCharts es la 4.4.0 de la plantilla, con licencia MIT y los SHA-256 del paquete oficial, sin actualizar (F1, DAF-04)', function () {
    $carpeta = public_path('NiceAdmin/assets/vendor/apexcharts/');

    foreach (APEXCHARTS as $archivo => $sha256) {
        expect(File::exists($carpeta.$archivo))->toBeTrue($archivo)
            ->and(hash_file('sha256', $carpeta.$archivo))->toBe($sha256, $archivo);
    }

    expect(File::get($carpeta.'LICENSE'))->toStartWith('The MIT License (MIT)')
        ->and(File::get($carpeta.'apexcharts.min.js'))->toStartWith("/*!\n * ApexCharts v4.4.0\n");
});

test('FRONT-R9 2: ApexCharts se carga solo en la ficha del jugador y en la página del equipo, antes de comun/graficas.js y del script de la página', function () {
    /** @var TestCase $this */
    usuarioDeGraficos($this);
    $conApexCharts = collect(File::allFiles(resource_path('views')))
        ->filter(fn ($archivo) => str_contains(File::get($archivo->getPathname()), 'apexcharts'))
        ->map(fn ($archivo) => str_replace('\\', '/', $archivo->getRelativePathname()))
        ->sort()
        ->values()
        ->all();

    expect($conApexCharts)->toBe(['modulos/equipos/ver.blade.php', 'modulos/jugadores/ver.blade.php']);

    $paginas = [
        '/jugadores/'.Identificador::generar()->valor() => '/assets/js/modulos/jugadores/ver.js',
        '/plantel/equipos/'.Identificador::generar()->valor() => '/assets/js/modulos/equipos/ver.js',
    ];
    foreach ($paginas as $pagina => $script) {
        $html = (string) $this->get($pagina)->assertOk()->getContent();
        $orden = array_map(
            fn (string $archivo) => strpos($html, '<script src="'.$archivo.'"></script>'),
            ['/NiceAdmin/assets/vendor/apexcharts/apexcharts.min.js', '/assets/js/comun/graficas.js', $script],
        );

        expect(in_array(false, $orden, true))->toBeFalse($pagina)
            ->and($orden)->toBe(collect($orden)->sort()->values()->all(), $pagina)
            ->and($html)->toContain('<link href="/NiceAdmin/assets/vendor/apexcharts/apexcharts.css" rel="stylesheet">');
    }
});

test('FRONT-R9 3: la ficha suma la pestaña Gráficos para docente y entrenador, oculta hasta conocer la sesión, con un bloque por serie de GET /jugadores/{jugador}/graficos, cada uno oculto hasta que llega su campo y con su estado vacío (HU-25, DA-105, CA-PAN-001)', function () {
    /** @var TestCase $this */
    usuarioDeGraficos($this);
    $xpath = documentoDeGraficos((string) $this->get('/jugadores/'.Identificador::generar()->valor())->getContent());
    $boton = nodoDeGraficos($xpath, '//button[@id="boton-graficos"]');
    $pestana = nodoDeGraficos($xpath, '//div[@id="pestana-graficos"]');
    $item = $boton->parentNode;

    expect($item instanceof DOMElement ? $item->getAttribute('data-roles') : '')->toBe('docente entrenador')
        ->and($item instanceof DOMElement && $item->hasAttribute('hidden'))->toBeTrue()
        ->and($boton->getAttribute('data-bs-target'))->toBe('#pestana-graficos')
        ->and($pestana->getAttribute('class'))->toBe('tab-pane fade')
        ->and($pestana->getAttribute('data-endpoint'))->toBe('GET /jugadores/{jugador}/graficos')
        ->and(atributosDeGraficos($xpath, './/*[@data-campo]', 'data-campo', $pestana))->toBe([
            'rendimiento_partidos', 'asistencia_entrenamientos', 'mediciones.peso_kg', 'mediciones.estatura_cm', 'mediciones.imc',
            'resumen_academico', 'calificaciones', 'asistencia_clases',
        ]);

    foreach ($xpath->query('.//*[@data-campo]', $pestana) ?: [] as $bloque) {
        /** @var DOMElement $bloque */
        expect($bloque->hasAttribute('hidden'))->toBeTrue($bloque->getAttribute('data-campo'))
            ->and(atributosDeGraficos($xpath, './/*[@data-lienzo or @data-vacio or @data-estado]', 'class', $bloque))->toHaveCount(3);
    }
});

test('FRONT-R9 4: la página del equipo tiene las pestañas Jugadores y Gráficos; la de gráficos, solo para el entrenador, elige jugador con filtro[jugador_id] y dibuja el equipo contra el jugador (HU-25 c2)', function () {
    /** @var TestCase $this */
    usuarioDeGraficos($this);
    $xpath = documentoDeGraficos((string) $this->get('/plantel/equipos/'.Identificador::generar()->valor())->getContent());
    $seccion = nodoDeGraficos($xpath, '//section[@id="equipo"]');
    $jugadores = nodoDeGraficos($xpath, '//div[@id="pestana-jugadores-equipo"]');
    $botonGraficos = nodoDeGraficos($xpath, '//button[@id="boton-graficos-equipo"]');
    $pestana = nodoDeGraficos($xpath, '//div[@id="pestana-graficos-equipo"]');
    $formulario = nodoDeGraficos($xpath, './/form[@id="formulario-graficos-equipo"]', $pestana);
    $item = $botonGraficos->parentNode;

    expect($seccion->getAttribute('data-zona'))->not->toBe('')
        ->and(nodoDeGraficos($xpath, '//button[@id="boton-jugadores-equipo"]')->getAttribute('class'))->toBe('nav-link active')
        ->and($jugadores->getAttribute('class'))->toBe('tab-pane fade show active')
        ->and(atributosDeGraficos($xpath, './/table', 'id', $jugadores))->toBe(['tabla-jugadores-equipo'])
        ->and($item instanceof DOMElement ? $item->getAttribute('data-roles') : '')->toBe('entrenador')
        ->and($item instanceof DOMElement && $item->hasAttribute('hidden'))->toBeTrue()
        ->and($pestana->getAttribute('class'))->toBe('tab-pane fade')
        ->and($pestana->getAttribute('data-endpoint'))->toBe('GET /equipos/{equipo}/graficos')
        ->and($formulario->getAttribute('data-endpoint'))->toBe('GET /equipos/{equipo}/graficos')
        ->and(atributosDeGraficos($xpath, './/*[@name]', 'name', $formulario))->toBe(['filtro[jugador_id]'])
        ->and(nodoDeGraficos($xpath, './/*[@name]', $formulario)->nodeName)->toBe('select')
        ->and(atributosDeGraficos($xpath, './/*[@data-campo]', 'data-campo', $pestana))->toBe([
            'equipo.rendimiento_partidos jugador.rendimiento_partidos',
            'equipo.asistencia_entrenamientos jugador.asistencia_entrenamientos',
        ]);
});

test('FRONT-R9 5: graficas.js apaga la barra de descarga de ApexCharts (F4 habla de tablas), usa el idioma español de data-textos, muestra el valor tal como llega, nombra cada serie en la leyenda cuando la gráfica tiene varias (aunque solo una traiga puntos) y escapa lo que viene de la API, porque ApexCharts escribe la leyenda y el tooltip con innerHTML', function () {
    $graficas = File::get(public_path('assets/js/comun/graficas.js'));

    expect($graficas)->toContain('toolbar: { show: false }')
        ->and($graficas)->toContain('locales: [tg.locale]')
        ->and($graficas)->toContain("defaultLocale: 'es'")
        ->and($graficas)->toContain('y: Number(punto.valor)')
        ->and($graficas)->toContain('return escapar(String(punto.valor));')
        ->and($graficas)->toContain('legend: { show: opciones.series.length > 1, showForSingleSeries: true, formatter: function (nombre) { return escapar(nombre); } }')
        ->and($graficas)->toContain('title: { formatter: function (nombre) { return escapar(nombre); } }')
        ->and($graficas)->toContain('dataLabels: { enabled: false }')
        ->and(str_contains($graficas, 'innerHTML ='))->toBeFalse('graficas.js no escribe HTML');
});

test('FRONT-R9 6: los textos de los gráficos y el idioma de ApexCharts salen de lang/es/interfaz.php (DAF-11)', function () {
    /** @var TestCase $this */
    usuarioDeGraficos($this);

    $this->get('/jugadores/'.Identificador::generar()->valor())->assertOk()
        ->assertSee(e(__('interfaz.jugadores.pestanas.graficos')), false)
        ->assertSee(e(__('interfaz.graficos.titulos.rendimiento_partidos')), false)
        ->assertSee(e(__('interfaz.graficos.titulos.calificaciones')), false);
    $this->get('/plantel/equipos/'.Identificador::generar()->valor())->assertOk()
        ->assertSee(e(__('interfaz.equipos.pestanas.graficos')), false)
        ->assertSee(e(__('interfaz.graficos.titulos.rendimiento_equipo')), false);

    $claves = [
        'interfaz.graficos.titulos.asistencia_entrenamientos', 'interfaz.graficos.titulos.peso_kg', 'interfaz.graficos.titulos.estatura_cm',
        'interfaz.graficos.titulos.imc', 'interfaz.graficos.titulos.resumen_academico', 'interfaz.graficos.titulos.asistencia_clases',
        'interfaz.graficos.titulos.asistencia_equipo', 'interfaz.js.graficas.sin_datos', 'interfaz.js.graficas.actualizado',
        'interfaz.js.graficas.desactualizado', 'interfaz.js.graficas.no_disponible', 'interfaz.js.graficas.equipo',
    ];
    foreach ($claves as $clave) {
        expect(__($clave))->not->toBe($clave);
    }

    expect(__('interfaz.js.graficas.locale.name'))->toBe('es')
        ->and(__('interfaz.js.graficas.locale.options.months'))->toHaveCount(12)
        ->and(__('interfaz.js.graficas.locale.options.shortMonths'))->toHaveCount(12);
});
