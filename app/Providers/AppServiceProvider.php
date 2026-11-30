<?php

namespace App\Providers;

use App\Mail\BrevoTransport;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $proxies = config('seguridad.proxies_confiables');

        // "*" confía en el proxy que entrega la petición (p. ej. el balanceador de Render,
        // que es la única entrada pública del servicio y no publica sus IP).
        TrustProxies::at($proxies === ['*'] ? '*' : $proxies);
        TrustProxies::withHeaders(Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_FOR);

        Mail::extend('brevo', fn (array $config) => new BrevoTransport((string) ($config['key'] ?? '')));
    }
}
