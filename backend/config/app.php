<?php

declare(strict_types=1);

return [
    'app_name' => 'SAMS API',
    'api_version' => 'v1',
    'api_prefix' => '/api/v1',
    'timezone' => 'UTC',
    'frontend_origin' => 'http://localhost:5000',
    'cors' => [
        'allowed_origins' => ['http://localhost:5000'],
        'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
        'allowed_headers' => ['Content-Type', 'Authorization'],
    ],
    'features' => [
        'oauth' => false,
    ],
    'auth' => [
        'access_token_ttl_seconds' => 900,
        'refresh_token_ttl_seconds' => 1209600,
        'enable_refresh_rotation' => true,
    ],
    'attendance' => [
        'default_grace_minutes' => 10,
        'default_late_threshold_minutes' => 20,
    ],
];
