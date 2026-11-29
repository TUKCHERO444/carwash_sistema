<?php

namespace App\Models\Sitio;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SitioVersion extends Model
{
    protected $table = 'sitio_versiones';

    protected $fillable = [
        'sitio_pagina_id',
        'version',
        'snapshot',
        'user_id',
        'motivo',
    ];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'version' => 'integer',
        ];
    }

    public function pagina(): BelongsTo
    {
        return $this->belongsTo(SitioPagina::class, 'sitio_pagina_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
