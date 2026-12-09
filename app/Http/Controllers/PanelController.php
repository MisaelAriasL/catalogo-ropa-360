<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\FotoProducto;
use App\Models\Giro;
use App\Models\Producto;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * /panel es la única puerta al sistema:
 * - sin sesión → pantalla de ingreso con el diseño de la marca;
 * - con sesión → inicio del panel.
 */
class PanelController extends Controller
{
    public function inicio(): View
    {
        if (! Auth::check()) {
            return view('auth.login', [
                'ajustes' => Ajuste::todos(),
                'soporteWhatsapp' => config('tienda.soporte_whatsapp'),
            ]);
        }

        return view('panel.inicio', [
            'totalPrendas' => Producto::count(),
            'prendasVisibles' => Producto::where('visible', true)->count(),
            'girosPublicados' => Giro::where('publicado', true)->count(),
            'fotosConError' => FotoProducto::with('producto')->where('estado', 'error')->get(),
            // Trabajos que esperan hace más de 1 minuto: la cola (php artisan queue:work) no está encendida.
            'colaDetenida' => DB::table('jobs')->where('created_at', '<', now()->subMinute()->timestamp)->exists(),
        ]);
    }
}
