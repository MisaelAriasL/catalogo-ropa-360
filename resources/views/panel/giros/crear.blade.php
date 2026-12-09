{{-- Subir el video de Flow de una prenda que ya existe: directo al archivo (el modelo es la persona del video). --}}
<x-app-layout>
    <x-slot name="titulo">Video del modelo · {{ $producto->nombre }}</x-slot>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <a href="{{ route('panel.prendas.edit', $producto) }}" class="text-sm text-suave hover:text-acento">← {{ $producto->nombre }}</a>
                <h2 class="font-titulo text-3xl tracking-wide text-texto">{{ $yaTiene ? 'Cambiar el modelo' : 'Agregar el modelo' }}</h2>
                <p class="text-sm text-suave">Sube el video de Flow del modelo girando con la prenda puesta: esa persona será el modelo de esta prenda.</p>
            </div>
            <a href="{{ route('panel.guia-flow') }}" class="boton-s" target="_blank">¿Cómo hago el video? Guía de Flow</a>
        </div>
    </x-slot>

    <div x-data="{ borrar: null }">
    {{-- ========== Los videos que ya se subieron de esta prenda ========== --}}
    @if ($subidos->isNotEmpty())
        <section class="max-w-6xl mx-auto px-4 pt-8 sm:px-6 lg:px-8">
            <div class="caja space-y-6">
                <div>
                    <h3 class="font-titulo text-xl tracking-wide">Videos que ya subiste</h3>
                    <p class="text-sm text-suave">Elige cuál se muestra en el catálogo (uno de hombre y uno de mujer) y borra los que no quieras.</p>
                </div>

                @foreach ($subidos as $g => $lista)
                    <div>
                        <p class="etiqueta">{{ ucfirst($g) }}</p>
                        <ul class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach ($lista as $giro)
                                <li class="flex flex-col rounded-2xl border p-3 {{ $giro->publicado ? 'border-brillo/60 bg-brillo/5' : 'border-linea' }}">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-semibold text-texto">Modelo {{ $loop->iteration }}</span>
                                        @if ($giro->publicado)
                                            <span class="chip bg-brillo/15 text-brillo">En uso</span>
                                        @elseif ($giro->enProceso())
                                            <span class="chip bg-panel text-detalle">Armando el giro…</span>
                                        @elseif ($giro->estado === 'error')
                                            <span class="chip bg-red-500/20 text-red-300">Error</span>
                                        @else
                                            <span class="chip bg-panel text-suave">Sin publicar</span>
                                        @endif
                                    </div>

                                    @if ($giro->video_original)
                                        <video src="{{ route('panel.prendas.giros.video', [$producto, $giro]) }}" controls muted playsinline preload="metadata"
                                               class="mt-3 aspect-[9/16] max-h-80 w-full rounded-xl bg-black object-contain"
                                               aria-label="Video de {{ $g }}, modelo {{ $loop->iteration }}"></video>
                                    @else
                                        <img src="{{ asset('storage/'.$giro->fotoPublicada('frente')) }}" alt="Modelo de ejemplo ({{ $g }})"
                                             class="mt-3 aspect-[9/16] max-h-80 w-full rounded-xl bg-fondo object-contain">
                                        <p class="mt-1 text-xs text-suave">De ejemplo (sin video)</p>
                                    @endif

                                    <p class="mt-2 text-xs text-suave">Subido el {{ $giro->created_at?->format('d/m/Y H:i') }}</p>

                                    <div class="mt-3 flex flex-wrap items-center gap-3">
                                        @if (! $giro->publicado && $giro->estado === 'listo')
                                            <form method="POST" action="{{ route('panel.prendas.giros.usar', [$producto, $giro]) }}">
                                                @csrf
                                                <button class="text-xs font-bold text-acento hover:underline">Usar este</button>
                                            </form>
                                        @endif
                                        <a href="{{ route('panel.prendas.giros.show', [$producto, $giro]) }}" class="text-xs font-bold text-texto hover:underline">Ver giro</a>
                                        <button type="button" class="ms-auto text-xs font-bold text-red-300 hover:text-red-200"
                                                @click="borrar = { titulo: '¿Borrar este video?', nombre: @js(ucfirst($g).' · Modelo '.$loop->iteration), detalle: @js($giro->publicado ? 'con su giro. Es el que se ve en el catálogo: dejará de verse.' : 'con su giro.'), url: @js(route('panel.prendas.giros.destroy', [$producto, $giro, 'desde' => 'subir'])) }">
                                            Borrar
                                        </button>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <form method="POST" enctype="multipart/form-data" action="{{ route('panel.prendas.giros.store', $producto) }}"
          class="max-w-6xl mx-auto px-4 py-8 sm:px-6 lg:px-8 space-y-6"
          x-data="marcarVuelta({ modo: @js(old('modo', 'auto')), maxMb: {{ $maxMb }} })"
          @submit="revisar($event)">
        @csrf

        @if ($errors->any())
            <div class="rounded-xl border border-red-400/50 bg-red-500/10 px-4 py-3 text-sm text-red-200" role="alert">
                <ul class="list-disc ps-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="caja space-y-5">
            <div class="flex flex-wrap items-end gap-6">
                @if (count($grupos) > 1)
                    <fieldset>
                        <legend class="etiqueta">El modelo del video es</legend>
                        <div class="mt-2 flex gap-2">
                            @foreach ($grupos as $g)
                                <label class="opcion">
                                    <input type="radio" name="grupo" value="{{ $g }}" class="sr-only" @checked($grupo === $g)>
                                    <span>{{ ucfirst($g) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @else
                    <p class="text-sm"><span class="etiqueta">Modelo</span> <span class="chip bg-acento/15 text-acento">{{ ucfirst($grupos[0]) }}</span></p>
                @endif

                <label class="block min-w-0 flex-1">
                    <span class="etiqueta">Video de Flow (MP4, hasta {{ $maxMb }} MB, máximo 30 s)</span>
                    <input type="file" name="video" accept="video/mp4,video/quicktime,video/webm" required @change="elegirArchivo($event)"
                           class="mt-2 block w-full text-sm text-suave file:me-3 file:rounded-full file:border-0 file:bg-acento file:px-4 file:py-2 file:text-xs file:font-bold file:text-sobre-acento hover:file:bg-brillo">
                </label>
            </div>
            @if ($yaTiene)
                <p class="text-xs text-suave">El video anterior no se borra: queda como otro modelo y después eliges cuál se muestra en el catálogo.</p>
            @endif

            @include('panel.giros.partials.marcar-vuelta')
        </section>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="boton-p py-3" :disabled="enviando">
                <span x-show="!enviando">Subir y armar el giro</span>
                <span x-show="enviando" x-cloak>Subiendo el video… no cierres la página</span>
            </button>
            <a href="{{ route('panel.prendas.edit', $producto) }}" class="boton-s py-3">Cancelar</a>
        </div>
    </form>

    @include('panel.prendas.partials.confirmar-borrar')
    </div>
</x-app-layout>
