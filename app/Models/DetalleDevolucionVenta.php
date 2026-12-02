<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleDevolucionVenta extends Model
{
    protected $table = 'detalle_devoluciones_venta';

    /**
     * Motivos de baja cuando el producto no reingresa al inventario.
     */
    public const MOTIVOS_BAJA = [
        'dañado' => 'Dañado',
        'descartado' => 'Descartado',
        'otro' => 'Otro',
    ];

    protected $fillable = [
        'devolucion_id',
        'detalle_venta_id',
        'producto_id',
        'cantidad',
        'reingresa_stock',
        'motivo_baja',
        'precio_unitario',
        'precio_efectivo',
        'subtotal',
    ];

    protected $casts = [
        'cantidad' => 'integer',
        'reingresa_stock' => 'boolean',
        'precio_unitario' => 'decimal:2',
        'precio_efectivo' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    /**
     * Cabecera de la devolución.
     */
    public function devolucion(): BelongsTo
    {
        return $this->belongsTo(DevolucionVenta::class, 'devolucion_id');
    }

    /**
     * Línea original vendida (trazabilidad del tope vendido − devuelto).
     */
    public function detalleVenta(): BelongsTo
    {
        return $this->belongsTo(DetalleVenta::class, 'detalle_venta_id');
    }

    /**
     * Producto reincorporado al inventario.
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}
