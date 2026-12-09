<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\PrendaRequest;
use App\Models\Categoria;
use App\Models\FotoProducto;
use App\Models\Giro;
use App\Models\Modelo;
use App\Models\Producto;
use App\Services\FotosPrenda;
use App\Services\GirosPrenda;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Panel → Prendas: lista, crear, editar, ocultar, ordenar y borrar. */
class PrendaController extends Controller
{
    public function __construct(
        private readonly FotosPrenda $fotos,
        private readonly GirosPrenda $giros,
    ) {}

    public function index(Request $request): View
    {
        $filtros = [
            'q' => trim((string) $request->query('q', '')),
            'categoria' => $request->query('categoria'),
            'estado' => in_array($request->query('estado'), ['visibles', 'ocultas'], true) ? $request->query('estado') : null,
        ];

        $prendas = Producto::query()
            ->with(['categoria', 'fotos', 'girosPublicados'])
            ->when($filtros['q'] !== '', fn ($q) => $q->where('nombre', 'like', '%'.addcslashes($filtros['q'], '%_\\').'%'))
            ->when($filtros['categoria'], fn ($q, $c) => $q->whereHas('categoria', fn ($c2) => $c2->where('slug', $c)))
            ->when($filtros['estado'] === 'visibles', fn ($q) => $q->where('visible', true))
            ->when($filtros['estado'] === 'ocultas', fn ($q) => $q->where('visible', false))
            ->orderBy('orden')->orderBy('id')
            ->get();

        return view('panel.prendas.index', [
            'prendas' => $prendas,
            'categorias' => Categoria::orderBy('orden')->get(),
            'filtros' => $filtros,
            'total' => Producto::count(),
        ]);
    }

    public function create(): View
    {
        return view('panel.prendas.formulario', $this->datosFormulario(new Producto([
            'genero' => 'unisex',
            'visible' => true,
        ])));
    }

    public function store(PrendaRequest $request): RedirectResponse
    {
        $producto = DB::transaction(function () use ($request) {
            // Las prendas nuevas van primero en el catálogo (luego se pueden reordenar).
            Producto::query()->increment('orden');

            $producto = new Producto($request->datosPrenda());
            $producto->slug = $this->slugUnico($request->validated('nombre'));
            $producto->orden = 1;
            $producto->save();
            // El formulario no pide tallas (se eligen en la tienda): van las de siempre.
            $this->guardarTallas($producto, config('tienda.tallas_por_defecto'));

            return $producto;
        });

        $this->guardarFotos($request, $producto);

        // El modelo (video de Flow) de cada grupo, si lo subieron junto con la prenda.
        $videos = 0;
        foreach ($request->gruposConVideo() as $grupo) {
            $this->giros->subir($producto, $grupo, $request->file("videos.{$grupo}.archivo"), $request->clavesDe($grupo));
            $videos++;
        }

        // Se queda en el formulario para ver cómo se procesan la foto y el video.
        return redirect()->route('panel.prendas.edit', $producto)
            ->with('aviso', "Prenda «{$producto->nombre}» creada. Se está quitando el fondo de la foto"
                .($videos ? ' y armando el giro del modelo (unos 2 minutos; cuando termine se publica solo).' : ' (unos segundos).'));
    }

    public function edit(Producto $producto): View
    {
        return view('panel.prendas.formulario', $this->datosFormulario($producto->load(['fotos', 'giros.modelo'])));
    }

    public function update(PrendaRequest $request, Producto $producto): RedirectResponse
    {
        // El slug (la dirección /prenda/<slug>) no cambia: de él dependen las carpetas de fotos y giros.
        // Las tallas tampoco se tocan.
        $producto->fill($request->datosPrenda())->save();

        if ($request->validated('quitar_espalda') && ! $request->hasFile('foto_espalda')) {
            $espalda = $producto->fotos()->where('lado', FotoProducto::LADO_ESPALDA)->first();
            if ($espalda) {
                $this->fotos->quitar($espalda);
            }
        }

        // Con foto nueva: se queda en el formulario para ver cómo se procesa.
        if ($this->guardarFotos($request, $producto)) {
            return redirect()->route('panel.prendas.edit', $producto)
                ->with('aviso', 'Cambios guardados. Se está quitando el fondo de la foto nueva (unos segundos).');
        }

        // Sin fotos nuevas: vuelve al catálogo, a la página de la prenda, para ver cómo quedó.
        return redirect()->route('prenda', $producto)->with('aviso', 'Cambios guardados ✓');
    }

    public function destroy(Producto $producto): RedirectResponse
    {
        $nombre = $producto->nombre;

        DB::transaction(fn () => $producto->delete());   // tallas, fotos y giros se borran solos (cascade)
        $this->fotos->borrarTodo($producto);              // y también sus archivos

        return redirect()->route('panel.prendas.index')->with('aviso', "Prenda «{$nombre}» borrada.");
    }

