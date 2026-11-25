<?php

/*
|--------------------------------------------------------------------------
| Chatbot público (Google AI Studio / Gemini)
|--------------------------------------------------------------------------
|
| Parámetros de negocio y de seguridad del asistente virtual de la web
| pública. Los límites existen para proteger la cuota gratuita de la API,
| evitar respuestas kilométricas y reducir el costo por conversación.
|
| `thinking_budget` en 0 desactiva el razonamiento extendido de Gemini 2.5
| Flash (menos latencia y menos tokens). Si cambias a un modelo que no
| admite 0 (p. ej. 2.5 Pro), deja la variable vacía en el .env para omitirla.
|
*/

return [

    // Interruptor general: en false el widget no se muestra y la ruta
    // responde con el mensaje de derivación a WhatsApp.
    'activo' => (bool) env('CHATBOT_ACTIVO', true),

    // Límites de entrada.
    'max_caracteres_mensaje' => (int) env('CHATBOT_MAX_CARACTERES', 600),
    'max_turnos_historial' => (int) env('CHATBOT_MAX_TURNOS', 8),

    // Parámetros de generación.
    'max_tokens_salida' => (int) env('CHATBOT_MAX_TOKENS', 400),
    'temperature' => (float) env('CHATBOT_TEMPERATURE', 0.4),

    // 0 = sin razonamiento extendido (recomendado para chat en 2.5 Flash).
    // null = no enviar `thinkingConfig` (necesario para modelos que no lo admiten).
    'thinking_budget' => env('GEMINI_THINKING_BUDGET') === null || env('GEMINI_THINKING_BUDGET') === ''
        ? null
        : (int) env('GEMINI_THINKING_BUDGET'),

    // El contexto del catálogo (servicios/productos) se cachea para no
    // consultar la BD en cada mensaje. 0 desactiva el cache.
    'contexto_cache_segundos' => (int) env('CHATBOT_CONTEXTO_CACHE', 600),

    // Máximo de productos activos que se envían al modelo. Se agrupan por
    // categoría con marca, precio, disponibilidad y enlace público.
    'max_productos_contexto' => (int) env('CHATBOT_MAX_PRODUCTOS', 60),

];
