<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CasaIglesiaController;
use App\Http\Controllers\CategoriaMaterialController;
use App\Http\Controllers\EventoController;
use App\Http\Controllers\InformeReunionController;
use App\Http\Controllers\MaterialEstudioController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\RegistroController;
use App\Http\Controllers\ReunionController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\UsuarioController;

use Illuminate\Support\Facades\Route;

Route::pattern('id', '[1-9][0-9]{0,17}');

Route::get('/', fn () => redirect('/login'));

Route::get('/salud', \App\Http\Controllers\HealthController::class);

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');

    Route::post('/login/codigo', [AuthController::class, 'solicitarCodigo'])
        ->middleware('throttle:8,10');

    Route::post('/login/verificar', [AuthController::class, 'verificarCodigo'])
        ->middleware('throttle:15,10');

    Route::get('/registro', [RegistroController::class, 'show'])
        ->name('registro');

    Route::post('/registro', [RegistroController::class, 'store'])
        ->middleware('throttle:5,1');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')->name('logout');

Route::middleware(['auth', 'sesion.jwt'])->group(function () {
    Route::middleware('rol:Administrador,Líder,Participante')
        ->group(function () {
            Route::get('/panel', [
                PanelController::class,
                'index',
            ])->name('dashboard');

            Route::get('/eventos', [
                EventoController::class,
                'index',
            ]);

            Route::get('/materiales', [
                MaterialEstudioController::class,
                'index',
            ]);

            Route::get('/materiales/{id}/descargar', [
                MaterialEstudioController::class,
                'download',
            ]);

            Route::post('/incidencias', [\App\Http\Controllers\IncidenciaController::class, 'store'])
                ->middleware('throttle:5,10');

            Route::get('/perfil', [
                PerfilController::class,
                'show',
            ])->name('perfil');

            Route::patch('/perfil', [
                PerfilController::class,
                'update',
            ]);

            Route::patch('/perfil/contrasena', [
                PerfilController::class,
                'updatePassword',
            ])->middleware('throttle:5,1');
        });

    Route::middleware('rol:Administrador,Líder')->group(function () {
        Route::get('/eventos/crear', [
            EventoController::class,
            'create',
        ]);

        Route::post('/eventos', [
            EventoController::class,
            'store',
        ]);

        Route::get('/eventos/{id}/editar', [
            EventoController::class,
            'edit',
        ]);

        Route::patch('/eventos/{id}', [
            EventoController::class,
            'update',
        ]);

        Route::delete('/eventos/{id}', [
            EventoController::class,
            'destroy',
        ]);
    });

    Route::middleware('rol:Administrador')->group(function () {
        Route::get('/incidencias', [\App\Http\Controllers\IncidenciaController::class, 'index']);
        Route::patch('/incidencias/{id}/resolver', [\App\Http\Controllers\IncidenciaController::class, 'resolver'])
            ->where('id', '[0-9a-fA-F]{24}');

        Route::view('/panel/casas', 'panel.casas');
        Route::view('/panel/usuarios', 'panel.usuarios');
        Route::view('/panel/reuniones', 'panel.reuniones');

        Route::get('/roles', [
            RolController::class,
            'index',
        ]);

        Route::get('/casas', [
            CasaIglesiaController::class,
            'index',
        ]);

        Route::get('/casas/crear', [
            CasaIglesiaController::class,
            'create',
        ]);

        Route::post('/casas', [
            CasaIglesiaController::class,
            'store',
        ]);

        Route::get('/casas/{id}/editar', [
            CasaIglesiaController::class,
            'edit',
        ]);

        Route::patch('/casas/{id}', [
            CasaIglesiaController::class,
            'update',
        ]);

        Route::patch('/casas/{id}/desactivar', [
            CasaIglesiaController::class,
            'deactivate',
        ]);

        Route::patch('/casas/{id}/activar', [
            CasaIglesiaController::class,
            'activate',
        ]);

        Route::get('/usuarios', [
            UsuarioController::class,
            'index',
        ]);

        Route::get('/usuarios/crear', [
            UsuarioController::class,
            'create',
        ]);

        Route::post('/usuarios', [
            UsuarioController::class,
            'store',
        ]);

        Route::get('/usuarios/{id}/editar', [
            UsuarioController::class,
            'edit',
        ]);

        Route::patch('/usuarios/{id}', [
            UsuarioController::class,
            'update',
        ]);

        Route::patch('/usuarios/{id}/desactivar', [
            UsuarioController::class,
            'deactivate',
        ]);

        Route::patch('/usuarios/{id}/activar', [
            UsuarioController::class,
            'activate',
        ]);

        // Categorías de materiales (SQL). Interfaz con formularios y API REST JSON.
        // Ambas usan sesión, CSRF y el rol Administrador del grupo.
        Route::get('/materiales/categorias', [CategoriaMaterialController::class, 'index']);
        Route::post('/materiales/categorias', [CategoriaMaterialController::class, 'store']);
        Route::patch('/materiales/categorias/{id}', [CategoriaMaterialController::class, 'update']);
        Route::delete('/materiales/categorias/{id}', [CategoriaMaterialController::class, 'destroy']);

        Route::get('/api/categorias-materiales', [CategoriaMaterialController::class, 'index']);
        Route::post('/api/categorias-materiales', [CategoriaMaterialController::class, 'store']);
        Route::get('/api/categorias-materiales/{id}', [CategoriaMaterialController::class, 'show']);
        Route::patch('/api/categorias-materiales/{id}', [CategoriaMaterialController::class, 'update']);
        Route::delete('/api/categorias-materiales/{id}', [CategoriaMaterialController::class, 'destroy']);

        Route::get('/materiales/crear', [
            MaterialEstudioController::class,
            'create',
        ]);

        Route::post('/materiales', [
            MaterialEstudioController::class,
            'store',
        ]);

        Route::get('/materiales/{id}/editar', [
            MaterialEstudioController::class,
            'edit',
        ]);

        Route::patch('/materiales/{id}', [
            MaterialEstudioController::class,
            'update',
        ]);

        Route::delete('/materiales/{id}', [
            MaterialEstudioController::class,
            'destroy',
        ]);

        Route::get('/informes/reuniones', [
            InformeReunionController::class,
            'index',
        ]);

    });

    Route::middleware('rol:Líder')->group(function () {
        Route::get('/reuniones', [
            ReunionController::class,
            'index',
        ]);

        Route::get('/reuniones/crear', [
            ReunionController::class,
            'create',
        ]);

        Route::post('/reuniones', [
            ReunionController::class,
            'store',
        ]);

        Route::get('/reuniones/{id}/editar', [
            ReunionController::class,
            'edit',
        ]);

        Route::patch('/reuniones/{id}', [
            ReunionController::class,
            'update',
        ]);

        Route::delete('/reuniones/{id}', [
            ReunionController::class,
            'destroy',
        ]);
    });
});
