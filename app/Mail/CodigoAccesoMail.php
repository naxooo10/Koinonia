<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class CodigoAccesoMail extends Mailable
{
    public function __construct(private string $codigo) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Tu código de acceso a Koinonía');
    }

    public function content(): Content
    {
        return new Content(text: 'auth.correo-codigo', with: ['codigo' => $this->codigo]);
    }
}
