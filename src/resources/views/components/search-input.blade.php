@props(['placeholder', 'value' => '', 'filters' => []])

{{-- Busca por GET (?search=): repete os filtros ativos em campos ocultos para não perdê-los --}}
<form method="GET" action="{{ request()->url() }}" role="search" class="relative h-[38px] w-full sm:ml-auto sm:w-[336px]">
    @foreach (array_filter($filters) as $name => $filterValue)
        <input type="hidden" name="{{ $name }}" value="{{ $filterValue }}">
    @endforeach

    <label for="search" class="sr-only">{{ $placeholder }}</label>
    <input
        id="search"
        name="search"
        type="text"
        value="{{ $value }}"
        placeholder="{{ $placeholder }}"
        class="size-full rounded-[5px] bg-white pr-11 pl-3.5 text-base shadow-[0_0_9px_rgba(0,0,0,0.1)] placeholder:text-placeholder focus:outline-2 focus:outline-primary"
    >
    <button type="submit" aria-label="Pesquisar" class="absolute top-2.5 right-3.5 cursor-pointer focus-visible:outline-2 focus-visible:outline-primary">
        <x-icon name="search" class="size-[21px]" />
    </button>
</form>
