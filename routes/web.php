<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// 1. Rutas públicas (solo para usuarios NO logueados)
Route::middleware('guest')->group(function () {
    Route::livewire('/login', 'pages::auth.login')->name('login');
});

// 2. Rutas privadas (exigen haber iniciado sesión)
Route::middleware('auth')->group(function () {
    // Redirección inteligente según el rol del usuario al iniciar sesión
    Route::get('/', function () {
        $rol = strtolower(trim((string) Auth::user()->rol));

        return match ($rol) {
            'admin', 'administrador' => redirect()->route('inventario.index'),
            'tostador'               => redirect()->route('lotes.index'),
            'barista'                => redirect()->route('catalogo.index'),
            default                  => abort(403),
        };
    })->name('home');

    // SOLO ADMIN: Control total de almacén, inventario, kardex, proveedores y categorías
    Route::middleware('can:es-admin')->group(function () {
        Route::livewire('/inventario', 'pages::inventario.listado')->name('inventario.index');
        Route::livewire('/movimientos', 'pages::movimientos.kardex')->name('movimientos.index');
        Route::livewire('/proveedores', 'pages::proveedores.listado')->name('proveedores.index');
        Route::livewire('/almacenes-categorias', 'pages::almacenes.categorias')->name('almacenes.categorias');
    });

    // ADMIN Y TOSTADOR: Tostaduría, lotes y control de mermas de tueste
    Route::middleware('can:acceso-tostador')->group(function () {
        Route::livewire('/lotes', 'pages::lotes.listado')->name('lotes.index');
    });

    // ADMIN Y BARISTA: Catálogo de especialidad, procedencia, notas de cata y stock disponible
    Route::middleware('can:acceso-barista')->group(function () {
        Route::livewire('/catalogo', 'pages::catalogo.catalogo')->name('catalogo.index');
    });

    // Cerrar sesión
    Route::post('/logout', function () {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});
