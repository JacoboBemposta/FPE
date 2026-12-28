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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Estadísticas de visitas sin cookies (Cloudflare Web Analytics). El identificador es público; vacío = apagado.
    'cloudflare_analytics' => [
        'token' => env('CLOUDFLARE_ANALYTICS_TOKEN'),
        // Para leerlas en /admin/stats: cuenta de Cloudflare y clave de API con el permiso «Account Analytics: Read».
        'cuenta' => env('CLOUDFLARE_ACCOUNT_ID'),
        'clave' => env('CLOUDFLARE_API_TOKEN'),
        'sitio' => ['redfpe.es', 'www.redfpe.es'],
        // Solo páginas públicas: nunca paneles ni enlaces personales (contraseña, verificación, bajas).
        'paginas' => ['home', 'academias', 'docentes', 'alumnos', 'ayuda', 'about', 'privacy', 'terms', 'login', 'register'],
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],
    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],
];
