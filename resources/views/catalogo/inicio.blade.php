@extends('catalogo.layout')

@php
    $marca = $catalogo->tienda()['marca'];
    $a = \App\Models\Ajuste::todos();   // textos de la portada (se cambian en Panel → Ajustes)
    $franja = trim((string) $a['portada_franja']);
@endphp

@section('titulo', $marca.' — Ropa deportiva | Catálogo')
@section('descripcion', $marca.': deportivos y juegos de fútbol y futsal. Catálogo con modelos que giran 360° y pedidos por WhatsApp.')
@section('clase_body', 'pagina-inicio')
@section('saltar', '#catalogo')
@section('saltar_texto', 'Saltar al catálogo')

@section('contenido')
    {{-- Portada: modelo girando. Los textos vienen de Panel → Ajustes. --}}
    <section class="hero hero-m" aria-label="Portada">
      <div class="hero-texto">
        @if (trim((string) $a['portada_antetitulo']) !== '')
          <p class="hero-antetitulo ui">{{ $a['portada_antetitulo'] }}</p>
        @endif
        <h1 class="hero-titulo">{{ \App\Support\Texto::resaltar($a['portada_titulo']) }}</h1>
        @if (trim((string) $a['portada_bajada']) !== '')
          <p class="hero-bajada">{{ $a['portada_bajada'] }}</p>
        @endif
        <div class="hero-botones">
          <a class="boton boton-acento ui" href="#catalogo">Ver catálogo</a>
          <a class="boton boton-borde ui" data-wa="{{ $a['portada_mensaje'] }}" href="#" target="_blank" rel="noopener">Pedir por WhatsApp</a>
        </div>
      </div>
      <div class="hero-giro" id="hero-giro">
        <a class="hero-giro-etiqueta ui" id="hero-giro-enlace" href="#">360° · Ver prenda</a>
      </div>
    </section>

    <!-- Franja en movimiento (el texto va dos veces para que el movimiento no se corte) -->
    @if ($franja !== '')
      <div class="franja" aria-hidden="true">
        <div class="franja-pista">
          <span>{{ $franja }} ✦&nbsp;</span>
          <span>{{ $franja }} ✦&nbsp;</span>
        </div>
      </div>
    @endif

    <!-- Bloques de categorías (las 2 primeras con prendas, con una foto sacada de la base) -->
    @if ($bloques->isNotEmpty())
      <section class="bloques" aria-label="Categorías">
        @foreach ($bloques as $bloque)
          <a class="bloque" href="?cat={{ $bloque['categoria']->slug }}#catalogo">
            <span class="bloque-titulo">{{ $bloque['categoria']->nombre }}</span>
            <span class="bloque-ver ui">Ver todos →</span>
            <img src="{{ $bloque['foto'] }}" alt="{{ $bloque['categoria']->nombre }}" loading="lazy">
          </a>
        @endforeach
      </section>
    @endif

    <!-- Catálogo (las tarjetas las dibuja main.js con window.DATOS) -->
    <section class="catalogo" id="catalogo" aria-labelledby="titulo-catalogo">
      <div class="catalogo-cabecera">
        <h2 class="ui" id="titulo-catalogo">Todo el catálogo</h2>
        <div class="filtros ui" role="group" aria-label="Filtrar por categoría">
          <button class="filtro activo" data-filtro="todo" aria-pressed="true">Todo</button>
          @foreach ($categorias->where('productos_count', '>', 0) as $categoria)
            <button class="filtro" data-filtro="{{ $categoria->slug }}" aria-pressed="false">{{ $categoria->nombre }}</button>
          @endforeach
        </div>
        <p class="ui gris" id="conteo" aria-live="polite"></p>
      </div>
      <div class="grid" id="grid"></div>
      <p class="ui gris vacio" id="vacio" hidden>No hay productos en esta sección.</p>
    </section>

    <!-- Aviso: arma el juego de tu equipo (se puede esconder en Ajustes) -->
    @if ($a['equipo_mostrar'])
      <section class="equipo" aria-labelledby="titulo-equipo">
        <div>
          <h2 id="titulo-equipo">{{ \App\Support\Texto::resaltar($a['equipo_titulo']) }}</h2>
          <ul class="ui">
            @foreach (\App\Support\Texto::renglones($a['equipo_puntos']) as $punto)
              <li>{{ $punto }}</li>
            @endforeach
          </ul>
        </div>
        <div class="equipo-lado">
          <p>{{ $a['equipo_texto'] }}</p>
          <a class="boton boton-acento ui" data-wa="{{ $a['equipo_mensaje'] }}" href="#" target="_blank" rel="noopener">Cotizar por WhatsApp</a>
        </div>
      </section>
    @endif
    {{-- (Se quitó la sección "Nuestros modelos": el catálogo muestra solo la ropa.) --}}
@endsection
