@props(['title', 'show' => 'panelOpen', 'titleId' => 'side-panel-title'])

{{-- Painel à direita: 430px no desktop, tela cheia no celular.
     Usa panelOpen e closePanel() do x-data da página (ver resources/js/crud-page.js).
     "show" é a expressão Alpine que o mantém aberto: a tela com dois painéis (ex.: motoristas, com cadastro e detalhes)
     dá a cada um a sua, e um "titleId" próprio para o aria-labelledby.
     Slots: o conteúdo (campos), "action" (ícone ao lado do título) e "footer" (botões, opcional) --}}

{{-- Camada transparente atrás do painel: clicar fora dele fecha (como no filtro) --}}
<div x-show="{{ $show }}" x-cloak @click="closePanel()" aria-hidden="true" class="fixed inset-0 z-50"></div>

<div
    x-show="{{ $show }}"
    x-cloak
    x-transition:enter="transition duration-200 ease-out"
    x-transition:enter-start="translate-x-full"
    x-transition:enter-end="translate-x-0"
    x-transition:leave="transition duration-150 ease-in"
    x-transition:leave-start="translate-x-0"
    x-transition:leave-end="translate-x-full"
    role="dialog"
    aria-labelledby="{{ $titleId }}"
    class="fixed inset-y-0 right-0 z-50 flex w-full flex-col bg-white shadow-[-6px_0_23px_rgba(0,0,0,0.15)] sm:w-[430px]"
>
    <header class="grid grid-cols-[21px_1fr_21px] items-center px-[30px] pt-[30px]">
        <button type="button" @click="closePanel()" aria-label="Fechar" class="cursor-pointer focus-visible:outline-2 focus-visible:outline-primary">
            <x-icon name="close" class="size-[21px]" />
        </button>

        <h2 id="{{ $titleId }}" class="text-center text-xl leading-[23px] font-medium text-heading">{{ $title }}</h2>

        {{-- flex: o botão deixa de ser "em linha" e a altura do cabeçalho fica a do título (o ícone não a aumenta) --}}
        <div class="flex">{{ $action ?? '' }}</div>
    </header>

    <div class="flex-1 overflow-y-auto px-[30px] pt-[30px]">
        {{ $slot }}
    </div>

    @isset($footer)
        <footer class="flex flex-col gap-[15px] px-[25px] pt-5 pb-[30px]">
            {{ $footer }}
        </footer>
    @endisset
</div>
