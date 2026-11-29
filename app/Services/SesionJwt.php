<?php

namespace App\Services;

use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;
use UnexpectedValueException;

class SesionJwt
{
    private const SESSION_KEY = 'koinonia.jwt';

    public function emitir(Request $request, User $usuario): void
    {
        if (! config('etapa3.jwt')) {
            return;
        }

        $usuarioId = (int) $usuario->getAuthIdentifier();
        $ahora = time();
        $id = (string) Str::uuid();
        $expira = $ahora + (60 * (int) config('session.lifetime'));
        $token = JWT::encode([
            'iss' => config('app.url'),
            'aud' => 'koinonia-web',
            'sub' => (string) $usuarioId,
            'jti' => $id,
            'version' => (string) ($usuario->version_acceso ?? ''),
            'iat' => $ahora,
            'exp' => $expira,
        ], $this->clave(), 'HS256');

        $sql = DB::connection(config('database.etapa3_connection'));
        $sql->transaction(function () use ($sql, $usuarioId, $id, $expira): void {
            $sql->table('identidades_acceso')->insertOrIgnore(['usuario_id' => $usuarioId]);
            $habilitada = $sql->table('identidades_acceso')->where('usuario_id', $usuarioId)
                ->lockForUpdate()->value('habilitada');
            abort_unless($habilitada, 403, 'Esta cuenta tiene el acceso suspendido.');
            $sql->table('sesiones_jwt')->insert([
                'id' => $id,
                'usuario_id' => $usuarioId,
                'expira_en' => $expira,
            ]);
        });

        $request->session()->put(self::SESSION_KEY, $token);
    }

    public function verificar(Request $request, User $usuario): bool
    {
        $claims = $this->claims($request);

        $usuarioId = (int) $usuario->getAuthIdentifier();

        return $claims !== null
            && ($claims->version ?? null) === (string) ($usuario->version_acceso ?? '')
            && $claims->sub === (string) $usuarioId
            && DB::connection(config('database.etapa3_connection'))->table('sesiones_jwt')
                ->join('identidades_acceso', 'identidades_acceso.usuario_id', '=', 'sesiones_jwt.usuario_id')
                ->where('identidades_acceso.habilitada', true)
                ->where('sesiones_jwt.id', $claims->jti)
                ->where('sesiones_jwt.usuario_id', $usuarioId)
                ->where('expira_en', '>', time())
                ->exists();
    }

    public function revocar(Request $request, int $usuarioId): void
    {
        if (! config('etapa3.jwt')) {
            return;
        }

        $claims = $this->claims($request);
        if ($claims?->sub === (string) $usuarioId) {
            DB::connection(config('database.etapa3_connection'))->table('sesiones_jwt')
                ->where('id', $claims->jti)
                ->where('usuario_id', $usuarioId)
                ->delete();
        }
    }

    private function claims(Request $request): ?object
    {
        $token = $request->session()->get(self::SESSION_KEY);
        if (! is_string($token)) {
            return null;
        }

        $clave = $this->clave();

        try {
            $claims = JWT::decode($token, new Key($clave, 'HS256'));
        } catch (UnexpectedValueException) {
            return null;
        }

        if (($claims->iss ?? null) !== config('app.url')
            || ($claims->aud ?? null) !== 'koinonia-web'
            || ! is_string($claims->sub ?? null)
            || ! is_string($claims->jti ?? null)
            || ! Str::isUuid($claims->jti)
            || ! is_int($claims->exp ?? null)
        ) {
            return null;
        }

        return $claims;
    }

    private function clave(): string
    {
        $claveHex = config('etapa3.jwt_key');

        if (! is_string($claveHex) || strlen($claveHex) !== 64 || ! ctype_xdigit($claveHex)) {
            throw new LogicException('Configura KOINONIA_JWT_KEY con 32 bytes aleatorios en hexadecimal.');
        }

        if (! in_array(config('session.driver'), ['database', 'file', 'redis', 'array'], true)) {
            throw new LogicException('El JWT requiere una sesión del lado del servidor.');
        }

        return hex2bin($claveHex);
    }
}
