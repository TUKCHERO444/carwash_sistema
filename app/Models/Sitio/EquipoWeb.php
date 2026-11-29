<?php

namespace App\Models\Sitio;

use App\Models\Trabajador;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipoWeb extends Model
{
    protected $table = 'equipo_web';

    protected $fillable = [
        'trabajador_id',
        'nombre',
        'rol',
        'detalle',
        'foto',
        'icono',
        'visible',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'visible' => 'boolean',
            'orden' => 'integer',
        ];
    }

    public function trabajador(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class, 'trabajador_id');
    }
}
