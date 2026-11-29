<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Crear cuenta | Koinonía</title>
    <link rel="stylesheet" href="{{ asset('css/koinonia-panel.css') }}?v=4">
    <link rel="stylesheet" href="{{ asset('css/koinonia-interior.css') }}?v=2">
    <script src="{{ asset('js/koinonia-interior.js') }}?v=1" defer></script>
</head>
<body class="login-pagina">
    @include('components.iconos')
    <main class="login-layout">
        <section class="login-visual" aria-hidden="true"></section>
        <section class="login-form-card" aria-label="Crear cuenta en Koinonía">
            <img class="login-logo" src="{{ asset('images/koinonia/logo-koinonia.png') }}" alt="Koinonía" width="2076" height="758">
            <h1>Crear cuenta</h1>
            <p>Tu cuenta será de Participante. Podrás entrar cuando la administración la apruebe.</p>

            @if ($errors->any())
                <div id="errores-registro" class="errores" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="/registro">
                @csrf

                <div class="campo">
                    <label for="nombre">Nombre y apellido</label>
                    <input
                        id="nombre"
                        name="nombre"
                        type="text"
                        maxlength="100"
                        autocomplete="name"
                        value="{{ \App\Support\CamposFormulario::texto('nombre') }}"
                        @if ($errors->has('nombre'))
                            aria-invalid="true"
                            aria-describedby="errores-registro"
                        @endif
                        required
                    >
                </div>

                <div class="campo">
                    <label for="email">Correo</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        maxlength="100"
                        autocomplete="username"
                        value="{{ \App\Support\CamposFormulario::texto('email') }}"
                        @if ($errors->has('email'))
                            aria-invalid="true"
                            aria-describedby="errores-registro"
                        @endif
                        required
                    >
                </div>

                @unless(config('etapa3.email_login'))
                <div class="campo">
                    <label for="password">Contraseña</label>
                    <div class="login-clave">
                        <input
                            id="password"
                            name="password"
                            type="password"
                            minlength="8"
                            maxlength="200"
                            autocomplete="new-password"
                            aria-describedby="ayuda-password"
                            @if ($errors->has('password'))
                                aria-invalid="true"
                            @endif
                            required
                        >
                        <button type="button" data-toggle-password="password" aria-controls="password" aria-pressed="false">Mostrar</button>
                    </div>
                    <small id="ayuda-password" class="login-ayuda">{{ $ayudaContrasena }}</small>
                </div>

                <div class="campo">
                    <label for="password_confirmation">Repite la contraseña</label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        minlength="8"
                        maxlength="200"
                        autocomplete="new-password"
                        required
                    >
                </div>

                @endunless
                <button type="submit">Crear cuenta</button>
            </form>

            <p class="login-alterno">¿Ya tienes cuenta? <a href="/login">Inicia sesión</a></p>
        </section>
    </main>
</body>
</html>
