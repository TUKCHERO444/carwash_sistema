<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'vehicle_api' => [
        'url' => env('VEHICLE_API_URL'),
        'token' => env('VEHICLE_API_TOKEN'),
    ],

    'dni_api' => [
        'url' => env('DNI_API_URL', 'https://api.json.pe/api/dni'),
        'token' => env('VEHICLE_API_TOKEN'),
    ],

    'ruc_api' => [
        'url' => env('RUC_API_URL', 'https://api.json.pe/api/ruc'),
        'token' => env('RUC_API_TOKEN') ?: env('VEHICLE_API_TOKEN'),
    ],

    /*
     * Google AI Studio / Gemini API (chatbot público).
     * La key es de servidor: NUNCA debe exponerse vía VITE_* ni en Blade.
     * El modelo y los tiempos se configuran por entorno para poder cambiar
     * de versión sin tocar código (Google retira versiones periódicamente).
     */
    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.1-flash-lite'),
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'timeout' => (int) env('GEMINI_TIMEOUT', 20),
        'connect_timeout' => (int) env('GEMINI_CONNECT_TIMEOUT', 5),
        'retries' => (int) env('GEMINI_RETRIES', 2),
        'retry_wait' => (int) env('GEMINI_RETRY_WAIT', 250),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        // Valor explícito: si está definido manda en todos los entornos.
        'redirect_explicit' => env('GOOGLE_REDIRECT_URI'),
        // Fallback para producción/CLI cuando no hay petición web.
        'redirect' => env('GOOGLE_REDIRECT_URI', env('APP_URL').'/cuenta/auth/google/callback'),
    ],

    'whatsapp' => [
        'pedidos' => env('WHATSAPP_PEDIDOS'),
    ],

];
