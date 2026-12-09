<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\UsuarioRequest;
use App\Models\RegistroIngreso;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Panel → Usuarios (solo administrador): crear cuentas, cambiar contraseñas, rol y activar/desactivar.
 * No se borran cuentas: se desactivan (así queda el historial de ingresos).
 */
class UsuarioController extends Controller
{
    public function index(): View
    {
        return view('panel.usuarios.index', [
            'usuarios' => User::orderBy('rol')->orderBy('name')->get(),
            'ingresos' => RegistroIngreso::with('user')->latest('id')->limit(30)->get(),
        ]);
    }

    public function create(): View
    {
        return view('panel.usuarios.formulario', ['cuenta' => new User(['rol' => User::ROL_USUARIO])]);
    }

    public function store(UsuarioRequest $request): RedirectResponse
    {
        $cuenta = new User($request->safe()->only(['name', 'usuario', 'email', 'password']));
        $cuenta->forceFill([
            'rol' => $request->validated('rol'),
            'activo' => $request->validated('activo'),
            'email_verified_at' => now(),
        ])->save();

        return redirect()->route('panel.usuarios.index')->with('aviso', "Cuenta «{$cuenta->usuario}» creada.");
    }

    public function edit(User $usuario): View
    {
        return view('panel.usuarios.formulario', ['cuenta' => $usuario]);
    }

    public function update(UsuarioRequest $request, User $usuario): RedirectResponse
    {
        $esUnoMismo = $request->user()->is($usuario);

        // Uno mismo no puede quitarse el rol de administrador ni desactivarse (se quedaría sin acceso).
        if ($esUnoMismo && ($request->validated('rol') !== User::ROL_ADMINISTRADOR || ! $request->validated('activo'))) {
            return back()->withInput()->withErrors(['rol' => 'No puedes quitarte el rol de administrador ni desactivar tu propia cuenta.']);
        }

        DB::transaction(function () use ($request, $usuario) {
            $usuario->fill($request->safe()->only(['name', 'usuario', 'email']));
            if ($request->filled('password')) {
                $usuario->password = $request->validated('password');
            }
            $usuario->forceFill([
                'rol' => $request->validated('rol'),
                'activo' => $request->validated('activo'),
            ]);

            // Contraseña nueva o cuenta desactivada: se cierran sus sesiones abiertas en otros equipos.
            if (! $request->user()->is($usuario) && ($request->filled('password') || ! $usuario->activo)) {
                $usuario->setRememberToken(Str::random(60));
                DB::table('sessions')->where('user_id', $usuario->id)->delete();
            }

            $usuario->save();
        });

        $aviso = "Cuenta «{$usuario->usuario}» guardada.";
        if ($request->filled('password')) {
            $aviso .= ' La contraseña fue cambiada.';
        }

        return redirect()->route('panel.usuarios.index')->with('aviso', $aviso);
    }
}
