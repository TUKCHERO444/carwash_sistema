<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Services\DataNormalizer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Alta rápida de cliente desde el formulario de venta.
 *
 * Solo exige DNI y nombre; apellidos y teléfono son opcionales. Si el DNI ya
 * existe devuelve el cliente existente (idempotente), y si es el DNI genérico
 * devuelve el cliente genérico.
 */
class VentaClienteController extends Controller
{
    private const SOLO_LETRAS_RULE = 'regex:/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+(?: [A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+)*$/u';

    public function __construct(
        private readonly DataNormalizer $normalizer,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $request->merge([
            'dni' => $this->normalizer->normalizarDni((string) $request->input('dni')),
            'nombre' => $this->normalizer->normalizarNombre((string) $request->input('nombre')),
            'apellido_paterno' => $this->normalizer->normalizarNombre((string) $request->input('apellido_paterno')),
            'apellido_materno' => $this->normalizer->normalizarNombre((string) $request->input('apellido_materno')),
            'telefono' => $this->normalizer->normalizarTelefono((string) $request->input('telefono')),
        ]);

        $request->validate([
            'dni' => ['required', 'string', 'digits:8', 'regex:/^[0-9]{8}$/'],
            'nombre' => ['required', 'string', 'max:50', self::SOLO_LETRAS_RULE],
            'apellido_paterno' => ['nullable', 'string', 'max:50', self::SOLO_LETRAS_RULE],
            'apellido_materno' => ['nullable', 'string', 'max:50', self::SOLO_LETRAS_RULE],
            'telefono' => ['nullable', 'string', 'digits:9', 'regex:/^[0-9]{9}$/'],
        ], [
            'dni.required' => 'El DNI es obligatorio para registrar al cliente.',
            'dni.digits' => 'El DNI debe tener exactamente 8 dígitos.',
            'nombre.required' => 'El nombre del cliente es obligatorio.',
            'nombre.regex' => 'El nombre solo puede contener letras y espacios.',
            'telefono.digits' => 'El teléfono debe tener 9 dígitos.',
        ]);

        $dni = (string) $request->input('dni');

        if ($dni === Cliente::DNI_GENERICO) {
            return $this->respuesta(Cliente::generico());
        }

        $existente = Cliente::where('dni', $dni)->first();

        if ($existente !== null) {
            return $this->respuesta($existente);
        }

        try {
            $cliente = Cliente::create([
                'dni' => $dni,
                'nombre' => $request->input('nombre'),
                'apellido_paterno' => $request->input('apellido_paterno'),
                'apellido_materno' => $request->input('apellido_materno'),
                'telefono' => $request->input('telefono'),
            ]);
        } catch (UniqueConstraintViolationException) {
            // Otra petición creó el mismo DNI entre la comprobación y el insert.
            $cliente = Cliente::where('dni', $dni)->firstOrFail();
        }

        return $this->respuesta($cliente);
    }

    private function respuesta(Cliente $cliente): JsonResponse
    {
        return response()->json([
            'cliente' => [
                'id' => $cliente->id,
                'dni' => $cliente->dni,
                'nombre_completo' => $cliente->nombre_completo,
                'generico' => $cliente->esGenerico(),
            ],
        ]);
    }
}
