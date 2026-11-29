<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;
use Throwable;

/**
 * Envía el correo con la API HTTP de Brevo (https://api.brevo.com/v3/smtp/email).
 *
 * Existe porque los servicios gratuitos de Render bloquean los puertos SMTP
 * (25, 465 y 587); una API por HTTPS (puerto 443) sí está permitida.
 * Se activa con MAIL_MAILER=brevo y BREVO_API_KEY.
 */
class BrevoTransport extends AbstractTransport
{
    public const URL = 'https://api.brevo.com/v3/smtp/email';

    public function __construct(private string $clave)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if ($this->clave === '') {
            throw new TransportException('Falta BREVO_API_KEY para enviar correos con Brevo.');
        }

        $correo = MessageConverter::toEmail($message->getOriginalMessage());
        $remitente = $correo->getFrom()[0] ?? null;

        if ($remitente === null) {
            throw new TransportException('El correo no tiene remitente (MAIL_FROM_ADDRESS).');
        }

        $datos = [
            'sender' => $this->direccion($remitente),
            'to' => array_map(fn (Address $destino) => $this->direccion($destino), $correo->getTo()),
            'subject' => (string) $correo->getSubject(),
        ];

        if ($correo->getHtmlBody() !== null) {
            $datos['htmlContent'] = (string) $correo->getHtmlBody();
        }

        if ($correo->getTextBody() !== null) {
            $datos['textContent'] = (string) $correo->getTextBody();
        }

        try {
            $respuesta = Http::withHeaders([
                'api-key' => $this->clave,
                'accept' => 'application/json',
            ])->timeout(10)->post(self::URL, $datos);
        } catch (Throwable $error) {
            throw new TransportException('No se pudo contactar a Brevo.', 0, $error);
        }

        if ($respuesta->failed()) {
            // No se incluye el cuerpo de la respuesta para no registrar datos del destinatario.
            throw new TransportException('Brevo rechazó el envío (HTTP '.$respuesta->status().').');
        }
    }

    public function __toString(): string
    {
        return 'brevo';
    }

    private function direccion(Address $direccion): array
    {
        return array_filter([
            'email' => $direccion->getAddress(),
            'name' => $direccion->getName() !== '' ? $direccion->getName() : null,
        ]);
    }
}
