@props(['label', 'icon', 'href', 'active' => false])

{{-- Item do menu com tela. Os itens sem tela ainda usam <x-sidebar.coming-soon-item> --}}
<li>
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
</li>
