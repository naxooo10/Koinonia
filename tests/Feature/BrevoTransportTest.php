<?php

namespace Tests\Feature;

use App\Mail\CodigoAccesoMail;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

/**
 * El correo con el código de acceso puede salir por la API HTTP de Brevo,
 * necesaria en Render Free porque bloquea los puertos SMTP.
 */
class BrevoTransportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'mail.default' => 'brevo',
            'mail.mailers.brevo.key' => 'clave-de-prueba',
            'mail.from.address' => 'koinonia@example.com',
            'mail.from.name' => 'Koinonía',
        ]);
    }

    public function test_envia_el_codigo_por_la_api_de_brevo(): void
    {
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'x'], 201)]);

        Mail::to('persona@example.com')->send(new CodigoAccesoMail('123456'));

        Http::assertSent(function (Request $peticion) {
            return $peticion->url() === 'https://api.brevo.com/v3/smtp/email'
                && $peticion->hasHeader('api-key', 'clave-de-prueba')
                && $peticion['sender']['email'] === 'koinonia@example.com'
                && $peticion['to'][0]['email'] === 'persona@example.com'
                && str_contains((string) $peticion['subject'], 'código de acceso')
                && str_contains((string) ($peticion['textContent'] ?? $peticion['htmlContent'] ?? ''), '123456');
        });
    }

    public function test_un_rechazo_de_brevo_es_un_error_de_envio(): void
    {
        Http::fake(['api.brevo.com/*' => Http::response(['message' => 'no'], 401)]);

        $this->expectException(TransportException::class);

        Mail::to('persona@example.com')->send(new CodigoAccesoMail('123456'));
    }
}
