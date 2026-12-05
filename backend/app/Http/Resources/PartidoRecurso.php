<?php

namespace App\Http\Resources;

use DateTimeInterface;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Src\Competencia\Aplicacion\PartidoConNombres;

/**
 * Un partido, con el nombre de su torneo, su rival y su lugar aunque estén eliminados (PT-21). No lleva la categoría:
 * se toma del equipo (DD-18). Los instantes van en UTC (RNF-04).
 *
 * @property PartidoConNombres $resource
 */
class PartidoRecurso extends JsonResource
{
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $partido = $this->resource->partido;
        $torneoId = $partido->torneoId();

        return [
            'id' => $partido->id()->valor(),
            'equipo_id' => $partido->equipoId()->valor(),
            'temporada_id' => $partido->temporadaId()->valor(),
            'torneo_id' => $torneoId?->valor(),
            'rival_id' => $partido->rivalId()->valor(),
            'lugar_id' => $partido->lugarId()->valor(),
            'torneo' => $torneoId === null ? null : ['id' => $torneoId->valor(), 'nombre' => $this->resource->torneoNombre],
            'rival' => ['id' => $partido->rivalId()->valor(), 'nombre' => $this->resource->rivalNombre],
            'lugar' => ['id' => $partido->lugarId()->valor(), 'nombre' => $this->resource->lugarNombre],
            'inicia_en' => $partido->iniciaEn()->setTimezone(new DateTimeZone('UTC'))->format(DateTimeInterface::ATOM),
            'tipo' => $partido->tipo()->value,
            'condicion' => $partido->condicion()->value,
            'estado' => $partido->estado()->value,
            'goles_favor' => $partido->golesFavor(),
            'goles_contra' => $partido->golesContra(),
            'actualizado_en' => $partido->actualizadoEn()->format(DateTimeInterface::ATOM),
        ];
    }
}
