<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Autenticación (sesión de Laravel)
|--------------------------------------------------------------------------
| El inicio de sesión y el registro se hacen desde el modal del layout,
| por eso GET /login solo vuelve al inicio con el modal abierto.
*/

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:10,1');

    Route::post('register', [RegisteredUserController::class, 'store'])->name('register');
});

Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
