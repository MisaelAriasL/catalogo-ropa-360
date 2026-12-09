<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\AjustesRequest;
use App\Models\Ajuste;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Panel → Ajustes de la tienda.
 *  - Contacto, redes, color, textos de la portada y catálogo: usuario y administrador.
 *  - Nombre de la marca y logo: solo el administrador.
 */
class AjusteController extends Controller
{
    public function edit(): View
    {
        return view('panel.ajustes', ['ajustes' => Ajuste::todos()]);
    }

    public function update(AjustesRequest $request): RedirectResponse
    {
        foreach ($request->validated() as $clave => $valor) {
            Ajuste::guardar($clave, is_bool($valor) ? ($valor ? '1' : '0') : ($valor === null ? '' : (string) $valor));
        }

        return redirect()->route('panel.ajustes')->with('aviso', 'Ajustes guardados ✓');
    }

    /** Nombre de la marca y logo (solo administrador: lo protege la ruta). */
    public function marca(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'marca' => ['required', 'string', 'max:40'],
            // Sin SVG: un SVG puede llevar código escondido.
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:min_width=40,min_height=20'],
            'quitar_logo' => ['nullable', 'boolean'],
        ], [
            'logo.mimes' => 'El logo debe ser PNG, JPG o WEBP (mejor PNG con fondo transparente).',
            'logo.max' => 'El logo pesa más de 2 MB.',
        ], ['marca' => 'nombre de la marca']);

        Ajuste::guardar('marca', trim($datos['marca']));

        $anterior = Ajuste::valor('logo');
        if ($request->hasFile('logo')) {
            $archivo = $request->file('logo');
            $ruta = $archivo->storeAs('marca', 'logo-'.Str::random(8).'.'.($archivo->guessExtension() ?: 'png'), 'public');
            Ajuste::guardar('logo', $ruta);
            $this->borrarLogo($anterior);
        } elseif ($request->boolean('quitar_logo')) {
            Ajuste::guardar('logo', '');
            $this->borrarLogo($anterior);
        }

        return redirect()->route('panel.ajustes')->with('aviso', 'Marca guardada ✓');
    }

    private function borrarLogo(?string $ruta): void
    {
        if ($ruta && str_starts_with($ruta, 'marca/') && ! str_contains($ruta, '..')) {
            Storage::disk('public')->delete($ruta);
        }
    }
}
