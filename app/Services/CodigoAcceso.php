<?php

namespace App\Services;

use App\Mail\CodigoAccesoMail;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class CodigoAcceso
{
    private const SESSION_KEY = 'koinonia.desafio';

    public function solicitar(Request $request, string $correo): void
    {
        if (! RateLimiter::attempt('acceso-correo:'.hash('sha256', strtolower($correo)), 3, fn () => true, 600)) {
            throw ValidationException::withMessages([
                'email' => 'Espera unos minutos antes de volver a solicitar un código.',
            ]);
        }

        $this->desafio($request)->delete();
        $request->session()->forget(self::SESSION_KEY);

        $usuario = User::where('email', $correo)->where('estado', true)->first();
        if ($usuario === null) {
            $patron = new \MongoDB\BSON\Regex('^'.preg_quote($correo, '/').'$','i');
            $coincidencias = User::where('email', 'regex', $patron)->limit(2)->get();
            $usuario = $coincidencias->count() === 1 && $coincidencias->first()->estado ? $coincidencias->first() : null;
        }
        $id = (string) Str::uuid();
        $codigo = str_pad((string) random_int(0, 99_999_999), 8, '0', STR_PAD_LEFT);

        $this->tabla()->insert([
            'id' => $id,
            'usuario_id' => $usuario?->getAuthIdentifier(),
            'correo' => $usuario?->email ?? $correo,
            'huella' => $this->huella($id, $codigo),
            'expira_en' => time() + 600,
        ]);

        if ($usuario !== null) {
            try {
                Mail::to($correo)->send(new CodigoAccesoMail($codigo));
            } catch (TransportExceptionInterface $error) {
                $this->tabla()->where('id', $id)->delete();
                report($error);
                abort(503, 'El correo no está disponible. Vuelve a intentarlo en unos minutos.');
            }
        }

        $request->session()->put(self::SESSION_KEY, $id);
    }

    public function consumir(Request $request, string $codigo): ?User
    {
        $desafio = $this->desafio($request)
            ->where('expira_en', '>', time())
            ->where('intentos', '<', 5);

        $fila = (clone $desafio)->first();
        if ($fila === null) {
            return null;
        }

        if (! hash_equals($fila->huella, $this->huella($fila->id, $codigo))) {
            $desafio->increment('intentos');

            return null;
        }

        if ($fila->usuario_id === null || $desafio->delete() !== 1) {
            return null;
        }

        $request->session()->forget(self::SESSION_KEY);

        return User::whereKey($fila->usuario_id)
            ->where('email', $fila->correo)
            ->where('estado', true)
            ->first();
    }

    public function pendiente(Request $request): bool
    {
        return $request->session()->has(self::SESSION_KEY);
    }

    private function desafio(Request $request): Builder
    {
        return $this->tabla()->where('id', $request->session()->get(self::SESSION_KEY, ''));
    }

    private function tabla(): Builder
    {
        return DB::connection(config('database.etapa3_connection'))->table('codigos_acceso');
    }

    private function huella(string $id, string $codigo): string
    {
        return hash_hmac('sha256', $id.':'.$codigo, (string) config('app.key'));
    }
}
