<?php

use App\Http\Middleware\SeguridadWeb;
use App\Http\Middleware\NotificacionesWeb;
use App\Http\Middleware\VerificarSesionJwt;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: fn () => \Illuminate\Support\Facades\Route::get('/health', \App\Http\Controllers\HealthController::class),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SeguridadWeb::class);
        $middleware->alias([
            'sesion.jwt' => VerificarSesionJwt::class,
            'rol' => \App\Http\Middleware\VerificarRol::class,
        ]);

        $middleware->trustHosts(
            at: function (): array {
                $host = parse_url((string) config('app.url'), PHP_URL_HOST);

                return is_string($host) && $host !== '' ? ['^'.preg_quote($host, '/').'$'] : [];
            },
            subdomains: false
        );

        // AuthenticateSession guarda en cada sesión una huella de la
        // contraseña y la compara en cada petición: al cambiar la
        // contraseña, las sesiones abiertas en otros dispositivos
        // dejan de coincidir y se cierran.
        $middleware->web(append: [

            NotificacionesWeb::class,
            AuthenticateSession::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['password', 'password_confirmation', 'current_password', 'password_actual', 'codigo']);
        $exceptions->report(function (Throwable $error) {
            if (app()->isProduction()) {
                logger()->error('Error de la aplicación', [
                    'tipo' => $error::class,
                    'archivo' => basename($error->getFile()),
                    'linea' => $error->getLine(),
                ]);

                return false;
            }
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) =>
                $request->is('api/*', 'salud')
                || $request->is('informes/reuniones')
                || $request->expectsJson()
        );

        $exceptions->respond(function (
            Response $respuesta,
            Throwable $error,
            Request $request
        ): Response {
            $respuesta = app(NotificacionesWeb::class)->decorar($request, $respuesta, $error);

            return app(SeguridadWeb::class)->proteger($request, $respuesta);
        });
    })
    ->create();
