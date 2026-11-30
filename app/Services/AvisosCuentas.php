<?php

namespace App\Services;

use App\Mail\SolicitudAccesoMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Aviso por correo a la administración cuando alguien solicita una cuenta.
 * Un fallo al enviar nunca impide el registro: solo se reporta.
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
}
