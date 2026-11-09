<?php

namespace App\Rules;

use App\Services\AsistenciaService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Solo permite asignar trabajadores con asistencia registrada para el día
 * operativo, salvo que sean asignaciones ya existentes del mismo registro
 * (necesario para editar/confirmar registros históricos sin perder personal).
 */
class TrabajadoresConAsistencia implements ValidationRule
{
    /**
     * @param  array<int, int|string>  $idsConservados  IDs ya asignados al registro que se edita/confirma.
     */
    public function __construct(
        private array $idsConservados = [],
        private ?string $fecha = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Si no es un arreglo, la regla `array` ya reporta el error.
        if (! is_array($value)) {
            return;
        }

        $asistentes = app(AsistenciaService::class)->idsAsistentes($this->fecha);

        $permitidos = array_unique(array_map('intval', [
            ...$asistentes,
            ...$this->idsConservados,
        ]));

        $enviados = array_map('intval', $value);

        if (array_diff($enviados, $permitidos) !== []) {
            $fail('Solo puedes asignar trabajadores con asistencia registrada hoy. Actualiza la asistencia o recarga el formulario.');
        }
    }
}
