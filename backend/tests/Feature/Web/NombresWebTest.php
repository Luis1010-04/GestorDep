<?php

use Illuminate\Support\Facades\File;

/*
 * FRONT-NOMBRES: los nombres que la API ya entrega en partidos y entrenamientos (PB-02, PT-21), la consulta de un equipo
 * (PB-04, PT-20) y el 409 partido_futuro al registrar el resultado (PT-21), por la orden del responsable del
 * 05/12/2026, 08:09.
 */

function scriptDeNombresWeb(string $archivo): string
{
    return File::get(public_path('assets/js/'.$archivo));
}

test('FRONT-NOMBRES 1: el lugar, el rival y el torneo de un partido se muestran con el nombre que trae el partido, aunque estén eliminados; el torneo lleva la temporada del partido; los catálogos quedan solo para los formularios (PB-02, PT-21, HU-12)', function () {
    $comun = scriptDeNombresWeb('comun/partidos.js');

    expect($comun)->toMatch("/case 'lugar_id':\s*return partido\.lugar\.nombre;/")
        ->and($comun)->toMatch("/case 'rival_id':\s*return partido\.rival\.nombre;/")
        ->and($comun)->toMatch("/case 'torneo_id':\s*return partido\.torneo === null \? tc\.sin_torneo : nombreDeTorneo\(partido\.torneo\.nombre, catalogo\.temporada\(partido\.temporada_id\)\);/")
        ->and($comun)->toContain('formulario.elements.torneo_id.add(new Option(nombreDeTorneo(torneo.nombre, nombreDeTemporada(torneo.temporada_id)), torneo.id));')
        ->and($comun)->not->toContain('lugar_no_disponible')
        ->and($comun)->not->toContain('rival_no_disponible')
        ->and($comun)->not->toContain('torneo_no_disponible');
});

test('FRONT-NOMBRES 2: el lugar y el responsable de un entrenamiento se muestran con el nombre que trae el entrenamiento, aunque el lugar esté eliminado o el responsable desactivado, en la tabla del equipo y en la página del entrenamiento; ya no hay «otro entrenador» (PB-02, PT-21, HU-10) (enmienda FRONT-AUDITORIA, orden anterior: los datos de la página se ponen en lugar.nombre y responsable.nombre, como los declara la vista)', function () {
    $tabla = scriptDeNombresWeb('modulos/equipos/entrenamientos.js');
    $pagina = scriptDeNombresWeb('modulos/entrenamientos/ver.js');

    expect($tabla)->toContain("{ data: 'lugar_id', texto: function (id, entrenamiento) { return entrenamiento.lugar.nombre; } }")
        ->and($tabla)->toContain("{ data: 'responsable_id', texto: function (id, entrenamiento) { return entrenamiento.responsable.nombre; } }")
        ->and($pagina)->toContain("poner('lugar.nombre', entrenamiento.lugar.nombre);")
        ->and($pagina)->toContain("poner('responsable.nombre', entrenamiento.responsable.nombre);");
    foreach (['equipos/entrenamientos.js' => $tabla, 'entrenamientos/ver.js' => $pagina] as $archivo => $script) {
        expect(['responsable_otro' => str_contains($script, 'responsable_otro'), 'lugar_no_disponible' => str_contains($script, 'lugar_no_disponible')])
            ->toBe(['responsable_otro' => false, 'lugar_no_disponible' => false], $archivo);
    }
});

test('FRONT-NOMBRES 3: la página del equipo y los títulos del partido y del entrenamiento piden su equipo con GET /equipos/{equipo}, no la lista de equipos; en la del equipo, el 404 (ajeno, eliminado o inexistente) muestra «no disponible» sin aviso de error (PB-04, PT-20) (enmienda FRONT-AUDITORIA, AF-07: el título se arma con Tabla.reemplazar)', function () {
    $equipo = scriptDeNombresWeb('modulos/equipos/ver.js');

    expect($equipo)->toContain("window.Api.solicitar('GET', '/equipos/' + encodeURIComponent(id)).then(function (respuesta) {")
        ->and($equipo)->toMatch("/document\.getElementById\('categoria-equipo'\)\.textContent = respuesta\.datos\.categoria\.nombre;\s*\}, function \(error\) \{\s*noDisponible\(\);\s*if \(error\.status !== 404\) \{\s*window\.Avisos\.error\(error\);/")
        ->and(str_contains($equipo, "window.Tabla.todas('/equipos'"))->toBeFalse();
    foreach (['modulos/partidos/ver.js' => 'titulo_partido', 'modulos/entrenamientos/ver.js' => 'titulo_entrenamiento'] as $archivo => $titulo) {
        $script = scriptDeNombresWeb($archivo);
        expect($script)->toContain("window.Api.solicitar('GET', '/equipos/' + encodeURIComponent(equipoId)).then(function (respuesta) {")
            ->and($script)->toContain('window.Tabla.reemplazar(tc.'.$titulo.', { equipo: respuesta.datos.nombre })')
            ->and(str_contains($script, "window.Tabla.todas('/equipos'"))->toBeFalse($archivo);
    }
});

test('FRONT-NOMBRES 4: si el partido todavía no empieza, el 409 partido_futuro al registrar el resultado dice desde cuándo se puede, con la fecha y la hora de inicio en la zona de la aplicación, en el aviso del formulario; los demás errores siguen como antes (HU-13, PT-21) (enmienda FRONT-AUDITORIA, AF-07: el aviso se arma con Tabla.reemplazar)', function () {
    $script = scriptDeNombresWeb('modulos/partidos/ver.js');

    expect($script)->toMatch("/window\.Api\.solicitar\('PUT', ruta \+ '\/resultado', goles\)[^;]*;\s*pintar\(respuesta\.datos\);[^}]*\}, function \(error\) \{\s*if \(error\.status === 409 && error\.codigo === 'partido_futuro'\) \{\s*avisoResultado\.textContent = window\.Tabla\.reemplazar\(tc\.resultado_partido_futuro, \{ inicio: window\.Fechas\.mostrar\(partido\.inicia_en, zona\) \}\);\s*avisoResultado\.classList\.remove\('d-none'\);\s*return null;\s*\}\s*return window\.Formularios\.mostrarError\(formularioResultado, avisoResultado, error\);/")
        ->and(__('interfaz.js.competencia.resultado_partido_futuro'))->not->toBe('interfaz.js.competencia.resultado_partido_futuro')
        ->and(__('interfaz.js.competencia.resultado_partido_futuro'))->toContain(':inicio');
});
