@props(['active'])

@php
$classes = ($active ?? false)
    ? 'inline-flex items-center px-1 pt-1 border-b-2 border-acento text-sm font-semibold text-texto'
    : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium text-suave hover:text-texto hover:border-linea transition';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
