<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class SolicitudAccesoMail extends Mailable
{
    public function __construct(private string $nombre, private string $correo) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Nueva solicitud de acceso a Koinonía');
    }

    public function content(): Content
    {
        return new Content(text: 'auth.correo-solicitud', with: [
            'nombre' => $this->nombre,
            'correo' => $this->correo,
            'enlace' => rtrim((string) config('app.url'), '/').'/panel/usuarios',
        ]);
    }
}
