@props(['name', 'label', 'options', 'placeholder' => 'Selecione'])

{{-- Lista de escolha: mesmo visual do x-form.input, com a seta do design. "options" é valor => rótulo; a primeira opção, vazia, é "Selecione"
     (ou o "placeholder" dado; com placeholder nulo não há opção vazia, como no Sim/Não) --}}
<div>
    <label for="{{ $name }}" class="block text-sm leading-4 text-muted">{{ $label }}</label>

    <div class="relative mt-[13px]">
        <select
            id="{{ $name }}"
            name="{{ $name }}"
            {{ $attributes->class([
                'h-[37px] w-full cursor-pointer appearance-none rounded-[5px] border bg-white pr-12 pl-[15px] text-sm text-heading focus:outline-2 focus:outline-primary',
                'border-red-500' => $errors->has($name),
                'border-line' => ! $errors->has($name),
            ]) }}
        >
            @if ($placeholder !== null)
                <option value="">{{ $placeholder }}</option>
            @endif
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}">{{ $optionLabel }}</option>
            @endforeach
        </select>

        <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-6 -translate-y-1/2" />
    </div>

    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
