<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

class LoginSeguroTest extends TestCase
{
    private function simularVisitante(): object
    {
        $guard = Mockery::mock();
        $guard->shouldReceive('check')->andReturn(false);
        $guard->shouldReceive('user')->andReturn(null);
        Auth::shouldReceive('guard')->andReturn($guard);
        Auth::shouldReceive('userResolver')->andReturn(fn () => null);

        return $guard;
    }

    public function test_el_login_no_se_cachea_y_tiene_cabeceras_de_seguridad(): void
    {
        $respuesta = $this->get('/login')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY');
        $this->assertStringContainsString('no-store', $respuesta->headers->get('Cache-Control'));
        $this->assertStringContainsString("form-action 'self'", $respuesta->headers->get('Content-Security-Policy'));
    }

    public function test_rechaza_arrays_y_operadores_sin_intentar_autenticar(): void
    {
        $this->simularVisitante()->shouldNotReceive('attempt');
        $this->postJson('/login', [
            'email' => ['$ne' => null],
            'password' => ['$ne' => null],
        ])->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_rechaza_correo_invalido_y_contrasena_excesiva(): void
    {
        $this->simularVisitante()->shouldNotReceive('attempt');
        $this->postJson('/login', [
            'email' => 'correo-invalido',
            'password' => str_repeat('x', 1025),
        ])->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_normaliza_correo_permite_simbolos_y_solo_busca_cuentas_activas(): void
    {
        $clave = '  Clave!#2026  ';
        $this->simularVisitante()->shouldReceive('attempt')->once()->with([
            'email' => 'persona@example.com',
            'password' => $clave,
            'estado' => true,
        ], false)->andReturn(true);

        $this->withSession(['url.intended' => 'https://externo.example/'])
            ->post('/login', ['email' => ' PERSONA@EXAMPLE.COM ', 'password' => $clave])
            ->assertRedirect('/panel')->assertSessionMissing('url.intended');
    }

    public function test_el_login_renueva_identificador_y_token_de_sesion(): void
    {
        $this->simularVisitante()->shouldReceive('attempt')->once()->andReturn(true);
        $this->withSession(['_token' => 'token-anterior']);
        $sesionAnterior = $this->app['session']->driver()->getId();

        $this->post('/login', ['email' => 'persona@example.com', 'password' => 'Clave!2026'])
            ->assertRedirect('/panel');

        $this->assertNotSame($sesionAnterior, $this->app['session']->driver()->getId());
        $this->assertNotSame('token-anterior', $this->app['session']->token());
    }

    public function test_un_error_html_no_guarda_la_contrasena_en_old_input(): void
    {
        $clave = 'NoDebeAparecer!2026';
        $this->simularVisitante()->shouldReceive('attempt')->once()->andReturn(false);
        $respuesta = $this->from('/login')->post('/login', [
            'email' => 'persona@example.com',
            'password' => $clave,
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->assertArrayNotHasKey('password', $this->app['session']->get('_old_input', []));
        $respuesta->assertDontSee($clave, false);
        $this->get('/login')->assertOk()->assertDontSee($clave, false);
    }

    public function test_un_error_json_es_generico_y_no_expone_la_clave(): void
    {
        $clave = 'NoDebeAparecer!2026';
        $this->simularVisitante()->shouldReceive('attempt')->once()->andReturn(false);
        $this->postJson('/login', ['email' => 'persona@example.com', 'password' => $clave])
            ->assertUnprocessable()->assertJsonValidationErrors('email')
            ->assertDontSee($clave, false)->assertJsonMissingPath('trace');
    }

    public function test_el_sexto_envio_del_login_se_bloquea(): void
    {
        $this->simularVisitante()->shouldReceive('attempt')->times(5)->andReturn(false);
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/login', [
                'email' => 'persona@example.com', 'password' => 'Clave!2026',
            ])->assertUnprocessable();
        }
        $respuesta = $this->postJson('/login', [
            'email' => 'persona@example.com', 'password' => 'Clave!2026',
        ])->assertStatus(429);
        $this->assertTrue($respuesta->headers->has('Retry-After'));
    }

    public function test_csrf_rechaza_un_post_sin_token_fuera_del_modo_de_pruebas(): void
    {
        $this->app->instance('env', 'local');
        $this->post('/login', [
            'email' => 'persona@example.com', 'password' => 'Clave!2026',
        ])->assertStatus(419);
    }

    public function test_el_formulario_escapa_el_correo_y_tolera_old_input_invalido(): void
    {
        $this->withSession(['_old_input' => ['email' => ['incorrecto']]])
            ->get('/login')->assertOk();
        $this->withSession(['_old_input' => ['email' => '"><script>alert(1)</script>']])
            ->get('/login')->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_el_modelo_no_serializa_password_ni_remember_token(): void
    {
        $usuario = new User;
        $usuario->setRawAttributes([
            '_id' => 999991,
            'password' => Hash::make('Clave!2026'),
            'remember_token' => 'secreto',
        ]);
        $this->assertArrayNotHasKey('password', $usuario->toArray());
        $this->assertArrayNotHasKey('remember_token', $usuario->toArray());
    }

    public function test_en_produccion_un_post_http_se_rechaza_antes_de_autenticar(): void
    {
        $this->app->instance('env', 'production');
        $this->postJson('http://localhost/login', [
            'email' => 'persona@example.com', 'password' => 'Clave!2026',
        ])->assertStatus(400)->assertDontSee('Clave!2026', false);
    }

    public function test_un_proxy_no_confiable_no_puede_fingir_https(): void
    {
        $this->app->instance('env', 'production');
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.20'])
            ->withHeader('X-Forwarded-Proto', 'https')
            ->postJson('http://localhost/login', [
                'email' => 'persona@example.com', 'password' => 'Clave!2026',
            ])->assertStatus(400);
    }

    public function test_en_produccion_get_http_redirige_solo_al_host_configurado(): void
    {
        $this->app->instance('env', 'production');
        config(['app.url' => 'https://koinonia.example']);
        $this->get('http://otro.example/login')->assertBadRequest();
        $this->get('http://koinonia.example/login')->assertRedirect('https://koinonia.example/login');
    }

    public function test_produccion_sin_url_https_valida_no_redirige_a_http(): void
    {
        $this->app->instance('env', 'production');
        config(['app.url' => 'http://localhost']);
        $this->get('http://localhost/login')->assertStatus(503);
    }

    public function test_https_de_produccion_activa_cookies_seguras_y_hsts(): void
    {
        $this->app->instance('env', 'production');
        $respuesta = $this->get('https://localhost/login')->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        $cookie = collect($respuesta->headers->getCookies())->first(
            fn ($cookie) => $cookie->getName() === config('session.cookie')
        );
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isSecure());
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
    }

    public function test_el_debug_se_desactiva_en_el_login(): void
    {
        config(['app.debug' => true]);
        $this->get('/login')->assertOk();
        $this->assertFalse(config('app.debug'));
    }

    public function test_un_proxy_configurado_si_puede_indicar_https(): void
    {
        $this->app->instance('env', 'production');
        config(['seguridad.proxies_confiables' => ['203.0.113.20']]);
        $this->app->getProvider(AppServiceProvider::class)->boot();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.20'])
            ->withHeader('X-Forwarded-Proto', 'https')
            ->get('http://localhost/login')->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_cerrar_sesion_elimina_datos_y_renueva_csrf(): void
    {
        $usuario = new User;
        $usuario->setRawAttributes(['_id' => 999991, 'nombre' => 'Prueba', 'estado' => true, 'id_rol' => 3]);
        $this->actingAs($usuario, 'web')
            ->withSession(['_token' => 'anterior', 'dato_privado' => 'dato'])
            ->post('/logout')->assertRedirect('/login')
            ->assertSessionMissing('dato_privado');
        $this->assertGuest('web');
        $this->assertNotSame('anterior', $this->app['session']->token());
    }

    public function test_un_error_inesperado_no_expone_trazas_en_el_login(): void
    {
        config(['app.debug' => true]);
        $this->simularVisitante()->shouldReceive('attempt')->once()
            ->andThrow(new \RuntimeException('detalle-interno-sensible'));
        $respuesta = $this->postJson('/login', [
            'email' => 'persona@example.com', 'password' => 'Clave!2026',
        ])->assertStatus(500)->assertDontSee('detalle-interno-sensible', false)
            ->assertDontSee('Clave!2026', false)->assertJsonMissingPath('trace');
        $this->assertStringContainsString('no-store', $respuesta->headers->get('Cache-Control'));
    }
}
