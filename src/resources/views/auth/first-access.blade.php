<x-layouts.auth title="Primeiro acesso">
    {{-- O card sobe sobre a parte de baixo do logo, como no design (120px de 450px) --}}
    <section class="relative -mt-[26.7%] -ml-[5px] w-[calc(100%+20px)] rounded-[5px] bg-white p-[30px] shadow-[0_0_23px_rgba(0,0,0,0.15)]">
        {{-- O X sai da conta: quem ainda usa a senha provisória não tem outra tela para ir --}}
        <form method="POST" action="{{ route('logout') }}" class="absolute top-[22px] right-[26px]">
            @csrf
            <button type="submit" aria-label="Sair" class="cursor-pointer p-1 focus-visible:outline-2 focus-visible:outline-primary">
                <img src="{{ asset('images/login/close.svg') }}" alt="" class="block">
            </button>
        </form>

        <h1 class="text-base leading-[19px] font-medium">Crie uma nova senha:</h1>
        <p class="mt-2 text-base leading-[19px] text-muted">
            No seu primeiro acesso é necessário trocar a senha provisória. É obrigatório que a senha tenha no mínimo 8 caracteres.
        </p>

        <form method="POST" action="{{ route('first-access') }}" class="mt-[18px] flex flex-col gap-5">
            @csrf
            @method('PATCH')

            <div>
                <label for="password" class="block text-sm leading-4 text-muted">Nova senha:</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="new-password"
                    minlength="8"
                    autofocus
                    required
                    @class([
                        'mt-2.5 h-[37px] w-full rounded-[5px] border px-4 focus:outline-2 focus:outline-primary',
                        'border-red-500' => $errors->has('password'),
                        'border-line' => ! $errors->has('password'),
                    ])
                >
                @error('password')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm leading-4 text-muted">Repetir senha:</label>
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    required
                    class="mt-2.5 h-[37px] w-full rounded-[5px] border border-line px-4 focus:outline-2 focus:outline-primary"
                >
            </div>

            <button
                type="submit"
                class="mt-2.5 h-[38px] w-full cursor-pointer rounded-[5px] bg-primary text-base text-white hover:bg-primary/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
            >
                Confirmar
            </button>
        </form>
    </section>
</x-layouts.auth>
