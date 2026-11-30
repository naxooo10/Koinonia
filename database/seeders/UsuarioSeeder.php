<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        $correo = mb_strtolower(trim((string) config('app.seed_admin_email')));
        if (! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Configura SEED_ADMIN_EMAIL con un buzón del administrador.');
        }

        $db = DB::connection('mongodb');
        $rol = $db->table('roles')->where('nombre_rol', 'Administrador')->first();
        if ($rol === null) {
            throw new RuntimeException('Inicializa primero los roles.');
        }

        $usuario = $db->table('usuarios')->where('email', $correo)->first();
        if ($usuario !== null) {
            if (! $usuario->estado || (int) $usuario->id_rol !== (int) $rol->id) {
                throw new RuntimeException('El correo ya pertenece a otra cuenta o está inactivo. Revisa sus permisos desde Usuarios.');
            }

            $nueva = config('app.seed_password');
            if (config('app.seed_reset_password') && is_string($nueva) && mb_strlen($nueva) >= 8 && strlen($nueva) <= 72) {
                $db->table('usuarios')->where('_id', $usuario->id)->update(['password' => Hash::make($nueva)]);
            }

            return;
        }

        $clave = config('etapa3.email_login') ? bin2hex(random_bytes(32)) : config('app.seed_password');
        if (! is_string($clave) || mb_strlen($clave) < 8 || strlen($clave) > 72) {
            throw new RuntimeException('Para el acceso local configura SEED_PASSWORD con una contraseña propia de al menos 8 caracteres.');
        }

        $db->table('usuarios')->insert([
            '_id' => 1 + (int) $db->table('usuarios')->max('_id'),
            'nombre' => 'Administración', 'email' => $correo, 'password' => Hash::make($clave),
            'estado' => true, 'id_rol' => (int) $rol->id, 'casas_ids' => [],
        ]);
    }
}
