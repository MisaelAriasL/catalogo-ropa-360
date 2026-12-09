{{--
  Diseño común del catálogo público (antes: la parte repetida de index.html y producto.html).
  Los datos (antes js/data.js y js/modelos.js) llegan desde la base en window.TIENDA, DATOS, MODELOS…

  Con la sesión de la tienda iniciada (y SOLO entonces) se agregan:
    - css/tienda.css y la barra de la tienda (partials/barra-tienda)
    - el campo "editar" en cada prenda → main.js dibuja el botón "✎ Editar"
--}}
@php
    $tienda = $catalogo->tienda();
    $marca = $tienda['marca'];
    $conSesion = auth()->user()?->can('administrar-tienda');
    // Logo de la empresa (lo sube el administrador en Ajustes). Sin logo, se muestra el nombre escrito.
    $logo = \App\Models\Ajuste::valor('logo') ? asset('storage/'.\App\Models\Ajuste::valor('logo')) : null;
@endphp
<!DOCTYPE html>
<html lang="es" data-tema="{{ $catalogo->tema() }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('titulo')</title>
  <meta name="description" content="@yield('descripcion')">
  <meta name="theme-color" content="#FFFFFF">
  @if ($conSesion)
    {{-- Lo que ve la tienda con su sesión no debe guardarse en Google. --}}
    <meta name="robots" content="noindex, nofollow">
    {{-- Para guardar el color elegido con el botón COLOR. --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
  @endif
  <!-- Open Graph -->
  <meta property="og:type" content="@yield('og_tipo', 'website')">
  <meta property="og:site_name" content="{{ $marca }}">
  <meta property="og:title" content="@yield('titulo')">
  <meta property="og:description" content="@yield('descripcion')">
  <meta property="og:image" content="@yield('og_imagen', asset('img/hero-modelo.webp'))">
  <meta property="og:url" content="{{ url()->current() }}">
  <meta property="og:locale" content="es_BO">
  <meta name="twitter:card" content="summary_large_image">
  <link rel="canonical" href="{{ url()->current() }}">
  <link rel="icon" href="{{ asset('img/logo.svg') }}" type="image/svg+xml">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,400;0,500;0,700;0,900;1,900&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Anton&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/styles.css') }}?v={{ filemtime(public_path('css/styles.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/temas.css') }}?v={{ filemtime(public_path('css/temas.css')) }}">
  @if ($conSesion)
    <link rel="stylesheet" href="{{ asset('css/tienda.css') }}?v={{ filemtime(public_path('css/tienda.css')) }}">
  @endif
  @if ($logo)
    <style>
      .logo-imagen { display: block; height: 30px; width: auto; max-width: 180px; object-fit: contain; }
      .pie-marca .logo-imagen { height: auto; max-height: 160px; max-width: min(70vw, 720px); margin: 0 auto; }
    </style>
  @endif

  <!-- Datos del catálogo (desde la base). El color ya viene en <html data-tema>: es el que eligió la tienda. -->
  <script nonce="{{ Vite::cspNonce() }}">
    window.TIENDA = {{ Js::from($tienda) }};
    window.DATOS = {{ Js::from($datos) }};
    window.MODELOS = {{ Js::from($catalogo->modelos()) }};
    window.CATEGORIAS = {{ Js::from($catalogo->categoriasParaJs()) }};
    window.RUTAS = {{ Js::from($catalogo->rutas()) }};
  </script>
</head>
<body class="@yield('clase_body')" @yield('atributos_body')>
  @if ($conSesion)
    @include('catalogo.partials.barra-tienda')
  @endif
  <a class="saltar ui" href="@yield('saltar', '#contenido')">@yield('saltar_texto', 'Saltar al contenido')</a>

  <!-- Símbolo de la marca (se reutiliza con <use>) -->
  <svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <symbol id="simbolo" viewBox="-12 -12 24 24">
      <rect x="-2" y="-12" width="4" height="24"/>
      <rect x="-2" y="-12" width="4" height="24" transform="rotate(45)"/>
      <rect x="-2" y="-12" width="4" height="24" transform="rotate(90)"/>
      <rect x="-2" y="-12" width="4" height="24" transform="rotate(135)"/>
    </symbol>
  </svg>

  {{-- Cabecera: sin el botón "Cuenta" (los compradores no necesitan cuenta; la tienda entra por /panel). --}}
  <header class="cabecera" id="cabecera">
    <nav class="cabecera-izq ui" aria-label="Secciones">
      <button class="boton-texto solo-movil" id="btn-menu" aria-expanded="false" aria-controls="menu-movil">Menú</button>
      <div class="nav-links" id="menu-movil">
        <a href="{{ route('inicio', ['genero' => 'hombre']) }}#catalogo" data-nav="hombre">Hombre</a><span class="sep" aria-hidden="true">·</span>
        <a href="{{ route('inicio', ['genero' => 'mujer']) }}#catalogo" data-nav="mujer">Mujer</a><span class="sep" aria-hidden="true">·</span>
        <a href="{{ route('inicio', ['nuevo' => 1]) }}#catalogo" data-nav="nuevo">Nuevo</a>
      </div>
    </nav>
    <a class="logo" href="{{ route('inicio') }}" aria-label="{{ $marca }}, ir al inicio">
      @if ($logo)
        <img class="logo-imagen" src="{{ $logo }}" alt="{{ $marca }}">
      @else
        <span class="logo-texto" data-marca>{{ $marca }}</span>
        <svg class="logo-simbolo" aria-hidden="true"><use href="#simbolo"/></svg>
      @endif
    </a>
    <div class="cabecera-der ui">
      <button class="boton-texto" data-accion="buscar" aria-expanded="false" aria-controls="buscador">Buscar</button><span class="sep" aria-hidden="true">·</span><button class="boton-texto" data-accion="carrito" aria-controls="carrito">Carrito (<span data-contador>0</span>)</button>
    </div>
  </header>

  <!-- Buscador -->
  <div class="buscador" id="buscador" hidden>
    <label class="ui" for="campo-buscar">Buscar en el catálogo</label>
    <input id="campo-buscar" type="search" placeholder="POLERA, HOODIE, CARGO…" autocomplete="off">
    <ul class="buscador-resultados" id="resultados-buscar" aria-live="polite"></ul>
  </div>

  <main id="contenido">
    @yield('contenido')
  </main>

  <footer class="pie">
    <div class="pie-columnas">
      <form class="pie-news" id="form-news" novalidate>
        <h2 class="ui">Newsletter</h2>
        <p class="pie-texto">Lanzamientos y drops antes que nadie.</p>
        <div class="news-campo">
          <label class="visualmente-oculto" for="news-email">Tu correo</label>
          <input id="news-email" type="email" placeholder="TU CORREO" required>
          <button class="ui" type="submit">Suscribirme</button>
        </div>
      </form>
      <div>
        <h2 class="ui">Redes</h2>
        <ul class="pie-lista ui">
          <li><a data-red="instagram" href="#" target="_blank" rel="noopener">Instagram</a></li>
          <li><a data-red="tiktok" href="#" target="_blank" rel="noopener">TikTok</a></li>
          <li><a data-red="whatsapp" href="#" target="_blank" rel="noopener">WhatsApp</a></li>
        </ul>
      </div>
      <div>
        <h2 class="ui">Ayuda</h2>
        <ul class="pie-lista ui">
          <li><a href="#" data-accion="pronto">Envíos</a></li>
          <li><a href="#" data-accion="pronto">Cambios y devoluciones</a></li>
          <li><a href="#" data-accion="pronto">Guía de tallas</a></li>
        </ul>
      </div>
      <div>
        <h2 class="ui">Legal</h2>
        <ul class="pie-lista ui">
          <li><a href="#" data-accion="pronto">Términos y condiciones</a></li>
          <li><a href="#" data-accion="pronto">Política de privacidad</a></li>
        </ul>
      </div>
    </div>
    <p class="pie-marca" aria-hidden="true">
      @if ($logo)<img class="logo-imagen" src="{{ $logo }}" alt="">@else<span class="logo-texto" data-marca>{{ $marca }}</span>@endif
    </p>
    <p class="ui gris pie-copy">© <span id="anio">{{ date('Y') }}</span> <span data-marca>{{ $marca }}</span>. Todos los derechos reservados.</p>
  </footer>

  <!-- Carrito lateral -->
  <div class="velo" id="velo" hidden></div>
  <aside class="carrito" id="carrito" role="dialog" aria-modal="true" aria-labelledby="titulo-carrito" aria-hidden="true" inert>
    <div class="carrito-cabecera">
      <h2 class="ui" id="titulo-carrito">Carrito (<span data-contador>0</span>)</h2>
      <button class="boton-texto ui" data-accion="cerrar-carrito">Cerrar</button>
    </div>
    <ul class="carrito-lista" id="carrito-lista"></ul>
    <p class="ui gris carrito-vacio" id="carrito-vacio">Tu carrito está vacío.</p>
    <div class="carrito-pie">
      <p class="ui carrito-total"><span>Total</span><span id="carrito-total">{{ $tienda['moneda'] }} 0</span></p>
      <a class="boton boton-negro ui" id="carrito-whatsapp" href="#" target="_blank" rel="noopener">Pedir por WhatsApp</a>
      <button class="boton boton-borde ui" data-accion="cerrar-carrito">Seguir comprando</button>
    </div>
  </aside>

  @yield('modales')

  <div class="aviso ui @if (session('aviso')) visible @endif" id="aviso" role="status" aria-live="polite">{{ session('aviso') }}</div>
  @if (session('aviso'))
    {{-- Aviso al volver del panel ("Cambios guardados ✓"): se esconde solo. --}}
    <script nonce="{{ Vite::cspNonce() }}">setTimeout(function () { document.getElementById('aviso').classList.remove('visible'); }, 3500);</script>
  @endif

  <!-- Librerías (CDN) -->
  <script src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/gsap.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/ScrollTrigger.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/lenis@1.3.4/dist/lenis.min.js"></script>
  <!-- Proyecto -->
  <script src="{{ asset('js/viewer360.js') }}?v={{ filemtime(public_path('js/viewer360.js')) }}"></script>
  <script src="{{ asset('js/main.js') }}?v={{ filemtime(public_path('js/main.js')) }}"></script>
</body>
</html>
