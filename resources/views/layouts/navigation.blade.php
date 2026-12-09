<nav x-data="{ open: false }" class="border-b border-linea bg-fondo/80 backdrop-blur">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Marca -->
                <a href="{{ route('panel') }}" class="shrink-0 flex items-center gap-2">
                    @if (! empty($logo))
                        <img src="{{ asset('storage/'.$logo) }}" alt="{{ $marca }}" class="h-8 w-auto max-w-[140px] object-contain">
                    @else
                        <span class="font-titulo text-2xl tracking-wide text-texto">{{ $marca }}</span>
                    @endif
                    <span class="chip bg-acento/15 text-acento">Panel</span>
                </a>

                <!-- Secciones -->
                <div class="hidden space-x-8 lg:-my-px lg:ms-10 lg:flex">
                    <x-nav-link :href="route('panel')" :active="request()->routeIs('panel')">Inicio</x-nav-link>
                    <x-nav-link :href="route('panel.prendas.index')" :active="request()->routeIs('panel.prendas.*')">Prendas</x-nav-link>
                    <x-nav-link :href="route('panel.ajustes')" :active="request()->routeIs('panel.ajustes*') || request()->routeIs('panel.categorias.*')">Ajustes</x-nav-link>
                    @can('administrador')
                        <x-nav-link :href="route('panel.usuarios.index')" :active="request()->routeIs('panel.usuarios.*')">Usuarios</x-nav-link>
                    @endcan
                    <x-nav-link :href="route('inicio')">Ver catálogo</x-nav-link>
                </div>
            </div>

            <!-- Cuenta -->
            <div class="hidden lg:flex lg:items-center lg:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center gap-2 px-3 py-2 rounded-full text-sm font-medium text-suave hover:text-texto transition">
                            <span>{{ Auth::user()->name }}</span>
                            <span class="chip bg-panel text-suave">{{ Auth::user()->nombreRol() }}</span>
                            <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">{{ __('Profile') }}</x-dropdown-link>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full px-4 py-2 text-start text-sm text-texto hover:bg-acento/15 transition">{{ __('Log Out') }}</button>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Botón de menú (celular) -->
            <div class="-me-2 flex items-center lg:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-suave hover:text-texto hover:bg-panel transition" aria-label="Menú">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Menú en celular -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden lg:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('panel')" :active="request()->routeIs('panel')">Inicio</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('panel.prendas.index')" :active="request()->routeIs('panel.prendas.*')">Prendas</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('panel.ajustes')" :active="request()->routeIs('panel.ajustes*') || request()->routeIs('panel.categorias.*')">Ajustes</x-responsive-nav-link>
            @can('administrador')
                <x-responsive-nav-link :href="route('panel.usuarios.index')" :active="request()->routeIs('panel.usuarios.*')">Usuarios</x-responsive-nav-link>
            @endcan
            <x-responsive-nav-link :href="route('inicio')">Ver catálogo</x-responsive-nav-link>
        </div>
        <div class="pt-4 pb-1 border-t border-linea">
            <div class="px-4">
                <div class="font-medium text-base text-texto">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-suave">{{ Auth::user()->email }}</div>
            </div>
            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">{{ __('Profile') }}</x-responsive-nav-link>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="block w-full ps-4 pe-4 py-2 text-start text-base font-medium text-suave hover:text-texto">{{ __('Log Out') }}</button>
                </form>
            </div>
        </div>
    </div>
</nav>
