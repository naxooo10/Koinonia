<?php

return [
    'jwt' => env('APP_ENV', 'production') === 'production' || env('ETAPA3_JWT', false),
    'jwt_key' => env('KOINONIA_JWT_KEY'),
    // Acceso con código por correo. Por defecto activo en producción; ETAPA3_EMAIL_LOGIN=false
    // vuelve al acceso con correo y contraseña.
    'email_login' => (bool) env('ETAPA3_EMAIL_LOGIN', env('APP_ENV', 'production') === 'production'),
    'materials_disk' => env('MATERIALES_DISCO', env('APP_ENV', 'production') === 'production' ? 'r2' : 'local'),
];
