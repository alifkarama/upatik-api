<?php

return [
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    // Origin frontend Next.js, dipisah koma di FRONTEND_URLS.
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', env('FRONTEND_URLS', 'http://localhost:3000'))))),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    // Autentikasi memakai Bearer token, bukan cookie.
    'supports_credentials' => false,
];
