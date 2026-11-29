<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Categorías de materiales en la base SQL del proyecto (MySQL / MariaDB).
 * Usa la misma conexión que el resto de las tablas de la Etapa 3:
 * config('database.etapa3_connection') ← ETAPA3_SQL_CONNECTION (por defecto "mysql").
 *
 * Ejecutar:  php artisan migrate --database=mysql
 * Revertir:  php artisan migrate:rollback --database=mysql --step=1
 *
 * Los materiales siguen en MongoDB y guardan el id de la categoría en id_categoria.
 * Entre ambos motores no existe clave foránea: el uso se comprueba en la aplicación.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::connection(config('database.etapa3_connection'))->create('categorias_materiales', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 100)->unique();
            $table->string('descripcion', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection(config('database.etapa3_connection'))->dropIfExists('categorias_materiales');
    }
};
