@props(['variant' => 'primary'])

{{-- Botão de 38px de altura. "primary" é o roxo cheio (ação principal); "secondary" é o branco com borda (cancelar) --}}
<button
    {{ $attributes->merge(['type' => 'button'])->class([
        'h-[38px] cursor-pointer rounded-[5px] text-base focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary',
        'bg-primary text-white hover:bg-primary/90' => $variant === 'primary',
        'border border-ink bg-white text-ink hover:bg-gray-50' => $variant === 'secondary',
    ]) }}
>
    {{ $slot }}
</button>
