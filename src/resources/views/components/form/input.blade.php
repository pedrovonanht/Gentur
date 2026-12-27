@props(['name', 'label', 'type' => 'text', 'large' => false])

@php
    // Campo desligado (ex.: só para leitura) tem o rótulo mais apagado
    $isDisabled = $attributes->has('disabled');
@endphp

{{-- Campo do formulário: rótulo, input e a mensagem de erro de validação (que vem do servidor).
     O autocomplete fica desligado, a menos que o campo peça outro valor (ex.: autocomplete="new-password").
     "large" é o tamanho dos formulários de página inteira (viagens); o padrão é o dos painéis laterais --}}
<div>
    <label
        for="{{ $name }}"
        @class([
            'block',
            'text-sm leading-4' => ! $large,
            'font-menu text-base leading-[19px]' => $large,
            'text-muted' => ! $large || $isDisabled,
            'text-label' => $large && ! $isDisabled,
        ])
    >{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        {{ $attributes->merge(['autocomplete' => 'off'])->class([
            'w-full rounded-[5px] border bg-white text-heading focus:outline-2 focus:outline-primary disabled:cursor-not-allowed disabled:text-muted',
            'mt-[13px] h-[37px] px-[15px] text-sm' => ! $large,
            'mt-[11px] h-[45px] px-[30px] text-base' => $large,
            'border-red-500' => $errors->has($name),
            'border-line' => ! $errors->has($name),
        ]) }}
    >
    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
