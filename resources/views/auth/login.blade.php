<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión | Koinonía</title>
    <link rel="stylesheet" href="{{ asset('css/koinonia-panel.css') }}?v=4">
    <link rel="stylesheet" href="{{ asset('css/koinonia-interior.css') }}?v=2">
    <script src="{{ asset('js/koinonia-interior.js') }}?v=1" defer></script>
</head>
<body class="login-pagina">
    @include('components.iconos')
    <main class="login-layout">
        <section class="login-visual" aria-hidden="true"></section>
        <section class="login-form-card" aria-label="Acceso a Koinonía">
            <img class="login-logo" src="{{ asset('images/koinonia/logo-koinonia.png') }}" alt="Koinonía" width="2076" height="758">
<h1>Iniciar sesión</h1>
        <p>{{ config('etapa3.email_login') ? 'Ingresa con un código enviado a tu correo.' : 'Ingresa a Koinonía con tu cuenta.' }}</p>

        @if ($errors->any())
            <div id="errores-login" class="errores" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (config('etapa3.email_login'))
            @if ($codigoPendiente)
                <form method="POST" action="/login/verificar">
                    @csrf
                    <div class="campo">
                        <label for="codigo">Código de 8 dígitos</label>
                        <input id="codigo" name="codigo" type="text" inputmode="numeric"
                            autocomplete="one-time-code" maxlength="8" pattern="[0-9]{8}" required>
                    </div>
                    <button type="submit">Verificar código</button>
                </form>
            @endif
            <form method="POST" action="/login/codigo">
                @csrf
                <div class="campo">
                    <label for="correo-codigo">Correo</label>
                    <input id="correo-codigo" name="email" type="email" autocomplete="email"
                        value="{{ \App\Support\CamposFormulario::texto('email') }}" maxlength="100" required>
                </div>
                <button type="submit">{{ $codigoPendiente ? 'Solicitar otro código' : 'Enviar código' }}</button>
            </form>
        @else
        <form method="POST" action="/login">
            @csrf

            <div class="campo">
                <label for="email">Correo</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    autocomplete="username"
                    value="{{ \App\Support\CamposFormulario::texto('email') }}"
                    @if ($errors->has('email'))
                        aria-invalid="true"
                        aria-describedby="errores-login"
                    @endif
                    required
                >
            </div>

            <div class="campo">
                <label for="password">Contraseña</label>
                <div class="login-clave">
<input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="current-password"
                    @if ($errors->has('password'))
                        aria-invalid="true"
                        aria-describedby="errores-login"
                    @endif
                    required
                >
<button type="button" data-toggle-password="password" aria-controls="password" aria-pressed="false">Mostrar</button>
</div>
            </div>

            <button type="submit">Iniciar sesión</button>
        </form>
        @endif
            <p class="login-alterno">¿No tienes cuenta? <a href="/registro">Crear cuenta</a></p>
        </section>
    </main>
</body>
</html>
