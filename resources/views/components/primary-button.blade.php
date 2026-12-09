<button {{ $attributes->merge(['type' => 'submit', 'class' => 'boton-p']) }}>
    {{ $slot }}
</button>
