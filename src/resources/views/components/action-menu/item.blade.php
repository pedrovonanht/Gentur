@props(['icon', 'label'])

{{-- Cartão de uma ação do menu "⋯". Vira botão de envio (type="submit") quando está dentro de um form --}}
<button
    {{ $attributes->merge(['type' => 'button'])->class('flex h-[35px] w-full cursor-pointer items-center rounded-sm bg-white pl-[15px] text-left text-sm text-muted shadow-[0_0_10px_rgba(0,0,0,0.15)] hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-primary') }}
>
    <x-icon :name="$icon" class="w-[26px]" />
    {{ $label }}
</button>
