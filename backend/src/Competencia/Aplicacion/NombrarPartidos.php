<?php

namespace Src\Competencia\Aplicacion;

use LogicException;
use Src\Compartido\Dominio\Identificador;
use Src\Competencia\Dominio\Partido;

/**
 * Agrega a cada partido el nombre de su lugar, su rival y su torneo, aunque estén eliminados (PT-21), como el equipo
 * trae el de su categoría. Una consulta por catálogo para toda la lista.
 */
final class NombrarPartidos
{
    public function __construct(private readonly NombresDeCatalogos $catalogos) {}

    /**
     * @param  list<Partido>  $partidos
     * @return list<PartidoConNombres>
     */
    public function ejecutar(array $partidos): array
    {
        $lugares = $this->catalogos->lugares(array_map(fn (Partido $partido) => $partido->lugarId(), $partidos));
        $rivales = $this->catalogos->rivales(array_map(fn (Partido $partido) => $partido->rivalId(), $partidos));
        $torneos = $this->catalogos->torneos(array_values(array_filter(array_map(fn (Partido $partido) => $partido->torneoId(), $partidos))));

        return array_map(fn (Partido $partido) => new PartidoConNombres(
            $partido,
            self::nombre($lugares, $partido->lugarId()),
            self::nombre($rivales, $partido->rivalId()),
            $partido->torneoId() === null ? null : self::nombre($torneos, $partido->torneoId()),
        ), $partidos);
    }

    public function uno(Partido $partido): PartidoConNombres
    {
        return $this->ejecutar([$partido])[0];
    }

    /** @param  array<string, string>  $nombres */
    private static function nombre(array $nombres, Identificador $id): string
    {
        // Las llaves foráneas garantizan la fila, eliminada o no.
        return $nombres[$id->valor()] ?? throw new LogicException('referencia_sin_nombre');
    }
}
