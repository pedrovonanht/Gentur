@props(['label', 'icon', 'description'])

{{-- Item do menu cuja tela ainda não existe: segue cinza como desabilitado, mas o clique abre um popup que explica o porquê
     (ver resources/js/coming-soon-item.js). No desktop o popup fica ao lado do item; no celular, no meio da tela --}}
<li x-data="comingSoonItem()" :class="{ 'z-10': raised }" class="relative">
    <div x-show="open" x-cloak x-transition.opacity @click="close()" aria-hidden="true" class="fixed inset-0 bg-black/40"></div>

    <button
        type="button"
        x-ref="trigger"
        @click="toggle()"
        :aria-expanded="open"
        aria-haspopup="dialog"
        aria-controls="coming-soon-{{ $icon }}"
        class="flex h-11 w-full cursor-pointer items-center gap-3 px-[19px] font-menu text-base text-white opacity-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-white"
    >
        <span class="flex size-8 shrink-0 items-center justify-center">
            <img src="{{ asset("images/icons/{$icon}.svg") }}" alt="">
        </span>
        {{ $label }}
    </button>

    {{-- "Entendi" é o único controle do popup, então o Tab não sai dele --}}
    <section
        id="coming-soon-{{ $icon }}"
        x-show="open"
        x-cloak
        x-transition.opacity
        @keydown.escape.stop="close()"
        @keydown.tab.prevent
        role="dialog"
        aria-modal="true"
        aria-label="Em breve: {{ $label }}"
        class="fixed inset-x-4 top-1/2 flex -translate-y-1/2 flex-col gap-2 rounded-[14px] bg-white p-5 text-heading shadow-[0_14px_36px_rgba(38,24,53,0.28)] lg:absolute lg:inset-x-auto lg:top-0 lg:left-[calc(100%+10px)] lg:w-[316px] lg:translate-y-0"
    >
        <h2 class="font-menu text-lg leading-[1.3] font-bold text-primary">Em breve: {{ $label }}</h2>
        <p class="text-[15px] leading-normal text-heading">{{ $description }} Ainda estamos construindo esta área.</p>
        <x-button x-ref="dismissButton" @click="close()" class="mt-2 self-start px-[22px]">Entendi</x-button>
    </section>
</li>
