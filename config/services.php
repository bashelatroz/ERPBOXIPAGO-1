<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for the various service credentials.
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

    'boxipago' => [
        'login_url' => env('BOXIPAGO_LOGIN_URL', 'http://172.16.13.10:8000/api/login'),
        'machine_url' => env('BOXIPAGO_MACHINE_URL', 'http://172.16.13.10:8000/api/maquina'),
        'planogram_url' => env('BOXIPAGO_PLANOGRAM_URL', 'http://172.16.13.10:8000/api/planograma/maquina'),
        'timeout' => (int) env('BOXIPAGO_TIMEOUT', 10),
    ],

];
