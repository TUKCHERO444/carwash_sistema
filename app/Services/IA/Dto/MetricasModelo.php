<?php

namespace App\Services\IA\Dto;

use App\Models\IaEntrenamiento;

/**
 * Métricas de un entrenamiento, en un contrato estable para la UI y la
 * persistencia de telemetría.
 */
final class MetricasModelo
{
    public function __construct(
        public readonly string $modelo,
        public readonly int $n,
        public readonly float $mae,
        public readonly float $rmse,
        public readonly float $r2,
        public readonly float $mape,
        public readonly float $mejora,
        public readonly array $parametros,
        public readonly string $hash,
    ) {}

    public static function desdeEntrenamiento(IaEntrenamiento $registro): self
    {
        return new self(
            modelo: (string) $registro->modelo,
            n: (int) $registro->n_muestras,
            mae: (float) $registro->mae,
            rmse: (float) $registro->rmse,
            r2: (float) $registro->r2,
            mape: (float) $registro->mape,
            mejora: (float) $registro->mejora_baseline,
            parametros: (array) $registro->parametros,
            hash: (string) $registro->version_hash,
        );
    }

    /**
     * @return array{
     *   modelo: string, n: int, mae: float, rmse: float, r2: float,
     *   mape: float, mejora: float, hash: string
     * }
     */
    public function toArray(): array
    {
        return [
            'modelo' => $this->modelo,
            'n' => $this->n,
            'mae' => round($this->mae, 4),
            'rmse' => round($this->rmse, 4),
            'r2' => round($this->r2, 4),
            'mape' => round($this->mape, 2),
            'mejora' => round($this->mejora, 4),
            'hash' => $this->hash,
        ];
    }
}
