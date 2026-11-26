<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Promesa diaria de dotación de trabajadores.
 *
 * Es telemetría operativa del módulo de IA, no una entidad de negocio: no se
 * agrega a la lista de modelos auditables. La asistencia real se consulta
 * aparte en `asistencias`.
 */
class IaDotacion extends Model
{
    protected $table = 'ia_dotaciones';

    protected $fillable = [
        'fecha',
        'recomendado',
        'minimo',
        'maximo',
        'origen',
        'metodo',
        'atenciones',
        'duracion_media',
        'demo',
        'parametros',
    ];

    protected $casts = [
        'fecha' => 'date',
        'recomendado' => 'integer',
        'minimo' => 'integer',
        'maximo' => 'integer',
        'atenciones' => 'float',
        'duracion_media' => 'float',
        'demo' => 'boolean',
        'parametros' => 'array',
    ];

    /**
     * Filtra por una fecha concreta (formato Y-m-d).
     */
    public function scopeParaFecha(Builder $query, string $fecha): Builder
    {
        return $query->whereDate('fecha', $fecha);
    }
}
