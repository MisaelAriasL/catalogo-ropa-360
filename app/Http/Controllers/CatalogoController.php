<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Support\Catalogo;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Catálogo público: lo ven los compradores sin iniciar sesión.
 * Si la tienda tiene la sesión iniciada, se agregan la barra de la tienda y los botones "✎ Editar"
 * (se arman aquí en el servidor: a un comprador nunca le llegan).
 */
class CatalogoController extends Controller
{
    public function inicio(Request $request): View
    {
        $catalogo = $this->catalogo($request);
        $categorias = $catalogo->categorias();

        return view('catalogo.inicio', [
            'catalogo' => $catalogo,
            'categorias' => $categorias,
            // Bloques de la portada: las 2 primeras categorías que tengan prendas, con una foto cada una.
            'bloques' => $categorias->where('productos_count', '>', 0)->take(2)
                ->map(fn ($c) => ['categoria' => $c, 'foto' => $catalogo->fotoDeCategoria($c)])
                ->filter(fn ($b) => $b['foto'])
                ->values(),
            'datos' => $catalogo->productos(),
        ]);
    }

    public function prenda(Request $request, Producto $producto): View
    {
        $puedeEditar = $this->puedeEditar($request);

        // Una prenda oculta solo la puede ver la tienda (como vista previa).
        abort_unless($producto->visible || $puedeEditar, 404);

        $catalogo = $this->catalogo($request);
        $datos = $catalogo->productos($producto);
        $actual = collect($datos)->firstWhere('slug', $producto->slug);

        return view('catalogo.prenda', [
            'catalogo' => $catalogo,
            'producto' => $producto,
            'actual' => $actual,
            'datos' => $datos,
        ]);
    }

    private function catalogo(Request $request): Catalogo
    {
        return new Catalogo(conEditar: $this->puedeEditar($request));
    }

    private function puedeEditar(Request $request): bool
    {
        return (bool) $request->user()?->can('administrar-tienda');
    }
}
