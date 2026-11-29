<?php

namespace App\Models\Sitio;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SitioPagina extends Model
{
    protected $table = 'sitio_paginas';

    protected $fillable = [
        'slug',
        'nombre',
        'publicado',
        'borrador',
        'version',
        'publicado_en',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'publicado' => 'array',
            'borrador' => 'array',
            'version' => 'integer',
            'publicado_en' => 'datetime',
        ];
    }

    public function versiones(): HasMany
    {
        return $this->hasMany(SitioVersion::class, 'sitio_pagina_id')->latest('version');
    }
}
