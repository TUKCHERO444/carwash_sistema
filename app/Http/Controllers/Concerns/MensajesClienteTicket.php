<?php

namespace App\Http\Controllers\Concerns;

/**
 * Mensajes de validación compartidos por los tickets de lavado y cambio
 * de aceite para el bloque de cliente.
 */
trait MensajesClienteTicket
{
    protected function mensajesCliente(): array
    {
        return [
            'nombre.required' => 'El nombre del cliente es obligatorio.',
            'nombre.regex' => 'El nombre solo puede contener letras y espacios.',
            'nombre.max' => 'El nombre no puede superar 50 caracteres.',
            'apellido_paterno.regex' => 'El apellido paterno solo puede contener letras y espacios.',
            'apellido_paterno.max' => 'El apellido paterno no puede superar 50 caracteres.',
            'apellido_materno.regex' => 'El apellido materno solo puede contener letras y espacios.',
            'apellido_materno.max' => 'El apellido materno no puede superar 50 caracteres.',
        ];
    }
}
