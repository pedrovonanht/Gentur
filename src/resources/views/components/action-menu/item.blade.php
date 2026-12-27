@props(['icon', 'label', 'href' => null])

@php
    $itemClasses = 'flex h-[35px] w-full cursor-pointer items-center rounded-sm bg-white pl-[15px] text-left text-sm text-muted shadow-[0_0_10px_rgba(0,0,0,0.15)] hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-primary';
@endphp

{{-- Cartão de uma ação do menu "⋯". Vira botão de envio (type="submit") quando está dentro de um form
     e link quando recebe href (ex.: Editar, que leva a outra página) --}}
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($itemClasses) }}>
        <x-icon :name="$icon" class="w-[26px]" />
        {{ $label }}
    </a>
@else
    <button {{ $attributes->merge(['type' => 'button'])->class($itemClasses) }}>
        <x-icon :name="$icon" class="w-[26px]" />
        {{ $label }}
    </button>
@endif
