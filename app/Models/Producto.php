<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Producto extends Model
{
    use HasFactory;

    /**
     * Relación con los ajustes de inventario del producto.
     */
    public function ajustes(): BelongsToMany
    {
        return $this->belongsToMany(AjusteInventario::class, 'detalle_ajustes_inventario', 'producto_id', 'ajuste_id')
            ->withPivot('cantidad', 'stock_antes', 'stock_despues')
            ->withTimestamps();
    }

    /**
     * Accesor para obtener la URL de la foto.
     * Maneja tanto URLs absolutas (Cloudinary) como rutas locales.
     */
    public function getFotoUrlAttribute(): ?string
    {
        if (! $this->foto) {
            return null;
        }

        if (str_starts_with($this->foto, 'http')) {
            return $this->foto;
        }

        return asset('storage/'.$this->foto);
    }

    /**
     * Accesor que indica si el producto tiene stock bajo respecto al
     * inventario del ciclo vigente. La alerta se activa cuando ya se ha
     * consumido el 75% del inventario (queda 25% o menos).
     * Con inventario 0 no hay ciclo de referencia, por lo que nunca alerta.
     */
    public function getEstaEnAlertaAttribute(): bool
    {
        if ($this->inventario <= 0) {
            return false;
        }

        $consumido = $this->inventario - $this->stock;

        return $consumido >= (int) ceil($this->inventario * 0.75);
    }

    /**
     * Indica si el producto está en alerta por stock mínimo.
     * Solo aplica si stock_minimo > 0 y stock > 0.
     */
    public function estaEnAlertaMinimo(): bool
    {
        return $this->stock > 0
            && $this->stock_minimo > 0
            && $this->stock <= $this->stock_minimo;
    }

    /**
     * Indica si el producto está agotado (stock menor o igual a 0).
     *
     * El stock negativo solo puede aparecer por datos heredados; se trata como
     * agotado para que el badge y el filtro `sin_stock` coincidan.
     */
    public function estaAgotado(): bool
    {
        return $this->stock <= 0;
    }

    /**
     * Estado de alerta para UI: 'agotado', 'alerta', 'alerta_legacy', 'normal'.
     */
    public function getEstadoAlertaAttribute(): string
    {
        if ($this->estaAgotado()) {
            return 'agotado';
        }
        if ($this->estaEnAlertaMinimo()) {
            return 'alerta';
        }
        if ($this->estaEnAlerta) {
            return 'alerta_legacy';
        }

        return 'normal';
    }

    /**
     * Accesor legacy: alerta por 75% consumo del ciclo (inventario).
     * Mantenido para compatibilidad durante transición.
     */
    public function getAlertaLegacyAttribute(): bool
    {
        if ($this->inventario <= 0) {
            return false;
        }
        $consumido = $this->inventario - $this->stock;

        return $consumido >= (int) ceil($this->inventario * 0.75);
    }

    protected $fillable = [
        'nombre',
        'descripcion',
        'precio_compra',
        'precio_venta',
        'stock',
        'inventario',
        'stock_minimo',
        'activo',
        'destino',
        'foto',
        'categoria_id',
        'marca_id',
        'precio_incoherente',
    ];

    protected $casts = [
        'precio_compra' => 'decimal:2',
        'precio_venta' => 'decimal:2',
        'stock' => 'integer',
        'inventario' => 'integer',
        'stock_minimo' => 'integer',
        'activo' => 'boolean',
        'categoria_id' => 'integer',
        'marca_id' => 'integer',
        'precio_incoherente' => 'boolean',
    ];

    /**
     * Destinos válidos de un producto. `comercial` es el valor histórico
     * (venta directa o uso en servicios facturables); `consumo_interno`
     * identifica insumos de operación interna, que solo se descuentan por
     * ajustes de inventario: no se pueden vender ni aplicar en cambios de
     * aceite.
     */
    public const DESTINOS = [
        'comercial' => 'Comercialización / Operación',
        'consumo_interno' => 'Consumo interno',
    ];

    /**
     * Indica si el producto puede venderse o usarse en servicios facturables.
     * Solo el destino comercial lo permite; consumo interno queda restringido
     * a los ajustes de inventario.
     */
    public function esVendible(): bool
    {
        return $this->destino === 'comercial';
    }

    /**
     * Indica si el producto está marcado como insumo de consumo interno.
     *
     * Solo estos productos se admiten en el ajuste de tipo `consumo_interno`
     * (formulario y validación del servidor).
     */
    public function esConsumoInterno(): bool
    {
        return $this->destino === 'consumo_interno';
    }

    /**
     * Estados de catálogo disponibles para los filtros del listado.
     * Las claves coinciden con el valor enviado por el combo de estado y se
     * traducen a `activo = true|false` en la consulta.
     */
    public const ESTADOS = [
        'activo' => 'Activos',
        'inactivo' => 'Inactivos',
    ];

    /**
     * Estados de stock disponibles para los filtros del listado.
     *
     * - `normal`: tiene existencias y todavía no consumió el 75 % del
     *   inventario del ciclo vigente (o no hay ciclo de referencia).
     * - `bajo`: tiene existencias pero ya consumió al menos el 75 % del
     *   inventario registrado en la última compra o ajuste.
     * - `sin_stock`: agotado (stock menor o igual a 0).
     */
    public const FILTROS_STOCK = [
        'normal' => 'Stock normal',
        'bajo' => 'Stock bajo',
        'sin_stock' => 'Sin stock',
    ];

    /**
     * Scope del filtro de cantidad de stock del listado.
     *
     * `bajo` replica el criterio de {@see getEstaEnAlertaAttribute()}: alerta
     * cuando se consumió al menos el 75 % del inventario del ciclo. La
     * comparación se hace con aritmética entera
     * (`(inventario - stock) * 4 >= inventario * 3`) porque equivale a
     * `consumido >= ceil(inventario * 0.75)` sin depender de `CEIL()` ni de
     * redondeos de punto flotante entre motores.
     */
    public function scopeConStock(Builder $query, string $estado): Builder
    {
        return match ($estado) {
            'sin_stock' => $query->where('stock', '<=', 0),
            'bajo' => $query->where('stock', '>', 0)
                ->where('inventario', '>', 0)
                ->whereRaw('(inventario - stock) * 4 >= inventario * 3'),
            'normal' => $query->where('stock', '>', 0)
                ->where(function (Builder $q) {
                    $q->where('inventario', '<=', 0)
                        ->orWhereRaw('(inventario - stock) * 4 < inventario * 3');
                }),
            default => $query,
        };
    }

    public static function etiquetaDestino(?string $destino): string
    {
        return self::DESTINOS[$destino] ?? $destino ?? '—';
    }

    /**
     * Indica si el producto tiene precio de compra mayor al de venta.
     */
    public function getPrecioIncoherenteAttribute(): bool
    {
        return $this->precio_compra > 0 && $this->precio_venta > 0 && $this->precio_compra > $this->precio_venta;
    }

    /**
     * Actualiza el estado de precio incoherente.
     */
    public function actualizarPrecioIncoherente(): void
    {
        $this->update(['precio_incoherente' => $this->getPrecioIncoherenteAttribute()]);
    }

    /**
     * Relación con Categoria
     */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    /**
     * Relación con Marca
     */
    public function marca(): BelongsTo
    {
        return $this->belongsTo(Marca::class);
    }

    /**
     * Relación con CambioAceite a través de cambio_productos
     */
    public function cambioAceites(): BelongsToMany
    {
        return $this->belongsToMany(CambioAceite::class, 'cambio_productos')
            ->withPivot('cantidad')
            ->withTimestamps();
    }

    /**
     * Relación con Venta a través de detalle_ventas
     */
    public function ventas(): BelongsToMany
    {
        return $this->belongsToMany(Venta::class, 'detalle_ventas')
            ->withPivot('cantidad', 'precio_unitario', 'subtotal')
            ->withTimestamps();
    }

    /**
     * Relación con los movimientos de Kardex del producto.
     */
    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoKardex::class);
    }
}
