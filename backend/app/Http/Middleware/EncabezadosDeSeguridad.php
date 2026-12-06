<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * PB-09: encabezados de seguridad de las respuestas web. Las páginas no se dejan enmarcar, el navegador no adivina el
 * tipo de un archivo y solo se ejecutan scripts del mismo origen (todo el JS del front es local y sin scripts en línea).
 */
final class EncabezadosDeSeguridad
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $respuesta */
        $respuesta = $next($request);

        $respuesta->headers->set('X-Frame-Options', 'DENY');
        $respuesta->headers->set('X-Content-Type-Options', 'nosniff');
        $respuesta->headers->set('Content-Security-Policy', "script-src 'self'");

        return $respuesta;
    }
}
