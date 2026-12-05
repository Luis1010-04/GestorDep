<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Src\Academico\Aplicacion\AsignaturaDuplicada;
use Src\Academico\Aplicacion\AsistenciaDuplicada;
use Src\Academico\Aplicacion\CalificacionDuplicada;
use Src\Academico\Aplicacion\CalificacionFueraDeRango;
use Src\Academico\Aplicacion\JugadorEnBajaNoInscribible;
use Src\Academico\Aplicacion\JugadorEnBajaSinCaptura;
use Src\Academico\Aplicacion\JugadorNoRegistrado;
use Src\Academico\Aplicacion\JugadorYaInscrito;
use Src\Academico\Aplicacion\MateriaDuplicada;
use Src\Academico\Aplicacion\PeriodoDuplicado;
use Src\Academico\Aplicacion\PeriodoVigenteNoEliminable;
use Src\Compartido\Dominio\ReglaDeNegocioViolada;
use Src\Competencia\Aplicacion\AsistenciaYaRegistrada;
use Src\Competencia\Aplicacion\EntrenamientoNoRealizado;
use Src\Competencia\Aplicacion\JugadorYaConvocado;
use Src\Competencia\Aplicacion\LugarDuplicado;
use Src\Competencia\Aplicacion\RecursoNoEncontrado;
use Src\Competencia\Aplicacion\RivalDuplicado;
use Src\Competencia\Aplicacion\TemporadaDuplicada;
use Src\Competencia\Aplicacion\TemporadaSolapada;
use Src\Competencia\Aplicacion\TemporadaVigenteNoEliminable;
use Src\Competencia\Aplicacion\TorneoDuplicado;
use Src\Competencia\Dominio\EntrenamientoNoProgramado;
use Src\Competencia\Dominio\PartidoFuturo;
use Src\Competencia\Dominio\PartidoNoProgramado;
use Src\Competencia\Dominio\ReglaDeCampoViolada;
use Src\Competencia\Dominio\TransicionNoPermitida;
use Src\CondicionFisica\Aplicacion\MedicionConcurrente;
use Src\CondicionFisica\Aplicacion\PruebaConcurrente;
use Src\CondicionFisica\Aplicacion\RecursoNoEncontrado as RecursoDeCondicionFisicaNoEncontrado;
use Src\CondicionFisica\Dominio\MedicionYaRegistrada;
use Src\CondicionFisica\Dominio\PruebaYaRegistrada;
use Src\CondicionFisica\Dominio\ReglaDeCampoViolada as ReglaDeCampoDeCondicionFisica;
use Src\Identidad\Aplicacion\ContrasenaNuevaMuyCorta;
use Src\Identidad\Aplicacion\CredencialesInvalidas;
use Src\Identidad\Aplicacion\CuentaBloqueada;
use Src\Plantel\Aplicacion\CategoriaDuplicada;
use Src\Plantel\Aplicacion\EquipoDuplicado;
use Src\Plantel\Aplicacion\EquipoNoEncontrado;
use Src\Plantel\Aplicacion\JugadorEnBaja;
use Src\Plantel\Aplicacion\JugadorNoEncontrado;
use Src\Plantel\Aplicacion\JugadorYaEnBaja;
use Src\Plantel\Aplicacion\JugadorYaEnEquipo;
use Src\Plantel\Aplicacion\MatriculaDuplicada;
use Src\Rendimiento\Aplicacion\PartidoNoJugado;
use Src\Rendimiento\Aplicacion\PlantillaDuplicada;
use Src\Rendimiento\Aplicacion\RecursoNoEncontrado as RendimientoNoEncontrado;
use Src\Rendimiento\Aplicacion\RendimientoDuplicado;
use Src\Rendimiento\Aplicacion\SinUmbralAplicable;
use Src\Rendimiento\Aplicacion\UmbralConcurrente;
use Src\Rendimiento\Dominio\ReglaDeCampoViolada as ReglaDeCampoDeRendimiento;
use Src\Salud\Aplicacion\EstadoConcurrente;
use Src\Salud\Aplicacion\RecursoNoEncontrado as RecursoDeSaludNoEncontrado;
use Src\Salud\Dominio\AvisoNoPendiente;
use Src\Salud\Dominio\EstadoEnElMismoInstante;
use Src\Salud\Dominio\NoEsRegistrante;
use Src\Salud\Dominio\SinLesionVigente;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Convierte cualquier excepcion de la api en el formato de error {codigo, mensaje, errores}
 * (docs/convenciones-api.md, seccion 3). Nunca incluye trazas, rutas de archivo ni SQL.
 */
