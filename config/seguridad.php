<?php

return [
    'exigir_https' => (bool) env('AUTH_REQUIRE_HTTPS', false),
    'proxies_confiables' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('APP_TRUSTED_PROXIES', ''))
    ))),
];
