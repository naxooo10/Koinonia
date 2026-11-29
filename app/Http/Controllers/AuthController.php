<?php

namespace App\Http\Controllers;

use App\Services\CodigoAcceso;
use App\Services\SesionJwt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin(Request $request, CodigoAcceso $codigos)
    {
        return view('auth.login', ['codigoPendiente' => $codigos->pendiente($request)]);
    }

    public function solicitarCodigo(Request $request, CodigoAcceso $codigos)
    {
        abort_unless(config('etapa3.email_login'), 404);
        $datos = $request->validate(['email' => ['bail', 'required', 'string', 'email', 'max:100']]);
        $codigos->solicitar($request, $datos['email']);

        return redirect()->route('login')
            ->with('exito', 'Si la cuenta está activa, recibirás un código de acceso por correo.');
    }

    public function verificarCodigo(Request $request, CodigoAcceso $codigos, SesionJwt $sesionJwt)
    {
        abort_unless(config('etapa3.email_login'), 404);
        $datos = $request->validate(['codigo' => ['required', 'regex:/\A[0-9]{8}\z/']]);
        $usuario = $codigos->consumir($request, $datos['codigo']);

        if ($usuario === null) {
            throw ValidationException::withMessages([
                'codigo' => 'El código es incorrecto o venció. Puedes solicitar uno nuevo.',
            ]);
        }

        $sesionJwt->emitir($request, $usuario);
        Auth::guard('web')->login($usuario);
        $request->session()->regenerate(true);
        $request->session()->forget('url.intended');

        return redirect('/panel');
    }

    public function login(Request $request, SesionJwt $sesionJwt)
    {
        abort_if(config('etapa3.email_login'), 404);

        $datos = $request->validate([
            'email' => ['bail', 'required', 'string', 'email'],
            'password' => ['bail', 'required', 'string', 'max:1024'],
        ]);

        $credenciales = [
            'email' => $datos['email'],
            'password' => $datos['password'],
            'estado' => true,
        ];

        if (! Auth::guard('web')->attempt($credenciales, false)) {
            throw ValidationException::withMessages([
                'email' => 'Las credenciales no son válidas o la cuenta está inactiva.',
            ]);
        }

        try {
            if (config('etapa3.jwt')) {
                $sesionJwt->emitir($request, Auth::guard('web')->user());
            }
        } catch (\Throwable $error) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();

            throw $error;
        }

        $request->session()->regenerate(true);
        $request->session()->forget('url.intended');

        return redirect('/panel');
    }

    public function logout(Request $request, SesionJwt $sesionJwt)
    {
        try {
            $sesionJwt->revocar($request, (int) $request->user()->getAuthIdentifier());
        } finally {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect('/login');
    }

}
