<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Línea de pago de una compra pagada desde la caja.
 *
 * `tipo_pago` usa el mismo catálogo que `egresos_caja` para que el arqueo
 * sepa qué parte fue efectivo físico y qué parte salió por otro medio.
 */
class CompraPago extends Model
{
    protected $table = 'compra_pagos';

    /**
     * Medios admitidos. Deben coincidir con CajaService::TIPOS_PAGO_EGRESO.
     */
    public const TIPOS = [
        'efectivo' => 'Efectivo',
        'yape' => 'Yape',
        'transferencia' => 'Transferencia',
        'tarjeta' => 'Tarjeta',
    ];

    protected $fillable = [
        'compra_id',
        'tipo_pago',
        'monto',
        'egreso_caja_id',
        'user_id',
    ];

    protected $casts = [
        'monto' => 'decimal:2',
    ];

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class);
    }

    public function egresoCaja(): BelongsTo
    {
        return $this->belongsTo(EgresoCaja::class, 'egreso_caja_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function etiquetaTipo(string $tipo): string
    {
        return self::TIPOS[$tipo] ?? ucfirst($tipo);
    }
}
