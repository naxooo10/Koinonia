<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection(config('database.etapa3_connection'))->create('identidades_acceso', function (Blueprint $table) {
            $table->unsignedBigInteger('usuario_id')->primary();
            $table->boolean('habilitada')->default(true);
        });
    }

    public function down(): void
    {
        Schema::connection(config('database.etapa3_connection'))->dropIfExists('identidades_acceso');
    }
};
