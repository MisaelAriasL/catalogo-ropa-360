<x-app-layout>
    <x-slot name="header">
        <h2 class="font-titulo text-3xl tracking-wide text-texto">Hola, {{ Auth::user()->name }}</h2>
        <p class="text-sm text-suave">Desde aquí manejas el catálogo de tu tienda.</p>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if ($colaDetenida)
                <div class="rounded-xl border border-red-400/50 bg-red-500/10 px-4 py-3 text-sm text-red-200" role="alert">
                    <strong>Hay fotos esperando hace más de un minuto.</strong> Parece que el procesador en segundo plano está apagado.
                    @can('administrador') Enciéndelo con <code class="rounded bg-fondo px-1">php artisan queue:work</code> (o abre <code class="rounded bg-fondo px-1">iniciar.bat</code>). @else Avisa al administrador. @endcan
                </div>
            @endif

            <div class="grid gap-4 sm:grid-cols-3">
                <a href="{{ route('panel.prendas.index') }}" class="caja block hover:border-acento transition">
                    <p class="etiqueta">Prendas</p>
                    <p class="mt-2 font-titulo text-5xl text-texto">{{ $totalPrendas }}</p>
                </a>
                <a href="{{ route('panel.prendas.index', ['estado' => 'visibles']) }}" class="caja block hover:border-acento transition">
                    <p class="etiqueta">Visibles en el catálogo</p>
                    <p class="mt-2 font-titulo text-5xl text-texto">{{ $prendasVisibles }}</p>
                </a>
                <div class="caja">
                    <p class="etiqueta">Giros 360° publicados</p>
                    <p class="mt-2 font-titulo text-5xl text-brillo">{{ $girosPublicados }}</p>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <a href="{{ route('panel.prendas.create') }}" class="caja block hover:border-acento transition">
                    <p class="text-2xl" aria-hidden="true">＋</p>
                    <p class="mt-2 font-semibold">Nueva prenda</p>
                    <p class="text-sm text-suave">Nombre, precio, la foto (el fondo se quita solo) y el video del modelo.</p>
                </a>
                <a href="{{ route('panel.prendas.index') }}" class="caja block hover:border-acento transition">
                    <p class="text-2xl" aria-hidden="true">⠿</p>
                    <p class="mt-2 font-semibold">Ordenar y ocultar</p>
                    <p class="text-sm text-suave">Arrastra para cambiar el orden; oculta las agotadas.</p>
                </a>
                <a href="{{ route('inicio') }}" class="caja block hover:border-acento transition">
                    <p class="text-2xl" aria-hidden="true">→</p>
                    <p class="mt-2 font-semibold">Ver mi catálogo</p>
                    <p class="text-sm text-suave">Como lo ven tus clientes, con los botones ✎ Editar.</p>
                </a>
            </div>

            @if ($fotosConError->isNotEmpty())
                <section class="caja" aria-labelledby="t-errores">
                    <h3 id="t-errores" class="font-titulo text-xl tracking-wide">Fotos que no se pudieron procesar</h3>
                    <ul class="mt-3 space-y-2 text-sm">
                        @foreach ($fotosConError as $foto)
                            <li>
                                <a href="{{ route('panel.prendas.edit', $foto->producto) }}" class="font-semibold text-acento hover:underline">{{ $foto->producto->nombre }}</a>
                                <span class="text-suave">({{ $foto->lado }}): {{ $foto->error }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <div class="caja text-sm text-suave">
                <p class="font-semibold text-texto">Próximamente</p>
                <ul class="mt-2 list-disc ps-5 space-y-1">
                    <li>Videos de Flow → giro 360° en los modelos (etapa 4).</li>
                    <li>Ajustes de la tienda: marca, logo, WhatsApp, redes y colores (etapa 5).</li>
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>
