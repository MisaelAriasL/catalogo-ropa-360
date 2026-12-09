<x-app-layout>
    <x-slot name="titulo">Prendas</x-slot>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-titulo text-3xl tracking-wide text-texto">Prendas</h2>
                <p class="text-sm text-suave">{{ $total }} en total · arrastra <span aria-hidden="true">⠿</span> para cambiar el orden del catálogo</p>
            </div>
            <a href="{{ route('panel.prendas.create') }}" class="boton-p">+ Nueva prenda</a>
        </div>
    </x-slot>

    <div class="py-8" x-data="{ borrar: null }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Filtros --}}
            <form method="GET" action="{{ route('panel.prendas.index') }}" class="caja grid gap-4 sm:grid-cols-[1fr_auto_auto_auto] items-end">
                <div>
                    <label for="q" class="etiqueta">Buscar</label>
                    <input id="q" name="q" type="search" value="{{ $filtros['q'] }}" placeholder="Nombre de la prenda…" class="campo mt-1">
                </div>
                <div>
                    <label for="categoria" class="etiqueta">Categoría</label>
                    <select id="categoria" name="categoria" class="campo mt-1">
                        <option value="">Todas</option>
                        @foreach ($categorias as $categoria)
                            <option value="{{ $categoria->slug }}" @selected($filtros['categoria'] === $categoria->slug)>{{ $categoria->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="estado" class="etiqueta">Estado</label>
                    <select id="estado" name="estado" class="campo mt-1">
                        <option value="">Visibles y ocultas</option>
                        <option value="visibles" @selected($filtros['estado'] === 'visibles')>Solo visibles</option>
                        <option value="ocultas" @selected($filtros['estado'] === 'ocultas')>Solo ocultas</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button class="boton-s" type="submit">Filtrar</button>
                    @if ($filtros['q'] !== '' || $filtros['categoria'] || $filtros['estado'])
                        <a href="{{ route('panel.prendas.index') }}" class="boton-s">Limpiar</a>
                    @endif
                </div>
            </form>

            {{-- Lista (se puede arrastrar para ordenar) --}}
            <div class="caja p-0 overflow-hidden" x-data="listaPrendas(@js(route('panel.prendas.ordenar')))">
                @if ($prendas->isEmpty())
                    <p class="p-8 text-center text-suave">No hay prendas con esos filtros.</p>
                @else
                    <ul x-ref="filas" class="divide-y divide-linea">
                        @foreach ($prendas as $prenda)
                            @php($frente = $prenda->fotos->firstWhere('lado', 'frente'))
                            <li data-id="{{ $prenda->id }}" class="flex items-center gap-3 sm:gap-4 px-3 sm:px-5 py-3 bg-panel/30 {{ $prenda->visible ? '' : 'opacity-50' }}">
                                <button type="button" data-arrastrar class="cursor-grab px-1 text-xl leading-none text-suave hover:text-acento active:cursor-grabbing" aria-label="Arrastrar para ordenar {{ $prenda->nombre }}" title="Arrastrar para ordenar">⠿</button>

                                <div class="h-16 w-12 shrink-0 overflow-hidden rounded-lg bg-fondo">
                                    @if ($frente?->ruta)
                                        <img src="{{ asset('storage/'.$frente->ruta) }}" alt="" class="h-full w-full object-contain" loading="lazy">
                                    @endif
                                </div>

                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('panel.prendas.edit', $prenda) }}" class="block truncate font-semibold text-texto hover:text-acento">{{ $prenda->nombre }}</a>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-suave">
                                        <span>{{ $prenda->categoria->nombre }}</span>
                                        <span aria-hidden="true">·</span>
                                        <span class="font-semibold text-detalle">{{ \App\Models\Ajuste::valor('moneda') }} {{ $prenda->precioTexto() }}</span>
                                        @if ($prenda->nuevo)<span class="chip bg-acento/20 text-acento">Nuevo</span>@endif
                                        @if ($prenda->girosPublicados->isNotEmpty())<span class="chip bg-brillo/15 text-brillo">360° · {{ $prenda->girosPublicados->count() }}</span>@endif
                                        @if ($frente && in_array($frente->estado, ['pendiente', 'procesando']))<span class="chip bg-panel text-detalle">Procesando foto…</span>@endif
                                        @if ($frente?->estado === 'error')<span class="chip bg-red-500/20 text-red-300">Error en la foto</span>@endif
                                    </div>
                                </div>

                                {{-- Interruptor visible / oculta --}}
                                <button type="button" role="switch" aria-checked="{{ $prenda->visible ? 'true' : 'false' }}"
                                        data-url="{{ route('panel.prendas.visible', $prenda) }}"
                                        @click="alternarVisible($el)"
                                        class="group relative inline-flex h-6 w-11 shrink-0 items-center rounded-full bg-fondo border border-linea transition aria-checked:bg-acento"
                                        aria-label="Mostrar {{ $prenda->nombre }} en el catálogo" title="Visible en el catálogo">
                                    <span class="inline-block h-4 w-4 translate-x-1 rounded-full bg-suave transition group-aria-checked:translate-x-6 group-aria-checked:bg-sobre-acento"></span>
                                </button>

                                <div class="hidden md:flex items-center gap-2">
                                    <a href="{{ route('prenda', $prenda) }}" class="boton-s px-3">Ver</a>
                                    <a href="{{ route('panel.prendas.edit', $prenda) }}" class="boton-s px-3">✎ Editar</a>
                                    <button type="button" class="boton-s px-3 hover:border-red-400 hover:text-red-300"
                                            @click="borrar = { nombre: @js($prenda->nombre), url: @js(route('panel.prendas.destroy', $prenda)) }">Borrar</button>
                                </div>
                                <a href="{{ route('panel.prendas.edit', $prenda) }}" class="md:hidden boton-s px-3" aria-label="Editar {{ $prenda->nombre }}">✎</a>
                            </li>
                        @endforeach
                    </ul>
                @endif

                {{-- Aviso flotante: "Orden guardado", "Quedó oculta"… --}}
                <p x-show="mensaje" x-transition x-text="mensaje" role="status"
                   class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 rounded-full bg-acento px-5 py-2 text-sm font-semibold text-sobre-acento shadow-lg"></p>
            </div>
        </div>

        @include('panel.prendas.partials.confirmar-borrar')
    </div>
</x-app-layout>
