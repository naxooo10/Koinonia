<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ObservabilidadTest extends TestCase
{
    public function test_health_comprueba_ambas_bases_sin_sesion(): void
    {
        if (env('KOINONIA_TEST_MYSQL') === '1') {
            config(['database.connections.mysql.database' => 'koinonia_testing']);
        } else {
            config(['database.etapa3_connection' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        }

        $this->getJson('/health')->assertOk()->assertJsonPath('databases.sql', 'up')
            ->assertJsonPath('databases.mongodb', 'up')->assertJsonStructure(['uptime_seconds']);

        config(['database.etapa3_connection' => 'conexion_ausente']);
        $this->getJson('/health')->assertStatus(503)->assertJsonPath('databases.sql', 'down')
            ->assertJsonPath('databases.mongodb', 'up')->assertDontSee('conexion_ausente');

        config(['database.etapa3_connection' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.mongodb.dsn' => 'mongodb://127.0.0.1:1/?serverSelectionTimeoutMS=100']);
        DB::purge('mongodb');
        $this->getJson('/health')->assertStatus(503)->assertJsonPath('databases.sql', 'up')
            ->assertJsonPath('databases.mongodb', 'down')->assertDontSee('mongodb://');
    }

    public function test_incidencias_requieren_sesion(): void
    {
        $this->postJson('/incidencias', ['detalle' => 'Problema con una reunión'])->assertUnauthorized();
    }
}
