<?php

namespace App\Services;

use App\Mail\CuentaAprobadaMail;
use App\Mail\SolicitudAccesoMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Avisos por correo del flujo de registro con aprobación.
 * Un fallo al enviar nunca impide registrar ni aprobar una cuenta: solo se reporta.
 */
class AvisosCuentas
{
    /** Avisa a cada administrador activo que hay una solicitud nueva. */
    public function solicitudNueva(string $nombre, string $correo): void
    {
        try {
            $db = DB::connection('mongodb');

            $idsRolAdmin = $db->table('roles')
                ->where('nombre_rol', 'Administrador')
                ->get()
                ->map(fn ($rol) => (int) ($rol->id ?? $rol->_id ?? 0))
                ->filter()
                ->values()
                ->all();

            if ($idsRolAdmin === []) {
                return;
            }

            $destinatarios = $db->table('usuarios')
                ->whereIn('id_rol', $idsRolAdmin)
                ->where('estado', true)
                ->get()
                ->pluck('email')
                ->filter(fn ($email) => is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL))
                ->unique()
                ->values();

            foreach ($destinatarios as $destinatario) {
                Mail::to($destinatario)->send(new SolicitudAccesoMail($nombre, $correo));
            }
        } catch (Throwable $error) {
            report($error);
        }
    }

    /** Avisa a la persona que su cuenta fue aprobada y ya puede entrar. */
    public function cuentaAprobada(string $nombre, string $correo): void
    {
        try {
            if (filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                Mail::to($correo)->send(new CuentaAprobadaMail($nombre));
            }
        } catch (Throwable $error) {
            report($error);
        }
    }
}
