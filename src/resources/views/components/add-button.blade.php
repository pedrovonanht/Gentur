@props(['href' => null])

@php
    $buttonClasses = 'h-[38px] cursor-pointer rounded-[5px] bg-primary px-2.5 text-base font-medium text-on-primary hover:bg-primary/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary';
@endphp

{{-- Botão de criar registro. Sem href, avisa a página com um evento (ele fica na barra do topo, fora do x-data da tela)
     e a tela abre o painel de cadastro. Com href, é um link para a página de cadastro --}}
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class([$buttonClasses, 'flex items-center justify-center']) }}>
        + {{ $slot }}
    </a>
@else
    <button type="button" @click="$dispatch('open-create-panel')" {{ $attributes->class($buttonClasses) }}>
        + {{ $slot }}
    </button>
@endif
