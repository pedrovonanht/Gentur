@props(['groups', 'extraParams' => []])

@php
    // Um grupo sem a opção "Todos" ('allOption' => false) sempre tem um valor escolhido, então não conta como filtro ativo
    $hasActiveGroup = collect($groups)->contains(fn (array $group) => ($group['allOption'] ?? true) && ! empty($group['current']));
    $hasActiveExtra = collect($extraParams)->contains(fn (string $param) => request()->filled($param));
    $hasActiveFilter = $hasActiveGroup || $hasActiveExtra;

    // O que já está na URL e não é deste filtro (ex.: a busca) segue junto quando o formulário é enviado
    $filterParams = collect($groups)->pluck('param')->merge($extraParams)->push('page')->all();
    $otherParams = collect(request()->query())->except($filterParams)->filter(fn ($value) => is_scalar($value));

    // A opção marcada em cada grupo ao abrir a página ('' = Todos)
    $initialChoices = collect($groups)->mapWithKeys(fn (array $group) => [$group['param'] => (string) ($group['current'] ?? '')])->all();
@endphp

{{-- Painel de filtros sobre um fundo escurecido. Escolher não filtra: só o botão "Aplicar" envia (GET), e isso volta à página 1.
     Cada grupo é uma lista com: 'param' (nome na URL), 'title', 'options' (valor => rótulo), 'current' (valor ativo ou null)
     e, se quiser, 'allOption' (false tira a opção "Todos", para listas que sempre têm um valor, como o ano).
     O slot "extra" recebe campos que não são listas de escolha (ex.: datas); "extraParams" são os nomes deles na URL --}}
<div x-data="filterMenu(@js($initialChoices))" @keydown.escape.window="if (open) close()" :class="{ 'z-[45]': raised }" class="relative">
    <div x-show="open" x-cloak x-transition.opacity @click="close()" aria-hidden="true" class="fixed inset-0 bg-black/40"></div>

    <button
        type="button"
        @click="toggle()"
        :aria-expanded="open"
        aria-haspopup="true"
        @class([
            'relative h-[38px] cursor-pointer rounded-[5px] bg-white px-[35px] text-base font-medium shadow-[0_0_9px_rgba(0,0,0,0.1)] hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-primary',
            'text-primary' => $hasActiveFilter,
            'text-ink' => ! $hasActiveFilter,
        ])
    >
        Filtrar
    </button>

    {{-- No celular o painel fica no meio da tela; a partir de 640px, logo abaixo do botão --}}
    <form
        x-ref="form"
        x-show="open"
        x-cloak
        x-transition.opacity
        method="GET"
        action="{{ request()->url() }}"
        @formdata="removeEmptyChoices($event)"
        aria-label="Filtros"
        class="fixed inset-x-4 top-1/2 z-10 max-h-[85dvh] -translate-y-1/2 overflow-y-auto rounded-xl bg-white p-[18px] shadow-[0_0_23px_rgba(0,0,0,0.15)] sm:absolute sm:inset-x-auto sm:top-full sm:left-0 sm:mt-2.5 sm:max-h-none sm:w-[344px] sm:translate-y-0 sm:overflow-visible"
    >
        @foreach ($otherParams as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach

        <div class="flex flex-col gap-5">
            @foreach ($groups as $group)
                @php
                    // "Todos" vem primeiro e tem valor vazio: ao aplicar, tira o filtro
                    $hasAllOption = $group['allOption'] ?? true;
                    $choices = $hasAllOption ? ['' => 'Todos'] + $group['options'] : $group['options'];
                    $currentValue = (string) ($group['current'] ?? '');
                @endphp

                <fieldset>
                    <legend class="text-base font-medium text-ink">{{ $group['title'] }}</legend>

                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($choices as $value => $label)
                            <label class="cursor-pointer">
                                <input
                                    type="radio"
                                    name="{{ $group['param'] }}"
                                    value="{{ $value }}"
                                    @checked((string) $value === $currentValue)
                                    @click="choose($event)"
                                    class="peer sr-only"
                                >
                                {{-- Marcado, o chip tem o seu próprio hover: sem ele o hover claro apagaria o texto branco --}}
                                <span class="flex h-[37px] items-center rounded-md border border-primary/40 bg-white px-3.5 text-sm text-ink hover:bg-gray-50 peer-checked:border-primary peer-checked:bg-primary peer-checked:font-medium peer-checked:text-white peer-checked:hover:bg-primary/90 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary">
                                    {{ $label }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach

            @isset($extra)
                {{ $extra }}
            @endisset
        </div>

        <button
            type="submit"
            class="mt-5 h-11 w-full cursor-pointer rounded-md bg-primary text-base font-medium text-white hover:bg-primary/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
        >
            Aplicar
        </button>
    </form>
</div>
