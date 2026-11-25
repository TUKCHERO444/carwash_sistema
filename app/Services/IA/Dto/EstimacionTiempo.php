<?php

namespace App\Services\IA\Dto;

use Carbon\CarbonImmutable;

/**
 * Resultado de una estimación de tiempo de atención.
 *
 * Contrato estable hacia el endpoint público: no expone datos internos ni
 * información personal. `origen` siempre indica de dónde sale la cifra.
 */
final class EstimacionTiempo
{
    public function __construct(
        public readonly int $minutos,
        public readonly int $minimo,
        public readonly int $maximo,
        public readonly string $origen,
        public readonly int $nMuestra,
        public readonly CarbonImmutable $actualizadoAt,
    ) {}

    /**
     * @return array{
     *   minutos_estimados: int,
     *   rango: array{0: int, 1: int},
     *   origen: string,
     *   n_muestra: int,
     *   actualizado_at: string
     * }
     */
    public function toArray(): array
    {
        return [
            'minutos_estimados' => $this->minutos,
            'rango' => [$this->minimo, $this->maximo],
            'origen' => $this->origen,
            'n_muestra' => $this->nMuestra,
            'actualizado_at' => $this->actualizadoAt->toIso8601String(),
        ];
    }
}
