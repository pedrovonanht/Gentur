@props(['name', 'label', 'type' => 'text'])

{{-- Campo do formulário: rótulo, input e a mensagem de erro de validação (que vem do servidor) --}}
<div>
    <label for="{{ $name }}" class="block text-sm leading-4 text-muted">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        {{ $attributes->class([
            'mt-[13px] h-[37px] w-full rounded-[5px] border bg-white px-[15px] text-sm text-heading focus:outline-2 focus:outline-primary',
            'border-red-500' => $errors->has($name),
            'border-line' => ! $errors->has($name),
        ]) }}
    >
    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