final class FormatoDeError
{
    private const CODIGOS_HTTP = [
        401 => 'no_autenticado',
        403 => 'sin_permiso',
        404 => 'recurso_no_encontrado',
        405 => 'metodo_no_permitido',
        409 => 'conflicto',
        422 => 'validacion_fallida',
        500 => 'error_interno',
        503 => 'servicio_no_disponible',
    ];

    public static function responder(Throwable $e): JsonResponse
    {
        return match (true) {
            $e instanceof ValidationException => self::respuesta(422, 'validacion_fallida', self::erroresDeCampo($e)),
            $e instanceof CuentaBloqueada => self::reglaDeNegocio($e, 429)->header('Retry-After', (string) $e->segundosRestantes()),
            $e instanceof CredencialesInvalidas => self::reglaDeNegocio($e, 401),
            $e instanceof ContrasenaNuevaMuyCorta => self::contrasenaNuevaMuyCorta($e),
            $e instanceof CalificacionFueraDeRango => self::calificacionFueraDeRango($e),
            $e instanceof CategoriaDuplicada, $e instanceof PeriodoDuplicado, $e instanceof AsignaturaDuplicada, $e instanceof MateriaDuplicada, $e instanceof JugadorYaInscrito, $e instanceof JugadorEnBajaNoInscribible => self::reglaDeNegocio($e, 409),
            $e instanceof PeriodoVigenteNoEliminable, $e instanceof TemporadaVigenteNoEliminable => self::reglaDeNegocio($e, 409),
            $e instanceof CalificacionDuplicada, $e instanceof AsistenciaDuplicada, $e instanceof JugadorEnBajaSinCaptura => self::reglaDeNegocio($e, 409),
            $e instanceof EquipoDuplicado => self::reglaDeNegocio($e, 409),
            $e instanceof LugarDuplicado, $e instanceof RivalDuplicado, $e instanceof TemporadaDuplicada, $e instanceof TemporadaSolapada, $e instanceof TorneoDuplicado => self::reglaDeNegocio($e, 409),
            $e instanceof EntrenamientoNoProgramado, $e instanceof EntrenamientoNoRealizado, $e instanceof AsistenciaYaRegistrada, $e instanceof PartidoNoProgramado, $e instanceof PartidoFuturo => self::reglaDeNegocio($e, 409),
            $e instanceof ReglaDeCampoViolada => self::reglaDeCampo($e, $e instanceof TransicionNoPermitida || $e instanceof JugadorYaConvocado ? 409 : 422),
            $e instanceof RecursoNoEncontrado, $e instanceof RendimientoNoEncontrado => self::respuesta(404, 'recurso_no_encontrado'),
            $e instanceof PartidoNoJugado, $e instanceof SinUmbralAplicable => self::reglaDeNegocio($e, 409),
            $e instanceof ReglaDeCampoDeRendimiento => self::reglaDeCampoDeRendimiento($e, $e instanceof RendimientoDuplicado || $e instanceof PlantillaDuplicada ? 409 : 422),
            $e instanceof UmbralConcurrente => self::respuesta(409, 'conflicto'),
            $e instanceof RecursoDeSaludNoEncontrado => self::respuesta(404, 'recurso_no_encontrado'),
            $e instanceof AvisoNoPendiente, $e instanceof SinLesionVigente => self::reglaDeNegocio($e, 409),
            $e instanceof NoEsRegistrante => self::reglaDeNegocio($e, 403),
            $e instanceof EstadoConcurrente, $e instanceof EstadoEnElMismoInstante => self::respuesta(409, 'conflicto'),
            $e instanceof RecursoDeCondicionFisicaNoEncontrado => self::respuesta(404, 'recurso_no_encontrado'),
            $e instanceof MedicionYaRegistrada, $e instanceof PruebaYaRegistrada => self::reglaDeNegocio($e, 409),
            $e instanceof MedicionConcurrente, $e instanceof PruebaConcurrente => self::respuesta(409, 'conflicto'),
            $e instanceof ReglaDeCampoDeCondicionFisica => self::reglaDeCampoDeCondicionFisica($e),
            $e instanceof MatriculaDuplicada, $e instanceof JugadorYaEnEquipo, $e instanceof JugadorEnBaja, $e instanceof JugadorYaEnBaja => self::reglaDeNegocio($e, 409),
            $e instanceof EquipoNoEncontrado, $e instanceof JugadorNoEncontrado => self::respuesta(404, 'recurso_no_encontrado'),
            $e instanceof JugadorNoRegistrado => self::reglaDeNegocio($e, 404),
            $e instanceof ReglaDeNegocioViolada => self::reglaDeNegocio($e),
            $e instanceof AuthenticationException => self::respuesta(401, 'no_autenticado'),
            $e instanceof ServicioNoDisponible => self::respuesta(503, 'servicio_no_disponible'),
            $e instanceof OrigenNoPermitido => self::respuesta(403, 'origen_no_permitido'),
            // Se conservan las cabeceras de la excepcion, como Allow en el 405 o Retry-After.
            $e instanceof HttpExceptionInterface => self::respuesta(
                $e->getStatusCode(),
                self::CODIGOS_HTTP[$e->getStatusCode()] ?? 'solicitud_no_valida',
            )->withHeaders($e->getHeaders()),
            default => self::respuesta(500, 'error_interno'),
        };
    }

