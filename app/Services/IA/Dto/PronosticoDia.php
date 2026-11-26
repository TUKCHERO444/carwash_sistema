<?php

namespace App\Services\IA\Dto;

/**
 * Un día de pronóstico de demanda.
 */
final class PronosticoDia
{
    public function __construct(
        public readonly string $fecha,
        public readonly string $diaSemana,
        public readonly float $atenciones,
        public readonly float $minimo,
        public readonly float $maximo,
        public readonly int $personal,
        public readonly bool $feriado,
    ) {}

    /**
     * @return array{
     *   fecha: string, dia_semana: string, atenciones: float,
     *   minimo: float, maximo: float, personal: int, feriado: bool
     * }
     */
    public function toArray(): array
    {
        return [
            'fecha' => $this->fecha,
            'dia_semana' => $this->diaSemana,
            'atenciones' => round($this->atenciones, 1),
            'minimo' => round($this->minimo, 1),
            'maximo' => round($this->maximo, 1),
            'personal' => $this->personal,
            'feriado' => $this->feriado,
        ];
    }
}
