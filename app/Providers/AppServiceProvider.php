<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Permisos (roles). Uso: @can('administrador') en Blade, ->can('administrador') en rutas.
        Gate::define('administrador', fn (User $usuario) => $usuario->esAdministrador());   // usuarios, logo, nombre de la marca
        Gate::define('administrar-tienda', fn (User $usuario) => $usuario->activo);          // prendas, videos, ajustes (usuario y administrador)

        // Además del límite por usuario de LoginRequest: máximo 20 intentos de ingreso por minuto desde una misma IP.
        RateLimiter::for('ingreso', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));

        // Contraseñas: en pruebas (local) basta con 4 caracteres, para usar "asfalto" o "soporte".
        // Publicado (production): mínimo 10, con letras y números.
        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(10)->letters()->numbers()
            : Password::min(4));
    }
}
