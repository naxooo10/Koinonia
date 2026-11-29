<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class VerificarEtapa3 extends Command
{
    protected $signature = 'koinonia:verificar-produccion';

    protected $description = 'Verifica los ajustes de producción y comprueba las conexiones a SQL, MongoDB y R2';

    public function handle(): int
    {
        $url = parse_url((string) config('app.url'));
        $host = is_array($url) ? ($url['host'] ?? '') : '';
        $jwt = config('etapa3.jwt_key');

        if (! app()->isProduction() || config('app.debug') || blank(config('app.key'))
            || ($url['scheme'] ?? null) !== 'https' || ! str_contains($host, '.')
            || filter_var($host, FILTER_VALIDATE_IP)
            || ! is_string($jwt) || strlen($jwt) !== 64 || ! ctype_xdigit($jwt)
            || config('database.etapa3_connection') !== 'mysql'
            || config('etapa3.materials_disk') !== 'r2'
            || ! filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL)
            || blank(config('mail.mailers.smtp.host')) || blank(config('mail.mailers.smtp.username'))
            || blank(config('mail.mailers.smtp.password'))
        ) {
            $this->error('Revisa los ajustes de .env.production.example y ejecuta php artisan config:clear.');

            return self::FAILURE;
        }

        $paso = 'MySQL';
        try {
            $sql = DB::connection(config('database.etapa3_connection'));
            $tls = $sql->selectOne("SHOW SESSION STATUS LIKE 'Ssl_cipher'");
            if (empty($tls->Value)) {
                $this->error('Configura TLS para proteger la conexión con MySQL.');

                return self::FAILURE;
            }
            foreach (['identidades_acceso', 'sesiones_jwt', 'codigos_acceso', 'koinonia_sessions', 'koinonia_cache', 'koinonia_cache_locks'] as $tabla) {
                $sql->table($tabla)->exists();
            }
            $this->info('MySQL conectado. Tablas de acceso, sesiones y caché disponibles.');

            $paso = 'MongoDB';
            if (! DB::connection('mongodb')->table('roles')->where('nombre_rol', 'Administrador')->exists()) {
                $this->error('MongoDB conectado. Falta el rol Administrador.');

                return self::FAILURE;
            }
            $this->info('MongoDB conectado. Rol Administrador disponible.');

            $paso = 'R2';
            $r2 = Storage::disk('r2');
            $ruta = 'verificacion/'.Str::uuid().'.txt';
            $contenido = (string) Str::uuid();
            $r2->put($ruta, $contenido);
            try {
                if ($r2->get($ruta) !== $contenido) {
                    $this->error('R2 devolvió un contenido distinto al esperado.');

                    return self::FAILURE;
                }

                $r2->temporaryUrl($ruta, now()->addMinute());
            } finally {
                $r2->delete($ruta);
            }
            $this->info('R2 permite escribir, leer, firmar una URL y eliminar.');
        } catch (Throwable $error) {
            report($error);
            $this->error("Falló la comprobación de {$paso}. Revisa la configuración de ese servicio.");

            return self::FAILURE;
        }

        $this->line('Para verificar SMTP, solicita un código desde el sitio y revisa el buzón.');

        return self::SUCCESS;
    }
}
