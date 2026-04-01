<?php

$boxipagoBaseUrl = rtrim((string) env('BOXIPAGO_BASE_URL', ''), '/');
$boxipagoApiPrefix = '/'.trim((string) env('BOXIPAGO_API_PREFIX', '/api'), '/');
$boxipagoApiBaseUrl = $boxipagoBaseUrl === ''
    ? ''
    : $boxipagoBaseUrl.$boxipagoApiPrefix;

$boxipagoEndpoint = static fn (string $path): string => $boxipagoApiBaseUrl === ''
    ? ''
    : $boxipagoApiBaseUrl.'/'.ltrim($path, '/');

$toBool = static fn (string $key, bool $default): bool => filter_var(
    env($key, $default),
    FILTER_VALIDATE_BOOL,
    FILTER_NULL_ON_FAILURE,
) ?? $default;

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
        'base_url' => $boxipagoBaseUrl,
        'api_prefix' => $boxipagoApiPrefix,
        'api_base_url' => $boxipagoApiBaseUrl,
        'login_url' => (string) env('BOXIPAGO_LOGIN_URL', $boxipagoEndpoint('login')),
        'machine_url' => (string) env('BOXIPAGO_MACHINE_URL', $boxipagoEndpoint('maquinas')),
        'product_url' => (string) env('BOXIPAGO_PRODUCT_URL', $boxipagoEndpoint('producto')),
        'planogram_url' => (string) env('BOXIPAGO_PLANOGRAM_MACHINE_URL', $boxipagoEndpoint('planograma/maquina')),
        'planogram_index_url' => (string) env('BOXIPAGO_PLANOGRAM_URL', $boxipagoEndpoint('planograma')),
        'planogram_store_url' => (string) env('BOXIPAGO_PLANOGRAM_STORE_URL', $boxipagoEndpoint('planograma')),
        'timeout' => (int) env('BOXIPAGO_TIMEOUT', 10),
        'endpoints' => [
            'login' => $toBool('BOXIPAGO_ENDPOINT_LOGIN_ENABLED', true),
            'products' => $toBool('BOXIPAGO_ENDPOINT_PRODUCTS_ENABLED', false),
            'machines' => $toBool('BOXIPAGO_ENDPOINT_MACHINES_ENABLED', false),
            'planograms' => $toBool('BOXIPAGO_ENDPOINT_PLANOGRAMS_ENABLED', false),
        ],
    ],

];

