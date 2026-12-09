<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * En la computadora de trabajo (XAMPP), el procesador de fotos y videos se enciende SOLO cuando hace falta:
 * al subir una foto o un video se lanza en segundo plano "php artisan queue:work --stop-when-empty",
 * que procesa lo pendiente y se apaga. Así basta con encender XAMPP (no hace falta iniciar.bat).
 *
 * Se activa con COLA_AUTOMATICA=true en el .env. En el servidor publicado va apagado: ahí la cola
 * la mantiene encendida "supervisor" (etapa 7).
 */
class ColaLocal
{
    public static function asegurar(): void
    {
        if (! config('tienda.cola_automatica')) {
            return;
        }

        // Si se lanzó hace un momento, no se lanza otro (igual, dos a la vez no se pisan: cada trabajo se toma una sola vez).
        if (! Cache::add('cola-local-lanzada', true, now()->addSeconds(5))) {
            return;
        }

        $php = (string) config('tienda.php_cli');
        $artisan = base_path('artisan');
        $orden = '"'.$php.'" "'.$artisan.'" queue:work --stop-when-empty --timeout=900';

        try {
            if (PHP_OS_FAMILY === 'Windows') {
                // "start /B" lo deja corriendo aparte, sin ventana, y la página responde enseguida.
                pclose(popen('start "" /B '.$orden.' > NUL 2>&1', 'r'));
            } else {
                exec($orden.' > /dev/null 2>&1 &');
            }
        } catch (Throwable $e) {
            Log::warning('No se pudo encender el procesador de la cola', ['error' => $e->getMessage()]);
        }
    }
}
