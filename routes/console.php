<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

if (config('etapa3.jwt') || config('etapa3.email_login')) {
    Schedule::call(function (): void {
        $conexion = DB::connection(config('database.etapa3_connection'));
        $conexion->table('codigos_acceso')->where('expira_en', '<=', time())->delete();
        $conexion->table('sesiones_jwt')->where('expira_en', '<=', time())->delete();
    })->daily();
}
