<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Conciliación de un medio de pago digital en una caja.
 *
 * Guarda el esperado del sistema y el monto confirmado en la app/banco.
 * Es un snapshot: no se recalcula ni se edita una vez conciliada la caja.
 */
class CajaConciliacion extends Model
{
    protected $table = 'caja_conciliaciones';

    protected $fillable = [
        'caja_id',
        'metodo_pago_id',
        'esperado',
        'confirmado',
        'diferencia',
        'user_id',
    ];

    protected $casts = [
        'esperado' => 'decimal:2',
        'confirmado' => 'decimal:2',
        'diferencia' => 'decimal:2',
    ];

    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class);
    }

    public function metodoPago(): BelongsTo
    {
        return $this->belongsTo(MetodoPago::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
