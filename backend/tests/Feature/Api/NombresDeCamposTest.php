<?php

use cebe\openapi\Reader;
use cebe\openapi\spec\OpenApi;
use cebe\openapi\spec\Parameter;
use cebe\openapi\spec\Reference;
use cebe\openapi\spec\Schema;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/*
 * PT-19 (PB-06 del frontend): los mensajes de validación nombran cada campo en español legible, con tildes y sin el
 * nombre técnico (`fecha_nacimiento`, `estatura_cm`), y la regla `regex` tiene su texto en lang/es.
 */

/** @return list<string> campos de petición del contrato: propiedades del cuerpo (los elementos de un arreglo con `.*`) y parámetros de consulta (`filtro[x]` como `filtro.x`) */
function nombresDeCamposDelContrato(): array
{
    /** @var OpenApi $contrato */
    $contrato = Reader::readFromYamlFile(base_path('../docs/api/openapi.yaml'), OpenApi::class, true);
    $nombres = [];
    $recorrer = function (Schema|Reference $esquema, string $prefijo) use (&$recorrer, &$nombres): void {
        if (! $esquema instanceof Schema) {
            return;
        }
        foreach ([...($esquema->allOf ?? []), ...($esquema->oneOf ?? []), ...($esquema->anyOf ?? [])] as $parte) {
            $recorrer($parte, $prefijo);
        }
        foreach ($esquema->properties ?? [] as $nombre => $propiedad) {
            if (! $propiedad instanceof Schema) {
                continue;
            }
            $nombres[$prefijo.$nombre] = true;
            if (($propiedad->type ?? '') === 'array' && $propiedad->items instanceof Schema) {
                $nombres[$prefijo.$nombre.'.*'] = true;
                $recorrer($propiedad->items, $prefijo.$nombre.'.*.');
            }
            if (($propiedad->type ?? '') === 'object') {
                $recorrer($propiedad, $prefijo.$nombre.'.');
            }
        }
    };
    foreach ($contrato->paths as $elemento) {
        foreach ($elemento->getOperations() as $operacion) {
            foreach ([...($elemento->parameters ?? []), ...($operacion->parameters ?? [])] as $parametro) {
                if ($parametro instanceof Parameter && $parametro->in === 'query') {
                    $nombres[(string) preg_replace('/^(\w+)\[(\w+)\]$/', '$1.$2', $parametro->name)] = true;
                }
            }
            if ($operacion->requestBody !== null && isset($operacion->requestBody->content['application/json'])) {
                $recorrer($operacion->requestBody->content['application/json']->schema, '');
            }
        }
    }
    $lista = array_keys($nombres);
    sort($lista);

    return $lista;
}

test('PT-19 (PB-06): todo campo de petición del contrato tiene su nombre legible en lang/es, sin guion bajo', function () {
    $atributos = trans('validation.attributes');
    $atributos = is_array($atributos) ? $atributos : [];
    $sinNombre = array_values(array_filter(nombresDeCamposDelContrato(), fn (string $campo) => ! array_key_exists($campo, $atributos)));

    expect($sinNombre)->toBe([])
        ->and(array_filter($atributos, fn (mixed $nombre) => ! is_string($nombre) || $nombre === '' || str_contains($nombre, '_')))->toBe([]);
});

test('PT-19 (PB-06): la regla regex tiene su texto en español', function () {
    $mensaje = Validator::make(['peso_kg' => 'abc'], ['peso_kg' => ['regex:/^\d+$/']])->errors()->first('peso_kg');

    expect($mensaje)->toBe('El formato del campo peso (kg) no es válido.');
});

test('PT-19 (PB-06): un campo dentro de un arreglo se nombra sin su ruta técnica', function (string $campo, string $mensaje) {
    $errores = Validator::make(['alineacion' => [[]], 'registros' => [[]], 'metricas' => [[]]], [$campo => ['required']])->errors();

    expect($errores->first(str_replace('*', '0', $campo)))->toBe($mensaje);
})->with([
    'jugador de la alineación' => ['alineacion.*.jugador_id', 'El campo jugador es obligatorio.'],
    'posición de la alineación' => ['alineacion.*.posicion_id', 'El campo posición es obligatorio.'],
    'estado de un registro de asistencia' => ['registros.*.estado', 'El campo estado es obligatorio.'],
    'métrica de un rendimiento' => ['metricas.*.metrica_id', 'El campo métrica es obligatorio.'],
]);

