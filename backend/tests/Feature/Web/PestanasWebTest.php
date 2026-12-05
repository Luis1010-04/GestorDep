<?php

use Src\Compartido\Dominio\Identificador;
use Src\Identidad\Infraestructura\Modelos\UsuarioModelo;
use Tests\TestCase;

/*
 * FRONT-PESTANAS: las barras de pestañas del equipo y del partido usan la misma clase de desplazamiento que la ficha del
 * jugador (FRONT-PULIDO), por la orden del responsable del 05/12/2026, 08:09.
 */

test('FRONT-PESTANAS 1: las pestañas del equipo y del partido quedan en una sola línea y, si no caben, se desplazan en horizontal, con la clase pestanas-desplazables y la hoja comun/pestanas.css de la ficha del jugador (FRONT-PULIDO 2)', function () {
    /** @var TestCase $this */
    $usuario = new UsuarioModelo;
    $usuario->id = Identificador::generar()->valor();
    $this->actingAs($usuario, 'web');
    $paginas = [];
    foreach (['/plantel/equipos/', '/partidos/'] as $ruta) {
        $html = (string) $this->get($ruta.Identificador::generar()->valor())->assertOk()->getContent();
        $documento = new DOMDocument;
        libxml_use_internal_errors(true);
        $documento->loadHTML('<?xml encoding="utf-8"?>'.$html);
        libxml_clear_errors();
        $barras = [];
        foreach ((new DOMXPath($documento))->query('//ul[@role="tablist"]') ?: [] as $barra) {
            /** @var DOMElement $barra */
            $barras[] = explode(' ', $barra->getAttribute('class'));
        }
        $paginas[$ruta] = ['barras' => $barras, 'hoja' => str_contains($html, '<link href="/assets/css/comun/pestanas.css" rel="stylesheet">')];
    }

    expect($paginas)->toBe(array_fill_keys(array_keys($paginas), [
        'barras' => [['nav', 'nav-tabs', 'nav-tabs-bordered', 'mb-3', 'pestanas-desplazables']],
        'hoja' => true,
    ]));
});
