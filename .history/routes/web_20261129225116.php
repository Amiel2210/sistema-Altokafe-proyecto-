<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/lotes');

Route::livewire('/lotes', 'pages::lotes.listado')->name('lotes.index');
Route::livewire('/inventario', 'pages::inventario.listado')->name('inventario.index');
Route::livewire('/proveedores', 'pages::proveedores.listado')->name('proveedores.index');
