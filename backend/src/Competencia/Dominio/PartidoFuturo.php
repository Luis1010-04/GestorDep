<?php

namespace Src\Competencia\Dominio;

use Src\Compartido\Dominio\ReglaDeNegocioViolada;

/** Resultado de un partido que todavía no empieza (409, PT-18): HU-13 lo captura de un partido finalizado. */
final class PartidoFuturo extends ReglaDeNegocioViolada
{
    public function __construct()
    {
        parent::__construct('partido_futuro');
    }
}
