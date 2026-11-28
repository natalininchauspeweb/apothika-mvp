<?php

$frontendUrls = array_values(array_filter(array_map(
    static fn (string $url): string => rtrim(trim($url), '/'),
    explode(',', (string) env('FRONTEND_URL', ''))
)));

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie', 'storage/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_unique(array_merge([
        'http://localhost:5173',
        'http://127.0.0.1:5173',
        'http://192.168.0.51:5173',
    ], $frontendUrls))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // En false porque autenticamos con Bearer Token en el header Authorization, no con cookies
    'supports_credentials' => false,
];