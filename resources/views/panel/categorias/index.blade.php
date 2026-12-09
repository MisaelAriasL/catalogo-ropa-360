<x-app-layout>
    <x-slot name="titulo">Categorías</x-slot>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <a href="{{ route('panel.ajustes') }}" class="text-sm text-suave hover:text-acento">← Ajustes</a>
                <h2 class="font-titulo text-3xl tracking-wide text-texto">Categorías</h2>
                <p class="text-sm text-suave">Son los filtros del catálogo (Todo · Deportivos · …). Solo se puede borrar una categoría sin prendas.</p>
            </div>
            <a href="{{ route('panel.categorias.create') }}" class="boton-p">+ Nueva categoría</a>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto px-4 py-8 sm:px-6 lg:px-8 space-y-6" x-data="{ borrar: null }">
        @if ($errors->has('categoria'))
            <p class="rounded-xl border border-red-400/50 bg-red-500/10 px-4 py-3 text-sm text-red-200" role="alert">{{ $errors->first('categoria') }}</p>
        @endif

        <ul class="caja divide-y divide-linea p-0">
            @forelse ($categorias as $categoria)
                <li class="flex flex-wrap items-center gap-3 px-5 py-4">
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold">{{ $categoria->nombre }}</p>
                        <p class="text-xs text-suave">
                            {{ $categoria->productos_count }} {{ $categoria->productos_count === 1 ? 'prenda' : 'prendas' }}
                            @if ($categoria->productos_count === 0) · <span class="text-acento">no se ve en el catálogo hasta que tenga prendas</span>@endif
                        </p>
                    </div>
                    <a href="{{ route('panel.prendas.index', ['categoria' => $categoria->slug]) }}" class="boton-s px-3">Ver prendas</a>
                    <a href="{{ route('panel.categorias.edit', $categoria) }}" class="boton-s px-3">✎ Editar</a>
                    @if ($categoria->productos_count === 0)
                        <button type="button" class="boton-s px-3 hover:border-red-400 hover:text-red-300"
                                @click="borrar = { titulo: '¿Borrar la categoría?', nombre: @js($categoria->nombre), detalle: '(no tiene prendas).', url: @js(route('panel.categorias.destroy', $categoria)) }">Borrar</button>
                    @else
                        <span class="px-3 text-xs text-suave" title="Tiene prendas: no se puede borrar">No se puede borrar</span>
                    @endif
                </li>
            @empty
                <li class="px-5 py-8 text-center text-suave">Todavía no hay categorías.</li>
            @endforelse
        </ul>

        @include('panel.prendas.partials.confirmar-borrar')
    </div>
</x-app-layout>
