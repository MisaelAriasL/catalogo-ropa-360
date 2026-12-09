<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Panel → Categorías (usuario y administrador): crear, editar y borrar.
 * Solo se borra una categoría vacía (sin prendas), para que no se pierda nada.
 * La dirección (slug) se arma con el nombre al crearla y no cambia: la usan los filtros del catálogo.
 */
class CategoriaController extends Controller
{
    public function index(): View
    {
        return view('panel.categorias.index', [
            'categorias' => Categoria::withCount('productos')->orderBy('orden')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('panel.categorias.formulario', ['categoria' => new Categoria]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);
        $categoria = new Categoria($datos);
        $categoria->slug = $this->slugUnico($datos['nombre']);
        $categoria->orden = (int) Categoria::max('orden') + 1;   // las nuevas van al final
        $categoria->save();

        return redirect()->route('panel.categorias.index')->with('aviso', "Categoría «{$categoria->nombre}» creada ✓");
    }

    public function edit(Categoria $categoria): View
    {
        return view('panel.categorias.formulario', ['categoria' => $categoria]);
    }

    public function update(Request $request, Categoria $categoria): RedirectResponse
    {
        $categoria->fill($this->validar($request, $categoria))->save();

        return redirect()->route('panel.categorias.index')->with('aviso', "Categoría «{$categoria->nombre}» guardada ✓");
    }

    public function destroy(Categoria $categoria): RedirectResponse
    {
        $cantidad = $categoria->productos()->count();
        if ($cantidad > 0) {
            return back()->withErrors(['categoria' => "«{$categoria->nombre}» tiene {$cantidad} ".($cantidad === 1 ? 'prenda' : 'prendas')
                .': no se puede borrar. Primero cámbialas de categoría o bórralas.']);
        }

        $nombre = $categoria->nombre;
        $categoria->delete();

        return redirect()->route('panel.categorias.index')->with('aviso', "Categoría «{$nombre}» borrada.");
    }

    private function validar(Request $request, ?Categoria $categoria = null): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:80', Rule::unique('categorias', 'nombre')->ignore($categoria?->id)],
            'composicion' => ['nullable', 'string', 'max:500'],
            'cuidados' => ['nullable', 'string', 'max:500'],
        ], [
            'nombre.unique' => 'Ya hay una categoría con ese nombre.',
        ], ['nombre' => 'nombre de la categoría']);
    }

    /** "Juegos de fútbol" → "juegos-de-futbol" (y "-2" si ya existe). */
    private function slugUnico(string $nombre): string
    {
        $base = Str::limit(Str::slug($nombre) ?: 'categoria', 50, '');
        $slug = $base;
        for ($n = 2; Categoria::where('slug', $slug)->exists(); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }
}
