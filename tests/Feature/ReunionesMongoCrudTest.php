<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * CRUD de reuniones en MongoDB (colección reuniones) hecho por un líder,
 * con casos de error: validación y reunión inexistente.
 */
class ReunionesMongoCrudTest extends TestCase
{
    private array $rolesCreados = [];

    private int $idLider;

    private int $idCasa;

    private int $idIntegrante;

    protected function setUp(): void
    {
        parent::setUp();

        config(['etapa3.jwt' => false]);
        $mongo = DB::connection('mongodb');

        $idRolLider = $this->obtenerOCrearRol('Líder');
        $idRolParticipante = $this->obtenerOCrearRol('Participante');

        $this->idLider = random_int(200000000, 399999999);
        $this->idIntegrante = random_int(400000000, 599999999);
        $this->idCasa = random_int(600000000, 799999999);

        $lider = [
            '_id' => $this->idLider,
            'nombre' => 'Líder CRUD',
            'email' => "lider.{$this->idLider}@example.com",
            'estado' => true,
            'id_rol' => $idRolLider,
            'casas_ids' => [],
        ];
        $mongo->table('usuarios')->insert($lider);
        $mongo->table('usuarios')->insert([
            '_id' => $this->idIntegrante,
            'nombre' => 'Integrante CRUD',
            'email' => "integrante.{$this->idIntegrante}@example.com",
            'estado' => true,
            'id_rol' => $idRolParticipante,
            'casas_ids' => [$this->idCasa],
        ]);
        $mongo->table('casas_iglesia')->insert([
            '_id' => $this->idCasa,
            'nombre_casa' => "Casa CRUD {$this->idCasa}",
            'direccion' => 'Dirección ficticia 123',
            'estado' => true,
            'id_lider_responsable' => $this->idLider,
        ]);

        $usuario = new User;
        $usuario->setRawAttributes($lider);
        $this->actingAs($usuario, 'web');
    }

    protected function tearDown(): void
    {
        try {
            $mongo = DB::connection('mongodb');
            $mongo->table('reuniones')->where('id_casa', $this->idCasa)->delete();
            $mongo->table('casas_iglesia')->where('_id', $this->idCasa)->delete();
            $mongo->table('usuarios')->whereIn('_id', [$this->idLider, $this->idIntegrante])->delete();

            if ($this->rolesCreados !== []) {
                $mongo->table('roles')->whereIn('_id', $this->rolesCreados)->delete();
            }
        } finally {
            parent::tearDown();
        }
    }

    public function test_crear_leer_actualizar_y_eliminar_una_reunion_en_mongodb(): void
    {
        // Crear
        $id = (int) $this->postJson('/reuniones', $this->datos('Tema CRUD Mongo', 'presente'))
            ->assertCreated()
            ->json('id_reunion');

        $this->assertSame('Tema CRUD Mongo', $this->reunion($id)->tema);

        // Leer
        $this->get('/reuniones')->assertOk()->assertSee('Tema CRUD Mongo');
        $this->get("/reuniones/{$id}/editar")->assertOk()->assertSee('Tema CRUD Mongo');

        // Actualizar
        $cambios = $this->datos('Tema CRUD actualizado', 'ausente');
        unset($cambios['id_casa']);

        $this->patchJson("/reuniones/{$id}", $cambios)->assertOk();

        $reunion = $this->reunion($id);
        $this->assertSame('Tema CRUD actualizado', $reunion->tema);
        $this->assertSame('ausente', ((array) collect($reunion->asistencia)->first())['estado']);

        // Casos de error
        $this->postJson('/reuniones', array_merge($this->datos('x', 'presente'), ['tema' => '']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tema');
        $this->patchJson('/reuniones/999999999999', $cambios)->assertNotFound();

        // Eliminar
        $this->deleteJson("/reuniones/{$id}")->assertOk()->assertJsonPath('id_reunion', $id);
        $this->assertFalse(DB::connection('mongodb')->table('reuniones')->where('_id', $id)->exists());
        $this->deleteJson("/reuniones/{$id}")->assertNotFound();
    }

    private function datos(string $tema, string $estado): array
    {
        return [
            'id_casa' => $this->idCasa,
            'fecha' => '2026-11-26',
            'tema' => $tema,
            'asistencia' => [
                ['usuario_id' => $this->idIntegrante, 'estado' => $estado],
            ],
        ];
    }

    private function reunion(int $id): object
    {
        $reunion = DB::connection('mongodb')->table('reuniones')->where('_id', $id)->first();
        $this->assertNotNull($reunion);

        return $reunion;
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
