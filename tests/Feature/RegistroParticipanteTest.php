<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

class RegistroParticipanteTest extends TestCase
{
    private function datos(array $cambios = []): array
    {
        return array_replace([
            'nombre' => 'María José O\'Connor',
            'email' => 'nueva.persona@example.com',
            'password' => 'Clave!2026#',
            'password_confirmation' => 'Clave!2026#',
        ], $cambios);
    }

    private function prepararBase(bool $duplicado = false, bool $sinRol = false): object
    {
        $conexion = Mockery::mock();
        $usuarios = Mockery::mock();
        $roles = Mockery::mock();
        $contadores = Mockery::mock();

        DB::shouldReceive('connection')->with('mongodb')->andReturn($conexion);
        $conexion->shouldReceive('table')->with('usuarios')->andReturn($usuarios);
        $conexion->shouldReceive('table')->with('roles')->andReturn($roles);
        $conexion->shouldReceive('table')->with('contadores')->andReturn($contadores);
        $usuarios->shouldReceive('where')->with('email', 'nueva.persona@example.com')->andReturnSelf();
        $usuarios->shouldReceive('exists')->once()->andReturn($duplicado);
        $roles->shouldReceive('where')->with('nombre_rol', 'Participante')->andReturnSelf();
        $roles->shouldReceive('first')->andReturn($sinRol ? null : (object) ['id' => 37, 'nombre_rol' => 'Participante']);
        $usuarios->shouldReceive('max')->with('_id')->andReturn(100);
        $contadores->shouldReceive('raw')->andReturn(101);

        return $usuarios;
    }

    public function test_el_formulario_publico_no_ofrece_selector_de_rol(): void
    {
        $this->get('/registro')->assertOk()->assertSee('Crear cuenta')
            ->assertSee('Participante')->assertDontSee('name="id_rol"', false);
    }

    public function test_el_login_tiene_enlace_para_crear_cuenta(): void
    {
        $this->get('/login')->assertOk()->assertSee('Crear cuenta');
    }

    public function test_crea_un_participante_con_hash_sin_casas_y_correo_normalizado(): void
    {
        $usuarios = $this->prepararBase();
        $usuarios->shouldReceive('insert')->once()->with(Mockery::on(function (array $usuario): bool {
            return $usuario['_id'] === 101
                && $usuario['id_rol'] === 37
                && $usuario['estado'] === false
                && $usuario['pendiente_aprobacion'] === true
                && $usuario['casas_ids'] === []
                && $usuario['email'] === 'nueva.persona@example.com'
                && $usuario['nombre'] === 'María José O\'Connor'
                && Hash::check('Clave!2026#', $usuario['password']);
        }))->andReturn(true);

        $this->post('/registro', $this->datos(['email' => ' NUEVA.PERSONA@EXAMPLE.COM ']))
            ->assertRedirect('/login')->assertSessionHas('exito');
        $this->assertGuest('web');
    }

    public function test_rechaza_la_inyeccion_de_rol_estado_casas_e_identificador(): void
    {
        DB::shouldReceive('connection')->never();
        $this->postJson('/registro', $this->datos([
            'id_rol' => 1,
            'rol' => 'Administrador',
            'role' => 'Administrador',
            'estado' => false,
            'casas_ids' => [1],
            '_id' => 1,
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'id_rol', 'rol', 'role', 'estado', 'casas_ids', '_id',
        ]);
    }

    public function test_rechaza_operadores_mongodb_en_lugar_de_cadenas(): void
    {
        DB::shouldReceive('connection')->never();
        $this->postJson('/registro', $this->datos([
            'email' => ['$ne' => null],
            'password' => ['$ne' => null],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_rechaza_etiquetas_html_en_el_nombre(): void
    {
        DB::shouldReceive('connection')->never();
        $this->postJson('/registro', $this->datos(['nombre' => '<script>alert(1)</script>']))
            ->assertUnprocessable()->assertJsonValidationErrors(['nombre']);
    }

    public function test_rechaza_confirmacion_distinta(): void
    {
        DB::shouldReceive('connection')->never();
        $this->postJson('/registro', $this->datos(['password_confirmation' => 'Distinta!2026']))
            ->assertUnprocessable()->assertJsonValidationErrors(['password']);
    }

    public function test_rechaza_contrasena_corta_y_correo_invalido(): void
    {
        DB::shouldReceive('connection')->never();
        $this->postJson('/registro', $this->datos([
            'email' => 'esto-no-es-un-correo',
            'password' => 'abc',
            'password_confirmation' => 'abc',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_rechaza_contrasenas_que_superan_72_bytes(): void
    {
        DB::shouldReceive('connection')->never();
        $clave = str_repeat('á', 37);
        $this->postJson('/registro', $this->datos([
            'password' => $clave,
            'password_confirmation' => $clave,
        ]))->assertUnprocessable()->assertJsonValidationErrors(['password']);
    }

    public function test_rechaza_correos_duplicados(): void
    {
        $usuarios = $this->prepararBase(duplicado: true);
        $usuarios->shouldNotReceive('insert');
        $this->postJson('/registro', $this->datos())->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_falla_sin_crear_usuario_si_falta_el_rol_participante(): void
    {
        $usuarios = $this->prepararBase(sinRol: true);
        $usuarios->shouldNotReceive('insert');
        $this->postJson('/registro', $this->datos())->assertStatus(503);
    }

    public function test_un_duplicado_detectado_al_insertar_se_muestra_como_validacion(): void
    {
        $usuarios = $this->prepararBase();
        $usuarios->shouldReceive('insert')->once()
            ->andThrow(new \RuntimeException('Duplicate key', 11000));
        $this->postJson('/registro', $this->datos())->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_una_persona_autenticada_no_accede_al_registro_publico(): void
    {
        $usuario = new User();
        $usuario->setRawAttributes(['_id' => 999991, 'nombre' => 'Prueba', 'estado' => true, 'id_rol' => 3]);
        $this->actingAs($usuario, 'web')->get('/registro')->assertRedirect();
        $this->actingAs($usuario, 'web')->post('/registro', $this->datos())->assertRedirect();
    }
}
