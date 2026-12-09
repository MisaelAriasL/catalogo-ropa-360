{{--
  Formulario de prenda (crear y editar) — diseño "maqueta B": tiene la misma forma que la página
  de la prenda del catálogo. Izquierda: datos · Centro: el modelo (y el giro 360°) · Derecha: foto y botones.
  No pide tallas (se eligen en la tienda). Cancelar vuelve al catálogo.
--}}
@php
    $editando = $producto->exists;
    $moneda = \App\Models\Ajuste::valor('moneda');
    $fotosIniciales = collect(['frente', 'espalda'])->mapWithKeys(fn ($lado) => [$lado => $fotos->has($lado) ? [
        'estado' => $fotos[$lado]->estado,
        'error' => $fotos[$lado]->error,
        'url' => $fotos[$lado]->ruta ? asset('storage/'.$fotos[$lado]->ruta) : null,
    ] : null]);
    // Textos por defecto de cada categoría (se copian a composición y cuidados al elegirla).
    $textosCategorias = $categorias->mapWithKeys(fn ($c) => [$c->id => ['composicion' => $c->composicion, 'cuidados' => $c->cuidados]]);
    $precio = old('precio', $producto->precio !== null ? str_replace('.', ',', rtrim(rtrim((string) $producto->precio, '0'), '.')) : '');
    $grupoInicial = old('genero', $producto->genero) === 'mujer' ? 'mujer' : 'hombre';
@endphp

