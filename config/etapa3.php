<?php

return [
    'jwt' => env('APP_ENV', 'production') === 'production' || env('ETAPA3_JWT', false),
    'jwt_key' => env('KOINONIA_JWT_KEY'),
    'email_login' => env('APP_ENV', 'production') === 'production' || env('ETAPA3_EMAIL_LOGIN', false),
    'materials_disk' => env('MATERIALES_DISCO', env('APP_ENV', 'production') === 'production' ? 'r2' : 'local'),
];
