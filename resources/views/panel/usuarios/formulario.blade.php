@php
    $editando = $cuenta->exists;
    $esUnoMismo = $editando && auth()->user()->is($cuenta);
@endphp

<x-app-layout>
    <x-slot name="titulo">{{ $editando ? $cuenta->usuario : 'Nuevo usuario' }}</x-slot>
    <x-slot name="header">
        <a href="{{ route('panel.usuarios.index') }}" class="text-sm text-suave hover:text-acento">← Usuarios</a>
        <h2 class="font-titulo text-3xl tracking-wide text-texto">{{ $editando ? 'Editar: '.$cuenta->usuario : 'Nuevo usuario' }}</h2>
    </x-slot>

    <div class="py-8">
        <form method="POST" action="{{ $editando ? route('panel.usuarios.update', $cuenta) : route('panel.usuarios.store') }}"
              class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @csrf
            @if ($editando) @method('PUT') @endif

            <section class="caja space-y-5">
                <h3 class="font-titulo text-xl tracking-wide">Datos de la cuenta</h3>
                <div>
                    <label for="name" class="etiqueta">Nombre</label>
                    <input id="name" name="name" type="text" required class="campo mt-1" value="{{ old('name', $cuenta->name) }}" placeholder="Ej. ASFALTO">
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="usuario" class="etiqueta">Usuario (para ingresar)</label>
                        <input id="usuario" name="usuario" type="text" required autocomplete="off" class="campo mt-1" value="{{ old('usuario', $cuenta->usuario) }}" placeholder="asfalto">
                        <x-input-error :messages="$errors->get('usuario')" class="mt-1" />
                    </div>
                    <div>
                        <label for="email" class="etiqueta">Correo</label>
                        <input id="email" name="email" type="email" required autocomplete="off" class="campo mt-1" value="{{ old('email', $cuenta->email) }}">
                        <x-input-error :messages="$errors->get('email')" class="mt-1" />
                    </div>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="rol" class="etiqueta">Rol</label>
                        <select id="rol" name="rol" class="campo mt-1" @disabled($esUnoMismo)>
                            <option value="usuario" @selected(old('rol', $cuenta->rol) === 'usuario')>Usuario — prendas, videos y ajustes de su tienda</option>
                            <option value="administrador" @selected(old('rol', $cuenta->rol) === 'administrador')>Administrador — todo, más usuarios, logo y marca</option>
                        </select>
                        @if ($esUnoMismo)
                            {{-- Un campo desactivado no se envía: se manda el valor actual aparte. --}}
                            <input type="hidden" name="rol" value="{{ $cuenta->rol }}">
                            <p class="mt-1 text-xs text-suave">No puedes cambiar tu propio rol.</p>
                        @endif
                        <x-input-error :messages="$errors->get('rol')" class="mt-1" />
                    </div>
                    <div class="flex items-end">
                        @if ($esUnoMismo)
                            <input type="hidden" name="activo" value="1">
                            <p class="text-sm text-suave">Tu cuenta siempre queda activa.</p>
                        @else
                            <label class="flex items-center gap-2 text-sm pb-2">
                                <input type="checkbox" name="activo" value="1" class="rounded border-linea bg-fondo text-acento" @checked(old('activo', $cuenta->exists ? $cuenta->activo : true))>
                                Cuenta activa (puede ingresar)
                            </label>
                        @endif
                    </div>
                </div>
            </section>

            <section class="caja space-y-5">
                <h3 class="font-titulo text-xl tracking-wide">{{ $editando ? 'Cambiar contraseña' : 'Contraseña' }}</h3>
                @if ($editando)
                    <p class="text-sm text-suave">Déjala vacía para no cambiarla. Si la cambias, se cierran las sesiones abiertas de esa cuenta.</p>
                @endif
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="password" class="etiqueta">{{ $editando ? 'Contraseña nueva' : 'Contraseña' }}</label>
                        <input id="password" name="password" type="password" autocomplete="new-password" class="campo mt-1" @required(! $editando)>
                        <x-input-error :messages="$errors->get('password')" class="mt-1" />
                    </div>
                    <div>
                        <label for="password_confirmation" class="etiqueta">Repetir contraseña</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="campo mt-1" @required(! $editando)>
                    </div>
                </div>
            </section>

            <div class="flex gap-3">
                <button type="submit" class="boton-p">{{ $editando ? 'Guardar' : 'Crear usuario' }}</button>
                <a href="{{ route('panel.usuarios.index') }}" class="boton-s">Cancelar</a>
            </div>
        </form>
    </div>
</x-app-layout>
