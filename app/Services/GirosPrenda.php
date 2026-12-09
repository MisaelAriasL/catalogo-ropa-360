<?php

namespace App\Services;

use App\Jobs\ProcesarGiro;
use App\Models\Giro;
use App\Models\Producto;
use App\Support\ColaLocal;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Giros 360°: video de Flow → borrador (vista previa) → publicado.
 *
 *  - El VIDEO original se guarda privado:  storage/app/private/videos/productos/<id>/<modelo>-<azar>.mp4
 *  - El BORRADOR (público, solo lo enlaza el panel): storage/app/public/productos/<slug>/borradores/<modelo>/
 *  - Al PUBLICAR se copia a donde lo lee el catálogo: productos/<slug>/giro/<modelo>/ y modelos/<modelo>-frente|espalda.webp
 */
class GirosPrenda
{
    /**
     * Guarda el video como un giro NUEVO de ese grupo ("Modelo 1", "Modelo 2"…) y lo deja en la cola.
     * Los videos anteriores del grupo quedan guardados: la tienda elige cuál se muestra.
     *
     * @param  string  $grupo  hombre / mujer
     * @param  array<int, float>|null  $claves  los 5 segundos marcados (frente, perfil, espalda, perfil, frente) o null = calcular solo
     */
    public function subir(Producto $producto, string $grupo, UploadedFile $video, ?array $claves): Giro
    {
        $giro = new Giro(['producto_id' => $producto->id, 'grupo' => $grupo]);
        $giro->save(); // aquí recibe su carpeta propia

        $extension = $video->guessExtension() ?: 'mp4';   // según el contenido real, no según el nombre
        $giro->video_original = $video->storeAs(
            "videos/productos/{$producto->id}",
            "{$giro->carpeta}-".Str::random(8).".{$extension}",
            'local',
        );
        $this->encolar($giro, $claves);

        return $giro;
    }

    /** Vuelve a procesar el mismo video con otros puntos de la vuelta. */
    public function reprocesar(Giro $giro, ?array $claves): void
    {
        $this->encolar($giro, $claves);
    }

    private function encolar(Giro $giro, ?array $claves): void
    {
        $giro->fill([
            'puntos_clave' => $claves ? array_map(fn ($s) => round((float) $s, 2), array_values($claves)) : null,
            'estado' => Giro::ESTADO_PENDIENTE,
            'progreso' => 0,
            'error' => null,
            'avisos' => null,
        ])->save();

        ProcesarGiro::dispatch($giro);
        ColaLocal::asegurar(); // en la computadora de trabajo, enciende el procesador si está apagado
    }

    /**
     * Convierte el video en el borrador del giro con Python (lo llama el Job: tarda 1 a 3 minutos).
     *
     * @throws RuntimeException si Python falla
     */
    public function procesar(Giro $giro): void
    {
        $giro->forceFill(['estado' => Giro::ESTADO_PROCESANDO, 'progreso' => 1])->save();

        $video = Storage::disk('local')->path($giro->video_original);
        $salida = Storage::disk('public')->path($giro->carpetaBorrador());
        $comando = [config('tienda.python'), base_path('herramientas/procesar-giro.py'), $video, $salida];
        if ($claves = $giro->clavesComoTexto()) {
            array_push($comando, '--claves', $claves);
        }

        $ultimoGuardado = 0;
        $resultado = Process::timeout(900)->run($comando, function (string $tipo, string $salidaParcial) use ($giro, &$ultimoGuardado) {
            // "PROGRESO 12 38" → se guarda el % (no más de una vez por cada 5 %, para no cargar la base).
            if ($tipo === 'out' && preg_match_all('/PROGRESO (\d+) (\d+)/', $salidaParcial, $m)) {
                $porcentaje = (int) floor(end($m[1]) / max(1, (int) end($m[2])) * 99);
                if ($porcentaje >= $ultimoGuardado + 5) {
                    $ultimoGuardado = $porcentaje;
                    $giro->forceFill(['progreso' => max(1, $porcentaje)])->save();
                }
            }
        });

        if ($resultado->failed() || ! preg_match('/^RESULTADO (.+)$/m', $resultado->output(), $m)) {
            $motivo = trim($resultado->errorOutput()) ?: 'Python no respondió.';
            $motivo = Str::after(Str::afterLast($motivo, "\n"), 'ErrorVideo: ');
            throw new RuntimeException(Str::limit($motivo, 400));
        }

        $datos = json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);
        $giro->forceFill([
            'estado' => Giro::ESTADO_LISTO,
            'progreso' => 100,
            'error' => null,
            'avisos' => $datos['avisos'] ?: null,
            'duracion' => $datos['duracion'],
            'ancho_video' => $datos['ancho'],
            'alto_video' => $datos['alto'],
            'sin_pies' => (bool) $datos['sin_pies'],
            // Se guardan los puntos usados (si se calcularon solos, así la tienda los ve y puede ajustarlos).
            'puntos_clave' => array_map(fn ($par) => (float) $par[1], $datos['claves']),
            'procesado_en' => now(),
            'foto_frente' => $datos['foto_frente'] ?? 1,
            'foto_espalda' => $datos['foto_espalda'] ?? null,
        ])->save();

