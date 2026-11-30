<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class CuentaAprobadaMail extends Mailable
{
    public function __construct(private string $nombre) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Tu cuenta de Koinonía fue aprobada');
    }

    public function content(): Content
    {
        return new Content(text: 'auth.correo-aprobada', with: [
            'nombre' => $this->nombre,
            'enlace' => rtrim((string) config('app.url'), '/').'/login',
        ]);
    }
}
