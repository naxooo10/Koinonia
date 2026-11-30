<?php

namespace Tests\Feature;

use App\Mail\CodigoAccesoMail;
use App\Models\User;
use App\Services\SesionJwt;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class Etapa3Test extends TestCase
{
    private string $sql = 'sqlite';

    protected function setUp(): void
    {
        parent::setUp();

        if (env('KOINONIA_TEST_MYSQL') === '1') {
            if (config('database.connections.mysql.host') !== '127.0.0.1') {
                throw new RuntimeException('La prueba MySQL requiere un servidor local dedicado.');
            }

            $this->sql = 'mysql';
            config([
                'database.connections.mysql.database' => 'koinonia_testing',
                'database.connections.mysql.url' => null,
                'database.connections.mysql.unix_socket' => '',
            ]);
        }

        config([
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'database.connections.sqlite.database' => ':memory:',
            'database.etapa3_connection' => $this->sql,
            'etapa3.jwt_key' => bin2hex(random_bytes(32)),
            'etapa3.jwt' => true,
            'etapa3.email_login' => true,
        ]);

        $this->artisan('migrate', ['--database' => $this->sql, '--force' => true])->assertSuccessful();
        DB::connection($this->sql)->beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::connection($this->sql)->rollBack());
    }

    public function test_jwt_requires_an_active_sql_record_bound_to_the_user(): void
    {
        $request = Request::create('/panel');
        $request->setLaravelSession(new Store('test', new ArraySessionHandler(120)));
        $jwt = app(SesionJwt::class);

        $usuario = new User;
        $usuario->setRawAttributes(['_id' => 1234]);
        $otro = new User;
        $otro->setRawAttributes(['_id' => 5678]);
        $jwt->emitir($request, $usuario);
        $this->assertTrue($jwt->verificar($request, $usuario));
        $this->assertFalse($jwt->verificar($request, $otro));

        DB::connection($this->sql)->table('identidades_acceso')->where('usuario_id', 1234)->update(['habilitada' => false]);
        $this->assertFalse($jwt->verificar($request, $usuario));
        DB::connection($this->sql)->table('identidades_acceso')->where('usuario_id', 1234)->update(['habilitada' => true]);

        $valido = $request->session()->get('koinonia.jwt');
        $request->session()->put('koinonia.jwt', $valido.'alterado');
        $this->assertFalse($jwt->verificar($request, $usuario));

        $request->session()->put('koinonia.jwt', $valido);
        $jwt->revocar($request, 1234);
        $this->assertDatabaseCount('sesiones_jwt', 0, $this->sql);
        $this->assertFalse($jwt->verificar($request, $usuario));
    }

    public function test_email_login_disables_the_password_login_endpoint(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('name="password"', false);
        $this->post('/login', ['password' => 'clave-de-prueba'])->assertNotFound()
            ->assertDontSee('clave-de-prueba');
    }

    public function test_email_code_opens_a_sql_backed_session_and_can_only_be_used_once(): void
    {
        $usuarios = DB::connection('mongodb')->table('usuarios');
        $roles = DB::connection('mongodb')->table('roles');
        $usuarioId = 93201;
        $rolId = 93202;
        $correo = 'etapa3-prueba@example.com';

        $usuarios->where('_id', $usuarioId)->delete();
        $roles->where('_id', $rolId)->delete();
        $roles->insert(['_id' => $rolId, 'nombre_rol' => 'Participante']);
        $usuarios->insert([
            '_id' => $usuarioId,
            'nombre' => 'Cuenta de prueba',
            'email' => $correo,
            'estado' => true,
            'id_rol' => $rolId,
            'password' => Hash::make('clave-de-prueba'),
            'casas_ids' => [],
        ]);

        try {
            Mail::fake();
            $this->post('/login/codigo', ['email' => $correo])->assertRedirect('/login');

            $codigo = null;
            Mail::assertSent(CodigoAccesoMail::class, function (CodigoAccesoMail $mail) use ($correo, &$codigo): bool {
                $codigo = $mail->content()->with['codigo'];

                return $mail->hasTo($correo);
            });

            $this->post('/login/verificar', ['codigo' => $codigo])->assertRedirect('/panel');
            $this->assertAuthenticated();
            $this->assertDatabaseHas('sesiones_jwt', ['usuario_id' => $usuarioId], $this->sql);
            $this->assertDatabaseCount('codigos_acceso', 0, $this->sql);

            $token = session()->get('koinonia.jwt');
            $this->assertIsString($token);
            $this->get('/materiales')->assertOk()->assertDontSee($token)
                ->assertDontSee('Subir material');
            $this->post('/incidencias', ['detalle' => 'Fallo de prueba al consultar una reunión'])
                ->assertRedirect('/perfil')->assertSessionHas('exito');
            $this->assertTrue(DB::connection('mongodb')->table('incidencias')
                ->where('usuario_id', $usuarioId)->where('estado', 'abierta')->exists());
            $this->get('/materiales/crear')->assertForbidden();

            $this->post('/logout')->assertRedirect('/login');
            $this->assertDatabaseCount('sesiones_jwt', 0, $this->sql);
            $this->post('/login/verificar', ['codigo' => $codigo])->assertSessionHasErrors('codigo');
            $this->assertGuest();
        } finally {
            DB::connection('mongodb')->table('incidencias')->where('usuario_id', $usuarioId)->delete();
            $usuarios->where('_id', $usuarioId)->delete();
            $roles->where('_id', $rolId)->delete();
        }
    }

    public function test_materiales_store_cloud_metadata_and_support_replacement_and_deletion(): void
    {
        config(['etapa3.materials_disk' => 'r2']);
        $archivos = Storage::fake('r2');
        $archivos->buildTemporaryUrlsUsing(fn ($ruta) => 'https://r2.example.com/'.$ruta.'?firma=prueba');

        $mongo = DB::connection('mongodb');
        $roles = $mongo->table('roles');
        $materiales = $mongo->table('materiales_estudio');
        $rolId = 93203;
        $titulo = 'Material Etapa 3';
        $roles->where('_id', $rolId)->delete();
        $roles->insert(['_id' => $rolId, 'nombre_rol' => 'Administrador']);

        $usuario = new User;
        $usuario->setRawAttributes([
            '_id' => 93204,
            'nombre' => 'Administrador de prueba',
            'estado' => true,
            'id_rol' => $rolId,
            'password' => Hash::make('clave-de-prueba'),
        ]);
        $this->actingAs($usuario);

        $request = Request::create('/panel');
        $request->setLaravelSession(session()->driver());
        app(SesionJwt::class)->emitir($request, $usuario);

        $idCategoria = DB::connection($this->sql)->table('categorias_materiales')->insertGetId([
            'nombre' => 'Guías', 'created_at' => now(), 'updated_at' => now(),
        ]);

        try {
            $archivo = UploadedFile::fake()->create('guia.pdf', 20, 'application/pdf');
            $this->post('/materiales', [
                'titulo' => $titulo,
                'id_categoria' => $idCategoria,
                'archivo' => $archivo,
            ])->assertRedirect('/materiales');
            $material = $materiales->where('titulo', $titulo)->first();
            $this->assertSame('r2', $material->disco_archivo);
            $this->assertSame($idCategoria, (int) $material->id_categoria);
            $this->assertSame('Guías', $material->categoria);
            $archivos->assertExists($material->url_archivo);
            $this->get('/materiales/'.$material->id.'/descargar')->assertRedirect(
                'https://r2.example.com/'.$material->url_archivo.'?firma=prueba'
            );

            $this->patch('/materiales/'.$material->id, [
                'titulo' => $titulo,
                'id_categoria' => $idCategoria,
                'archivo' => UploadedFile::fake()->create('guia-nueva.pdf', 22, 'application/pdf'),
            ])->assertRedirect('/materiales');

            $actualizado = $materiales->where('_id', $material->id)->first();
            $archivos->assertMissing($material->url_archivo);
            $archivos->assertExists($actualizado->url_archivo);

            $this->delete('/materiales/'.$material->id)->assertRedirect('/materiales');
            $archivos->assertMissing($actualizado->url_archivo);
            $this->assertFalse($materiales->where('_id', $material->id)->exists());
        } finally {
            $materiales->where('titulo', $titulo)->delete();
            $roles->where('_id', $rolId)->delete();
        }
    }
}
