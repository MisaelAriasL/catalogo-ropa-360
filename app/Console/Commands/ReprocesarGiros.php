<?php

namespace App\Console\Commands;

use App\Models\Giro;
use App\Services\GirosPrenda;
use Illuminate\Console\Command;
use Throwable;

/**
 * Vuelve a armar los giros 360° desde su video de Flow, calculando de nuevo los puntos de la vuelta
 * (por ejemplo después de mejorar cómo se encuentra la espalda). Lo hace aquí mismo, sin la cola.
 *
 *   php artisan tienda:reprocesar-giros                       → todos los que tienen video
 *   php artisan tienda:reprocesar-giros buzo-celeste-y-negro  → solo los de esa prenda
 *
 * Si el giro estaba en el catálogo, se vuelve a publicar con las fotos nuevas.
 * Los giros de ejemplo no tienen video: esos no se tocan.
 */
class ReprocesarGiros extends Command
{
    protected $signature = 'tienda:reprocesar-giros {slug? : Solo los giros de esta prenda}';

    protected $description = 'Vuelve a armar los giros 360° desde su video, calculando la vuelta de nuevo';

    public function handle(GirosPrenda $giros): int
    {
        $lista = Giro::query()
            ->whereNotNull('video_original')
            ->when($this->argument('slug'), fn ($q, $slug) => $q->whereHas('producto', fn ($p) => $p->where('slug', $slug)))
            ->with('producto')
            ->get();

        if ($lista->isEmpty()) {
            $this->warn('No hay giros con video para procesar.');

            return self::SUCCESS;
        }

        $errores = 0;
        foreach ($lista as $giro) {
            $this->line("Procesando {$giro->producto->nombre} ({$giro->etiqueta()})… (1 a 3 minutos)");
            $estabaPublicado = $giro->publicado;
            try {
                $giro->forceFill(['puntos_clave' => null, 'avisos' => null, 'error' => null])->save(); // calcular solo
                $giros->procesar($giro);
                if ($estabaPublicado) {
                    $giros->publicar($giro->refresh());
                }
                $this->info('  listo ✓  puntos: '.implode(' · ', $giro->puntos_clave ?? []).($giro->avisos ? '  (con avisos)' : ''));
            } catch (Throwable $e) {
                $errores++;
                $giro->forceFill(['estado' => Giro::ESTADO_ERROR, 'error' => $e->getMessage()])->save();
                $this->error('  no se pudo: '.$e->getMessage());
            }
        }

        return $errores ? self::FAILURE : self::SUCCESS;
    }
}
