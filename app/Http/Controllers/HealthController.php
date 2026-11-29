<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $sql = $this->ping(fn () => DB::connection(config('database.etapa3_connection'))->selectOne('SELECT 1'));
        $mongo = $this->ping(fn () => DB::connection('mongodb')->getMongoClient()
            ->selectDatabase(config('database.connections.mongodb.database'))
            ->command(['ping' => 1])->toArray());

        $inicio = storage_path('framework/instance-start');
        if (! is_file($inicio)) {
            // En desarrollo se mide desde la primera observación de la instancia.
            $archivo = @fopen($inicio, 'x');
            if ($archivo !== false) {
                fclose($archivo);
            }
        }
        $marca = is_file($inicio) ? filemtime($inicio) : time();
        $ok = $sql && $mongo;

        return response()->json([
            'status' => $ok ? 'ok' : 'degraded',
            'uptime_seconds' => max(0, time() - $marca),
            'databases' => ['sql' => $sql ? 'up' : 'down', 'mongodb' => $mongo ? 'up' : 'down'],
        ], $ok ? 200 : 503, ['Cache-Control' => 'no-store']);
    }

    private function ping(callable $consulta): bool
    {
        try {
            $consulta();
            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
