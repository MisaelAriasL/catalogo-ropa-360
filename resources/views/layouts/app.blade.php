@php($ajustesPanel = \App\Models\Ajuste::todos())
<!DOCTYPE html>
{{-- El panel usa el mismo color (tema) que eligió la tienda para su catálogo. --}}
<html lang="es" data-tema="{{ in_array($ajustesPanel['tema'], config('tienda.temas'), true) ? $ajustesPanel['tema'] : 'dorado' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="noindex, nofollow">

        <title>{{ isset($titulo) ? $titulo.' · ' : '' }}Panel — {{ $ajustesPanel['marca'] }}</title>
        <link rel="icon" href="{{ asset('img/logo.svg') }}" type="image/svg+xml">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Anton&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-[radial-gradient(ellipse_80%_50%_at_50%_-10%,color-mix(in_srgb,var(--p-brillo)_14%,transparent),transparent)]">
            @include('layouts.navigation', ['marca' => $ajustesPanel['marca'], 'logo' => $ajustesPanel['logo']])

            @isset($header)
                <header class="border-b border-linea">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            {{-- Avisos de "guardado", "borrado", etc. --}}
            @if (session('aviso'))
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6"
                     x-data="{ ver: true }" x-show="ver" x-init="setTimeout(() => ver = false, 5000)" x-transition>
                    <p role="status" class="rounded-xl border border-acento/40 bg-acento/15 px-4 py-3 text-sm text-detalle">{{ session('aviso') }}</p>
                </div>
            @endif

            <main>
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
