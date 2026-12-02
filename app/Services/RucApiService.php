<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Servicio de integración con la API REST de datos de empresas (api.json.pe).
 *
 * Endpoint: POST https://api.json.pe/api/ruc
 * Auth:     header `Authorization: Bearer <token>`
 * Body:     { "ruc": "20123456789" }
 * Res:      { success: bool, message: string, data: { ruc, razon_social,
 *            direccion, estado, condicion, ... } }
 *
 * Configuración: RUC_API_URL / RUC_API_TOKEN en el .env (leídos por
 * config/services.php). Si RUC_API_TOKEN no está definido, se reutiliza
 * VEHICLE_API_TOKEN porque api.json.pe usa el mismo token para DNI, placa y RUC.
 *
 * Comportamiento resiliente: si la API no responde, no encuentra la empresa o
 * no está configurada, se devuelve [] y se loguea el incidente para no bloquear
 * el formulario de proveedores.
 */
class RucApiService
{
    /**
     * Busca los datos de una empresa por RUC.
     *
     * @return array{ruc?: string, razon_social?: string, direccion?: string, estado_tributario?: string, condicion?: string}
     *                                                                                                                        o [] si no hay datos disponibles.
     */
    public function buscarPorRuc(string $ruc): array
    {
        $ruc = preg_replace('/\D/', '', trim($ruc)) ?? '';

        $url = config('services.ruc_api.url');
        $token = config('services.ruc_api.token');

        if (empty($url) || empty($token)) {
            Log::info('RucApiService: API RUC no configurada, se omite consulta.');

            return [];
        }

        if (! preg_match('/^[0-9]{11}$/', $ruc)) {
            Log::info('RucApiService: RUC inválido, se omite consulta.');

            return [];
        }

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(5)
                ->post($url, ['ruc' => $ruc]);

            if (! $response->ok()) {
                Log::warning('RucApiService: respuesta no exitosa de la API.', [
                    'status' => $response->status(),
                ]);

                return [];
            }

            $payload = $response->json();

            if (($payload['success'] ?? false) !== true || empty($payload['data'])) {
                Log::info('RucApiService: empresa no encontrada en la API.');

                return [];
            }

            $dato = $payload['data'];

            // Algunas respuestas devuelven una lista; se toma el primer registro.
            if (array_is_list($dato)) {
                $dato = $dato[0] ?? [];
            }

            if (! is_array($dato)) {
                return [];
            }

            return array_filter([
                'ruc' => $dato['ruc'] ?? $dato['numero'] ?? $ruc,
                'razon_social' => $dato['razon_social'] ?? $dato['nombre_o_razon_social'] ?? $dato['nombre'] ?? null,
                'direccion' => $dato['direccion'] ?? $dato['domicilio_fiscal'] ?? $dato['direccion_completa'] ?? null,
                'estado_tributario' => $dato['estado'] ?? $dato['estado_tributario'] ?? null,
                'condicion' => $dato['condicion'] ?? $dato['condicion_domicilio'] ?? null,
            ], fn ($valor) => $valor !== null && $valor !== '');
        } catch (\Throwable $e) {
            Log::error('RucApiService: no se pudo obtener datos de la empresa.', [
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }
}
