<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Ajuste;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Guarda el color de la tienda que se eligió con el botón COLOR del catálogo.
 * Lo ven todos: compradores, pantalla de ingreso y panel.
 */
class TemaController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'tema' => ['required', Rule::in(config('tienda.temas'))],
        ]);

        Ajuste::guardar('tema', $datos['tema']);

        return response()->json(['tema' => $datos['tema']]);
    }
}
