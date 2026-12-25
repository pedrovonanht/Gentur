@props(['label'])

{{-- Botão "⋯" da linha e, ao clicar, um cartão por ação (como no design). "open" também vale para os itens do slot --}}
<div x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false" class="relative">
    <button
        type="button"
        @click="open = ! open"
        :aria-expanded="open"
        aria-haspopup="true"
        aria-label="Ações de {{ $label }}"
        class="cursor-pointer rounded-sm focus-visible:outline-2 focus-visible:outline-primary"
    >
        <x-icon name="more" class="size-[31px]" />
    </button>

    <div x-show="open" x-cloak class="absolute top-full right-1 z-20 flex w-[164px] flex-col gap-2.5">
        {{ $slot }}
    </div>
</div>
