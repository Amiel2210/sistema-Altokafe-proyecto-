<?php

namespace App\Providers;

use App\Models\Usuario;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('es-admin', function (Usuario $usuario) {
            return $usuario->rol === 'Admin';
        });

        Gate::define('acceso-tostador', function (Usuario $usuario) {
            return in_array($usuario->rol, ['Admin', 'Tostador']);
        });

        Gate::define('acceso-barista', function (Usuario $usuario) {
            return in_array($usuario->rol, ['Admin', 'Barista']);
        });
    }
}
