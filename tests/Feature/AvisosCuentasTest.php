<?php

namespace Tests\Feature;

use App\Mail\CuentaAprobadaMail;
use App\Mail\SolicitudAccesoMail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Registro con aprobación: aviso por correo a los administradores, aviso a la
 * persona aprobada y contador de solicitudes en el panel.
 */
class AvisosCuentasTest extends TestCase
{
    private array $rolesCreados = [];

    private array $correos = [];

    private int $idRolAdmin;

    private array $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['etapa3.jwt' => false, 'etapa3.email_login' => false]);

        $this->idRolAdmin = $this->obtenerOCrearRol('Administrador');
        $this->obtenerOCrearRol('Participante');

        $id = random_int(700000000, 799999999);
        $this->admin = [
            '_id' => $id,
            'nombre' => 'Admin avisos',
            'email' => "admin.avisos.{$id}@example.com",
            'estado' => true,
            'id_rol' => $this->idRolAdmin,
            'casas_ids' => [],
        ];
        DB::connection('mongodb')->table('usuarios')->insert($this->admin);
        $this->correos[] = $this->admin['email'];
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

    public function test_el_registro_avisa_a_los_administradores(): void
    {
        Mail::fake();
        $correo = $this->correoNuevo();

        $this->post('/registro', $this->datosRegistro($correo))
            ->assertRedirect('/login')
            ->assertSessionHas('exito');

        Mail::assertSent(SolicitudAccesoMail::class, fn ($mail) => $mail->hasTo($this->admin['email']));
        Mail::assertNotSent(SolicitudAccesoMail::class, fn ($mail) => $mail->hasTo($correo));
    }

    public function test_si_el_correo_falla_la_cuenta_igual_se_registra(): void
    {
        config([
            'mail.default' => 'brevo',
            'mail.mailers.brevo.key' => 'clave-de-prueba',
            'mail.from.address' => 'koinonia@example.com',
        ]);
        Http::fake(['api.brevo.com/*' => Http::response(['message' => 'error'], 500)]);
        $correo = $this->correoNuevo();

        $this->post('/registro', $this->datosRegistro($correo))
            ->assertRedirect('/login')
            ->assertSessionHas('exito');

        $this->assertTrue(DB::connection('mongodb')->table('usuarios')
            ->where('email', $correo)->where('pendiente_aprobacion', true)->exists());
    }

    public function test_aprobar_una_solicitud_avisa_a_la_persona(): void
    {
        Mail::fake();
        $pendiente = $this->insertarUsuario(estado: false, pendiente: true);
        $this->actuarComoAdmin();

        $this->patch("/usuarios/{$pendiente['_id']}/activar")->assertRedirect('/panel/usuarios');

        Mail::assertSent(CuentaAprobadaMail::class, fn ($mail) => $mail->hasTo($pendiente['email']));
        $this->assertTrue(DB::connection('mongodb')->table('usuarios')
            ->where('_id', $pendiente['_id'])->where('estado', true)->exists());
    }

    public function test_reactivar_una_cuenta_que_no_estaba_pendiente_no_envia_aviso(): void
    {
        Mail::fake();
        $inactiva = $this->insertarUsuario(estado: false, pendiente: false);
        $this->actuarComoAdmin();

        $this->patch("/usuarios/{$inactiva['_id']}/activar")->assertRedirect('/panel/usuarios');

        Mail::assertNotSent(CuentaAprobadaMail::class);
    }

    public function test_el_panel_muestra_las_solicitudes_por_aprobar(): void
    {
        $this->insertarUsuario(estado: false, pendiente: true);
        $this->actuarComoAdmin();

        $this->get('/panel')->assertOk()->assertSee('Solicitudes por aprobar');
    }

    private function actuarComoAdmin(): void
    {
        $usuario = new User;
        $usuario->setRawAttributes($this->admin);
        $this->actingAs($usuario, 'web');
    }

    private function insertarUsuario(bool $estado, bool $pendiente): array
    {
        $id = random_int(800000000, 899999999);
        $usuario = [
            '_id' => $id,
            'nombre' => "Persona {$id}",
            'email' => "persona.{$id}@example.com",
            'estado' => $estado,
            'pendiente_aprobacion' => $pendiente,
            'id_rol' => $this->idRolAdmin,
            'casas_ids' => [],
        ];
        DB::connection('mongodb')->table('usuarios')->insert($usuario);
        $this->correos[] = $usuario['email'];

        return $usuario;
    }

    private function correoNuevo(): string
    {
        $correo = 'nueva.'.random_int(100000000, 999999999).'@example.com';
        $this->correos[] = $correo;

        return $correo;
    }

    private function datosRegistro(string $correo): array
    {
        return [
            'nombre' => 'Persona Nueva',
            'email' => $correo,
            'password' => 'Clave!2026#',
            'password_confirmation' => 'Clave!2026#',
        ];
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
