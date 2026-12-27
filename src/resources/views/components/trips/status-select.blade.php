@props(['options', 'selected' => ''])

@php
    // A cor de cada escolha. O valor vazio é "Automático": o status que segue o relógio
    $colorClasses = [
        '' => 'bg-status-automatic',
        'scheduled' => 'bg-status-scheduled',
        'in_progress' => 'bg-status-in-progress',
        'completed' => 'bg-status-completed',
        'cancelled' => 'bg-status-cancelled',
    ];

    $choices = ['' => 'Automático'] + $options;
    $pillClass = 'h-[35px] w-[177px] rounded-[5px] px-[15px] text-left text-[15px] text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary';
@endphp

{{-- Seletor de status do design: uma pílula colorida que, ao abrir, mostra uma pílula por opção (e não a lista padrão do navegador).
     O campo escondido "status" é o que vai no formulário; a cor da pílula acompanha a escolha --}}
<div
    x-data="{
        open: false,
        chosen: @js($selected),
        labels: @js($choices),
        choose(value) {
            this.chosen = value;
            this.open = false;
            this.$refs.trigger.focus();
        },
    }"
    @click.outside="open = false"
    @keydown.escape="open = false"
    class="relative w-[177px]"
>
    <span id="status-label" class="sr-only">Status</span>
    <input type="hidden" name="status" value="{{ $selected }}" x-bind:value="chosen">

    <button
        type="button"
        x-ref="trigger"
        @click="open = ! open"
        :class="{
            @foreach ($colorClasses as $value => $colorClass)
                '{{ $colorClass }}': chosen === @js((string) $value),
            @endforeach
        }"
        :aria-expanded="open"
        aria-haspopup="listbox"
        aria-labelledby="status-label status-current"
        class="{{ $pillClass }} {{ $colorClasses[$selected] ?? $colorClasses[''] }} relative cursor-pointer pr-[50px]"
    >
        <span id="status-current" x-text="labels[chosen]">{{ $choices[$selected] ?? $choices[''] }}</span>

        <span aria-hidden="true" class="pointer-events-none absolute top-[10px] left-[131px] h-[15px] w-px bg-white"></span>
        <x-icon name="chevron-down" ::class="open && 'rotate-180'" class="pointer-events-none absolute top-1/2 right-[15px] -translate-y-1/2 brightness-0 invert transition-transform" />
    </button>

    {{-- Caixa branca atrás das opções, como a lista do select do navegador: separa as pílulas dos campos da página --}}
    <div
        x-show="open"
        x-cloak
        role="listbox"
        aria-labelledby="status-label"
        class="absolute top-full left-0 z-20 mt-2 flex flex-col gap-3 rounded-[5px] border border-line bg-white p-3 shadow-[0_0_10px_rgba(0,0,0,0.15)]"
    >
        @foreach ($choices as $value => $label)
            <button
                type="button"
                role="option"
                :aria-selected="chosen === @js((string) $value)"
                @click="choose(@js((string) $value))"
                class="{{ $pillClass }} {{ $colorClasses[$value] }} cursor-pointer hover:brightness-95"
            >
                {{ $label }}
            </button>
        @endforeach
    </div>
</div>
