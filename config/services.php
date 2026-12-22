<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    // Sales team inbox that receives the landing page contact requests.
    'ventas' => [
        'correo' => env('VENTAS_CORREO'),
        // Vendor team e-mails allowed to see the contact requests panel (comma separated).
        'administradores' => array_values(array_filter(array_map(
            fn (string $correo): string => strtolower(trim($correo)),
            explode(',', (string) env('VENTAS_ADMINS', '')),
        ))),
    ],

    'n8n' => [
        'requerimientos_webhook_url' => env('N8N_REQUERIMIENTOS_WEBHOOK_URL'),
        'postulaciones_cv_webhook_url' => env('N8N_POSTULACIONES_CV_WEBHOOK_URL'),
        'postulaciones_linkedin_webhook_url' => env('N8N_POSTULACIONES_LINKEDIN_WEBHOOK_URL'),
        // The AI agent runs several Tavily searches, so it needs more time than a plain webhook.
        'postulaciones_linkedin_timeout' => (int) env('N8N_POSTULACIONES_LINKEDIN_TIMEOUT', 90),
        // Only for n8n servers that sleep when idle (the academic demo).
        'despertar' => (bool) env('N8N_DESPERTAR', false),
    ],

];
