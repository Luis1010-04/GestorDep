<?php

namespace Src\Competencia\Infraestructura;

use Illuminate\Support\ServiceProvider;
use Src\Compartido\Aplicacion\ConvocatoriaDePartido;
use Src\Compartido\Aplicacion\FaltasDeEntrenamiento;
use Src\Compartido\Aplicacion\InicioDePartidos;
use Src\Compartido\Aplicacion\PorcentajeDeAsistenciaAEntrenamientos;
use Src\Compartido\Aplicacion\TemporadaDeFecha;
use Src\Competencia\Aplicacion\ConsultaDeAsistencia;
use Src\Competencia\Aplicacion\ConsultaDeConvocatoria;
use Src\Competencia\Aplicacion\NombresDeCatalogos;
use Src\Competencia\Aplicacion\VisibilidadDeJugador;
use Src\Competencia\Dominio\RepositorioDeAsistenciasDeEntrenamiento;
use Src\Competencia\Dominio\RepositorioDeConvocatorias;
use Src\Competencia\Dominio\RepositorioDeEntrenamientos;
use Src\Competencia\Dominio\RepositorioDeLugares;
use Src\Competencia\Dominio\RepositorioDePartidos;
use Src\Competencia\Dominio\RepositorioDeRivales;
use Src\Competencia\Dominio\RepositorioDeTemporadas;
use Src\Competencia\Dominio\RepositorioDeTorneos;

class CompetenciaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PorcentajeDeAsistenciaAEntrenamientos::class, PorcentajeDeAsistenciaAEntrenamientosSql::class);
        $this->app->bind(ConsultaDeAsistencia::class, ConsultaDeAsistenciaSql::class);
        $this->app->bind(ConsultaDeConvocatoria::class, ConsultaDeConvocatoriaSql::class);
        $this->app->bind(ConvocatoriaDePartido::class, ConvocatoriaDePartidoCompetencia::class);
        $this->app->bind(FaltasDeEntrenamiento::class, FaltasDeEntrenamientoSql::class);
        $this->app->bind(InicioDePartidos::class, InicioDePartidosCompetencia::class);
        $this->app->bind(NombresDeCatalogos::class, NombresDeCatalogosSql::class);
        $this->app->bind(RepositorioDeAsistenciasDeEntrenamiento::class, RepositorioDeAsistenciasDeEntrenamientoEloquent::class);
        $this->app->bind(RepositorioDeConvocatorias::class, RepositorioDeConvocatoriasEloquent::class);
        $this->app->bind(RepositorioDeEntrenamientos::class, RepositorioDeEntrenamientosEloquent::class);
        $this->app->bind(RepositorioDeLugares::class, RepositorioDeLugaresEloquent::class);
        $this->app->bind(RepositorioDePartidos::class, RepositorioDePartidosEloquent::class);
        $this->app->bind(RepositorioDeRivales::class, RepositorioDeRivalesEloquent::class);
        $this->app->bind(RepositorioDeTemporadas::class, RepositorioDeTemporadasEloquent::class);
        $this->app->bind(RepositorioDeTorneos::class, RepositorioDeTorneosEloquent::class);
        $this->app->bind(TemporadaDeFecha::class, TemporadaDeFechaSql::class);
        $this->app->bind(VisibilidadDeJugador::class, VisibilidadDeJugadorSql::class);
    }
}
