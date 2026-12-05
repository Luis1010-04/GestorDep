<?php

use Illuminate\Support\Facades\File;
use Src\Compartido\Dominio\Identificador;
use Src\Identidad\Infraestructura\Modelos\UsuarioModelo;
use Tests\TestCase;

/*
 * FRONT-PULIDO: tres correcciones de interfaz que ordenó el responsable el 04/12/2026, después del reporte final de las
 * rebanadas de DAF-14.
 */

function usuarioDePulido(TestCase $prueba): void
{
    $usuario = new UsuarioModelo;
    $usuario->id = Identificador::generar()->valor();
    $prueba->actingAs($usuario, 'web');
}

function paginaDePulido(TestCase $prueba, string $ruta): string
{
    return (string) $prueba->get($ruta)->assertOk()->getContent();
}

function documentoDePulido(string $html): DOMXPath
{
    $documento = new DOMDocument;
    libxml_use_internal_errors(true);
    $documento->loadHTML('<?xml encoding="utf-8"?>'.$html);
    libxml_clear_errors();

    return new DOMXPath($documento);
}

function nodoDePulido(DOMXPath $xpath, string $consulta, ?DOMNode $contexto = null): DOMElement
{
    $resultado = $xpath->query($consulta, $contexto);
    $nodo = $resultado === false ? null : $resultado->item(0);
    expect($nodo)->toBeInstanceOf(DOMElement::class, $consulta);

    /** @var DOMElement $nodo */
    return $nodo;
}

test('FRONT-PULIDO 1: el botón que cierra una confirmación sin hacer nada dice «Volver», para no confundirse con acciones como «Sí, cancelarlo» (orden del responsable del 04/12/2026)', function () {
    /** @var TestCase $this */
    usuarioDePulido($this);
    $textos = json_decode(nodoDePulido(documentoDePulido(paginaDePulido($this, '/panel')), '//body')->getAttribute('data-textos'), true);
    $avisos = File::get(public_path('assets/js/comun/avisos.js'));

    expect($textos)->toHaveKey('cancelar', 'Volver')
        ->and($avisos)->toContain('cancelButtonText: textos.cancelar')
        ->and(substr_count($avisos, 'cancelButtonText'))->toBe(1);
});

test('FRONT-PULIDO 2: las pestañas de la ficha del jugador quedan en una sola línea y, si no caben, se desplazan en horizontal, sin perder el subrayado de la activa (orden del responsable del 04/12/2026)', function () {
    /** @var TestCase $this */
    usuarioDePulido($this);
    $ficha = paginaDePulido($this, '/jugadores/'.Identificador::generar()->valor());
    $pestanas = nodoDePulido(documentoDePulido($ficha), '//ul[@role="tablist"]');

    expect(explode(' ', $pestanas->getAttribute('class')))->toBe(['nav', 'nav-tabs', 'nav-tabs-bordered', 'pestanas-desplazables'])
        ->and($ficha)->toContain('<link href="/assets/css/comun/pestanas.css" rel="stylesheet">')
        ->and(File::get(public_path('assets/css/comun/pestanas.css')))
        ->toMatch('/\.pestanas-desplazables \{[^}]*flex-wrap: nowrap;[^}]*overflow-x: auto;[^}]*overflow-y: hidden;[^}]*border-bottom: 0;[^}]*box-shadow: inset 0 -2px 0 #ebeef4;/')
        ->toMatch('/\.pestanas-desplazables \.nav-link \{[^}]*margin-bottom: 0;[^}]*white-space: nowrap;/');
});

test('FRONT-PULIDO 3: al fijar el umbral, los valores propios solo se ven con «Valores propios»; con la plantilla de fábrica quedan ocultos y deshabilitados, así que no se envían (orden del responsable del 04/12/2026, HU-15)', function () {
    /** @var TestCase $this */
    usuarioDePulido($this);
    $xpath = documentoDePulido(paginaDePulido($this, '/plantel/equipos/'.Identificador::generar()->valor()));
    $grupos = [];
    foreach ($xpath->query('//form[@id="formulario-umbral"]//div[@data-valor-propio]') ?: [] as $grupo) {
        /** @var DOMElement $grupo */
        $control = nodoDePulido($xpath, './/input', $grupo);
        $grupos[] = [$control->getAttribute('name'), $grupo->hasAttribute('hidden'), $control->hasAttribute('disabled')];
    }

    expect($grupos)->toBe([['calificacion_minima', true, true], ['ventana_partidos', true, true]])
        ->and(File::get(public_path('assets/js/modulos/equipos/rendimiento.js')))
        ->toContain("var valoresPropios = formularioUmbral.querySelectorAll('[data-valor-propio]');")
        ->toMatch('/function alCambiarModo\(\) \{[^}]*valoresPropios\.forEach\(function \(grupo\) \{\s*grupo\.hidden = !propio;\s*\}\);/');
});
