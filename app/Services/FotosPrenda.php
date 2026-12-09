<?php

namespace App\Services;

use App\Jobs\ProcesarFotoPrenda;
use App\Models\FotoProducto;
use App\Models\Producto;
use App\Support\ColaLocal;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Fotos de la prenda sola (frente / espalda).
 *
 *  - La foto ORIGINAL que sube la tienda se guarda privada:  storage/app/private/originales/productos/<id>/
 *  - La PROCESADA (sin fondo, 800×1200) es pública:           storage/app/public/productos/<slug>/
 *  - Los nombres de archivo los inventa el sistema (nunca se usa el nombre que trae el archivo subido).
 */
class FotosPrenda
{
    /** Guarda la foto subida y deja el procesamiento en la cola. */
    public function subir(Producto $producto, string $lado, UploadedFile $archivo, bool $quitarFondo = true): FotoProducto
    {
        $extension = $archivo->guessExtension() ?: 'jpg';   // según el contenido real, no según el nombre
        $rutaOriginal = $archivo->storeAs(
            "originales/productos/{$producto->id}",
            "{$lado}-".Str::random(12).".{$extension}",
            'local',
        );

        $foto = FotoProducto::firstOrNew(['producto_id' => $producto->id, 'lado' => $lado]);
        $anterior = $foto->ruta_original;
        $foto->fill(['ruta_original' => $rutaOriginal, 'estado' => 'pendiente', 'error' => null])->save();

        if ($anterior && $anterior !== $rutaOriginal) {
            Storage::disk('local')->delete($anterior);
        }

        ProcesarFotoPrenda::dispatch($foto, $quitarFondo);
        ColaLocal::asegurar(); // en la computadora de trabajo, enciende el procesador si está apagado

        return $foto;
    }

    /**
     * Procesa la foto original con Python (lo llama el Job, nunca la página web: tarda varios segundos).
     *
     * @throws RuntimeException si Python falla
     */
    public function procesar(FotoProducto $foto, bool $quitarFondo = true): void
    {
        $producto = $foto->producto;
        $entrada = Storage::disk('local')->path($foto->ruta_original);
        $rutaNueva = "productos/{$producto->slug}/{$foto->lado}-".Str::random(8).'.webp';
        $salida = Storage::disk('public')->path($rutaNueva);

        $comando = [config('tienda.python'), base_path('herramientas/procesar-foto.py'), $entrada, $salida];
        if (! $quitarFondo) {
            $comando[] = '--sin-quitar-fondo';
        }

        $resultado = Process::timeout(240)->run($comando);

        if ($resultado->failed() || ! is_file($salida)) {
            $motivo = trim($resultado->errorOutput()) ?: trim($resultado->output()) ?: 'Python no respondió.';
            throw new RuntimeException(Str::limit(Str::afterLast($motivo, "\n"), 300));
        }

        $anterior = $foto->ruta;
        $foto->forceFill(['ruta' => $rutaNueva, 'estado' => 'lista', 'error' => null])->save();
        $this->borrarPublica($anterior);
    }

    /** Quita la foto de un lado (ej. la espalda) con sus archivos. */
    public function quitar(FotoProducto $foto): void
    {
        $this->borrarPublica($foto->ruta);
        if ($foto->ruta_original) {
            Storage::disk('local')->delete($foto->ruta_original);
        }
        $foto->delete();
    }

    /** Borra TODOS los archivos de una prenda (al borrar la prenda). */
    public function borrarTodo(Producto $producto): void
    {
        Storage::disk('public')->deleteDirectory("productos/{$producto->slug}");      // fotos, giros y borradores
        Storage::disk('local')->deleteDirectory("originales/productos/{$producto->id}");
        Storage::disk('local')->deleteDirectory("videos/productos/{$producto->id}");  // videos de Flow
    }

    private function borrarPublica(?string $ruta): void
    {
        // Solo se borra lo que está dentro de la carpeta de productos (por seguridad).
        if ($ruta && str_starts_with($ruta, 'productos/') && ! str_contains($ruta, '..')) {
            Storage::disk('public')->delete($ruta);
        }
    }
}
