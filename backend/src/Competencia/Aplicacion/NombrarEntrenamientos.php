<?php

namespace Src\Competencia\Aplicacion;

use LogicException;
use Src\Compartido\Aplicacion\NombresDeUsuarios;
use Src\Compartido\Dominio\Identificador;
use Src\Competencia\Dominio\Entrenamiento;

/**
 * Agrega a cada entrenamiento el nombre de su lugar, aunque esté eliminado, y el de su responsable (PT-21). Una
 * consulta por catálogo para toda la lista.
 */
final class NombrarEntrenamientos
{
    public function __construct(
        private readonly NombresDeCatalogos $catalogos,
        private readonly NombresDeUsuarios $usuarios,
    ) {}

    /**
     * @param  list<Entrenamiento|EntrenamientoConJugadores>  $entrenamientos
     * @return list<EntrenamientoConNombres>
     */
    public function ejecutar(array $entrenamientos): array
    {
        $base = array_map(fn (Entrenamiento|EntrenamientoConJugadores $e) => $e instanceof EntrenamientoConJugadores ? $e->entrenamiento : $e, $entrenamientos);
        $lugares = $this->catalogos->lugares(array_map(fn (Entrenamiento $e) => $e->lugarId(), $base));
        $responsables = $this->usuarios->de(array_map(fn (Entrenamiento $e) => $e->responsableId(), $base));

        return array_map(fn (Entrenamiento|EntrenamientoConJugadores $leido, Entrenamiento $entrenamiento) => new EntrenamientoConNombres(
            $leido,
            self::nombre($lugares, $entrenamiento->lugarId()),
            self::nombre($responsables, $entrenamiento->responsableId()),
        ), $entrenamientos, $base);
    }

    public function uno(Entrenamiento|EntrenamientoConJugadores $entrenamiento): EntrenamientoConNombres
    {
        return $this->ejecutar([$entrenamiento])[0];
    }

    /** @param  array<string, string>  $nombres */
    private static function nombre(array $nombres, Identificador $id): string
    {
        // Las llaves foráneas garantizan la fila: el lugar eliminado o el usuario desactivado siguen en su tabla.
        return $nombres[$id->valor()] ?? throw new LogicException('referencia_sin_nombre');
    }
}
