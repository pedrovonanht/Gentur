@props(['title'])

{{-- Base das telas admin: menu lateral à esquerda e, no topo, a barra da tela (slot toolbar), o sino e o perfil --}}
<x-layouts.base :title="$title">
    <div x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false" class="min-h-screen">
        <x-sidebar />

        {{-- Fundo escurecido atrás do menu aberto (só no celular) --}}
        <div x-show="sidebarOpen" x-cloak x-transition.opacity @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-black/50 lg:hidden"></div>

        <div class="lg:pl-[188px]">
            <header class="flex flex-wrap items-center gap-x-[25px] gap-y-4 px-4 pt-6 lg:pt-[30px] lg:pr-[25px] lg:pl-[15px]">
                <button
                    type="button"
                    @click="sidebarOpen = true"
                    :aria-expanded="sidebarOpen"
                    aria-label="Abrir menu"
                    class="cursor-pointer text-primary focus-visible:outline-2 focus-visible:outline-primary lg:hidden"
                >
                    <svg class="size-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

                {{-- No celular a barra da tela desce para uma linha própria --}}
                @isset($toolbar)
                    <div class="order-last flex w-full flex-wrap items-center gap-[15px] lg:order-none lg:w-auto lg:flex-1">
                        {{ $toolbar }}
                    </div>
                @endisset

                <div class="ml-auto flex items-center gap-[30px]">
                    <img src="{{ asset('images/icons/bell.svg') }}" alt="" aria-hidden="true" class="mb-3.5 size-[30px]">
                    <x-profile-menu :user="auth()->user()" />
                </div>
            </header>

            <main>
                {{ $slot }}
            </main>
        </div>

        <x-flash />
    </div>
</x-layouts.base>
