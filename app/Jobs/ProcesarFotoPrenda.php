<?php

namespace App\Jobs;

use App\Models\FotoProducto;
use App\Services\FotosPrenda;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Quita el fondo de una foto de prenda en segundo plano (cola de Laravel).
 * Para que corra, tiene que estar encendido:  php artisan queue:work
 *
 * Estados de la foto: pendiente → procesando → lista (o error, con el motivo).
 */
class ProcesarFotoPrenda implements ShouldQueue
{
    use Queueable;

    /** Un solo intento: si falla, la tienda ve el error y puede volver a subir la foto. */
    public int $tries = 1;

    public int $timeout = 300;

    /** Si borraron la prenda mientras esperaba en la cola, el trabajo se descarta sin error. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public FotoProducto $foto, public bool $quitarFondo = true) {}

    public function handle(FotosPrenda $fotos): void
    {
        $this->foto->forceFill(['estado' => 'procesando'])->save();
        $fotos->procesar($this->foto, $this->quitarFondo);
    }

    public function failed(?Throwable $error): void
    {
        Log::warning('No se pudo procesar la foto de la prenda', ['foto' => $this->foto->id, 'error' => $error?->getMessage()]);

        $this->foto->forceFill([
            'estado' => 'error',
            'error' => $error?->getMessage() ?: 'Error desconocido al procesar la foto.',
        ])->save();
    }
}
