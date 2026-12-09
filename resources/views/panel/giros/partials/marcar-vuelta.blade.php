{{--
  Marcar la vuelta en el video (va dentro de un elemento con x-data="marcarVuelta(...)").
  Manda:  <modo> = auto | manual   y, si es manual,  <claves>[0..4] = segundos de frente, perfil, espaldas, otro perfil, frente.

  Variables opcionales:
    $campoModo    nombre del campo del modo   (por defecto "modo")
    $campoClaves  nombre del campo de puntos  (por defecto "claves")
    $compacto     true = sin el reproductor (ya está en otro lado de la página)
--}}
@php
    $campoModo ??= 'modo';
    $campoClaves ??= 'claves';
    $compacto ??= false;
    $errorClaves = str_replace(['[', ']'], ['.', ''], $campoClaves);
@endphp
<div class="grid gap-6 {{ $compacto ? '' : 'lg:grid-cols-[minmax(0,320px)_1fr]' }}">
    @unless ($compacto)
        {{-- Reproductor --}}
        <div>
            <div class="relative aspect-[9/16] overflow-hidden rounded-2xl border border-linea bg-black">
                <video x-ref="video" :src="src" playsinline muted preload="auto" class="absolute inset-0 h-full w-full object-contain" x-show="src"></video>
                <p x-show="!src" class="absolute inset-0 grid place-items-center px-6 text-center text-sm text-suave">Aquí se verá el video</p>
            </div>
            <template x-if="avisos.length">
                <ul class="mt-3 space-y-1 text-xs text-amber-200">
                    <template x-for="aviso in avisos"><li x-text="'⚠ ' + aviso"></li></template>
                </ul>
            </template>
        </div>
    @endunless

    {{-- Deslizador y puntos --}}
    <div class="space-y-5 text-left" x-show="src" x-cloak>
        <div>
            <div class="flex items-center gap-2">
                <button type="button" class="boton-s px-3" @click="paso(-1)" aria-label="Un cuadro atrás">‹</button>
                <button type="button" class="boton-p w-24" @click="alternar()" x-text="reproduciendo ? 'Pausa' : 'Reproducir'"></button>
                <button type="button" class="boton-s px-3" @click="paso(1)" aria-label="Un cuadro adelante">›</button>
                <span class="ms-auto font-mono text-sm text-detalle" x-text="formato(tiempo)"></span>
            </div>
            <div class="relative mt-4">
                <input type="range" min="0" :max="duracion" step="0.01" :value="tiempo" aria-label="Momento del video"
                       @input="ir(Number($event.target.value))" class="w-full accent-[var(--p-acento)]">
                <template x-for="(c, i) in claves" :key="i">
                    <span x-show="c !== null" class="pointer-events-none absolute -top-3 h-3 w-0.5 -translate-x-1/2 bg-brillo" :style="{ left: posicion(c) }"></span>
                </template>
            </div>
            <p class="mt-1 text-xs text-suave">Mueve el deslizador (o usa ‹ ›) hasta el momento justo y toca el botón de esa posición.</p>
        </div>

        <fieldset class="space-y-2">
            <legend class="etiqueta">¿Cómo se arma la vuelta?</legend>
            <label class="flex items-start gap-3 rounded-xl border border-linea p-3 cursor-pointer" :class="modo === 'auto' && 'border-acento bg-acento/10'">
                <input type="radio" name="{{ $campoModo }}" value="auto" x-model="modo" class="mt-1 text-acento">
                <span><strong>Calcular solo</strong> (recomendado)<br><span class="text-xs text-suave">El sistema encuentra la vuelta solo. No tienes que hacer nada más.</span></span>
            </label>
            <label class="flex items-start gap-3 rounded-xl border border-linea p-3 cursor-pointer" :class="modo === 'manual' && 'border-acento bg-acento/10'">
                <input type="radio" name="{{ $campoModo }}" value="manual" x-model="modo" class="mt-1 text-acento">
                <span><strong>Marcar a mano</strong><br><span class="text-xs text-suave">Solo si en la vista previa el giro no quedó bien (salta o no termina de frente).</span></span>
            </label>
        </fieldset>

        <div x-show="modo === 'manual'" class="grid grid-cols-5 gap-1.5">
            <template x-for="(nombre, i) in nombres" :key="i">
                <div class="rounded-xl border border-linea p-1.5 text-center" :class="claves[i] !== null && 'border-acento'">
                    <button type="button" class="w-full rounded-lg bg-acento/15 px-1 py-2 text-[11px] font-bold leading-tight text-texto hover:bg-acento hover:text-sobre-acento" @click="marcar(i)">
                        <span x-text="nombre"></span><br><span class="text-[10px] font-normal opacity-70" x-text="angulos[i] + '°'"></span>
                    </button>
                    <button type="button" class="mt-1 w-full font-mono text-[11px] text-detalle hover:underline disabled:no-underline disabled:text-suave"
                            :disabled="claves[i] === null" @click="ir(claves[i])" x-text="formato(claves[i])" title="Ir a este momento"></button>
                    {{-- Solo se mandan si hay video elegido y se marca a mano --}}
                    <input type="hidden" :name="src && modo === 'manual' ? '{{ $campoClaves }}[' + i + ']' : ''" :value="claves[i]">
                </div>
            </template>
        </div>

        <p x-show="error" x-text="error" class="rounded-lg bg-red-500/10 px-3 py-2 text-sm text-red-200" role="alert"></p>
        <x-input-error :messages="$errors->get($errorClaves)" />
    </div>
</div>
