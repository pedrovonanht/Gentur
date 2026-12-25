@props(['user'])

<div x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false" class="relative">
    <button
        type="button"
        @click="open = ! open"
        :aria-expanded="open"
        aria-haspopup="true"
        class="flex cursor-pointer items-center gap-[19px] text-left focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary"
    >
        <x-avatar :user="$user" />

        <span class="hidden md:block text-base">
            <span class="block font-bold text-heading">{{ $user->firstName() }}</span>
            <span class="block text-muted">Administrador</span>
        </span>
    </button>

    {{-- Dois cartões separados, como no design --}}
    <div x-show="open" x-cloak class="absolute top-full right-0 z-20 mt-2.5 flex flex-col items-start gap-2.5 text-sm text-muted lg:right-auto lg:left-0">
        <a href="{{ route('users.index') }}" class="flex h-[35px] w-max items-center rounded-sm bg-white pr-3.5 pl-3.5 shadow-[0_0_10px_rgba(0,0,0,0.15)] hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-primary">
            <span class="w-[27px] shrink-0"><img src="{{ asset('images/icons/user.svg') }}" alt=""></span>
            Usuários
        </a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex h-[35px] w-max cursor-pointer items-center rounded-sm bg-white pr-[21px] pl-3.5 shadow-[0_0_10px_rgba(0,0,0,0.15)] hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-primary">
                <span class="w-[27px] shrink-0"><img src="{{ asset('images/icons/logout.svg') }}" alt=""></span>
                Sair
            </button>
        </form>
    </div>
</div>
