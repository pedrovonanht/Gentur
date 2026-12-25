@props(['label', 'icon', 'href' => null, 'active' => false])

{{-- Sem href o item fica desabilitado (a tela ainda não existe) --}}
<li>
    @if ($href)
        <a
            href="{{ $href }}"
            @if ($active) aria-current="page" @endif
            @class([
                'flex h-11 items-center gap-3 px-[19px] font-menu text-base text-white hover:bg-sidebar-active',
                'bg-sidebar-active' => $active,
            ])
        >
            <span class="flex size-8 shrink-0 items-center justify-center">
                <img src="{{ asset("images/icons/{$icon}.svg") }}" alt="">
            </span>
            {{ $label }}
        </a>
    @else
        <span aria-disabled="true" title="Em breve" class="flex h-11 cursor-not-allowed items-center gap-3 px-[19px] font-menu text-base text-white opacity-50">
            <span class="flex size-8 shrink-0 items-center justify-center">
                <img src="{{ asset("images/icons/{$icon}.svg") }}" alt="">
            </span>
            {{ $label }}
        </span>
    @endif
</li>
