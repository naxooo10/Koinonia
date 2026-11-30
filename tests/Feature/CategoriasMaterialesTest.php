<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/**
 * Categorías de materiales: CRUD SQL (API y formularios), permisos,
 * duplicados, bloqueo de categorías en uso y compatibilidad con materiales
 * antiguos guardados en MongoDB con la categoría como texto.
 *
 * Con KOINONIA_TEST_MYSQL=1 la tabla se prueba en MySQL (base koinonia_testing
 * en 127.0.0.1). Sin esa variable se usa SQLite en memoria.
 */
class CategoriasMaterialesTest extends TestCase
{
    private string $sql = 'sqlite';

    private int $rolAdmin;

    private int $rolParticipante;

    private int $idAdmin;

    private array $materialesCreados = [];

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
            'database.connections.sqlite.database' => ':memory:',
            'database.etapa3_connection' => $this->sql,
            'etapa3.jwt' => false,
            'etapa3.materials_disk' => 'local',
        ]);

        $this->artisan('migrate', ['--database' => $this->sql, '--force' => true])->assertSuccessful();
        DB::connection($this->sql)->beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::connection($this->sql)->rollBack());

        $base = random_int(100000000, 899999999);
        $this->rolAdmin = $base;
        $this->rolParticipante = $base + 1;
        $this->idAdmin = $base + 2;

        $roles = DB::connection('mongodb')->table('roles');
        $roles->insert(['_id' => $this->rolAdmin, 'nombre_rol' => 'Administrador']);
        $roles->insert(['_id' => $this->rolParticipante, 'nombre_rol' => 'Participante']);
    }

    protected function tearDown(): void
    {
        try {
            $mongo = DB::connection('mongodb');
            $mongo->table('materiales_estudio')->whereIn('_id', $this->materialesCreados)->delete();
            $mongo->table('materiales_estudio')->where('id_admin', $this->idAdmin)->delete();
            $mongo->table('roles')->whereIn('_id', [$this->rolAdmin, $this->rolParticipante])->delete();
        } finally {
            parent::tearDown();
        }
    }

    public function test_las_cuatro_operaciones_del_crud_en_sql(): void
    {
        $this->actuarComo($this->rolAdmin);

        // Crear
        $id = $this->postJson('/api/categorias-materiales', [
            'nombre' => '  Formación   bíblica ',
            'descripcion' => 'Estudios para grupos pequeños',
        ])->assertCreated()
            ->assertHeader('Location')
            ->assertJsonPath('fuente', 'sql')
            ->assertJsonPath('data.nombre', 'Formación bíblica')
            ->json('data.id');

        $this->assertDatabaseHas('categorias_materiales', ['id' => $id, 'nombre' => 'Formación bíblica'], $this->sql);

        // Leer: listado y detalle
        $this->getJson('/api/categorias-materiales')->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $id);
        $this->getJson("/api/categorias-materiales/{$id}")->assertOk()
            ->assertJsonPath('data.descripcion', 'Estudios para grupos pequeños')
            ->assertJsonPath('data.materiales_asociados', 0);

        // Actualizar (PATCH parcial)
        $this->patchJson("/api/categorias-materiales/{$id}", ['descripcion' => 'Nueva descripción'])
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Formación bíblica')
            ->assertJsonPath('data.descripcion', 'Nueva descripción');
        $this->assertDatabaseHas('categorias_materiales', ['id' => $id, 'descripcion' => 'Nueva descripción'], $this->sql);

        // Eliminar
        $this->deleteJson("/api/categorias-materiales/{$id}")->assertNoContent();
        $this->assertDatabaseMissing('categorias_materiales', ['id' => $id], $this->sql);

        // 404 sobre una categoría inexistente
        $this->getJson("/api/categorias-materiales/{$id}")->assertNotFound();
        $this->patchJson("/api/categorias-materiales/{$id}", ['nombre' => 'Otra'])->assertNotFound();
        $this->deleteJson("/api/categorias-materiales/{$id}")->assertNotFound();
    }

    public function test_sin_sesion_responde_401_y_sin_rol_administrador_403(): void
    {
        $this->getJson('/api/categorias-materiales')->assertUnauthorized();
        $this->postJson('/api/categorias-materiales', ['nombre' => 'Sin sesión'])->assertUnauthorized();

        $this->actuarComo($this->rolParticipante);
        $this->getJson('/api/categorias-materiales')->assertForbidden();
        $this->postJson('/api/categorias-materiales', ['nombre' => 'Sin permiso'])->assertForbidden();
        $this->get('/materiales/categorias')->assertForbidden();

        $this->assertDatabaseCount('categorias_materiales', 0, $this->sql);
    }

    public function test_valida_campos_y_rechaza_nombres_duplicados(): void
    {
        $this->actuarComo($this->rolAdmin);
        $existente = $this->crearCategoria('Juventud');
        $otra = $this->crearCategoria('Matrimonios');

        $this->postJson('/api/categorias-materiales', [])
            ->assertUnprocessable()->assertJsonValidationErrors('nombre');
        $this->postJson('/api/categorias-materiales', ['nombre' => str_repeat('a', 101)])
            ->assertUnprocessable()->assertJsonValidationErrors('nombre');
        $this->postJson('/api/categorias-materiales', ['nombre' => 'Válida', 'descripcion' => str_repeat('a', 501)])
            ->assertUnprocessable()->assertJsonValidationErrors('descripcion');

        // Duplicados sin distinguir mayúsculas, al crear y al renombrar
        $this->postJson('/api/categorias-materiales', ['nombre' => 'juventud'])
            ->assertUnprocessable()->assertJsonValidationErrors('nombre');
        $this->patchJson("/api/categorias-materiales/{$otra}", ['nombre' => 'JUVENTUD'])
            ->assertUnprocessable()->assertJsonValidationErrors('nombre');

        // Guardar el mismo nombre de la propia categoría no cuenta como duplicado
        $this->patchJson("/api/categorias-materiales/{$existente}", ['nombre' => 'Juventud'])->assertOk();

        $this->assertDatabaseCount('categorias_materiales', 2, $this->sql);
    }

    public function test_no_elimina_una_categoria_en_uso(): void
    {
        $this->actuarComo($this->rolAdmin);
        $id = $this->crearCategoria('Discipulado');
        $this->crearMaterialMongo(['categoria' => 'Discipulado', 'id_categoria' => $id]);

        $this->getJson("/api/categorias-materiales/{$id}")->assertJsonPath('data.materiales_asociados', 1);

        $this->deleteJson("/api/categorias-materiales/{$id}")
            ->assertStatus(409)
            ->assertJsonPath('materiales_asociados', 1);
        $this->assertDatabaseHas('categorias_materiales', ['id' => $id], $this->sql);

        $this->delete("/materiales/categorias/{$id}")
            ->assertRedirect('/materiales/categorias')
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categorias_materiales', ['id' => $id], $this->sql);
    }

    public function test_la_interfaz_gestiona_categorias_con_formularios(): void
    {
        $this->actuarComo($this->rolAdmin);

        $this->get('/materiales/categorias')->assertOk()->assertSee('Nueva categoría');

        $this->post('/materiales/categorias', ['nombre' => 'Oración'])
            ->assertRedirect('/materiales/categorias')
            ->assertSessionHas('exito');
        $id = (int) DB::connection($this->sql)->table('categorias_materiales')
            ->where('nombre', 'Oración')->value('id');
        $this->assertGreaterThan(0, $id);

        $this->post('/materiales/categorias', ['nombre' => 'oración'])->assertSessionHasErrors('nombre');

        $this->patch("/materiales/categorias/{$id}", ['nombre' => 'Oración y ayuno', 'descripcion' => ''])
            ->assertRedirect('/materiales/categorias');
        $this->assertDatabaseHas('categorias_materiales', [
            'id' => $id, 'nombre' => 'Oración y ayuno', 'descripcion' => null,
        ], $this->sql);

        $this->get('/materiales/categorias')->assertSee('Oración y ayuno');

        $this->delete("/materiales/categorias/{$id}")->assertRedirect('/materiales/categorias');
        $this->assertDatabaseMissing('categorias_materiales', ['id' => $id], $this->sql);
    }

    public function test_los_materiales_nuevos_guardan_el_id_y_muestran_el_nombre_actual(): void
    {
        Storage::fake('local');
        $this->actuarComo($this->rolAdmin);
        $id = $this->crearCategoria('Liderazgo');
        $titulo = 'Guía de líderes '.$this->idAdmin;

        $this->get('/materiales/crear')->assertOk()->assertSee('Liderazgo');

        $this->post('/materiales', [
            'titulo' => $titulo,
            'id_categoria' => $id,
            'archivo' => UploadedFile::fake()->create('guia.pdf', 10, 'application/pdf'),
        ])->assertRedirect('/materiales');

        $material = DB::connection('mongodb')->table('materiales_estudio')->where('titulo', $titulo)->first();
        $this->assertSame($id, (int) $material->id_categoria);
        $this->assertSame('Liderazgo', $material->categoria);

        // Al renombrar en SQL, la app muestra el nombre nuevo y no reescribe MongoDB.
        $this->patchJson("/api/categorias-materiales/{$id}", ['nombre' => 'Liderazgo cristiano'])->assertOk();
        $this->get('/materiales')->assertOk()->assertSee('Liderazgo cristiano');
        $this->get('/materiales?categoria='.rawurlencode('Liderazgo cristiano'))->assertOk()->assertSee($titulo);

        $guardado = DB::connection('mongodb')->table('materiales_estudio')->where('_id', $material->id)->first();
        $this->assertSame('Liderazgo', $guardado->categoria);

        // Categoría inexistente o ausente
        $this->post('/materiales', [
            'titulo' => 'Categoría inexistente',
            'id_categoria' => 999999,
            'archivo' => UploadedFile::fake()->create('otra.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('id_categoria');
        $this->post('/materiales', [
            'titulo' => 'Sin categoría',
            'archivo' => UploadedFile::fake()->create('otra.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('id_categoria');
    }

    public function test_los_materiales_antiguos_se_ven_filtran_descargan_y_editan(): void
    {
        Storage::fake('local');
        $this->actuarComo($this->rolAdmin);

        $antiguo = $this->crearMaterialMongo(['titulo' => 'Material antiguo de texto', 'categoria' => 'Historia']);
        Storage::disk('local')->put('materiales_estudio/prueba'.$antiguo.'.pdf', 'contenido');
        $mismoNombre = $this->crearMaterialMongo(['titulo' => 'Antiguo con nombre compartido', 'categoria' => 'Familia']);
        $idFamilia = $this->crearCategoria('Familia');

        // El listado muestra los antiguos y el filtro ofrece categorías SQL y textos antiguos.
        $this->get('/materiales')->assertOk()
            ->assertSee('Material antiguo de texto')
            ->assertSee('Historia')
            ->assertSee('Familia');

        $this->get('/materiales?categoria=Historia')->assertOk()
            ->assertSee('Material antiguo de texto')
            ->assertDontSee('Antiguo con nombre compartido');

        // Filtrar por una categoría SQL incluye los antiguos con el mismo texto.
        $this->get('/materiales?categoria=Familia')->assertOk()
            ->assertSee('Antiguo con nombre compartido')
            ->assertDontSee('Material antiguo de texto');

        $this->get("/materiales/{$antiguo}/descargar")->assertOk();

        // Editar sin elegir categoría conserva el texto anterior sin tocar el esquema.
        $this->get("/materiales/{$antiguo}/editar")->assertOk()
            ->assertSee('Conservar la categoría anterior: Historia');
        $this->patch("/materiales/{$antiguo}", ['titulo' => 'Material antiguo editado', 'id_categoria' => ''])
            ->assertRedirect('/materiales');

        $editado = DB::connection('mongodb')->table('materiales_estudio')->where('_id', $antiguo)->first();
        $this->assertSame('Material antiguo editado', $editado->titulo);
        $this->assertSame('Historia', $editado->categoria);
        $this->assertFalse(isset($editado->id_categoria));

        // Al elegir una categoría el material queda enlazado y ya exige una.
        $this->patch("/materiales/{$mismoNombre}", ['titulo' => 'Ahora enlazado', 'id_categoria' => $idFamilia])
            ->assertRedirect('/materiales');
        $enlazado = DB::connection('mongodb')->table('materiales_estudio')->where('_id', $mismoNombre)->first();
        $this->assertSame($idFamilia, (int) $enlazado->id_categoria);

        $this->patch("/materiales/{$mismoNombre}", ['titulo' => 'Ahora enlazado', 'id_categoria' => ''])
            ->assertSessionHasErrors('id_categoria');
        $this->deleteJson("/api/categorias-materiales/{$idFamilia}")->assertStatus(409);
    }

    private function actuarComo(int $rol): void
    {
        $usuario = new User;
        $usuario->setRawAttributes([
            '_id' => $this->idAdmin,
            'nombre' => 'Persona de prueba',
            'estado' => true,
            'id_rol' => $rol,
        ]);

        $this->actingAs($usuario);
    }

    private function crearCategoria(string $nombre): int
    {
        return (int) DB::connection($this->sql)->table('categorias_materiales')->insertGetId([
            'nombre' => $nombre,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function crearMaterialMongo(array $datos): int
    {
        $id = random_int(900000000, 999999999);

        DB::connection('mongodb')->table('materiales_estudio')->insert(array_merge([
            '_id' => $id,
            'titulo' => "Material {$id}",
            'url_archivo' => 'materiales_estudio/prueba'.$id.'.pdf',
            'disco_archivo' => 'local',
            'id_admin' => 1,
        ], $datos));

        $this->materialesCreados[] = $id;

        return $id;
    }
}
