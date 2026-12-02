<?php

namespace App\Services;

use App\Models\Cliente;

/**
 * Consulta de una persona por DNI para los formularios de cliente/ticket.
 *
 * Prioriza los datos locales; si el DNI no está registrado, delega en la
 * API de DNI. No devuelve vehículos (decisión del flujo de tickets): el
 * vehículo se identifica por la placa.
 */
class ClienteConsultaService
{
    public function __construct(
        private DniApiService $dniApi,
        private DataNormalizer $normalizer,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function porDni(string $dni): array
    {
        $dni = $this->normalizer->normalizarDni($dni);

        if ($dni === null) {
            return [];
        }

        $cliente = Cliente::where('dni', $dni)->first();

        if ($cliente !== null) {
            return [
                'cliente_id' => $cliente->id,
                'numero' => $cliente->dni,
                'nombres' => $cliente->nombre,
                'apellido_paterno' => $cliente->apellido_paterno,
                'apellido_materno' => $cliente->apellido_materno,
                'nombre_completo' => $cliente->nombre_completo,
                'telefono' => $cliente->telefono,
                'registrado' => true,
            ];
        }

        return $this->dniApi->buscarPorDni($dni);
    }
}
