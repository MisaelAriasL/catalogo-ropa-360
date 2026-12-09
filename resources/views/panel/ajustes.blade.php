@php
    $esAdmin = auth()->user()->can('administrador');
    $colores = ['dorado' => ['Dorado', '#0D0D12', '#C9A45C'], 'esmeralda' => ['Esmeralda', '#0A2A24', '#8EB69B'],
                'atardecer' => ['Atardecer', '#0A1A33', '#D98E5F'], 'orquidea' => ['Orquídea', '#2A1033', '#E8A5C0']];
    $valor = fn (string $clave) => old($clave, $ajustes[$clave] ?? '');
@endphp
<x-app-layout>
    <x-slot name="titulo">Ajustes</x-slot>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="font-titulo text-3xl tracking-wide text-texto">Ajustes de la tienda</h2>
                <p class="text-sm text-suave">Lo que ven tus clientes en el catálogo, además de las prendas.</p>
            </div>
            <a href="{{ route('panel.categorias.index') }}" class="boton-s">Categorías →</a>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto px-4 py-8 sm:px-6 lg:px-8 space-y-6">
        @if ($errors->any())
            <div class="rounded-xl border border-red-400/50 bg-red-500/10 px-4 py-3 text-sm text-red-200" role="alert">
                <p class="font-semibold">Revisa estos datos:</p>
                <ul class="mt-1 list-disc ps-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        {{-- ================= Marca (solo administrador) ================= --}}
        <section class="caja" aria-labelledby="t-marca">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 id="t-marca" class="font-titulo text-xl tracking-wide">Marca</h3>
                <span class="chip bg-brillo/15 text-brillo">Solo administrador</span>
            </div>

            @if ($esAdmin)
                <form method="POST" action="{{ route('panel.ajustes.marca') }}" enctype="multipart/form-data" class="mt-5 grid gap-6 sm:grid-cols-[1fr_220px]"
                      x-data="{ previa: @js($ajustes['logo'] ? asset('storage/'.$ajustes['logo']) : null), quitar: false }">
                    @csrf
                    <div class="space-y-4">
                        <div>
                            <label for="marca" class="etiqueta">Nombre de la marca</label>
                            <input id="marca" name="marca" type="text" maxlength="40" required class="campo mt-1" value="{{ $valor('marca') }}">
                            <p class="mt-1 text-xs text-suave">Sale en los mensajes de WhatsApp, el pie de página y el título de las páginas.</p>
                        </div>
                        <div>
                            <label for="logo" class="etiqueta">Logo de la empresa</label>
                            <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp"
                                   @change="const f = $event.target.files[0]; if (f) { previa = URL.createObjectURL(f); quitar = false }"
                                   class="mt-2 block w-full text-sm text-suave file:me-3 file:rounded-full file:border-0 file:bg-acento file:px-4 file:py-2 file:text-xs file:font-bold file:text-sobre-acento hover:file:bg-brillo">
                            <p class="mt-1 text-xs text-suave">PNG con fondo transparente (lo mejor), JPG o WEBP, hasta 2 MB. Reemplaza al nombre escrito arriba en el catálogo y en el ingreso.</p>
                            @if ($ajustes['logo'])
                                <label class="mt-2 flex items-center gap-2 text-xs text-suave">
                                    <input type="checkbox" name="quitar_logo" value="1" x-model="quitar" class="rounded border-linea bg-fondo text-acento">
                                    Quitar el logo (vuelve a mostrarse el nombre)
                                </label>
                            @endif
                        </div>
                        <button class="boton-p">Guardar marca</button>
                    </div>
                    {{-- Vista previa sobre el fondo del catálogo --}}
                    <div>
                        <p class="etiqueta">Así se ve</p>
                        <div class="mt-2 grid h-32 place-items-center rounded-2xl border border-linea bg-fondo p-4">
                            <img x-show="previa && !quitar" :src="previa" alt="Logo" class="max-h-20 max-w-full object-contain">
                            <span x-show="!previa || quitar" class="font-titulo text-3xl tracking-wide">{{ $ajustes['marca'] }}</span>
                        </div>
                    </div>
                </form>
            @else
                <div class="mt-4 flex items-center gap-4">
                    @if ($ajustes['logo'])
                        <img src="{{ asset('storage/'.$ajustes['logo']) }}" alt="{{ $ajustes['marca'] }}" class="max-h-14 object-contain">
                    @else
                        <span class="font-titulo text-3xl tracking-wide">{{ $ajustes['marca'] }}</span>
                    @endif
                    <p class="text-sm text-suave">El nombre y el logo los cambia el administrador.</p>
                </div>
            @endif
        </section>

        {{-- ================= Lo demás (usuario y administrador) ================= --}}
        <form method="POST" action="{{ route('panel.ajustes.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <section class="caja space-y-5" aria-labelledby="t-contacto">
                <h3 id="t-contacto" class="font-titulo text-xl tracking-wide">WhatsApp y redes</h3>
                <div>
                    <label for="whatsapp" class="etiqueta">WhatsApp de la tienda (para los pedidos)</label>
                    <input id="whatsapp" name="whatsapp" type="tel" inputmode="tel" class="campo mt-1" value="{{ $valor('whatsapp') }}" placeholder="59170000000">
                    <p class="mt-1 text-xs text-suave">Con el código del país (Bolivia: 591) y sin espacios. A este número llegan los pedidos del carrito.</p>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="instagram" class="etiqueta">Instagram</label>
                        <input id="instagram" name="instagram" type="text" class="campo mt-1" value="{{ $valor('instagram') }}" placeholder="https://instagram.com/tutienda">
                    </div>
                    <div>
                        <label for="tiktok" class="etiqueta">TikTok</label>
                        <input id="tiktok" name="tiktok" type="text" class="campo mt-1" value="{{ $valor('tiktok') }}" placeholder="https://tiktok.com/@tutienda">
                    </div>
                </div>
            </section>

            <section class="caja" aria-labelledby="t-color">
                <h3 id="t-color" class="font-titulo text-xl tracking-wide">Color de la tienda</h3>
                <p class="mt-1 text-sm text-suave">Lo ven todos: el catálogo, el ingreso y el panel. (También se cambia con el botón COLOR del catálogo.)</p>
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ($colores as $id => [$nombre, $fondo, $acento])
                        <label class="cursor-pointer">
                            <input type="radio" name="tema" value="{{ $id }}" class="peer sr-only" @checked($valor('tema') === $id)>
                            <span class="flex items-center gap-3 rounded-xl border-2 border-linea p-3 transition peer-checked:border-acento peer-focus-visible:ring-2 peer-focus-visible:ring-acento/40">
                                <span class="h-8 w-8 shrink-0 rounded-full border border-linea" style="background: linear-gradient(135deg, {{ $fondo }} 50%, {{ $acento }} 50%)"></span>
                                <span class="text-sm font-semibold">{{ $nombre }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </section>

            <section class="caja space-y-5" aria-labelledby="t-portada">
                <div>
                    <h3 id="t-portada" class="font-titulo text-xl tracking-wide">Portada del catálogo</h3>
                    <p class="mt-1 text-sm text-suave">En los títulos: cada renglón es una línea, y lo que pongas entre <strong>*asteriscos*</strong> sale resaltado con el color de la tienda.</p>
                </div>
                <div>
                    <label for="portada_antetitulo" class="etiqueta">Texto de arriba (en la cajita)</label>
                    <input id="portada_antetitulo" name="portada_antetitulo" type="text" maxlength="80" class="campo mt-1" value="{{ $valor('portada_antetitulo') }}">
                </div>
                <div>
                    <label for="portada_titulo" class="etiqueta">Título grande</label>
                    <textarea id="portada_titulo" name="portada_titulo" rows="2" maxlength="80" required class="campo mt-1">{{ $valor('portada_titulo') }}</textarea>
                </div>
                <div>
                    <label for="portada_bajada" class="etiqueta">Texto debajo del título</label>
                    <textarea id="portada_bajada" name="portada_bajada" rows="2" maxlength="300" class="campo mt-1">{{ $valor('portada_bajada') }}</textarea>
                </div>
                <div>
                    <label for="portada_mensaje" class="etiqueta">Mensaje del botón "Pedir por WhatsApp"</label>
                    <input id="portada_mensaje" name="portada_mensaje" type="text" maxlength="200" class="campo mt-1" value="{{ $valor('portada_mensaje') }}">
                    <p class="mt-1 text-xs text-suave">Es el texto que ya aparece escrito cuando el cliente abre el WhatsApp.</p>
                </div>
                <div>
                    <label for="portada_franja" class="etiqueta">Franja que se mueve</label>
                    <input id="portada_franja" name="portada_franja" type="text" maxlength="300" class="campo mt-1" value="{{ $valor('portada_franja') }}">
                    <p class="mt-1 text-xs text-suave">Separa las frases con ✦ (cópialo de aquí: ✦).</p>
                </div>
            </section>

            <section class="caja space-y-5" aria-labelledby="t-equipo" x-data="{ mostrar: @js((bool) $valor('equipo_mostrar')) }">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 id="t-equipo" class="font-titulo text-xl tracking-wide">Bloque "Arma el juego de tu equipo"</h3>
                    <label class="interruptor py-0">
                        <span class="text-sm">Mostrarlo</span>
                        <input type="checkbox" name="equipo_mostrar" value="1" x-model="mostrar" class="sr-only">
                        <span class="riel" aria-hidden="true"></span>
                    </label>
                </div>
                <div x-show="mostrar" class="space-y-5">
                    <div>
                        <label for="equipo_titulo" class="etiqueta">Título</label>
                        <input id="equipo_titulo" name="equipo_titulo" type="text" maxlength="80" class="campo mt-1" value="{{ $valor('equipo_titulo') }}">
                    </div>
                    <div>
                        <label for="equipo_puntos" class="etiqueta">Puntos (uno por renglón)</label>
                        <textarea id="equipo_puntos" name="equipo_puntos" rows="4" maxlength="500" class="campo mt-1">{{ $valor('equipo_puntos') }}</textarea>
                    </div>
                    <div>
                        <label for="equipo_texto" class="etiqueta">Texto al lado del botón</label>
                        <textarea id="equipo_texto" name="equipo_texto" rows="2" maxlength="300" class="campo mt-1">{{ $valor('equipo_texto') }}</textarea>
                    </div>
                    <div>
                        <label for="equipo_mensaje" class="etiqueta">Mensaje del botón "Cotizar por WhatsApp"</label>
                        <input id="equipo_mensaje" name="equipo_mensaje" type="text" maxlength="200" class="campo mt-1" value="{{ $valor('equipo_mensaje') }}">
                    </div>
                </div>
            </section>

            <section class="caja" aria-labelledby="t-catalogo">
                <h3 id="t-catalogo" class="font-titulo text-xl tracking-wide">Catálogo</h3>
                <label class="interruptor mt-2">
                    <span>Mostrar solo las prendas con su modelo
                        <span class="block text-xs text-suave">Esconde las que todavía se ven con un modelo en ropa gris (sin video). Déjalo apagado hasta subir los videos de todas.</span>
                    </span>
                    <input type="checkbox" name="solo_con_modelo" value="1" class="sr-only" @checked((bool) $valor('solo_con_modelo'))>
                    <span class="riel" aria-hidden="true"></span>
                </label>
            </section>

            <div class="flex gap-3">
                <button type="submit" class="boton-p py-3">Guardar ajustes</button>
                <a href="{{ route('inicio') }}" class="boton-s py-3">Ver el catálogo</a>
            </div>
        </form>
    </div>
</x-app-layout>
