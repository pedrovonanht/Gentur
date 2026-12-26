{{-- Botão de criar registro. Avisa a página com um evento, porque fica na barra do topo, fora do x-data da tela --}}
<button
    type="button"
    @click="$dispatch('open-create-panel')"
    {{ $attributes->class('h-[38px] cursor-pointer rounded-[5px] bg-primary px-2.5 text-base font-medium text-on-primary hover:bg-primary/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary') }}
>
    + {{ $slot }}
</button>
