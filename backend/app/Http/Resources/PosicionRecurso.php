<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Src\Plantel\Aplicacion\PosicionDelCatalogo;

/**
 * Una posición del catálogo (PT-17).
 *
 * @property PosicionDelCatalogo $resource
 */
class PosicionRecurso extends JsonResource
{
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id->valor(),
            'codigo' => $this->resource->codigo,
            'nombre' => $this->resource->nombre,
        ];
    }
}
