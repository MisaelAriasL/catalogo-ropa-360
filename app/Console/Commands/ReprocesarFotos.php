<?php

namespace App\Console\Commands;

use App\Models\FotoProducto;
use App\Services\FotosPrenda;
use Illuminate\Console\Command;
use Throwable;

/**
 * Vuelve a procesar (quitar fondo y recortar) las fotos de prendas que tienen su foto ORIGINAL guardada,
 * por ejemplo después de cambiar cómo se recortan.
 *
 *   php artisan tienda:reprocesar-fotos                       → todas
 *   php artisan tienda:reprocesar-fotos buzo-celeste-y-negro  → solo esa prenda
 *
 * Las fotos de ejemplo no tienen original (vinieron ya recortadas): esas no se tocan.
 */
class ReprocesarFotos extends Command
{
    protected $signature = 'tienda:reprocesar-fotos {slug? : Solo las fotos de esta prenda}';

    protected $description = 'Vuelve a procesar las fotos de prendas que tienen su original guardado';

    public function handle(FotosPrenda $fotos): int
    {
        $lista = FotoProducto::query()
            ->whereNotNull('ruta_original')
            ->when($this->argument('slug'), fn ($q, $slug) => $q->whereHas('producto', fn ($p) => $p->where('slug', $slug)))
            ->with('producto')
            ->get();

        if ($lista->isEmpty()) {
            $this->warn('No hay fotos con original guardado para procesar.');

            return self::SUCCESS;
        }

        $errores = 0;
        foreach ($lista as $foto) {
            $this->line("Procesando {$foto->producto->nombre} ({$foto->lado})…");
            try {
                $fotos->procesar($foto);
                $this->info('  lista ✓');
            } catch (Throwable $e) {
                $errores++;
                $this->error('  no se pudo: '.$e->getMessage());
            }
        }

        return $errores ? self::FAILURE : self::SUCCESS;
    }
}
