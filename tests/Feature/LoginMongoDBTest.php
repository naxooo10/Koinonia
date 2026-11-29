<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginMongoDBTest extends TestCase
{
    private ?int $idCreado = null;

    protected function tearDown(): void
    {
        try {
            if ($this->idCreado !== null) {
                DB::connection('mongodb')->table('usuarios')
                    ->where('_id', $this->idCreado)->delete();
            }
        } finally {
            parent::tearDown();
        }
    }

    private function crearUsuario(bool $activo): string
    {
        $this->idCreado = random_int(900000000, 1900000000);
        $correo = 'login.seguro.'.$this->idCreado.'@example.com';
        DB::connection('mongodb')->table('usuarios')->insert([
            '_id' => $this->idCreado,
            'nombre' => 'Prueba de login',
            'email' => $correo,
            'password' => Hash::make('Clave!Segura#2026'),
            'estado' => $activo,
            'id_rol' => 3,
            'casas_ids' => [],
        ]);

        return $correo;
    }

    public function test_el_guard_verifica_el_hash_real_y_permite_el_acceso(): void
    {
        $correo = $this->crearUsuario(true);
        $this->post('/login', ['email' => $correo, 'password' => 'Clave!Segura#2026'])
            ->assertRedirect('/panel');
        $this->assertAuthenticated('web');
        $this->assertSame($this->idCreado, (int) auth('web')->id());
    }

    public function test_una_cuenta_inactiva_no_ingresa_aunque_su_clave_sea_correcta(): void
    {
        $correo = $this->crearUsuario(false);
        $this->postJson('/login', ['email' => $correo, 'password' => 'Clave!Segura#2026'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertGuest('web');
    }
}
