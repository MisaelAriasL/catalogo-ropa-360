<?php

namespace App\Jobs;

use App\Models\Giro;
use App\Services\GirosPrenda;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Convierte el video de Flow en el giro 360° (borrador) en segundo plano.
 * Tarda 1 a 3 minutos (quita el fondo de 36 fotos). Necesita encendido:  php artisan queue:work
 */
class ProcesarGiro implements ShouldQueue
{
    use Queueable;

    /** Un solo intento: si falla, la tienda ve el motivo y puede cambiar los puntos o subir otro video. */
    public int $tries = 1;

    public int $timeout = 900;

    /** Si borraron la prenda o el giro mientras esperaba, se descarta sin error. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Giro $giro) {}

    public function handle(GirosPrenda $giros): void
    {
        $giros->procesar($this->giro);
    }

    public function failed(?Throwable $error): void
    {
        Log::warning('No se pudo procesar el giro', ['giro' => $this->giro->id, 'error' => $error?->getMessage()]);

        $this->giro->forceFill([
            'estado' => Giro::ESTADO_ERROR,
            'progreso' => 0,
            'error' => $error?->getMessage() ?: 'Error desconocido al procesar el video.',
        ])->save();
    }
}
