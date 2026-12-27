@props(['name', 'label', 'options', 'placeholder' => 'Selecione', 'selected' => null, 'large' => false])

{{-- Lista de escolha: mesmo visual do x-form.input, com a seta do design. "options" é valor => rótulo; a primeira opção, vazia, é "Selecione"
     (ou o "placeholder" dado; com placeholder nulo não há opção vazia, como no Sim/Não).
     "selected" marca a opção inicial nas páginas de formulário inteiro (viagens); nos painéis, o x-model faz isso.
     "large" é o tamanho desses formulários de página inteira; o padrão é o dos painéis laterais --}}
<div>
    <label
        for="{{ $name }}"
        @class([
            'block',
            'text-sm leading-4 text-muted' => ! $large,
            'font-menu text-base leading-[19px] text-label' => $large,
        ])
    >{{ $label }}</label>

    <div @class(['relative', 'mt-[13px]' => ! $large, 'mt-[11px]' => $large])>
        <select
            id="{{ $name }}"
            name="{{ $name }}"
            {{ $attributes->class([
                'w-full cursor-pointer appearance-none rounded-[5px] border bg-white pr-12 text-heading focus:outline-2 focus:outline-primary',
                'h-[37px] pl-[15px] text-sm' => ! $large,
                'h-[45px] pl-[30px] text-base' => $large,
                'border-red-500' => $errors->has($name),
                'border-line' => ! $errors->has($name),
            ]) }}
        >
            @if ($placeholder !== null)
                <option value="">{{ $placeholder }}</option>
            @endif
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $optionValue === (string) $selected)>{{ $optionLabel }}</option>
            @endforeach
        </select>

        <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-6 -translate-y-1/2" />
    </div>

    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
