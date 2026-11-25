<?php

namespace App\Services\IA;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cliente mínimo de la API REST de Gemini (Google AI Studio).
 *
 * No usa SDK ni Python: es un POST JSON con el header `x-goog-api-key`.
 * Endpoint: POST {base_url}/models/{modelo}:generateContent
 *
 * Comportamiento resiliente: ante key ausente, timeout, error HTTP, bloqueo
 * por seguridad o respuesta vacía devuelve null. El chatbot nunca propaga la
 * excepción al sitio público; el controlador responde con un fallback a
 * WhatsApp.
 */
class GeminiService
{
    /**
     * Envía la conversación al modelo y devuelve la respuesta estructurada.
     *
     * @param  array<int, array{rol: string, texto: string}>  $historial
     * @return array{respuesta: string, derivar_whatsapp: bool}|null
     */
    public function responder(array $historial, string $instruccionSistema): ?array
    {
        $key = trim((string) config('services.gemini.key'));
        $modelo = trim((string) config('services.gemini.model'));
        $baseUrl = rtrim((string) config('services.gemini.base_url'), '/');

        if ($key === '' || $modelo === '' || $baseUrl === '') {
            Log::info('GeminiService: API no configurada, se omite la consulta.');

            return null;
        }

        try {
            $response = Http::withHeaders(['x-goog-api-key' => $key])
                ->acceptJson()
                ->asJson()
                ->connectTimeout((int) config('services.gemini.connect_timeout', 5))
                ->timeout((int) config('services.gemini.timeout', 20))
                ->retry(
                    (int) config('services.gemini.retries', 2),
                    (int) config('services.gemini.retry_wait', 250),
                    throw: false,
                )
                ->post("{$baseUrl}/models/{$modelo}:generateContent", $this->cuerpo($historial, $instruccionSistema));

            if (! $response->successful()) {
                Log::warning('GeminiService: respuesta no exitosa de la API.', [
                    'status' => $response->status(),
                    'error' => $response->json('error.message') ?? $response->body(),
                ]);

                return null;
            }

            $candidato = $response->json('candidates.0');

            if (! is_array($candidato)) {
                Log::warning('GeminiService: respuesta sin candidatos.', [
                    'status' => $response->status(),
                ]);

                return null;
            }

            $finishReason = $candidato['finishReason'] ?? null;

            if (in_array($finishReason, ['SAFETY', 'RECITATION', 'BLOCKLIST', 'PROHIBITED_CONTENT', 'SPII'], true)) {
                Log::info('GeminiService: respuesta bloqueada por los filtros del modelo.', [
                    'finish_reason' => $finishReason,
                ]);

                return null;
            }

            $texto = collect($candidato['content']['parts'] ?? [])
                ->pluck('text')
                ->filter(fn ($parte) => is_string($parte) && trim($parte) !== '')
                ->implode('');

            if (trim($texto) === '') {
                Log::info('GeminiService: respuesta vacía del modelo.');

                return null;
            }

            return $this->interpretar($texto);
        } catch (\Throwable $e) {
            Log::error('GeminiService: no se pudo consultar la API.', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Cuerpo de la petición: instrucción de sistema + turnos + formato JSON.
     *
     * @param  array<int, array{rol: string, texto: string}>  $historial
     * @return array<string, mixed>
     */
    private function cuerpo(array $historial, string $instruccionSistema): array
    {
        $generacion = [
            'temperature' => (float) config('chatbot.temperature', 0.4),
            'maxOutputTokens' => (int) config('chatbot.max_tokens_salida', 400),
            'responseMimeType' => 'application/json',
            'responseSchema' => [
                'type' => 'OBJECT',
                'properties' => [
                    'respuesta' => ['type' => 'STRING'],
                    'derivar_whatsapp' => ['type' => 'BOOLEAN'],
                ],
                'required' => ['respuesta', 'derivar_whatsapp'],
            ],
        ];

        $thinkingBudget = config('chatbot.thinking_budget');

        if ($thinkingBudget !== null) {
            $generacion['thinkingConfig'] = ['thinkingBudget' => (int) $thinkingBudget];
        }

        return [
            'systemInstruction' => [
                'parts' => [['text' => $instruccionSistema]],
            ],
            'contents' => array_map(fn (array $turno) => [
                'role' => $turno['rol'] === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $turno['texto']]],
            ], $historial),
            'generationConfig' => $generacion,
        ];
    }

    /**
     * Normaliza la salida. Si el modelo no respetó el JSON (caso raro),
     * se usa el texto plano como respuesta para no perder la contestación.
     *
     * @return array{respuesta: string, derivar_whatsapp: bool}
     */
    private function interpretar(string $texto): array
    {
        $texto = trim($texto);
        $datos = json_decode($texto, true);

        if (is_array($datos) && is_string($datos['respuesta'] ?? null) && trim($datos['respuesta']) !== '') {
            return [
                'respuesta' => mb_substr(trim($datos['respuesta']), 0, 2000),
                'derivar_whatsapp' => (bool) ($datos['derivar_whatsapp'] ?? false),
            ];
        }

        return [
            'respuesta' => mb_substr($texto, 0, 2000),
            'derivar_whatsapp' => false,
        ];
    }
}
