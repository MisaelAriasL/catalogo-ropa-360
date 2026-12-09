{{-- Barra de la tienda: SOLO se genera si hay sesión iniciada (los compradores nunca la reciben). --}}
<div class="barra-tienda ui" role="region" aria-label="Opciones de la tienda">
  <span class="punto" aria-hidden="true"></span>
  <span class="quien"><span class="ocultar-movil">Estás como </span>{{ auth()->user()->name }}<span class="ocultar-movil"> · {{ auth()->user()->nombreRol() }}</span></span>
  <a class="nueva" href="{{ route('panel.prendas.create') }}">+ Nueva<span class="ocultar-movil"> prenda</span></a>
  <a href="{{ route('panel') }}">Panel</a>
  <form method="POST" action="{{ route('logout') }}">
    @csrf
    <button type="submit">Cerrar sesión</button>
  </form>
</div>
