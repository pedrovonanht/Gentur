@props(['href'])

{{-- Botão "Voltar" da barra do topo das páginas inteiras (ex.: formulário de viagem): branco, com a sombra do "Filtrar" --}}
<a
    href="{{ $href }}"
    class="flex h-[38px] w-[112px] items-center justify-center rounded-[5px] bg-white text-base font-medium text-ink shadow-[0_0_9px_rgba(0,0,0,0.1)] hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-primary"
>
    Voltar
</a>
