{{--
  Ventana para confirmar el borrado. Se abre poniendo en el x-data de afuera:
    borrar = { nombre, url }                      → prenda (con sus fotos y giros)
    borrar = { nombre, url, titulo, detalle }     → otra cosa (ej. un giro)
--}}
<div x-show="borrar" x-cloak x-transition.opacity
     class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4"
     @keydown.escape.window="borrar = null" @click.self="borrar = null"
     role="dialog" aria-modal="true" aria-labelledby="titulo-borrar">
    <div class="caja w-full max-w-md bg-panel" x-trap.noscroll="borrar">
        <h3 id="titulo-borrar" class="font-titulo text-2xl tracking-wide text-texto" x-text="borrar?.titulo || '¿Borrar la prenda?'"></h3>
        <p class="mt-3 text-sm text-suave">
            Vas a borrar <strong class="text-texto" x-text="borrar?.nombre"></strong>
            <span x-text="borrar?.detalle || 'con todas sus fotos y giros 360°.'"></span>
            <strong class="text-red-300">No se puede deshacer.</strong>
        </p>
        <p class="mt-2 text-sm text-suave" x-show="!borrar?.titulo">Si solo quieres que no se vea por un tiempo, mejor ocúltala con el interruptor.</p>
        <form method="POST" :action="borrar?.url" class="mt-6 flex justify-end gap-3">
            @csrf
            @method('DELETE')
            <button type="button" class="boton-s" @click="borrar = null">Cancelar</button>
            <button type="submit" class="boton-peligro">Sí, borrar</button>
        </form>
    </div>
</div>