    private static function contrasenaNuevaMuyCorta(ContrasenaNuevaMuyCorta $e): JsonResponse
    {
        $mensaje = __('errores.reglas.'.$e->codigo());

        return self::json(422, $e->codigo(), $mensaje, [
            ['campo' => $e->campo(), 'codigo' => $e->codigo(), 'mensaje' => $mensaje],
        ]);
    }

    private static function calificacionFueraDeRango(CalificacionFueraDeRango $e): JsonResponse
    {
        $mensaje = __('errores.reglas.'.$e->codigo());

        return self::json(422, $e->codigo(), $mensaje, [
            ['campo' => $e->campo(), 'codigo' => $e->codigo(), 'mensaje' => $mensaje],
        ]);
    }

    private static function reglaDeCampo(ReglaDeCampoViolada $e, int $estado): JsonResponse
    {
        $mensaje = __('errores.reglas.'.$e->codigo());

        return self::json($estado, $e->codigo(), $mensaje, [
            ['campo' => $e->campo(), 'codigo' => $e->codigo(), 'mensaje' => $mensaje],
        ]);
    }

    /**
     * Como `reglaDeCampo`, pero el mensaje se busca primero en `errores.rendimiento`: `valor_fuera_de_rango` de
     * Rendimiento no habla de goles, como el de Competencia (DA-15).
     */
    private static function reglaDeCampoDeRendimiento(ReglaDeCampoDeRendimiento $e, int $estado): JsonResponse
    {
        $clave = 'errores.rendimiento.'.$e->codigo();
        $mensaje = Lang::has($clave) ? __($clave) : __('errores.reglas.'.$e->codigo());

        return self::json($estado, $e->codigo(), $mensaje, [
            ['campo' => $e->campo(), 'codigo' => $e->codigo(), 'mensaje' => $mensaje],
        ]);
    }

    /** Como `reglaDeCampoDeRendimiento`, con los mensajes propios de `errores.condicion_fisica`. */
    private static function reglaDeCampoDeCondicionFisica(ReglaDeCampoDeCondicionFisica $e): JsonResponse
    {
        $clave = 'errores.condicion_fisica.'.$e->codigo();
        $mensaje = Lang::has($clave) ? __($clave) : __('errores.reglas.'.$e->codigo());

        return self::json(422, $e->codigo(), $mensaje, [
            ['campo' => $e->campo(), 'codigo' => $e->codigo(), 'mensaje' => $mensaje],
        ]);
    }

    private static function reglaDeNegocio(ReglaDeNegocioViolada $e, int $estado = 422): JsonResponse
    {
        $clave = 'errores.reglas.'.$e->codigo();
        $mensaje = Lang::has($clave) ? __($clave) : __('errores.regla_de_negocio_violada');

        return self::json($estado, $e->codigo(), $mensaje, []);
    }

    /**
     * @param  list<array{campo: string, codigo: string, mensaje: string}>  $errores
     */
    private static function respuesta(int $estado, string $codigo, array $errores = []): JsonResponse
    {
        return self::json($estado, $codigo, __('errores.'.$codigo), $errores);
    }

    /**
     * @param  list<array{campo: string, codigo: string, mensaje: string}>  $errores
     */
    private static function json(int $estado, string $codigo, mixed $mensaje, array $errores): JsonResponse
    {
        return new JsonResponse(['codigo' => $codigo, 'mensaje' => $mensaje, 'errores' => $errores], $estado);
    }

    /**
     * El codigo de cada campo es el nombre de la regla que fallo, en snake_case.
     *
     * @return list<array{campo: string, codigo: string, mensaje: string}>
     */
    private static function erroresDeCampo(ValidationException $e): array
    {
        $reglasFallidas = $e->validator->failed();

        $errores = [];
        foreach ($e->errors() as $campo => $mensajes) {
            $reglas = array_keys($reglasFallidas[$campo] ?? []);
            foreach (array_values($mensajes) as $indice => $mensaje) {
                $errores[] = [
                    'campo' => $campo,
                    'codigo' => isset($reglas[$indice]) ? Str::snake(class_basename((string) $reglas[$indice])) : 'validacion_fallida',
                    'mensaje' => $mensaje,
                ];
            }
        }

        return $errores;
    }
}
