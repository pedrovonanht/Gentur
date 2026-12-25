@props(['name'])

{{-- Os SVGs do Figma vêm recortados (só o desenho): ficam centralizados numa caixa com o tamanho do quadro do ícone no design --}}
<span {{ $attributes->class('flex shrink-0 items-center justify-center') }}>
    <img src="{{ asset("images/icons/{$name}.svg") }}" alt="">
</span>
