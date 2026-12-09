<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Si el administrador desactiva una cuenta mientras tiene la sesión abierta,
 * en su siguiente clic se cierra la sesión y vuelve a la pantalla de ingreso.
 */
class CuentaActiva
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario && ! $usuario->activo) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('panel')->withErrors(['login' => trans('auth.inactive')]);
        }

        return $next($request);
    }
}
