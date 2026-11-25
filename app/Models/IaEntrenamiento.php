<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Registro de un entrenamiento de modelo (ETA o demanda).
 *
 * Es telemetría del módulo de IA: no representa una entidad de negocio, por
 * eso no se agrega a la lista de modelos auditables.
 */
class IaEntrenamiento extends Model
{
    protected $table = 'ia_entrenamientos';

    protected $fillable = [
        'modelo',
        'ejecutado_at',
        'n_muestras',
        'mae',
        'rmse',
        'r2',
        'mape',
        'mejora_baseline',
        'parametros',
        'version_hash',
    ];

    protected $casts = [
        'ejecutado_at' => 'datetime',
        'n_muestras' => 'integer',
        'mae' => 'decimal:4',
        'rmse' => 'decimal:4',
        'r2' => 'decimal:4',
        'mape' => 'decimal:4',
        'mejora_baseline' => 'decimal:4',
        'parametros' => 'array',
    ];

    /**
     * Último entrenamiento de un modelo ('eta' | 'demanda').
     */
    public static function ultimo(string $modelo): ?self
    {
        return static::where('modelo', $modelo)
            ->orderByDesc('ejecutado_at')
            ->orderByDesc('id')
            ->first();
    }
}
