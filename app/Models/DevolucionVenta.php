<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DevolucionVenta extends Model
{
    protected $table = 'devoluciones_venta';

    /**
     * Estado de la devolución. Una devolución anulada conserva su historial
     * y se revierte con contra-asientos; nunca se borra.
     */
    public const ESTADO_VIGENTE = 'vigente';

    public const ESTADO_ANULADA = 'anulada';

    public const ESTADOS = [
        self::ESTADO_VIGENTE => 'Vigente',
        self::ESTADO_ANULADA => 'Anulada',
    ];

    public const TIPO_DIFERENCIA_NINGUNA = 'ninguna';

    public const TIPO_DIFERENCIA_COBRO = 'cobro';

    public const TIPO_DIFERENCIA_REEMBOLSO = 'reembolso';

    protected $fillable = [
        'correlativo',
        'venta_id',
        'venta_nueva_id',
        'caja_id',
        'tipo',
        'estado',
        'motivo',
        'total_devuelto',
        'diferencia',
        'tipo_diferencia',
        'metodo_diferencia_id',
        'anulada_at',
        'anulada_user_id',
        'motivo_anulacion',
        'user_id',
    ];

    protected $casts = [
        'total_devuelto' => 'decimal:2',
        'diferencia' => 'decimal:2',
        'anulada_at' => 'datetime',
    ];

    /**
     * Venta original sobre la que se devuelve (nunca se modifica).
     */
    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id');
    }

    /**
     * Venta sustituta generada en un cambio (null en devoluciones simples).
     */
    public function ventaNueva(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_nueva_id');
    }

    /**
     * Caja activa al momento de la devolución.
     */
    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class);
    }

    /**
     * Usuario que registró la devolución.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Usuario que anuló la devolución.
     */
    public function anuladaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'anulada_user_id');
    }

    /**
     * Método usado para cobrar o reembolsar la diferencia de un cambio.
     */
    public function metodoDiferencia(): BelongsTo
    {
        return $this->belongsTo(MetodoPago::class, 'metodo_diferencia_id');
    }

    /**
     * Líneas devueltas.
     */
    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleDevolucionVenta::class, 'devolucion_id');
    }

    public function esCambio(): bool
    {
        return $this->tipo === 'cambio';
    }

    public function estaAnulada(): bool
    {
        return $this->estado === self::ESTADO_ANULADA;
    }

    /**
     * Devoluciones que siguen afectando stock, caja y topes.
     */
    public function scopeVigentes(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_VIGENTE);
    }

    public function scopeAnuladas(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_ANULADA);
    }
}
