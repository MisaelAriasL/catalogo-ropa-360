@php
    $modelos = \App\Models\Modelo::where('activo', true)->orderBy('orden')->get();
    // Texto para pegar en Flow. En inglés porque Flow (Veo) lo entiende mejor.
    $textoFlow = 'Full-body studio video of the person from the first reference image wearing the exact clothing from the second reference image '
        .'(keep the same design, colors and logos). Plain light gray seamless background, soft even lighting. '
        .'The person stands in the center and slowly turns in place one complete 360-degree rotation at a constant speed: '
        .'front, side, back, other side, and front again. Arms relaxed at the sides. '
        .'Static camera, no zoom, no cuts, no text. The whole body is always visible, from head to feet. 8 seconds.';
@endphp
<x-app-layout>
    <x-slot name="titulo">Guía de Flow</x-slot>
    <x-slot name="header">
        <h2 class="font-titulo text-3xl tracking-wide text-texto">Cómo hacer el video en Flow</h2>
        <p class="text-sm text-suave">Flow (de Google) crea el video del modelo girando con tu prenda puesta. Después lo subes aquí y el sistema arma el giro 360°.</p>
    </x-slot>

    <div class="max-w-5xl mx-auto px-4 py-8 sm:px-6 lg:px-8 space-y-6">
        <section class="caja">
            <h3 class="font-titulo text-xl tracking-wide">Paso a paso</h3>
            <ol class="mt-4 space-y-3 text-sm">
                <li><strong>1.</strong> Descarga la foto del <strong>modelo</strong> que quieres usar (abajo) y ten a mano la <strong>foto de la prenda</strong> (la misma que subiste al panel).</li>
                <li><strong>2.</strong> Entra a <a href="https://labs.google/flow" target="_blank" rel="noopener" class="font-bold text-acento hover:underline">Flow</a>, crea un video con <strong>imágenes de referencia</strong> ("Ingredients") y sube las dos fotos: primero el modelo, después la prenda.</li>
                <li><strong>3.</strong> Copia y pega el texto de abajo. Formato <strong>vertical (9:16)</strong>.</li>
                <li><strong>4.</strong> Mira el resultado: si la prenda cambió de diseño o el modelo no da la vuelta completa, genera otro.</li>
                <li><strong>5.</strong> Descárgalo en <strong>1080p</strong> (el archivo original, no el que pasa por WhatsApp).</li>
                <li><strong>6.</strong> En el panel: abre la prenda → <strong>+ Agregar el modelo (video de Flow)</strong> → elige hombre o mujer y el video. El sistema calcula la vuelta solo.</li>
                <li><strong>7.</strong> Si la foto de frente o de espalda no quedó bien: <strong>Ver giro</strong> → gira el modelo hasta esa posición → <strong>Usar como foto de espalda</strong> (o de frente).</li>
            </ol>
        </section>

        <section class="caja" x-data="{ copiado: false }">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 class="font-titulo text-xl tracking-wide">Texto para pegar en Flow</h3>
                <button type="button" class="boton-p"
                        @click="navigator.clipboard.writeText($refs.texto.innerText).then(() => { copiado = true; setTimeout(() => copiado = false, 2500) })">
                    <span x-text="copiado ? 'Copiado ✓' : 'Copiar texto'"></span>
                </button>
            </div>
            <p x-ref="texto" class="mt-4 rounded-xl border border-linea bg-fondo/70 p-4 font-mono text-sm leading-relaxed text-detalle">{{ $textoFlow }}</p>
            <p class="mt-2 text-xs text-suave">Está en inglés porque Flow lo entiende mejor. En español dice: video de cuerpo entero de la persona de la primera foto con la ropa de la segunda (mismo diseño y colores), fondo gris liso, gira despacio en su lugar una vuelta completa a velocidad pareja, cámara fija, siempre de la cabeza a los pies, 8 segundos.</p>
        </section>

        <section class="caja">
            <h3 class="font-titulo text-xl tracking-wide">Requisitos para que salga bien</h3>
            <ul class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                <li class="rounded-xl bg-fondo/60 p-3">✓ <strong>Cuerpo entero</strong>, con los pies, todo el tiempo.</li>
                <li class="rounded-xl bg-fondo/60 p-3">✓ <strong>Fondo gris liso</strong> (sin muebles ni sombras fuertes).</li>
                <li class="rounded-xl bg-fondo/60 p-3">✓ <strong>Una vuelta completa</strong>: termina de frente como empezó (no gira y vuelve).</li>
                <li class="rounded-xl bg-fondo/60 p-3">✓ <strong>Cámara quieta</strong>, sin acercarse ni cortes.</li>
                <li class="rounded-xl bg-fondo/60 p-3">✓ <strong>8 segundos</strong> (máximo 30) y <strong>1080p</strong> (mínimo 720 px de ancho).</li>
                <li class="rounded-xl bg-fondo/60 p-3">✓ La prenda <strong>igual a la real</strong>: si la IA cambió el diseño, genera otro.</li>
            </ul>
            <p class="mt-4 rounded-xl border border-amber-300/40 bg-amber-400/10 p-3 text-xs text-amber-100">Sube solo diseños propios de la tienda: no uses escudos, logos ni marcas de otras empresas sin permiso.</p>
        </section>

        <section class="caja">
            <h3 class="font-titulo text-xl tracking-wide">Fotos de los modelos (para Flow)</h3>
            <p class="mt-1 text-sm text-suave">Toca un modelo para descargar su foto.</p>
            <div class="mt-4 grid grid-cols-3 gap-3 sm:grid-cols-5">
                @foreach ($modelos as $modelo)
                    <a href="{{ asset('storage/'.$modelo->foto_frente) }}" download="{{ $modelo->id }}.webp" class="group block text-center">
                        <img src="{{ asset('storage/'.$modelo->foto_frente) }}" alt="{{ $modelo->nombre }}" loading="lazy"
                             class="aspect-[2/3] w-full rounded-xl border border-linea bg-fondo object-contain transition group-hover:border-acento">
                        <span class="mt-1 block text-sm font-semibold">{{ $modelo->nombre }}</span>
                        <span class="text-xs text-acento">Descargar</span>
                    </a>
                @endforeach
            </div>
        </section>
    </div>
</x-app-layout>
