<?php

namespace App\Models\Sitio;

use Illuminate\Database\Eloquent\Model;

class SitioMedio extends Model
{
    protected $table = 'sitio_medios';

    protected $fillable = [
        'disco',
        'url',
        'public_id',
        'alt',
        'ancho',
        'alto',
        'mime',
        'bytes',
        'subido_por',
    ];

    protected function casts(): array
    {
        return [
            'ancho' => 'integer',
            'alto' => 'integer',
            'bytes' => 'integer',
        ];
    }
}
