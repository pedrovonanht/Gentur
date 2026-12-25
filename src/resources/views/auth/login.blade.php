<x-layouts.auth title="Entrar">
    <h1 class="text-xl leading-[15px] font-medium">Faça login:</h1>

    <form method="POST" action="{{ route('login') }}" class="mt-[30px] flex flex-col gap-5">
        @csrf

        <div>
            <label for="email" class="sr-only">E-mail</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                placeholder="E-mail"
                autocomplete="email"
                autofocus
                required
                @class([
                    'h-[45px] w-full rounded-md border px-5 text-lg font-light placeholder:text-placeholder focus:outline-2 focus:outline-primary',
                    'border-red-500' => $errors->has('email'),
                    'border-line' => ! $errors->has('email'),
                ])
            >
            @error('email')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="sr-only">Senha</label>
            <input
                id="password"
                name="password"
                type="password"
                placeholder="Senha"
                autocomplete="current-password"
                required
                @class([
                    'h-[45px] w-full rounded-md border px-5 text-lg font-light placeholder:text-placeholder focus:outline-2 focus:outline-primary',
                    'border-red-500' => $errors->has('password'),
                    'border-line' => ! $errors->has('password'),
                ])
            >
            @error('password')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button
            type="submit"
            class="mt-2.5 h-[45px] w-full cursor-pointer rounded-[5px] bg-primary text-lg text-on-primary hover:bg-primary/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
        >
            Entrar
        </button>
    </form>
</x-layouts.auth>
