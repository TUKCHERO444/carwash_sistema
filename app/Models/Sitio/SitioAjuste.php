<?php

namespace App\Models\Sitio;

use Illuminate\Database\Eloquent\Model;

class SitioAjuste extends Model
{
    protected $table = 'sitio_ajustes';

    protected $fillable = [
        'clave',
        'valor',
        'borrador',
    ];

    protected function casts(): array
    {
        return [
            'valor' => 'array',
            'borrador' => 'array',
        ];
    }
}
