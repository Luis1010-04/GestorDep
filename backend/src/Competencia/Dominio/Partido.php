<?php

namespace Src\Competencia\Dominio;

use DateTimeImmutable;
use DateTimeZone;
use Src\Compartido\Dominio\Identificador;

/**
 * Partido de un equipo (HU-12). Inmutable: cada cambio devuelve otra instancia. La categoría se toma del equipo
 * (DD-18). Solo cambia mientras está `programado`; de ahí pasa a `jugado` o `cancelado` (§3.4).
 */
final class Partido
{
    /** Los goles van de 0 a 99 (§3.4); es un límite de forma del dato, como el CHECK de la tabla, no un parámetro de cálculo. */
    private const GOLES_MINIMOS = 0;

    private const GOLES_MAXIMOS = 99;

    public function __construct(
        private readonly Identificador $id,
        private readonly Identificador $equipoId,
        private readonly Identificador $temporadaId,
        private readonly ?Identificador $torneoId,
        private readonly Identificador $rivalId,
        private readonly Identificador $lugarId,
        private readonly DateTimeImmutable $iniciaEn,
        private readonly TipoDePartido $tipo,
        private readonly CondicionDePartido $condicion,
        private readonly EstadoDePartido $estado,
        private readonly ?int $golesFavor,
        private readonly ?int $golesContra,
        private readonly DateTimeImmutable $actualizadoEn,
    ) {}

    /** Medianoche del día de `iniciaEn` en la zona dada: el día que decide la temporada (§3.4, RNF-04). */
    public function diaLocal(DateTimeZone $zona): DateTimeImmutable
    {
        return self::diaLocalDe($this->iniciaEn, $zona);
    }

    /** El mismo cálculo para un `inicia_en` que todavía no es de un partido (alta o cambio de fecha). */
    public static function diaLocalDe(DateTimeImmutable $iniciaEn, DateTimeZone $zona): DateTimeImmutable
    {
        return $iniciaEn->setTimezone($zona)->setTime(0, 0);
    }

    /**
     * Reemplaza los datos de alta; la temporada ya viene derivada y el torneo validado por la aplicación.
     *
     * @throws PartidoNoProgramado
     */
    public function conDatos(
        Identificador $temporadaId,
        ?Identificador $torneoId,
        Identificador $rivalId,
        Identificador $lugarId,
        DateTimeImmutable $iniciaEn,
        TipoDePartido $tipo,
        CondicionDePartido $condicion,
        DateTimeImmutable $instante,
    ): self {
        $this->exigirProgramado();

        return new self($this->id, $this->equipoId, $temporadaId, $torneoId, $rivalId, $lugarId, $iniciaEn, $tipo, $condicion, $this->estado, null, null, $instante);
    }

    /** @throws TransicionNoPermitida si no está `programado` */
    public function cancelado(DateTimeImmutable $instante): self
    {
        if ($this->estado !== EstadoDePartido::Programado) {
            throw new TransicionNoPermitida;
        }

        return $this->conEstado(EstadoDePartido::Cancelado, null, null, $instante);
    }

    /**
     * El resultado pasa el partido a `jugado`; un partido jugado o cancelado no lo admite (§3.4), y uno que todavía no
     * empieza tampoco (PT-18): HU-13 captura el resultado de un partido finalizado. Primero el estado, después la hora
     * de inicio y al final el rango, con `goles_favor` antes que `goles_contra` (DA-33).
     *
     * @throws PartidoNoProgramado|PartidoFuturo|ValorFueraDeRango
     */
    public function conResultado(int $golesFavor, int $golesContra, DateTimeImmutable $instante): self
    {
        $this->exigirProgramado();
        if ($instante < $this->iniciaEn) {
            throw new PartidoFuturo;
        }
        foreach (['goles_favor' => $golesFavor, 'goles_contra' => $golesContra] as $campo => $goles) {
            if ($goles < self::GOLES_MINIMOS || $goles > self::GOLES_MAXIMOS) {
                throw new ValorFueraDeRango($campo);
            }
        }

        return $this->conEstado(EstadoDePartido::Jugado, $golesFavor, $golesContra, $instante);
    }

    /** @throws PartidoNoProgramado */
    public function exigirProgramado(): void
    {
        if ($this->estado !== EstadoDePartido::Programado) {
            throw new PartidoNoProgramado;
        }
    }

    private function conEstado(EstadoDePartido $estado, ?int $golesFavor, ?int $golesContra, DateTimeImmutable $instante): self
    {
        return new self($this->id, $this->equipoId, $this->temporadaId, $this->torneoId, $this->rivalId, $this->lugarId, $this->iniciaEn, $this->tipo, $this->condicion, $estado, $golesFavor, $golesContra, $instante);
    }

    public function id(): Identificador
    {
        return $this->id;
    }

    public function equipoId(): Identificador
    {
        return $this->equipoId;
    }

    public function temporadaId(): Identificador
    {
        return $this->temporadaId;
    }

    public function torneoId(): ?Identificador
    {
        return $this->torneoId;
    }

    public function rivalId(): Identificador
    {
        return $this->rivalId;
    }

    public function lugarId(): Identificador
    {
        return $this->lugarId;
    }

    public function iniciaEn(): DateTimeImmutable
    {
        return $this->iniciaEn;
    }

    public function tipo(): TipoDePartido
    {
        return $this->tipo;
    }

    public function condicion(): CondicionDePartido
    {
        return $this->condicion;
    }

    public function estado(): EstadoDePartido
    {
        return $this->estado;
    }

    public function golesFavor(): ?int
    {
        return $this->golesFavor;
    }

    public function golesContra(): ?int
    {
        return $this->golesContra;
    }

    public function actualizadoEn(): DateTimeImmutable
    {
        return $this->actualizadoEn;
    }
}
