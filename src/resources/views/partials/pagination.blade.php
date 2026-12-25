{{-- Paginação em português: só "Anterior" e "Próxima". Os filtros ficam na URL graças ao withQueryString() do controller --}}
@if ($paginator->hasPages())
    @php
        $buttonClass = 'flex h-[38px] items-center rounded-[5px] bg-white px-5 shadow-[0_0_9px_rgba(0,0,0,0.1)] focus-visible:outline-2 focus-visible:outline-primary';
    @endphp

    <nav aria-label="Paginação" class="flex flex-wrap items-center justify-between gap-3 px-4 py-5 text-sm text-muted lg:px-[30px]">
        <p>Mostrando {{ $paginator->firstItem() }} a {{ $paginator->lastItem() }} de {{ $paginator->total() }}</p>

        <div class="flex gap-2.5">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="{{ $buttonClass }} cursor-not-allowed opacity-50">Anterior</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $buttonClass }} text-ink hover:bg-gray-50">Anterior</a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $buttonClass }} text-ink hover:bg-gray-50">Próxima</a>
            @else
                <span aria-disabled="true" class="{{ $buttonClass }} cursor-not-allowed opacity-50">Próxima</span>
            @endif
        </div>
    </nav>
@endif
