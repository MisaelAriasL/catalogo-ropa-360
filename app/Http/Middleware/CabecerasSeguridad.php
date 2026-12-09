<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad para todas las páginas (catálogo y panel).
 *
 *  - Content-Security-Policy: de dónde puede cargar cosas la página. Los <script> escritos dentro de
 *    las vistas llevan nonce="{{ Vite::cspNonce() }}" (un código distinto en cada visita): un script
 *    que alguien lograra meter en un texto no tendría ese código y el navegador no lo ejecuta.
 *    'unsafe-eval' lo necesita Alpine (el panel); cdn.jsdelivr.net, las animaciones del catálogo (GSAP, Lenis).
 *  - X-Frame-Options / frame-ancestors: nadie puede meter el panel dentro de otra página (clickjacking).
 *  - nosniff: el navegador no "adivina" el tipo de un archivo subido.
 */
class CabecerasSeguridad
{
    public function handle(Request $request, Closure $next): Response
    {
        Vite::useCspNonce();

        $respuesta = $next($request);
        $cabeceras = $respuesta->headers;

        $cabeceras->set('X-Content-Type-Options', 'nosniff');
        $cabeceras->set('X-Frame-Options', 'SAMEORIGIN');
        $cabeceras->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $cabeceras->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        header_remove('X-Powered-By'); // no decir qué versión de PHP usa el servidor

        // Con "npm run dev" los archivos vienen de otro puerto: ahí no se pone la política.
        if (! Vite::isRunningHot()) {
            $cabeceras->set('Content-Security-Policy', $this->politica(Vite::cspNonce()));
        }

        return $respuesta;
    }

    private function politica(string $nonce): string
    {
        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' 'unsafe-eval' https://cdn.jsdelivr.net",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' data: https://fonts.gstatic.com",
            "img-src 'self' data: blob:",
            "media-src 'self' blob:",
            "connect-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ]);
    }
}
