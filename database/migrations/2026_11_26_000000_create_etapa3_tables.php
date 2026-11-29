<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection(config('database.etapa3_connection'));

        $schema->create('sesiones_jwt', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('usuario_id');
            $table->unsignedBigInteger('expira_en')->index();
        });

        $schema->create('codigos_acceso', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->string('correo', 100);
            $table->char('huella', 64);
            $table->unsignedTinyInteger('intentos')->default(0);
            $table->unsignedBigInteger('expira_en')->index();
        });

        $schema->create('koinonia_sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        $schema->create('koinonia_cache', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration')->index();
        });

        $schema->create('koinonia_cache_locks', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->string('owner');
            $table->integer('expiration')->index();
        });
    }

    public function down(): void
    {
        $schema = Schema::connection(config('database.etapa3_connection'));

        $schema->dropIfExists('koinonia_cache_locks');
        $schema->dropIfExists('koinonia_cache');
        $schema->dropIfExists('koinonia_sessions');
        $schema->dropIfExists('codigos_acceso');
        $schema->dropIfExists('sesiones_jwt');
    }
};
