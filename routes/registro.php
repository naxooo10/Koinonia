<?php

use App\Http\Controllers\RegistroController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/registro', [RegistroController::class, 'create'])
        ->name('registro');

    Route::post('/registro', [RegistroController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('registro.store');
});
