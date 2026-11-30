<?php

namespace Tests\Feature;

use Database\Seeders\UsuarioSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Acceso con correo y contraseña (ETAPA3_EMAIL_LOGIN=false): el registro sigue
 * esperando aprobación, y el administrador inicial puede recibir una contraseña.
 */
class LoginConContrasenaTest extends TestCase
{
    private array $correos = [];

    private array $rolesCreados = [];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'etapa3.jwt' => false,
            'etapa3.email_login' => false,
        ]);
    }

    protected function tearDown(): void
    {
        try {
            $mongo = DB::connection('mongodb');
            $mongo->table('usuarios')->whereIn('email', $this->correos)->delete();

            if ($this->rolesCreados !== []) {
                $mongo->table('roles')->whereIn('_id', $this->rolesCreados)->delete();
            }
        } finally {
            parent::tearDown();
        }
    }

    public function test_con_contrasena_la_cuenta_registrada_espera_aprobacion_y_luego_entra(): void
    {
        Mail::fake();
        $this->obtenerOCrearRol('Participante');
        $correo = 'registro.'.random_int(100000000, 999999999).'@example.com';
        $this->correos[] = $correo;

        $this->post('/registro', [
            'nombre' => 'Persona Demo',
            'email' => $correo,
            'password' => 'Clave!2026#',
            'password_confirmation' => 'Clave!2026#',
        ])->assertRedirect('/login')->assertSessionHas('exito');

        $usuario = DB::connection('mongodb')->table('usuarios')->where('email', $correo)->first();
        $this->assertFalse((bool) $usuario->estado);
        $this->assertTrue((bool) $usuario->pendiente_aprobacion);

        // Pendiente: no puede entrar.
        $this->post('/login', ['email' => $correo, 'password' => 'Clave!2026#'])->assertSessionHasErrors('email');
        $this->assertGuest('web');

        // Aprobada: entra con su contraseña.
        DB::connection('mongodb')->table('usuarios')->where('email', $correo)
            ->update(['estado' => true, 'pendiente_aprobacion' => false]);
        $this->post('/login', ['email' => $correo, 'password' => 'Clave!2026#'])->assertRedirect('/panel');
        $this->assertAuthenticated('web');
    }

    public function test_el_seeder_puede_reiniciar_la_contrasena_del_administrador(): void
    {
        $idRolAdmin = $this->obtenerOCrearRol('Administrador');
        $correo = 'admin.reset.'.random_int(100000000, 999999999).'@example.com';
        $this->correos[] = $correo;

        DB::connection('mongodb')->table('usuarios')->insert([
            '_id' => random_int(900000000, 999999999),
            'nombre' => 'Administración',
            'email' => $correo,
            'password' => Hash::make(bin2hex(random_bytes(16))),
            'estado' => true,
            'id_rol' => $idRolAdmin,
            'casas_ids' => [],
        ]);

        config([
            'app.seed_admin_email' => $correo,
            'app.seed_password' => 'NuevaClave!2026',
            'app.seed_reset_password' => true,
        ]);

        $this->seed(UsuarioSeeder::class);

        $usuario = DB::connection('mongodb')->table('usuarios')->where('email', $correo)->first();
        $this->assertTrue(Hash::check('NuevaClave!2026', $usuario->password));

        // Sin la marca de reinicio, el seeder no toca una cuenta existente.
        config(['app.seed_password' => 'OtraClave!2026', 'app.seed_reset_password' => false]);
        $this->seed(UsuarioSeeder::class);

        $usuario = DB::connection('mongodb')->table('usuarios')->where('email', $correo)->first();
        $this->assertTrue(Hash::check('NuevaClave!2026', $usuario->password));
    }

    private function obtenerOCrearRol(string $nombre): int
    {
        $rol = DB::connection('mongodb')->table('roles')->where('nombre_rol', $nombre)->first();

        if ($rol !== null) {
            return (int) $rol->id;
        }

        $id = random_int(100000000, 199999999);
        DB::connection('mongodb')->table('roles')->insert(['_id' => $id, 'nombre_rol' => $nombre]);
        $this->rolesCreados[] = $id;

        return $id;
    }
}
