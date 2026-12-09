<?php

use App\Http\Middleware\CabecerasSeguridad;
use App\Http\Middleware\CuentaActiva;
use App\Http\Middleware\NoIndexar;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Cabeceras de seguridad en todas las páginas.
        $middleware->web(append: [CabecerasSeguridad::class]);

        $middleware->alias([
            'noindexar' => NoIndexar::class,
            'cuenta.activa' => CuentaActiva::class,
        ]);

        // Sin sesión → /panel (pantalla de ingreso). Con sesión y entrando al ingreso → /panel.
        $middleware->redirectGuestsTo(fn () => route('panel'));
        $middleware->redirectUsersTo(fn () => route('panel'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
