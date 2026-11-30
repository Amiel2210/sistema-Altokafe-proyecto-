<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// 1. Rutas públicas (solo para usuarios NO logueados)
Route::middleware('guest')->group(function () {
    Route::livewire('/login', 'pages::auth.login')->name('login');
});

// 2. Rutas privadas (exigen haber iniciado sesión)
Route::middleware('auth')->group(function () {
    // Al entrar a la raíz (http://127.0.0.1:8000/), redirige al inventario
    Route::redirect('/', '/inventario');

    // Tus 3 pantallas actuales + la nueva de movimientos
    Route::livewire('/inventario', 'pages::inventario.listado')->name('inventario.index');
    Route::livewire('/lotes', 'pages::lotes.listado')->name('lotes.index');
    Route::livewire('/proveedores', 'pages::proveedores.listado')->name('proveedores.index');
    Route::livewire('/movimientos', 'pages::movimientos.kardex')->name('movimientos.index');

    // Ruta para cerrar sesión de forma segura
    Route::post('/logout', function () {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});