test('PT-19 (PB-06): los mensajes observados por el frontend nombran el campo en español', function (string $metodo, string $ruta, array $cuerpo, string $campo, string $mensaje) {
    /** @var TestCase $this */
    $m = medicionesMundo();
    $aviso = avisoInsertar($m['j1'], $m['e1']);
    $sustituir = fn (string $texto): string => str_replace(['{a}', '{j1}', '{aviso}'], [$m['a'], $m['j1'], $aviso], $texto);

    $respuesta = sesionesPeticion($this, $metodo, $sustituir($ruta), array_map(fn ($valor) => is_string($valor) ? $sustituir($valor) : $valor, $cuerpo), sesionesIniciar($this, 'e1@x.com'))
        ->assertUnprocessable();

    expect(array_column($respuesta->json('errores'), 'mensaje', 'campo')[$campo] ?? null)->toBe($mensaje);
})->with([
    'contraseña actual (R2)' => ['PUT', '/api/v1/contrasena', [], 'contrasena_actual', 'El campo contraseña actual es obligatorio.'],
    'contraseña nueva (R2)' => ['PUT', '/api/v1/contrasena', [], 'contrasena_nueva', 'El campo contraseña nueva es obligatorio.'],
    'matrícula de la búsqueda (R3)' => ['GET', '/api/v1/jugadores/busqueda', [], 'matricula', 'El campo matrícula es obligatorio.'],
    'categoría del equipo (R6)' => ['POST', '/api/v1/equipos', ['nombre' => 'Nuevo'], 'categoria_id', 'El campo categoría es obligatorio.'],
    'fecha de nacimiento del alta (R6)' => ['POST', '/api/v1/jugadores', ['nombres' => 'Ana', 'apellidos' => 'Ruiz', 'matricula' => 'M-NUEVA', 'equipo_id' => '{a}', 'posicion' => 'medio'], 'fecha_nacimiento', 'El campo fecha de nacimiento es obligatorio.'],
    'fecha de nacimiento de la edición (R6)' => ['PATCH', '/api/v1/jugadores/{j1}', ['fecha_nacimiento' => '10/05/2009'], 'fecha_nacimiento', 'El campo fecha de nacimiento debe tener el formato Y-m-d.'],
    'estatura con dos decimales (R9)' => ['POST', '/api/v1/jugadores/{j1}/mediciones', ['equipo_id' => '{a}', 'peso_kg' => '70.00', 'estatura_cm' => '170.00'], 'estatura_cm', 'El formato del campo estatura (cm) no es válido.'],
    'peso que no es número (R8c)' => ['POST', '/api/v1/jugadores/{j1}/mediciones', ['equipo_id' => '{a}', 'peso_kg' => 'abc', 'estatura_cm' => '175.0'], 'peso_kg', 'El formato del campo peso (kg) no es válido.'],
    'estatura vacía (R8c)' => ['POST', '/api/v1/jugadores/{j1}/mediciones', ['equipo_id' => '{a}', 'peso_kg' => '70.00', 'estatura_cm' => ''], 'estatura_cm', 'El campo estatura (cm) es obligatorio.'],
    'confirmación sin fecha de regreso (R8b)' => ['POST', '/api/v1/avisos-lesion/{aviso}/confirmacion', ['estado' => 'lesionado', 'tipo' => 'Esguince', 'zona' => 'Tobillo', 'causa' => 'partido'], 'fecha_estimada_regreso', 'El campo fecha estimada de regreso es obligatorio.'],
    'descarte sin nota (R8b)' => ['POST', '/api/v1/avisos-lesion/{aviso}/descarte', [], 'nota_descarte', 'El campo nota de descarte es obligatorio.'],
]);
