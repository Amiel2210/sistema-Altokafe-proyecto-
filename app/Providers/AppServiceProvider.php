<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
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
        Paginator::useTailwind();

        $obtenerRol = fn ($user): string => strtolower(trim((string) ($user->rol ?? '')));

        $esAdmin = fn ($user): bool => in_array($obtenerRol($user), ['admin', 'administrador'], true);

        // Gates exclusivos de Administrador (Tostador y Barista reciben 403)
        Gate::define('es-admin', $esAdmin);
        Gate::define('solo-admin', $esAdmin);

        // Gate para Tostador (Admin y Tostador entran; Barista recibe 403)
        Gate::define('acceso-tostador', fn ($user): bool => $esAdmin($user) || $obtenerRol($user) === 'tostador');

        // Gate para Barista (Admin y Barista entran; Tostador recibe 403)
        Gate::define('acceso-barista', fn ($user): bool => $esAdmin($user) || $obtenerRol($user) === 'barista');

        // Gate para operar movimientos de stock
        Gate::define('operar-movimientos', fn ($user): bool => in_array($obtenerRol($user), ['admin', 'administrador', 'tostador', 'barista'], true));
    }
}
