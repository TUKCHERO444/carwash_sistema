<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AjusteInventario extends Model
{
    use HasFactory;

    protected $table = 'ajustes_inventario';

    protected $fillable = [
        'correlativo',
        'tipo',
        'motivo',
        'observaciones',
        'user_id',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Tipos válidos de ajuste.
     *
     * `daño` es el único tipo de pérdida: absorbe la antigua `merma`
     * (deterioro, vencimiento, rotura). El detalle de cada caso se explica en
     * `motivo`, no en un tipo adicional.
     */
    public const TIPOS = [
        'positivo' => 'Ajuste Positivo',
        'negativo' => 'Ajuste Negativo',
        'daño' => 'Daño',
        'conteo_fisico' => 'Conteo Físico',
        'consumo_interno' => 'Consumo Interno',
    ];

    /**
     * Signo que exige cada tipo de ajuste.
     *
     * `positivo` solo puede aumentar stock; `negativo`, `daño` y
     * `consumo_interno` solo pueden reducirlo. El conteo físico no exige
     * signo: refleja lo que se contó.
     *
     * @return 'entrada'|'salida'|null
     */
    public static function signoParaTipo(string $tipo): ?string
    {
        return match ($tipo) {
            'positivo' => 'entrada',
            'negativo', 'daño', 'consumo_interno' => 'salida',
            default => null,
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleAjusteInventario::class, 'ajuste_id');
    }

    public function productos(): BelongsToMany
    {
        return $this->belongsToMany(Producto::class, 'detalle_ajustes_inventario', 'ajuste_id', 'producto_id')
            ->withPivot('cantidad', 'stock_antes', 'stock_despues')
            ->withTimestamps();
    }

    /**
     * Movimientos de Kardex generados por este ajuste.
     *
     * El vínculo es `origen_id = correlativo` (AJU-XXXX), que es único por
     * documento; `movimientos_kardex` no guarda el id del ajuste.
     */
    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoKardex::class, 'origen_id', 'correlativo');
    }

    public function etiquetaTipo(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }

    /**
     * Indica si el documento es un conteo físico.
     *
     * No existen helpers `esEntrada()`/`esSalida()` a nivel de documento: con
     * el modelo de stock final, el sentido del movimiento lo determina la
     * diferencia de cada línea (`detalle_ajustes_inventario.cantidad`), no el
     * tipo, que solo aporta la fuente del Kardex.
     */
    public function esConteo(): bool
    {
        return $this->tipo === 'conteo_fisico';
    }
}
