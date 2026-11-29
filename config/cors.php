<?php

return [
    'paths' => ['health', 'salud', 'informes/reuniones', 'roles', 'casas', 'usuarios'],
    'allowed_methods' => ['GET', 'HEAD', 'OPTIONS'],
    'allowed_origins' => array_values(array_filter([rtrim((string) env('APP_URL'), '/')])),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Accept', 'Content-Type'],
    'exposed_headers' => [],
    'max_age' => 600,
    'supports_credentials' => false,
];
