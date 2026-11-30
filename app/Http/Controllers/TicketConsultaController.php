<?php

namespace App\Http\Controllers;

use App\Services\ClienteConsultaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Consultas auxiliares de los tickets (placa y DNI).
 *
 * Se exponen bajo `acceso-ventas` para que los operadores de tickets no
 * dependan de los permisos de clientes/vehículos.
 */
class TicketConsultaController extends Controller
{
    public function __construct(
        private ClienteConsultaService $consulta,
    ) {}

    public function consultarDni(Request $request): JsonResponse
    {
        $request->validate([
            'dni' => ['required', 'string', 'digits:8', 'regex:/^[0-9]{8}$/'],
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->consulta->porDni((string) $request->dni),
        ]);
    }
}
