@php
    $listo = $giro->estado === \App\Models\Giro::ESTADO_LISTO;
@endphp
<x-app-layout>
    <x-slot name="titulo">Modelo {{ $giro->etiqueta() }} · {{ $producto->nombre }}</x-slot>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <a href="{{ route('panel.prendas.edit', $producto) }}" class="text-sm text-suave hover:text-acento">← {{ $producto->nombre }}</a>
                <h2 class="font-titulo text-3xl tracking-wide text-texto">Giro 360° · {{ $giro->etiqueta() }}</h2>
                <p class="mt-1 flex flex-wrap gap-2 text-sm">
                    @if ($giro->publicado)
                        <span class="chip bg-brillo/15 text-brillo">En uso · lo ven tus clientes</span>
                    @else
                        <span class="chip bg-panel text-suave">No se muestra en el catálogo</span>
                    @endif
                    @if ($borradorNuevo && $giro->publicado)
                        <span class="chip bg-acento/20 text-acento">Hay una versión nueva sin publicar</span>
                    @endif
                </p>
            </div>
            <a href="{{ route('prenda', $producto) }}" class="boton-s">Ver en el catálogo</a>
        </div>
    </x-slot>

    <div class="max-w-6xl mx-auto px-4 py-8 sm:px-6 lg:px-8 space-y-6" x-data="{ borrar: null }">
        @if ($errors->has('giro'))
            <p class="rounded-xl border border-red-400/50 bg-red-500/10 px-4 py-3 text-sm text-red-200" role="alert">{{ $errors->first('giro') }}</p>
        @endif

        {{-- ========== Procesando ========== --}}
        @if ($giro->enProceso())
            <section class="caja text-center" x-data="estadoGiro(@js(route('panel.prendas.giros.estado', [$producto, $giro])), @js(['estado' => $giro->estado, 'progreso' => $giro->progreso]))">
                <p class="font-titulo text-2xl tracking-wide">Armando el giro 360°…</p>
                <p class="mt-1 text-sm text-suave" x-text="estado === 'pendiente' ? 'En espera para empezar' : 'Quitando el fondo de las 36 fotos y alineándolas'"></p>
                <div class="mx-auto mt-5 h-3 max-w-md overflow-hidden rounded-full bg-fondo" role="progressbar" aria-label="Avance" :aria-valuenow="progreso" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full rounded-full bg-acento transition-all duration-700" :style="{ width: Math.max(3, progreso) + '%' }"></div>
                </div>
                <p class="mt-2 font-mono text-sm text-detalle" x-text="progreso + ' %'"></p>
                <p class="mt-4 text-xs text-suave">Tarda 1 a 3 minutos. Puedes salir de esta página: el trabajo sigue solo.</p>
            </section>
        @endif

        {{-- ========== Error ========== --}}
        @if ($giro->estado === \App\Models\Giro::ESTADO_ERROR)
            <section class="rounded-2xl border border-red-400/50 bg-red-500/10 p-5 text-sm text-red-200" role="alert">
                <p class="font-semibold">No se pudo armar el giro</p>
                <p class="mt-1">{{ $giro->error }}</p>
                <p class="mt-2 text-red-200/80">Prueba marcando los puntos de la vuelta a mano (abajo) o sube otro video.</p>
            </section>
        @endif

        {{-- ========== Vista previa ========== --}}
        @if ($fotos->isNotEmpty() && ! $giro->enProceso())
            <section class="caja grid gap-6 lg:grid-cols-[1fr_300px]">
                <div>
                    <p class="etiqueta">{{ $borradorNuevo ? 'Vista previa (todavía no lo ven tus clientes)' : 'Así se ve en el catálogo' }}</p>
                    <div id="previa" class="relative isolate mx-auto mt-3 h-[60vh] max-h-[620px] rounded-2xl"
                         style="background: radial-gradient(circle at 50% 55%, color-mix(in srgb, var(--p-brillo) 18%, transparent), transparent 60%)"></div>
                    <p class="mt-2 text-center text-xs text-suave">Arrastra para girarlo. Revisa que dé una vuelta completa y pareja.</p>

                    {{-- Corrección a mano de las fotos de frente y espalda (las elige el sistema solo). --}}
                    <div class="mt-5 rounded-2xl border border-linea p-4"
                         x-data="{ actual: 1 }"
                         x-init="setInterval(() => { if (window.visorPrevia) actual = window.visorPrevia.frameActual() + 1 }, 150)">
                        <p class="font-semibold text-texto">Fotos de frente y de espalda</p>
                        <p class="mt-1 text-xs text-suave">
                            El sistema las elige solo. Si alguna no quedó bien, gira el modelo hasta la posición que quieras
                            (arrastrando, o con las flechas ← → del teclado para ir de a una foto) y pulsa el botón.
                        </p>
                        <div class="mt-4 flex flex-wrap items-center gap-3">
                            <span class="chip bg-panel font-mono text-detalle" x-text="'Foto ' + actual + ' de {{ $fotos->count() }}'">Foto 1 de {{ $fotos->count() }}</span>
                            @foreach (['frente' => 'Usar como foto de frente', 'espalda' => 'Usar como foto de espalda'] as $lado => $texto)
                                <form method="POST" action="{{ route('panel.prendas.giros.foto', [$producto, $giro]) }}">
                                    @csrf
                                    <input type="hidden" name="lado" value="{{ $lado }}">
                                    <input type="hidden" name="numero" :value="actual">
                                    <button class="boton-s">{{ $texto }}</button>
                                </form>
                            @endforeach
                        </div>
                        <div class="mt-4 grid grid-cols-2 gap-4 sm:max-w-sm">
                            @foreach (['frente' => 'Frente', 'espalda' => 'Espalda'] as $lado => $titulo)
                                <figure class="text-center">
                                    @if ($elegidas[$lado])
                                        <img src="{{ $elegidas[$lado] }}" alt="Foto de {{ strtolower($titulo) }} elegida" class="mx-auto h-40 w-auto rounded-xl bg-fondo object-contain">
                                    @endif
                                    <figcaption class="mt-1 text-xs text-suave">
                                        {{ $titulo }}@if ($giro->{'foto_'.$lado}) · foto {{ $giro->{'foto_'.$lado} }}@endif
                                    </figcaption>
                                </figure>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="space-y-4">
                    @if ($giro->avisos)
                        <div class="rounded-xl border border-amber-300/40 bg-amber-400/10 p-4 text-sm text-amber-100">
                            <p class="font-semibold">Revisa esto:</p>
                            <ul class="mt-2 list-disc space-y-1 ps-5">@foreach ($giro->avisos as $aviso)<li>{{ $aviso }}</li>@endforeach</ul>
                        </div>
                    @elseif ($listo && $giro->procesado_en)
                        <p class="rounded-xl bg-brillo/10 p-4 text-sm text-brillo">✓ Las revisiones salieron bien: vuelta completa, se ven los pies y el video tiene buen tamaño.</p>
                    @endif

                    @if ($listo && ! $giro->publicado)
                        <p class="text-sm font-semibold text-acento">Todavía no se publicó: tus clientes no lo ven. Si se ve bien, púlsalo:</p>
                    @endif
                    @if ($listo && ($borradorNuevo || ! $giro->publicado))
                        <form method="POST" action="{{ route('panel.prendas.giros.publicar', [$producto, $giro]) }}">
                            @csrf
                            <button class="boton-p w-full py-3">{{ $giro->publicado ? 'Publicar la versión nueva' : 'Usar este modelo en el catálogo' }}</button>
                        </form>
                    @endif
                    @if ($giro->publicado)
                        <form method="POST" action="{{ route('panel.prendas.giros.despublicar', [$producto, $giro]) }}">
                            @csrf
                            <button class="boton-s w-full py-3">Dejar de mostrarlo</button>
                        </form>
                    @endif
                    <button type="button" class="w-full py-2 text-xs font-bold uppercase tracking-wider text-red-300 hover:text-red-200"
                            @click="borrar = { titulo: '¿Borrar el giro?', nombre: @js('el modelo '.$giro->etiqueta()), detalle: 'con su video y sus fotos (si estaba publicado, deja de verse en el catálogo).', url: @js(route('panel.prendas.giros.destroy', [$producto, $giro])) }">Borrar este giro</button>
                    @if ($giro->duracion)
                        <p class="text-xs text-suave">Video: {{ $giro->ancho_video }}×{{ $giro->alto_video }} · {{ number_format($giro->duracion, 1, ',', '') }} s{{ $giro->sin_pies ? ' · sin pies' : '' }}</p>
                    @endif
                </div>
            </section>
        @endif

        {{-- ========== Ajustar la vuelta (mismo video, otros puntos) ========== --}}
        @if ($giro->video_original && ! $giro->enProceso())
            <form method="POST" action="{{ route('panel.prendas.giros.reprocesar', [$producto, $giro]) }}" class="caja space-y-5"
                  x-data="marcarVuelta({ src: @js(route('panel.prendas.giros.video', [$producto, $giro])), claves: @js($giro->puntos_clave), modo: 'manual' })"
                  @submit="revisar($event)">
                @csrf
                <div>
                    <h3 class="font-titulo text-xl tracking-wide">¿No quedó bien? Ajusta la vuelta</h3>
                    <p class="text-sm text-suave">Estos son los puntos que se usaron. Corrige los que estén corridos y vuelve a armarlo con el mismo video.</p>
                </div>
                @include('panel.giros.partials.marcar-vuelta')
                <button type="submit" class="boton-p" :disabled="enviando">Volver a armar el giro</button>
            </form>
        @elseif (! $giro->video_original)
            <p class="caja text-sm text-suave">Este giro se cargó de ejemplo (sin video). Para cambiarlo,
                <a class="font-bold text-acento hover:underline" href="{{ route('panel.prendas.giros.create', [$producto, 'grupo' => $giro->grupo]) }}">sube un video nuevo ({{ strtolower($giro->grupo) }})</a>.</p>
        @endif

        @include('panel.prendas.partials.confirmar-borrar')
    </div>

    @if ($fotos->isNotEmpty() && ! $giro->enProceso())
        <script src="{{ asset('js/viewer360.js') }}?v={{ filemtime(public_path('js/viewer360.js')) }}"></script>
        <script nonce="{{ Vite::cspNonce() }}">
            window.visorPrevia = window.Visor360.crear(document.getElementById('previa'), {
                urls: @js($fotos),
                alt: @js('Giro 360° de '.$producto->nombre.' ('.$giro->etiqueta().')'),
                esperaAuto: 0,
                velocidadAuto: 6,
                detenerAlTocar: true,   // al tocarlo se queda quieto, para elegir la foto de frente o espalda
            });
        </script>
    @endif
</x-app-layout>
