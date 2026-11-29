<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicacionTest extends TestCase
{
    public function test_las_rutas_de_ejercicios_se_retiraron(): void
    {
        foreach (['/panel/consultas', '/etapa1/consultas/1', '/etapa1/sql'] as $ruta) {
            $this->get($ruta)->assertNotFound();
        }
        $this->post('/etapa1/sql/ejecutar')->assertNotFound();
    }

    public function test_el_formulario_publico_en_modo_correo_no_pide_clave(): void
    {
        config(['etapa3.email_login' => true]);
        $this->get('/registro')->assertOk()->assertSee('Participante')->assertDontSee('name="password"', false);
    }

    public function test_una_sesion_sin_jwt_no_puede_leer_recursos_protegidos(): void
    {
        config(['etapa3.jwt' => true]);
        $usuario = new User;
        $usuario->setRawAttributes(['_id' => 95601, 'estado' => true]);
        $this->actingAs($usuario)->getJson('/usuarios')->assertUnauthorized();
        $this->assertGuest();
    }

    public function test_el_administrador_ve_las_acciones_antes_de_los_indicadores(): void
    {
        $roles = DB::connection('mongodb')->table('roles');
        $id = 95602;
        $roles->insert(['_id' => $id, 'nombre_rol' => 'Administrador']);
        try {
            $usuario = new User;
            $usuario->setRawAttributes(['_id' => 95603, 'nombre' => 'Prueba', 'id_rol' => $id, 'estado' => true]);
            $this->actingAs($usuario)->get('/panel')->assertOk()
                ->assertSeeInOrder(['Gestión rápida', 'Resumen general', 'Reuniones recientes'])
                ->assertDontSee('Ejercicios MongoDB');
            $this->get('/incidencias')->assertOk()->assertSee('Problemas reportados');
            $this->get('/usuarios/incorrecto/editar')->assertNotFound();
        } finally {
            $roles->where('_id', $id)->delete();
        }
    }
}
