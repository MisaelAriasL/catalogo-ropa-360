<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\GiroRequest;
use App\Models\Giro;
use App\Models\Producto;
use App\Services\GirosPrenda;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Panel → giros 360° de una prenda: la persona del video de Flow girando con la prenda puesta.
 * Subir el video (hombre o mujer), marcar la vuelta, ver la vista previa y elegir cuál se muestra.
 */
class GiroController extends Controller
{
    public function __construct(private readonly GirosPrenda $giros) {}

    /** Subir un video: directo a elegir el archivo (y hombre/mujer si la prenda es para los dos). */
    public function create(Request $request, Producto $producto): View
    {
        $grupos = in_array($producto->genero, Giro::GRUPOS, true) ? [$producto->genero] : Giro::GRUPOS;
        $grupo = in_array($request->query('grupo'), $grupos, true) ? $request->query('grupo') : $grupos[0];

        return view('panel.giros.crear', [
            'producto' => $producto,
            'grupos' => $grupos,
            'grupo' => old('grupo', $grupo),
            'yaTiene' => $producto->giros()->where('grupo', $grupo)->exists(),
            // Todos los videos que ya se subieron de esta prenda (para verlos, elegir cuál se usa o borrarlos).
            'subidos' => $producto->giros()->orderBy('grupo')->orderBy('id')->get()->groupBy('grupo'),
            'maxMb' => intdiv(GiroRequest::MAX_VIDEO_KB, 1024),
        ]);
    }

    public function store(GiroRequest $request, Producto $producto): RedirectResponse
    {
        $giro = $this->giros->subir($producto, $request->validated('grupo'), $request->file('video'), $request->claves());

        return redirect()->route('panel.prendas.giros.show', [$producto, $giro])
            ->with('aviso', 'Video subido. Armando el giro 360°: tarda unos 2 minutos (puedes seguir trabajando).');
    }

    /** Estado, vista previa y publicar. */
    public function show(Producto $producto, Giro $giro): View
    {
        $disco = Storage::disk('public');

        // Vista previa: el borrador; si no hay (giros cargados de ejemplo), lo publicado.
        $carpeta = $this->giros->carpetaVistaPrevia($giro);
        $version = optional($giro->procesado_en ?? $giro->publicado_en)->timestamp;
        $fotos = collect($disco->files($carpeta))
            ->filter(fn ($f) => preg_match('#/\d{3}\.webp$#', $f))->sort()->values()
            ->map(fn ($f) => asset('storage/'.$f).($version ? "?v={$version}" : ''));

        // Las fotos de frente y espalda que se usan ahora (para mostrarlas al lado de los botones de corregir).
        $elegidas = [];
        foreach (['frente', 'espalda'] as $lado) {
            $archivo = $carpeta === $giro->carpetaBorrador() ? "{$carpeta}/{$lado}.webp" : $giro->fotoPublicada($lado);
            $elegidas[$lado] = $disco->exists($archivo)
                ? asset('storage/'.$archivo).'?v='.$disco->lastModified($archivo)
                : null;
        }

        return view('panel.giros.ver', [
            'producto' => $producto,
            'giro' => $giro,
            'fotos' => $fotos,
            'elegidas' => $elegidas,
            'borradorNuevo' => $giro->tieneBorradorNuevo(),
        ]);
    }

    /** Corregir a mano cuál foto del giro es la de frente o la de espalda. */
    public function elegirFoto(Request $request, Producto $producto, Giro $giro): RedirectResponse
    {
        $datos = $request->validate([
            'lado' => ['required', 'in:frente,espalda'],
            'numero' => ['required', 'integer', 'min:1', 'max:360'],
        ]);

        try {
            $this->giros->elegirFoto($giro, $datos['lado'], (int) $datos['numero']);
        } catch (RuntimeException $e) {
            return back()->withErrors(['giro' => $e->getMessage()]);
        }

        $texto = $datos['lado'] === 'frente' ? 'de frente' : 'de espalda';

        return back()->with('aviso', "Listo: la foto {$datos['numero']} es ahora la foto {$texto} ✓");
    }

    /** Lo consulta la página cada pocos segundos mientras se procesa. */
    public function estado(Producto $producto, Giro $giro): JsonResponse
    {
        return response()->json([
            'estado' => $giro->estado,
            'progreso' => $giro->progreso,
            'error' => $giro->error,
        ]);
    }

    /** El video original (privado): solo para el reproductor del panel. */
    public function video(Producto $producto, Giro $giro): BinaryFileResponse
    {
        abort_unless($giro->video_original && Storage::disk('local')->exists($giro->video_original), 404);

        return response()->file(Storage::disk('local')->path($giro->video_original), [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /** Volver a armar el giro con el mismo video y otros puntos de la vuelta. */
    public function reprocesar(GiroRequest $request, Producto $producto, Giro $giro): RedirectResponse
    {
        abort_unless($giro->video_original, 422, 'Este giro no tiene video para volver a procesar.');
        abort_if($giro->enProceso(), 422, 'El giro ya se está procesando.');

        $this->giros->reprocesar($giro, $request->claves());

        return redirect()->route('panel.prendas.giros.show', [$producto, $giro])
            ->with('aviso', 'Armando el giro otra vez con los puntos nuevos…');
    }

    /** Publica la vista previa: pasa a ser el modelo que se muestra para su grupo. */
    public function publicar(Producto $producto, Giro $giro): RedirectResponse
    {
        try {
            $this->giros->publicar($giro);
        } catch (RuntimeException $e) {
            return back()->withErrors(['giro' => $e->getMessage()]);
        }

        return redirect()->route('prenda', $producto)->with('aviso', "Modelo ({$giro->etiqueta()}) publicado ✓");
    }

    /** "Usar este modelo": cuando hay varios videos del mismo grupo, elegir cuál se muestra. */
    public function usar(Producto $producto, Giro $giro): RedirectResponse
    {
        try {
            $this->giros->usar($giro);
        } catch (RuntimeException $e) {
            return back()->withErrors(['giro' => $e->getMessage()]);
        }

        return back()->with('aviso', "Ahora en el catálogo se ve: {$giro->etiqueta()} ✓");
    }

    public function despublicar(Producto $producto, Giro $giro): RedirectResponse
    {
        $this->giros->despublicar($giro);

        return back()->with('aviso', 'Ese modelo ya no se muestra en el catálogo.');
    }

    public function destroy(Request $request, Producto $producto, Giro $giro): RedirectResponse
    {
        $nombre = $giro->etiqueta();
        $grupo = $giro->grupo;
        $this->giros->borrar($giro);

        // Si se borró desde "Cambiar el modelo", se vuelve ahí mismo (con la lista de videos).
        $destino = $request->query('desde') === 'subir'
            ? route('panel.prendas.giros.create', [$producto, 'grupo' => $grupo])
            : route('panel.prendas.edit', $producto);

        return redirect($destino)->with('aviso', "Video del modelo ({$nombre}) borrado.");
    }
}