    /** Mostrar / ocultar en el catálogo (interruptor de la lista). */
    public function visible(Request $request, Producto $producto): JsonResponse|RedirectResponse
    {
        $producto->forceFill(['visible' => ! $producto->visible])->save();

        if ($request->expectsJson()) {
            return response()->json(['visible' => $producto->visible]);
        }

        return back()->with('aviso', $producto->visible ? 'La prenda se muestra en el catálogo.' : 'La prenda quedó oculta.');
    }

    /**
     * Guarda el orden después de arrastrar. Recibe los ids en el nuevo orden.
     * Si la lista estaba filtrada, solo se reordenan esas prendas entre los lugares que ya ocupaban.
     */
    public function ordenar(Request $request): JsonResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'max:2000'],
            'ids.*' => ['integer', 'distinct'],
        ])['ids'];

        DB::transaction(function () use ($ids) {
            $lugares = Producto::whereIn('id', $ids)->orderBy('orden')->orderBy('id')->pluck('orden')->all();
            if (count($lugares) !== count($ids)) {
                abort(422, 'La lista cambió. Recarga la página.');
            }
            // Si había lugares repetidos, se reparten de nuevo para que el orden quede claro.
            if (count(array_unique($lugares)) !== count($lugares)) {
                $lugares = range(min($lugares), min($lugares) + count($lugares) - 1);
            }
            foreach ($ids as $i => $id) {
                Producto::whereKey($id)->update(['orden' => $lugares[$i]]);
            }
        });

        return response()->json(['ok' => true]);
    }

    /** Estado de las fotos (la página de edición lo consulta cada pocos segundos mientras se procesan). */
    public function estadoFotos(Producto $producto): JsonResponse
    {
        return response()->json(
            $producto->fotos()->get()->mapWithKeys(fn (FotoProducto $f) => [$f->lado => [
                'estado' => $f->estado,
                'error' => $f->error,
                'url' => $f->ruta ? asset('storage/'.$f->ruta) : null,
            ]])
        );
    }

    // ------------------------------------------------------------------

    private function datosFormulario(Producto $producto): array
    {
        return [
            'producto' => $producto,
            'categorias' => Categoria::orderBy('orden')->get(),
            'fotos' => $producto->exists ? $producto->fotos->keyBy('lado') : collect(),
            'vistaModelos' => $this->vistaModelos($producto),
            'girosPorGrupo' => $producto->exists
                ? $producto->giros()->orderBy('id')->get()->groupBy('grupo')
                : collect(),
            'maxMb' => intdiv(\App\Http\Requests\Panel\GiroRequest::MAX_VIDEO_KB, 1024),
        ];
    }

    /**
     * Qué se ve en el centro del formulario (como en la página de la prenda), uno por grupo:
     * el modelo del video publicado o, si todavía no hay, un modelo fijo con su ropa gris de base.
     *
     * @return array<string, array{url: string, conPrenda: bool}>  claves "hombre" y "mujer"
     */
    private function vistaModelos(Producto $producto): array
    {
        $publicados = $producto->exists ? $producto->girosPublicados()->get()->keyBy('grupo') : collect();
        $modelos = Modelo::where('activo', true)->orderBy('orden')->get();

        $vista = [];
        foreach (Giro::GRUPOS as $grupo) {
            if ($giro = $publicados->get($grupo)) {
                $version = $giro->publicado_en?->timestamp;
                $vista[$grupo] = ['url' => asset('storage/'.$giro->fotoPublicada('frente')).($version ? "?v={$version}" : ''), 'conPrenda' => true];
            } elseif (($delGrupo = $modelos->where('genero', $grupo))->isNotEmpty()) {
                // Sin video todavía: un modelo fijo cualquiera (al azar) con ropa gris, para que no se vea vacío.
                $vista[$grupo] = ['url' => asset('storage/'.$delGrupo->random()->foto_frente), 'conPrenda' => false];
            }
        }

        return $vista;
    }

    private function guardarTallas(Producto $producto, array $tallas): void
    {
        $producto->tallas()->delete();
        foreach (array_values($tallas) as $i => $talla) {
            $producto->tallas()->create(['talla' => $talla, 'orden' => $i + 1]);
        }
    }

    /** @return bool si se subió alguna foto */
    private function guardarFotos(PrendaRequest $request, Producto $producto): bool
    {
        $subio = false;
        foreach ([FotoProducto::LADO_FRENTE, FotoProducto::LADO_ESPALDA] as $lado) {
            if ($request->hasFile("foto_{$lado}")) {
                $this->fotos->subir($producto, $lado, $request->file("foto_{$lado}"), $request->validated('quitar_fondo'));
                $subio = true;
            }
        }

        return $subio;
    }

    /** "Buzo Rojo" → "buzo-rojo" (y "buzo-rojo-2" si ya existe). */
    private function slugUnico(string $nombre): string
    {
        $base = Str::slug($nombre) ?: 'prenda';
        $base = Str::limit($base, 100, '');
        $slug = $base;
        for ($n = 2; Producto::where('slug', $slug)->exists(); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }
}
