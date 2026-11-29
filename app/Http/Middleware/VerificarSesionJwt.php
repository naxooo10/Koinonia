<?php

namespace App\Http\Middleware;

use App\Services\SesionJwt;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerificarSesionJwt
{
    public function __construct(private SesionJwt $sesionJwt) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('etapa3.jwt') || $this->sesionJwt->verificar($request, $request->user())) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Tu sesión venció. Inicia sesión nuevamente.'], 401);
        }

        return redirect('/login')->with('error', 'Tu sesión venció. Inicia sesión nuevamente.');
    }
}
