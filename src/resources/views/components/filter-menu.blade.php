@props(['options', 'param', 'current' => null])

@php
    $cardClass = 'flex h-[35px] items-center rounded-sm bg-white px-3.5 shadow-[0_0_10px_rgba(0,0,0,0.15)] hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-primary';
@endphp

{{-- Filtro por link: cada opção troca o parâmetro $param da URL e volta para a página 1 --}}
<div x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false" class="relative">
    <button
        type="button"
        @click="open = ! open"
        :aria-expanded="open"
        aria-haspopup="true"
        @class([
            'h-[38px] cursor-pointer rounded-[5px] bg-white px-[35px] text-base font-medium shadow-[0_0_9px_rgba(0,0,0,0.1)] hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-primary',
            'text-primary' => $current,
            'text-ink' => ! $current,
        ])
    >
        Filtrar
    </button>

    <div x-show="open" x-cloak class="absolute top-full left-0 z-20 mt-2.5 flex w-max flex-col gap-2.5 text-sm text-muted">
        <a href="{{ request()->fullUrlWithQuery([$param => null, 'page' => null]) }}" class="{{ $cardClass }}">Todos</a>

        @foreach ($options as $value => $label)
            <a
                href="{{ request()->fullUrlWithQuery([$param => $value, 'page' => null]) }}"
                @class([$cardClass, 'font-medium text-heading' => $value === $current])
            >
                {{ $label }}
            </a>
        @endforeach
    </div>
</div>
