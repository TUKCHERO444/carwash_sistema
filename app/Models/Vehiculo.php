<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehiculo extends Model
{
    /**
     * Vehículo físico del cliente.
     * Clave primaria: placa (string), sin autoincremento.
     */
    protected $table = 'vehiculos';

    protected $primaryKey = 'placa';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'placa',
        'cliente_id',
        'marca',
        'modelo',
        'serie',
        'color',
        'motor',
        'vin',
    ];

    /**
     * Relación con Cliente (1:N -> 1 vehículo pertenece a 1 cliente)
     */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /**
     * Lavados asociados al vehículo (FK vehiculo_id -> vehiculos.placa).
     */
    public function lavados(): HasMany
    {
        return $this->hasMany(Lavado::class, 'vehiculo_id', 'placa');
    }

    /**
     * Cambios de aceite asociados al vehículo (FK vehiculo_id -> vehiculos.placa).
     */
    public function cambioAceites(): HasMany
    {
        return $this->hasMany(CambioAceite::class, 'vehiculo_id', 'placa');
    }

    /**
     * Normaliza la placa a mayúsculas y solo alfanuméricos.
     * La forma canónica no lleva espacios ni guiones: ABC-123 → ABC123.
     */
    public static function normalizarPlaca(?string $placa): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $placa) ?? '');
    }

    /**
     * Garantiza que cualquier escritura vía modelo guarde la placa canónica.
     */
    protected function placa(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => self::normalizarPlaca($value),
        );
    }
}
