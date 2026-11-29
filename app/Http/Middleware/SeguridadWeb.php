<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SeguridadWeb
{
    public function handle(Request $request, Closure $next): Response
    {
        $soloHttps = app()->environment('production')
            || (bool) config('seguridad.exigir_https', false);

        if (app()->environment('production') || $request->is('login', 'registro')) {
            config(['app.debug' => false]);
        }

        config([
            'session.http_only' => true,
            'session.same_site' => 'lax',
        ]);

        if ($soloHttps || $request->isSecure()) {
            config(['session.secure' => true]);
        }

        if ($request->isMethod('POST') || $request->isMethod('PATCH')) {
            $email = $request->input('email');
            if (is_string($email)) {
                $request->merge(['email' => mb_strtolower(trim($email))]);
            }
        }

        try {
            if ($soloHttps && ! $request->isSecure() && ! $request->is('health', 'salud')) {
                if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
                    $base = (string) config('app.url');
                    $partes = parse_url($base);

                    if (
                        is_array($partes)
                        && ($partes['scheme'] ?? '') === 'https'
                        && ! empty($partes['host'])
                        && ! isset($partes['user'])
                        && ! isset($partes['pass'])
                    ) {
                        return $this->proteger(
                            $request,
                            redirect()->away(rtrim($base, '/').$request->getRequestUri(), 302)
                        );
                    }

                    return $this->proteger($request, response()->json([
                        'message' => 'El acceso seguro no está configurado. Contacta con la administración.',
                    ], 503));
                }

                return $this->proteger($request, response()->json([
                    'message' => 'Se requiere una conexión HTTPS. Abre la dirección segura y vuelve a intentarlo.',
                ], 400));
            }

            return $this->proteger($request, $next($request));
        } finally {
            if ($request->is('login', 'registro')) {
                foreach (['password', 'password_confirmation', 'current_password'] as $campo) {
                    $request->request->remove($campo);
                    $request->query->remove($campo);

                    if ($request->isJson()) {
                        $request->json()->remove($campo);
                    }
                }
            }
        }
    }

    public function proteger(Request $request, Response $respuesta): Response
    {
        $respuesta->headers->set('X-Content-Type-Options', 'nosniff');
        $respuesta->headers->set('X-Frame-Options', 'DENY');
        $respuesta->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $respuesta->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $respuesta->headers->set(
            'Content-Security-Policy',
            "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; base-uri 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'"
        );
        $respuesta->headers->set('Cache-Control', 'no-store, private, max-age=0, must-revalidate');
        $respuesta->headers->set('Pragma', 'no-cache');
        $respuesta->headers->set('Expires', '0');

        if (
            $request->isSecure()
            && (app()->environment('production') || config('seguridad.exigir_https', false))
        ) {
            $respuesta->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $respuesta;
    }
}
