<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Venta extends Model
{
    use HasFactory;

    protected $fillable = [
        'correlativo',
        'observacion',
        'subtotal',
        'total',
        'user_id',
        'cliente_id',
        'caja_id',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    /**
     * Relación con User (usuario que registró la venta)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relación con Caja
     */
    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class);
    }

    /**
     * Cliente asociado a la venta.
     */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /**
     * Devoluciones registradas sobre esta venta (la venta nunca se modifica).
     */
    public function devoluciones(): HasMany
    {
        return $this->hasMany(DevolucionVenta::class, 'venta_id');
    }

    /**
     * Devoluciones que siguen vigentes (las anuladas no afectan topes ni caja).
     */
    public function devolucionesVigentes(): HasMany
    {
        return $this->devoluciones()->where('estado', DevolucionVenta::ESTADO_VIGENTE);
    }

    /**
     * Cantidad ya devuelta de una línea de detalle (suma de devoluciones vigentes).
     */
    public function cantidadDevueltaPorDetalle(int $detalleVentaId): int
    {
        return (int) DetalleDevolucionVenta::where('detalle_venta_id', $detalleVentaId)
            ->whereHas('devolucion', fn ($q) => $q->where('venta_id', $this->id)->vigentes())
            ->sum('cantidad');
    }

    /**
     * Importe total ya devuelto en devoluciones vigentes.
     */
    public function totalDevueltoVigente(): float
    {
        return round((float) $this->devolucionesVigentes()->sum('total_devuelto'), 2);
    }

    /**
     * Saldo efectivo que aún se puede reembolsar (total cobrado − devuelto).
     */
    public function saldoEfectivoDisponible(): float
    {
        return round(max(0.0, (float) $this->total - $this->totalDevueltoVigente()), 2);
    }

    /**
     * ¿Se devolvieron todas las unidades vendidas? (solo devoluciones vigentes)
     */
    public function estaTotalmenteDevuelta(): bool
    {
        $detalles = $this->relationLoaded('detalles') ? $this->detalles : $this->detalles()->get();

        if ($detalles->isEmpty()) {
            return false;
        }

        if ($this->relationLoaded('devoluciones')) {
            $devueltas = $this->devoluciones
                ->where('estado', DevolucionVenta::ESTADO_VIGENTE)
                ->flatMap(fn (DevolucionVenta $devolucion) => $devolucion->relationLoaded('detalles')
                    ? $devolucion->detalles
                    : $devolucion->detalles()->get())
                ->groupBy('detalle_venta_id')
                ->map(fn ($grupo) => (int) $grupo->sum('cantidad'));
        } else {
            $devueltas = DetalleDevolucionVenta::whereIn('detalle_venta_id', $detalles->pluck('id'))
                ->whereHas('devolucion', fn ($q) => $q->where('venta_id', $this->id)->vigentes())
                ->selectRaw('detalle_venta_id, SUM(cantidad) as total')
                ->groupBy('detalle_venta_id')
                ->pluck('total', 'detalle_venta_id');
        }

        foreach ($detalles as $detalle) {
            if ((int) ($devueltas[$detalle->id] ?? 0) < (int) $detalle->cantidad) {
                return false;
            }
        }

        return true;
    }

    /**
     * Líneas de pago del ticket (1 simple, N mixto). Suman el total.
     */
    public function pagos(): MorphMany
    {
        return $this->morphMany(Pago::class, 'pagable');
    }

    /**
     * Relación con DetalleVenta
     */
    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleVenta::class);
    }

    /**
     * Relación con Producto a través de detalle_ventas
     */
    public function productos(): BelongsToMany
    {
        return $this->belongsToMany(Producto::class, 'detalle_ventas')
            ->withPivot('cantidad', 'precio_unitario', 'subtotal')
            ->withTimestamps();
    }
}
