@php($editando = $categoria->exists)
<x-app-layout>
    <x-slot name="titulo">{{ $editando ? $categoria->nombre : 'Nueva categoría' }}</x-slot>
    <x-slot name="header">
        <a href="{{ route('panel.categorias.index') }}" class="text-sm text-suave hover:text-acento">← Categorías</a>
        <h2 class="font-titulo text-3xl tracking-wide text-texto">{{ $editando ? 'Editar: '.$categoria->nombre : 'Nueva categoría' }}</h2>
    </x-slot>

    <form method="POST" action="{{ $editando ? route('panel.categorias.update', $categoria) : route('panel.categorias.store') }}"
          class="max-w-2xl mx-auto px-4 py-8 sm:px-6 lg:px-8 space-y-6">
        @csrf
        @if ($editando) @method('PUT') @endif

        <section class="caja space-y-5">
            <div>
                <label for="nombre" class="etiqueta">Nombre</label>
                <input id="nombre" name="nombre" type="text" maxlength="80" required class="campo mt-1" value="{{ old('nombre', $categoria->nombre) }}" placeholder="Ej. Poleras de entrenamiento">
                <x-input-error :messages="$errors->get('nombre')" class="mt-1" />
                <p class="mt-1 text-xs text-suave">Es el nombre del filtro en el catálogo.</p>
            </div>
            <div>
                <label for="composicion" class="etiqueta">Composición (texto por defecto)</label>
                <textarea id="composicion" name="composicion" rows="2" maxlength="500" class="campo mt-1">{{ old('composicion', $categoria->composicion) }}</textarea>
            </div>
            <div>
                <label for="cuidados" class="etiqueta">Cuidados (texto por defecto)</label>
                <textarea id="cuidados" name="cuidados" rows="2" maxlength="500" class="campo mt-1">{{ old('cuidados', $categoria->cuidados) }}</textarea>
                <p class="mt-1 text-xs text-suave">Al crear una prenda de esta categoría, estos textos se copian solos (después se pueden cambiar en cada prenda).</p>
            </div>
        </section>

        <div class="flex gap-3">
            <button type="submit" class="boton-p py-3">{{ $editando ? 'Guardar' : 'Crear categoría' }}</button>
            <a href="{{ route('panel.categorias.index') }}" class="boton-s py-3">Cancelar</a>
        </div>
    </form>
</x-app-layout>
