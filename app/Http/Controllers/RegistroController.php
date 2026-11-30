<?php

namespace App\Http\Controllers;

use App\Support\ReglasContrasena;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use MongoDB\Collection;
use MongoDB\Operation\FindOneAndUpdate;
use Throwable;

class RegistroController extends Controller
{
    public function show()
    {
        return view('auth.registro', ['ayudaContrasena' => ReglasContrasena::AYUDA]);
    }

    public function store(Request $request)
    {
        $normalizados = [];

        if (is_string($request->input('nombre'))) {
            $normalizados['nombre'] = preg_replace(
                '/\s+/u',
                ' ',
                trim($request->input('nombre'))
            );
        }

        $request->merge($normalizados);

        $datos = $request->validate([
            'nombre' => [
                'bail',
                'required',
                'string',
                'min:2',
                'max:100',
                'not_regex:/[<>\p{Cc}]/u',
            ],
            'email' => ['bail', 'required', 'string', 'email:rfc', 'max:100'],
            'password' => config('etapa3.email_login')
                ? ['prohibited']
                : ['required', ...ReglasContrasena::reglas(), 'confirmed'],
            'id_rol' => ['prohibited'],
            'rol' => ['prohibited'],
            'role' => ['prohibited'],
            'estado' => ['prohibited'],
            'casas_ids' => ['prohibited'],
            '_id' => ['prohibited'],
        ], [
            'nombre.not_regex' => 'Escribe tu nombre sin etiquetas ni caracteres de control.',
            'nombre.min' => 'Escribe un nombre de al menos 2 caracteres.',
            'email.email' => 'Escribe un correo electrónico válido.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación de la contraseña no coincide.',
            '*.prohibited' => 'El registro público no permite elegir permisos, estado ni Casas.',
        ]);

        $usuarios = DB::connection('mongodb')->table('usuarios');

        if ($usuarios->where('email', $datos['email'])->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Este correo ya está registrado.',
            ]);
        }

        $rol = DB::connection('mongodb')
            ->table('roles')
            ->where('nombre_rol', 'Participante')
            ->first();

        abort_if($rol === null, 503, 'El registro no está disponible. Contacta con la administración.');

        $idRol = (int) ($rol->id ?? $rol->_id ?? 0);

        abort_if($idRol < 1, 503, 'No se pudo configurar el rol de participante.');

        try {
            DB::connection('mongodb')->table('usuarios')->insert([
                '_id' => $this->siguienteIdUsuario(),
                'nombre' => $datos['nombre'],
                'email' => $datos['email'],
                'password' => Hash::make($datos['password'] ?? bin2hex(random_bytes(32))),
                'estado' => false,
                'pendiente_aprobacion' => true,
                'id_rol' => $idRol,
                'casas_ids' => [],
            ]);
        } catch (Throwable $error) {
            for ($causa = $error; $causa !== null; $causa = $causa->getPrevious()) {
                if ((int) $causa->getCode() === 11000) {
                    throw ValidationException::withMessages([
                        'email' => 'El correo ya está registrado. Si el problema continúa, contacta con la administración.',
                    ]);
                }
            }

            throw $error;
        }

        app(\App\Services\AvisosCuentas::class)->solicitudNueva($datos['nombre'], $datos['email']);

        return redirect('/login')->with(
            'exito',
            'Tu cuenta se creó correctamente como Participante. Podrás entrar cuando la administración apruebe tu cuenta.'
        );
    }

    private function siguienteIdUsuario(): int
    {
        $maximoActual = (int) (
            DB::connection('mongodb')->table('usuarios')->max('_id') ?? 0
        );

        return DB::connection('mongodb')
            ->table('contadores')
            ->raw(function (Collection $coleccion) use ($maximoActual) {
                $coleccion->updateOne(
                    ['_id' => 'usuarios'],
                    ['$max' => ['secuencia' => $maximoActual]],
                    ['upsert' => true]
                );

                $contador = $coleccion->findOneAndUpdate(
                    ['_id' => 'usuarios'],
                    ['$inc' => ['secuencia' => 1]],
                    ['returnDocument' => FindOneAndUpdate::RETURN_DOCUMENT_AFTER]
                );

                return (int) $contador['secuencia'];
            });
    }
}
