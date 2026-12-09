<x-app-layout>
    <x-slot name="titulo">Usuarios</x-slot>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-titulo text-3xl tracking-wide text-texto">Usuarios</h2>
                <p class="text-sm text-suave">Cuentas que pueden entrar por /panel. Solo el administrador ve esta sección.</p>
            </div>
            <a href="{{ route('panel.usuarios.create') }}" class="boton-p">+ Nuevo usuario</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <div class="caja relative p-0 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left text-xs uppercase tracking-wider text-suave">
                        <tr class="border-b border-linea">
                            <th class="px-5 py-3">Nombre</th>
                            <th class="px-5 py-3">Usuario</th>
                            <th class="px-5 py-3 hidden md:table-cell">Correo</th>
                            <th class="px-5 py-3">Rol</th>
                            <th class="px-5 py-3">Estado</th>
                            <th class="px-5 py-3 hidden lg:table-cell">Último ingreso</th>
                            <th class="px-5 py-3"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-linea">
                        @foreach ($usuarios as $cuenta)
                            <tr class="{{ $cuenta->activo ? '' : 'opacity-50' }}">
                                <td class="px-5 py-3 font-semibold">{{ $cuenta->name }} @if (auth()->user()->is($cuenta))<span class="chip bg-panel text-suave">tú</span>@endif</td>
                                <td class="px-5 py-3 text-detalle">{{ $cuenta->usuario }}</td>
                                <td class="px-5 py-3 hidden md:table-cell text-suave">{{ $cuenta->email }}</td>
                                <td class="px-5 py-3"><span class="chip {{ $cuenta->esAdministrador() ? 'bg-brillo/15 text-brillo' : 'bg-acento/15 text-acento' }}">{{ $cuenta->nombreRol() }}</span></td>
                                <td class="px-5 py-3">{{ $cuenta->activo ? 'Activa' : 'Desactivada' }}</td>
                                <td class="px-5 py-3 hidden lg:table-cell text-suave">{{ $cuenta->ultimo_ingreso_en?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td class="px-5 py-3 text-right"><a href="{{ route('panel.usuarios.edit', $cuenta) }}" class="boton-s px-3">Editar / contraseña</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <section class="caja relative p-0 overflow-x-auto" aria-labelledby="t-ingresos">
                <h3 id="t-ingresos" class="px-5 pt-5 font-titulo text-xl tracking-wide">Últimos intentos de ingreso</h3>
                <p class="px-5 text-xs text-suave">Sirve para ver si alguien está probando contraseñas.</p>
                <table class="mt-3 w-full text-sm">
                    <thead class="text-left text-xs uppercase tracking-wider text-suave">
                        <tr class="border-b border-linea">
                            <th class="px-5 py-2">Fecha</th>
                            <th class="px-5 py-2">Escribió</th>
                            <th class="px-5 py-2">Resultado</th>
                            <th class="px-5 py-2 hidden md:table-cell">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-linea">
                        @forelse ($ingresos as $ingreso)
                            @php($colores = ['correcto' => 'bg-brillo/15 text-brillo', 'fallido' => 'bg-red-500/20 text-red-300', 'bloqueado' => 'bg-red-500/30 text-red-200', 'inactivo' => 'bg-panel text-suave'])
                            <tr>
                                <td class="px-5 py-2 text-suave whitespace-nowrap">{{ $ingreso->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-5 py-2">{{ $ingreso->login }}</td>
                                <td class="px-5 py-2"><span class="chip {{ $colores[$ingreso->resultado] ?? '' }}">{{ ucfirst($ingreso->resultado) }}</span></td>
                                <td class="px-5 py-2 hidden md:table-cell text-suave">{{ $ingreso->ip }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-4 text-suave">Todavía no hay ingresos registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</x-app-layout>
