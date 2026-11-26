<?php

namespace App\Services\IA\Dto;

/**
 * Un día de dotación recomendada.
 */
final class DotacionDia
{
    public function __construct(
        public readonly string $fecha,
        public readonly string $diaSemana,
        public readonly float $atenciones,
        public readonly float $duracion,
        public readonly int $recomendado,
        public readonly int $minimo,
        public readonly int $maximo,
        public readonly int $faltante,
        public readonly string $origen,
        public readonly ?string $metodo,
        public readonly bool $demo,
    ) {}

    /**
     * @return array{
     *   fecha: string, dia_semana: string, atenciones: float, duracion: float,
     *   recomendado: int, minimo: int, maximo: int, faltante: int,
     *   origen: string, metodo: ?string, demo: bool
     * }
     */
    public function toArray(): array
    {
        return [
            'fecha' => $this->fecha,
            'dia_semana' => $this->diaSemana,
            'atenciones' => round($this->atenciones, 1),
            'duracion' => round($this->duracion, 1),
            'recomendado' => $this->recomendado,
            'minimo' => $this->minimo,
            'maximo' => $this->maximo,
            'faltante' => $this->faltante,
            'origen' => $this->origen,
            'metodo' => $this->metodo,
            'demo' => $this->demo,
        ];
    }
}