        // Si es el primero de su grupo (todavía no se muestra ningún modelo así) y la vuelta salió bien,
        // se publica solo. Los consejos (video chico, sin pies) no lo frenan: se ven en la vista previa.
        // Si la vuelta parece mal, o ya hay otro publicado, la tienda decide en la vista previa.
        $revisar = (bool) ($datos['revisar'] ?? ! empty($datos['avisos']));
        $hayOtroPublicado = Giro::where('producto_id', $giro->producto_id)->where('grupo', $giro->grupo)
            ->where('publicado', true)->whereKeyNot($giro->id)->exists();
        if (! $hayOtroPublicado && ! $revisar && ! $giro->publicado) {
            $this->publicar($giro);
        }
    }

    /**
     * Publica el borrador: desde ahora lo ven los compradores.
     * Es el modelo que se muestra para su grupo: el otro publicado del mismo grupo deja de mostrarse.
     */
    public function publicar(Giro $giro): void
    {
        if ($giro->estado !== Giro::ESTADO_LISTO) {
            throw new RuntimeException('El giro todavía no está listo.');
        }

        $disco = Storage::disk('public');
        $borrador = $giro->carpetaBorrador();
        $fotos = collect($disco->files($borrador))->filter(fn ($f) => preg_match('#/\d{3}\.webp$#', $f))->sort()->values();
        if ($fotos->isEmpty() || ! $disco->exists("{$borrador}/frente.webp")) {
            throw new RuntimeException('No se encontraron las fotos del giro. Vuelve a procesar el video.');
        }

        $destino = $giro->carpetaPublicada();
        $disco->deleteDirectory($destino);
        foreach ($fotos as $foto) {
            $disco->copy($foto, $destino.'/'.basename($foto));
        }
        foreach (['frente', 'espalda'] as $lado) {
            $disco->delete($giro->fotoPublicada($lado));
            $disco->copy("{$borrador}/{$lado}.webp", $giro->fotoPublicada($lado));
        }

        Giro::where('producto_id', $giro->producto_id)->where('grupo', $giro->grupo)
            ->whereKeyNot($giro->id)->update(['publicado' => false]);

        $giro->forceFill([
            'publicado' => true,
            'publicado_en' => now(),
            'cantidad_fotos' => $fotos->count(),
        ])->save();
    }

    /**
     * "Usar este modelo": vuelve a mostrar un giro que ya se había publicado antes
     * (sus fotos siguen en su carpeta). Si nunca se publicó, se publica el borrador.
     */
    public function usar(Giro $giro): void
    {
        $disco = Storage::disk('public');
        if (! $disco->exists($giro->carpetaPublicada().'/001.webp')) {
            $this->publicar($giro);

            return;
        }

        Giro::where('producto_id', $giro->producto_id)->where('grupo', $giro->grupo)
            ->whereKeyNot($giro->id)->update(['publicado' => false]);
        $giro->forceFill(['publicado' => true, 'publicado_en' => now()])->save();
    }

    /** La carpeta con las fotos que se ven en la vista previa: el borrador, o lo publicado (giros de ejemplo). */
    public function carpetaVistaPrevia(Giro $giro): string
    {
        return Storage::disk('public')->exists($giro->carpetaBorrador().'/001.webp')
            ? $giro->carpetaBorrador()
            : $giro->carpetaPublicada();
    }

    /**
     * Corrección a mano: usar la foto N del giro como foto de FRENTE o de ESPALDA del modelo.
     * Se guarda en la vista previa y, si ese giro es el que ya se ve en el catálogo, también ahí.
     *
     * @throws RuntimeException si esa foto no existe
     */
    public function elegirFoto(Giro $giro, string $lado, int $numero): void
    {
        if (! in_array($lado, ['frente', 'espalda'], true)) {
            throw new RuntimeException('Lado no válido.');
        }
        if ($giro->enProceso()) {
            throw new RuntimeException('Espera a que termine de armarse el giro.');
        }

        $disco = Storage::disk('public');
        $foto = sprintf('%03d.webp', $numero);
        $carpeta = $this->carpetaVistaPrevia($giro);
        if ($numero < 1 || ! $disco->exists("{$carpeta}/{$foto}")) {
            throw new RuntimeException('Esa foto del giro no existe.');
        }

        // La vista previa (el borrador), así al publicarlo se usa esta foto.
        if ($carpeta === $giro->carpetaBorrador()) {
            $disco->delete("{$carpeta}/{$lado}.webp");
            $disco->copy("{$carpeta}/{$foto}", "{$carpeta}/{$lado}.webp");
        }

        // Lo publicado: solo si el catálogo muestra estas mismas fotos (no una versión anterior del giro).
        $cambios = ["foto_{$lado}" => $numero];
        if ($giro->publicado && ! $giro->tieneBorradorNuevo() && $disco->exists($giro->carpetaPublicada()."/{$foto}")) {
            $disco->delete($giro->fotoPublicada($lado));
            $disco->copy($giro->carpetaPublicada()."/{$foto}", $giro->fotoPublicada($lado));
            $cambios['publicado_en'] = now(); // cambia la versión: los navegadores no muestran la foto vieja
        }

        $giro->forceFill($cambios)->save();
    }

    /** Deja de mostrarlo en el catálogo (los archivos quedan, se puede volver a publicar). */
    public function despublicar(Giro $giro): void
    {
        $giro->forceFill(['publicado' => false])->save();
    }

    /** Borra el giro con su video, su borrador y lo publicado. */
    public function borrar(Giro $giro): void
    {
        $disco = Storage::disk('public');
        $disco->deleteDirectory($giro->carpetaBorrador());
        $disco->deleteDirectory($giro->carpetaPublicada());
        $disco->delete([$giro->fotoPublicada('frente'), $giro->fotoPublicada('espalda')]);
        if ($giro->video_original) {
            Storage::disk('local')->delete($giro->video_original);
        }

        // Carpetas que quedaron vacías (ej. productos/<slug>/giro si era el único giro).
        $base = "productos/{$giro->producto->slug}";
        foreach (["{$base}/borradores", "{$base}/giro", "{$base}/modelos"] as $carpeta) {
            if ($disco->exists($carpeta) && empty($disco->allFiles($carpeta))) {
                $disco->deleteDirectory($carpeta);
            }
        }

        $giro->delete();
    }
}
