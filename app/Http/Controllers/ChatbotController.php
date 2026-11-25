<?php

namespace App\Http\Controllers;

use App\Services\IA\ChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoint público del asistente virtual.
 *
 * La API key de Gemini vive solo en el servidor: el navegador habla con esta
 * ruta y esta ruta habla con Google. Nunca se expone la key al frontend.
 */
class ChatbotController extends Controller
{
    public function responder(Request $request, ChatbotService $chatbot): JsonResponse
    {
        $datos = $request->validate([
            'mensaje' => ['required', 'string', 'min:1', 'max:'.(int) config('chatbot.max_caracteres_mensaje', 600)],
            'historial' => ['sometimes', 'array', 'max:'.(int) config('chatbot.max_turnos_historial', 8)],
            'historial.*.rol' => ['required', 'in:user,assistant'],
            'historial.*.texto' => ['required', 'string', 'max:1000'],
        ], [
            'mensaje.required' => 'Escribe tu consulta para poder ayudarte.',
            'mensaje.max' => 'Tu mensaje es demasiado largo. Resúmelo un poco, por favor.',
            'historial.max' => 'La conversación es demasiado larga. Inicia una nueva consulta.',
        ]);

        $resultado = $chatbot->responder($datos['mensaje'], $datos['historial'] ?? []);

        return response()
            ->json([
                ...$resultado,
                'whatsapp_url' => $this->whatsappUrl(),
            ])
            ->header('Cache-Control', 'no-store');
    }

    private function whatsappUrl(): string
    {
        $numero = preg_replace('/\D+/', '', (string) config('carwash.telefono_whatsapp', ''));

        if ($numero === '') {
            return (string) config('carwash.enlaces.whatsapp', '#');
        }

        $mensaje = urlencode('Hola, vengo del asistente virtual y quisiera más información.');

        return "https://wa.me/{$numero}?text={$mensaje}";
    }
}