<x-app-layout>
    <x-slot name="titulo">{{ $editando ? $producto->nombre : 'Nueva prenda' }}</x-slot>

    {{-- Franja de "estás editando" --}}
    <div class="border-b border-linea bg-acento/10">
        <div class="max-w-7xl mx-auto flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3 text-sm text-suave sm:px-6 lg:px-8">
            <strong class="text-texto">{{ $editando ? '✎ Editando' : '＋ Nueva prenda' }}</strong>
            <span>Toca los textos con línea punteada para cambiarlos. Así la verán tus clientes.</span>
            @if ($editando)
                <a href="{{ route('prenda', $producto) }}" class="font-bold text-acento hover:underline">Ver página real</a>
            @endif
        </div>
    </div>

    <div x-data="{ borrar: null }">
        <form method="POST" enctype="multipart/form-data" novalidate
              action="{{ $editando ? route('panel.prendas.update', $producto) : route('panel.prendas.store') }}"
              class="max-w-7xl mx-auto grid gap-8 px-4 py-8 sm:px-6 lg:px-8 lg:grid-cols-[minmax(260px,1fr)_minmax(0,1.2fr)_minmax(260px,1fr)] lg:items-start"
              x-data="{
                  textos: @js($textosCategorias),
                  categoria: @js((string) old('categoria_id', $producto->categoria_id)),
                  composicion: @js(old('composicion', $producto->composicion)),
                  cuidados: @js(old('cuidados', $producto->cuidados)),
                  genero: @js(old('genero', $producto->genero ?? 'unisex')),
                  enviando: false,
                  cambiarCategoria(nueva) {
                      const antes = this.textos[this.categoria] || {}, ahora = this.textos[nueva] || {};
                      // Solo se reemplaza si el campo está vacío o todavía tiene el texto de la categoría anterior.
                      if (!this.composicion || this.composicion === antes.composicion) this.composicion = ahora.composicion || '';
                      if (!this.cuidados || this.cuidados === antes.cuidados) this.cuidados = ahora.cuidados || '';
                      this.categoria = nueva;
                  },
                  ajustarAlto(el) { el.style.height = 'auto'; el.style.height = el.scrollHeight + 'px'; },
              }"
              @submit="setTimeout(() => enviando = !$event.defaultPrevented)">
            @csrf
            @if ($editando) @method('PUT') @endif

            @if ($errors->any())
                <div class="lg:col-span-3 rounded-xl border border-red-400/50 bg-red-500/10 px-4 py-3 text-sm text-red-200" role="alert">
                    <p class="font-semibold">Revisa estos datos:</p>
                    <ul class="mt-1 list-disc ps-5">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            {{-- ================= Izquierda: datos ================= --}}
            <div class="space-y-5">
                <p class="flex flex-wrap items-center gap-2 text-xs font-bold uppercase tracking-wider text-suave">
                    Catálogo /
                    <label for="categoria_id" class="sr-only">Categoría</label>
                    <select id="categoria_id" name="categoria_id" required x-model="categoria" @change="cambiarCategoria($event.target.value)"
                            class="campo w-auto py-1 ps-3 pe-8 text-xs font-bold uppercase">
                        <option value="">Elegir categoría…</option>
                        @foreach ($categorias as $categoria)
                            <option value="{{ $categoria->id }}">{{ $categoria->nombre }}</option>
                        @endforeach
                    </select>
                </p>

                <div>
                    <label for="nombre" class="sr-only">Nombre de la prenda</label>
                    <textarea id="nombre" name="nombre" rows="1" required maxlength="120" placeholder="Nombre de la prenda"
                              class="editable-nombre placeholder:text-suave/50"
                              x-init="ajustarAlto($el); document.fonts?.ready.then(() => ajustarAlto($el))"
                              @input="ajustarAlto($el)" @resize.window.debounce="ajustarAlto($el)">{{ old('nombre', $producto->nombre) }}</textarea>
                    <x-input-error :messages="$errors->get('nombre')" class="mt-1" />
                    @unless ($editando)
                        <p class="mt-1 text-xs text-suave">La dirección de la prenda se arma con el nombre y no cambia después.</p>
                    @endunless
                </div>

                <div>
                    <label class="flex items-baseline gap-2 text-lg font-extrabold text-detalle">
                        {{ $moneda }}
                        <input id="precio" name="precio" type="text" inputmode="decimal" required value="{{ $precio }}" placeholder="0"
                               class="editable-precio" aria-label="Precio en {{ $moneda }}">
                        <span class="text-xs text-suave" aria-hidden="true">✎</span>
                    </label>
                    <x-input-error :messages="$errors->get('precio')" class="mt-1" />
                </div>

                <div>
                    <label for="descripcion" class="etiqueta">Descripción</label>
                    <textarea id="descripcion" name="descripcion" rows="3" maxlength="1000" class="campo mt-1"
                              placeholder="Ej. Conjunto deportivo de chamarra con cierre y pantalón…">{{ old('descripcion', $producto->descripcion) }}</textarea>
                </div>

                <fieldset>
                    <legend class="etiqueta">Para</legend>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach (['unisex' => 'Hombre y mujer', 'hombre' => 'Hombre', 'mujer' => 'Mujer'] as $valor => $texto)
                            <label class="opcion">
                                <input type="radio" name="genero" value="{{ $valor }}" class="sr-only" x-model="genero">
                                <span>{{ $texto }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <details class="desplegable" open>
                    <summary>Composición</summary>
                    <label for="composicion" class="sr-only">Composición</label>
                    <textarea id="composicion" name="composicion" rows="2" maxlength="500" class="campo mt-3" x-model="composicion"></textarea>
                </details>
                <details class="desplegable">
                    <summary>Cuidados</summary>
                    <label for="cuidados" class="sr-only">Cuidados</label>
                    <textarea id="cuidados" name="cuidados" rows="2" maxlength="500" class="campo mt-3" x-model="cuidados"></textarea>
                </details>
            </div>

            {{-- ================= Centro: el modelo (la persona del video de Flow) ================= --}}
            <div class="text-center lg:order-none order-first"
                 x-data="{
                     grupo: @js($grupoInicial),
                     vista: @js($vistaModelos),
                     grupos() { return genero === 'unisex' ? ['hombre', 'mujer'] : [genero]; },
                 }"
                 x-effect="if (!grupos().includes(grupo)) grupo = grupos()[0]">

                {{-- Botones HOMBRE · MUJER (solo si la prenda es para los dos) --}}
                <div class="mb-3 inline-flex gap-2" role="group" aria-label="Modelo" x-show="grupos().length > 1">
                    @foreach (['hombre' => 'Hombre', 'mujer' => 'Mujer'] as $g => $texto)
                        <button type="button" @click="grupo = '{{ $g }}'" :aria-pressed="grupo === '{{ $g }}'"
                                :class="grupo === '{{ $g }}' ? 'bg-acento border-acento text-sobre-acento' : 'bg-fondo text-texto'"
                                class="rounded-full border border-linea px-4 py-1.5 text-xs font-extrabold uppercase tracking-wider transition">{{ $texto }}</button>
                    @endforeach
                </div>

                @foreach (['hombre', 'mujer'] as $g)
                    @if (! $editando)
                        {{-- PRENDA NUEVA: se sube el video del modelo aquí mismo --}}
                        <div x-show="grupo === '{{ $g }}'" @if ($g !== $grupoInicial) x-cloak @endif
                             x-data="marcarVuelta({ modo: @js(old("videos.$g.modo", 'auto')), maxMb: {{ $maxMb }}, enganchar: true })">
                            <div class="relative isolate mx-auto grid h-[52vh] max-h-[640px] place-items-center lg:h-[60vh]">
                                <span class="absolute -z-10 aspect-square w-3/5 rounded-full border border-acento/40 shadow-[0_0_80px_color-mix(in_srgb,var(--p-brillo)_25%,transparent)]" aria-hidden="true"></span>
                                <video x-ref="video" :src="src" x-show="src" playsinline muted preload="auto"
                                       class="absolute inset-0 h-full w-full rounded-2xl object-contain"></video>
                                <img x-show="!src && vista.{{ $g }}" :src="vista.{{ $g }}?.url" alt="" class="absolute inset-0 h-full w-full object-contain opacity-60">
                            </div>
                            <label class="mx-auto mt-3 block max-w-sm rounded-2xl border border-dashed border-linea p-3 text-sm text-suave hover:border-acento">
                                <span class="font-semibold text-texto" x-text="src ? 'Cambiar el video ({{ $g }})' : '+ Video del modelo ({{ $g }}) girando con la prenda'"></span>
                                <span class="block text-xs">Video de Flow, MP4 de hasta {{ $maxMb }} MB (opcional: también lo puedes agregar después)</span>
                                <input type="file" name="videos[{{ $g }}][archivo]" accept="video/mp4,video/quicktime,video/webm"
                                       @change="elegirArchivo($event)" class="mt-2 block w-full text-xs file:me-2 file:rounded-full file:border-0 file:bg-acento file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-sobre-acento">
                            </label>
                            <x-input-error :messages="$errors->get('videos.'.$g.'.archivo')" class="mt-2" />
                            <template x-if="avisos.length">
                                <ul class="mx-auto mt-2 max-w-sm space-y-1 text-xs text-amber-200">
                                    <template x-for="aviso in avisos"><li x-text="'⚠ ' + aviso"></li></template>
                                </ul>
                            </template>
                            <div class="mt-4">
                                @include('panel.giros.partials.marcar-vuelta', [
                                    'campoModo' => "videos[$g][modo]",
                                    'campoClaves' => "videos[$g][claves]",
                                    'compacto' => true,
                                ])
                            </div>
                        </div>
                    @else
                        {{-- EDITAR: el modelo que se ve ahora y los videos de este grupo --}}
                        <div x-show="grupo === '{{ $g }}'" @if ($g !== $grupoInicial) x-cloak @endif>
                            <div class="relative isolate mx-auto grid h-[52vh] max-h-[640px] place-items-center lg:h-[60vh]">
                                <span class="absolute -z-10 aspect-square w-3/5 rounded-full border border-acento/40 shadow-[0_0_80px_color-mix(in_srgb,var(--p-brillo)_25%,transparent)]" aria-hidden="true"></span>
                                <img x-show="vista.{{ $g }}" :src="vista.{{ $g }}?.url" alt="Modelo ({{ $g }})"
                                     :class="vista.{{ $g }}?.conPrenda ? '' : 'opacity-60'"
                                     class="absolute inset-0 h-full w-full object-contain drop-shadow-[0_30px_40px_rgba(0,0,0,.45)]">
                            </div>
                            <p class="mt-2 text-xs text-suave" x-show="!vista.{{ $g }}?.conPrenda">Se ve con la ropa gris de base hasta que agregues el video del modelo con esta prenda.</p>

                            @php($girosGrupo = $girosPorGrupo->get($g, collect()))
                            <div class="mx-auto mt-4 max-w-md rounded-2xl border border-dashed border-linea p-4 text-sm text-suave">
                                @if ($girosGrupo->isNotEmpty())
                                    <ul class="divide-y divide-linea text-left">
                                        @foreach ($girosGrupo as $i => $giro)
                                            <li class="flex flex-wrap items-center gap-2 py-2">
                                                <span class="font-semibold text-texto">Modelo {{ $i + 1 }}</span>
                                                @if ($giro->publicado)
                                                    <span class="chip bg-brillo/15 text-brillo">En uso</span>
                                                @elseif ($giro->enProceso())
                                                    <span class="chip bg-panel text-detalle"
                                                          x-data="estadoGiro(@js(route('panel.prendas.giros.estado', [$producto, $giro])), @js(['estado' => $giro->estado, 'progreso' => $giro->progreso]), false)"
                                                          x-text="estado === 'listo' ? 'Terminó: actualiza la página para ver si se publicó' : estado === 'error' ? 'Error' : 'Armando el giro… ' + progreso + ' %'"></span>
                                                @elseif ($giro->estado === 'error')
                                                    <span class="chip bg-red-500/20 text-red-300">Error</span>
                                                @elseif ($giro->estado === 'listo')
                                                    <span class="chip bg-acento/20 text-acento" title="Está listo pero tus clientes todavía no lo ven">
                                                        Listo · sin publicar{{ $giro->avisos ? ' (revisa los avisos)' : '' }}
                                                    </span>
                                                @endif
                                                <span class="ms-auto flex items-center gap-3">
                                                    @if (! $giro->publicado && $giro->estado === 'listo')
                                                        <button type="submit" form="usar-{{ $giro->id }}" class="text-xs font-bold text-acento hover:underline">Usar este</button>
                                                    @endif
                                                    <a href="{{ route('panel.prendas.giros.show', [$producto, $giro]) }}" class="text-xs font-bold text-texto hover:underline">Ver</a>
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                                <a href="{{ route('panel.prendas.giros.create', [$producto, 'grupo' => $g]) }}" class="boton-s mt-3">
                                    {{ $girosGrupo->isNotEmpty() ? 'Cambiar modelo (subir otro video)' : '+ Agregar el modelo (video de Flow)' }}
                                </a>
                            </div>
                        </div>
                    @endif
                @endforeach

                <p class="mt-3 text-xs text-suave"><a href="{{ route('panel.guia-flow') }}" class="underline hover:text-acento" target="_blank">¿Cómo hago el video en Flow?</a></p>
            </div>

            {{-- ================= Derecha: foto de la prenda, opciones y botones ================= --}}
            <div class="space-y-4" x-data="fotosPrenda(@js($editando ? route('panel.prendas.fotos', $producto) : null), @js($fotosIniciales))">
                <div class="flex gap-2" role="tablist" aria-label="Lado de la foto">
                    @foreach (['frente' => 'Frente', 'espalda' => 'Espalda'] as $lado => $texto)
                        <button type="button" role="tab" @click="lado = '{{ $lado }}'" :aria-selected="lado === '{{ $lado }}'"
                                :class="lado === '{{ $lado }}' ? 'border-acento text-acento' : 'text-texto'"
                                class="flex-1 rounded-full border border-linea py-2 text-xs font-bold transition">{{ $texto }}</button>
                    @endforeach
                </div>

                @foreach (['frente' => 'de frente', 'espalda' => 'de espalda'] as $lado => $texto)
                    <div x-show="lado === '{{ $lado }}'" @if ($lado !== 'frente') x-cloak @endif>
                        <label class="zona-foto" :class="encima && 'encima'"
                               @dragover.prevent="encima = true" @dragleave.prevent="encima = false" @drop.prevent="soltar('{{ $lado }}', $event)">
                            <img x-show="imagen('{{ $lado }}')" :src="imagen('{{ $lado }}')" alt="Foto {{ $texto }}" class="absolute inset-0 h-full w-full object-contain">
                            {{-- Recién subida, todavía sin foto procesada --}}
                            <span x-show="!imagen('{{ $lado }}') && ['pendiente', 'procesando'].includes(fotos.{{ $lado }}?.estado)" class="px-4 text-center text-sm text-suave">
                                <span class="mx-auto mb-2 block h-8 w-8 animate-spin rounded-full border-2 border-linea border-t-acento" aria-hidden="true"></span>
                                Quitando el fondo de la foto…
                            </span>
                            <span x-show="!imagen('{{ $lado }}') && !['pendiente', 'procesando'].includes(fotos.{{ $lado }}?.estado)" class="px-4 text-center text-sm text-suave">
                                <span class="block text-3xl text-acento" aria-hidden="true">+</span>
                                {{ $lado === 'frente' ? 'Agregar la foto de la prenda' : 'Agregar foto de espalda (opcional)' }}<br>
                                <span class="text-xs">Toca aquí o suelta la foto</span>
                            </span>
                            {{-- Estado del procesamiento --}}
                            <span class="absolute bottom-3 left-3 right-3 flex justify-center">
                                <template x-if="previas.{{ $lado }}">
                                    <span class="chip bg-fondo/90 text-detalle">Se quitará el fondo al guardar</span>
                                </template>
                                <template x-if="!previas.{{ $lado }} && fotos.{{ $lado }} && ['pendiente', 'procesando'].includes(fotos.{{ $lado }}.estado)">
                                    <span class="chip bg-fondo/90 text-detalle"><span class="me-1.5 inline-block h-2 w-2 animate-pulse rounded-full bg-brillo"></span>Quitando el fondo…</span>
                                </template>
                            </span>
                            <input type="file" name="foto_{{ $lado }}" x-ref="archivo_{{ $lado }}" accept="image/jpeg,image/png,image/webp"
                                   @change="elegir('{{ $lado }}', $event)" class="absolute inset-0 cursor-pointer opacity-0"
                                   aria-label="{{ $lado === 'frente' ? 'Elegir foto de frente' : 'Elegir foto de espalda' }}">
                        </label>
                        <template x-if="fotos.{{ $lado }}?.estado === 'error'">
                            <p class="mt-2 text-xs text-red-300" x-text="'No se pudo quitar el fondo: ' + (fotos.{{ $lado }}.error || '') + '. Prueba con otra foto.'"></p>
                        </template>
                        <x-input-error :messages="$errors->get('foto_'.$lado)" class="mt-2" />
                        @if ($lado === 'espalda' && $fotos->has('espalda'))
                            <label class="mt-2 flex items-center gap-2 text-xs text-suave">
                                <input type="checkbox" name="quitar_espalda" value="1" class="rounded border-linea bg-fondo text-acento"> Quitar la foto de espalda
                            </label>
                        @endif
                    </div>
                @endforeach
                <p class="text-xs text-suave">JPG, PNG o WEBP de hasta 10 MB. Sube solo diseños propios de la tienda.</p>

                <div class="caja px-5 py-2">
                    <label class="interruptor">
                        <span>Visible en el catálogo<span class="block text-xs text-suave">Apágalo si se agotó.</span></span>
                        <input type="checkbox" name="visible" value="1" class="sr-only" @checked(old('visible', $producto->visible))>
                        <span class="riel" aria-hidden="true"></span>
                    </label>
                    <label class="interruptor">
                        <span>Etiqueta "Nuevo"</span>
                        <input type="checkbox" name="nuevo" value="1" class="sr-only" @checked(old('nuevo', $producto->nuevo))>
                        <span class="riel" aria-hidden="true"></span>
                    </label>
                    <label class="interruptor">
                        <span>Quitar el fondo de la foto<span class="block text-xs text-suave">Apágalo si ya viene sin fondo.</span></span>
                        <input type="checkbox" name="quitar_fondo" value="1" class="sr-only" @checked(old('quitar_fondo', true))>
                        <span class="riel" aria-hidden="true"></span>
                    </label>
                </div>

                <div class="grid gap-2.5">
                    <button type="submit" class="boton-p py-3" :disabled="enviando">
                        <span x-show="!enviando">{{ $editando ? 'Guardar cambios' : 'Crear prenda' }}</span>
                        <span x-show="enviando" x-cloak>Guardando…</span>
                    </button>
                    {{-- Cancelar: vuelve directo al catálogo (sin guardar) --}}
                    <a href="{{ route('inicio') }}#catalogo" class="boton-s py-3">Cancelar</a>
                    @if ($editando)
                        <button type="button" class="py-2 text-xs font-bold uppercase tracking-wider text-red-300 hover:text-red-200"
                                @click="borrar = { nombre: @js($producto->nombre), url: @js(route('panel.prendas.destroy', $producto)) }">Borrar prenda</button>
                    @endif
                </div>
            </div>
        </form>

        {{-- "Usar este" modelo (formularios aparte: no se pueden anidar dentro del de la prenda) --}}
        @foreach ($girosPorGrupo->flatten() as $giro)
            <form id="usar-{{ $giro->id }}" method="POST" action="{{ route('panel.prendas.giros.usar', [$producto, $giro]) }}" class="hidden">@csrf</form>
        @endforeach

        @include('panel.prendas.partials.confirmar-borrar')
    </div>
</x-app-layout>
