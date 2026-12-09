@extends('catalogo.layout')

@php
    $marca = $catalogo->tienda()['marca'];
    $nombre = $producto->nombre;
    $descripcion = $producto->descripcion ?: 'Prenda '.$marca.' con vista 360°. Elige tu talla y pide por WhatsApp.';
@endphp

{{-- Título y metadatos ya salen del servidor (mejor para Google y para compartir por WhatsApp). --}}
@section('titulo', $nombre.' — '.$marca)
@section('descripcion', $descripcion)
@section('og_tipo', 'product')
@section('og_imagen', ($actual['front'] ?? '') ?: asset('img/hero-modelo.webp'))
@section('clase_body', 'pagina-producto')
@section('atributos_body')data-slug="{{ $producto->slug }}"@endsection

@section('contenido')
    <section class="pdp" id="pdp" aria-labelledby="pdp-nombre">
      <!-- Izquierda: información -->
      <div class="pdp-info">
        <p class="ui gris"><a href="{{ route('inicio') }}#catalogo">Catálogo</a> / <a id="pdp-categoria" href="{{ route('inicio') }}#catalogo">—</a></p>
        <h1 class="pdp-nombre ui" id="pdp-nombre">{{ $nombre }}</h1>
        <p class="pdp-precio ui" id="pdp-precio"></p>
        <p class="pdp-descripcion" id="pdp-descripcion"></p>
        <details class="pdp-detalle" open>
          <summary class="ui">Composición</summary>
          <p id="pdp-composicion"></p>
        </details>
        <details class="pdp-detalle">
          <summary class="ui">Cuidados</summary>
          <p id="pdp-cuidados"></p>
        </details>
        @can('administrar-tienda')
          {{-- Solo con la sesión de la tienda iniciada. --}}
          <a class="editar editar-prenda ui" href="{{ route('panel.prendas.edit', $producto) }}">✎ Editar esta prenda</a>
          @unless ($producto->visible)
            <p class="ui gris">Esta prenda está <strong>oculta</strong>: los compradores no la ven.</p>
          @endunless
        @endcan
      </div>

      <!-- Centro: visor 360° -->
      <div class="pdp-visor" id="visor">
        <div class="visor-escenario" id="visor-escenario"></div>
        <div class="visor-progreso" id="visor-progreso" role="progressbar" aria-label="Cargando vista 360°" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><span></span></div>
        <p class="visor-ayuda ui gris" id="visor-ayuda">Arrastra para girar</p>
        <!-- Cambio rápido entre los modelos que tienen giro 360° con esta prenda -->
        <div class="visor-modelos ui" id="visor-modelos" role="radiogroup" aria-label="Ver girando en" hidden></div>
      </div>

      <!-- Derecha: compra -->
      <div class="pdp-compra">
        <!-- La prenda sola, sin modelo -->
        <figure class="pdp-prenda" id="pdp-prenda">
          <button class="pdp-prenda-media" id="pdp-prenda-abrir" type="button" aria-haspopup="dialog" aria-label="Ampliar la foto y ver las características de la prenda">
            <img id="pdp-prenda-img" src="" alt="">
            <span class="pdp-prenda-ampliar ui" aria-hidden="true">⤢ Ampliar</span>
          </button>
          <figcaption class="pdp-prenda-pie ui">
            <span class="gris" id="pdp-prenda-lado">Frente</span>
            <button class="pdp-prenda-girar" id="pdp-prenda-girar" type="button" hidden>Ver espalda ↻</button>
          </figcaption>
        </figure>
        <fieldset class="tallas">
          <legend class="ui">Talla</legend>
          <div class="tallas-opciones" id="tallas"></div>
        </fieldset>
        <p class="ui gris pdp-mensaje" id="pdp-mensaje" aria-live="polite"></p>
        <button class="boton boton-negro ui" id="btn-agregar">Agregar al carrito</button>
        <a class="boton boton-borde ui" id="btn-whatsapp" href="#" target="_blank" rel="noopener">Pedir por WhatsApp</a>
        <p class="ui gris pdp-nota">Envíos a toda Bolivia · Cambios en 15 días</p>
      </div>
    </section>

    <!-- Fotos de frente y espalda del modelo elegido (cambian con los botones HOMBRE · MUJER) -->
    <section class="en-modelo" id="en-modelo" aria-labelledby="titulo-en-modelo" hidden>
      <div class="en-modelo-cabecera">
        <h2 class="ui" id="titulo-en-modelo">Frente y espalda</h2>
        <p class="ui gris" id="en-modelo-estado" aria-live="polite"></p>
      </div>
      <div class="en-modelo-fotos">
        <figure>
          <button class="en-modelo-boton" type="button" data-vista="frente" aria-haspopup="dialog" aria-label="Ampliar la foto de frente">
            <img id="en-modelo-frente" src="" alt="">
          </button>
          <figcaption class="ui gris">Frente</figcaption>
        </figure>
        <figure>
          <button class="en-modelo-boton" type="button" data-vista="espalda" aria-haspopup="dialog" aria-label="Ampliar la foto de espalda">
            <img id="en-modelo-espalda" src="" alt="">
          </button>
          <figcaption class="ui gris">Espalda</figcaption>
        </figure>
      </div>
    </section>

    <section class="relacionados" aria-labelledby="titulo-relacionados">
      <h2 class="ui" id="titulo-relacionados">También te puede gustar</h2>
      <div class="grid" id="grid-relacionados"></div>
    </section>
@endsection

@section('modales')
  <!-- Modal: la prenda en grande con sus características -->
  <dialog class="modal-prenda" id="modal-prenda" aria-labelledby="modal-nombre">
    <div class="modal-caja">
      <button class="modal-cerrar ui" id="modal-cerrar" type="button" aria-label="Cerrar">✕</button>
      <div class="modal-foto">
        <img id="modal-img" src="" alt="">
        <div class="modal-foto-pie ui">
          <span class="gris" id="modal-lado">Frente</span>
          <button class="pdp-prenda-girar" id="modal-girar" type="button" hidden>Ver espalda ↻</button>
        </div>
      </div>
      <div class="modal-info">
        <p class="ui gris" id="modal-categoria"></p>
        <h2 class="modal-nombre" id="modal-nombre"></h2>
        <p class="modal-precio ui" id="modal-precio"></p>
        <p class="modal-descripcion" id="modal-descripcion"></p>
        <dl class="modal-datos" id="modal-datos"></dl>
        <div class="modal-botones">
          <a class="boton boton-negro ui" id="modal-whatsapp" href="#" target="_blank" rel="noopener">Pedir por WhatsApp</a>
          <button class="boton boton-borde ui" id="modal-volver" type="button">Volver</button>
        </div>
      </div>
    </div>
  </dialog>

  <!-- Modal mediano: foto de frente o espalda del modelo -->
  <dialog class="modal-chico" id="modal-modelo" aria-labelledby="modal-modelo-texto">
    <div class="modal-chico-caja">
      <button class="modal-cerrar ui" id="modal-modelo-cerrar" type="button" aria-label="Cerrar">✕</button>
      <img id="modal-modelo-img" src="" alt="">
      <div class="modal-chico-pie ui">
        <span id="modal-modelo-texto"></span>
        <button class="pdp-prenda-girar" id="modal-modelo-otra" type="button">Ver espalda ↻</button>
      </div>
    </div>
  </dialog>
@endsection
