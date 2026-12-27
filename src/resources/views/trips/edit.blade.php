@php
    // Depois de um erro, vale o status que a pessoa tinha escolhido; sem escolha, o salvo (vazio = Automático)
    $chosenStatus = (string) old('status', $trip->status?->value);
@endphp

<x-layouts.admin title="Editar viagem">
    <x-slot:toolbar>
        <x-back-button :href="route('trips.index')" />
    </x-slot:toolbar>

    <h1 class="mt-[30px] flex min-h-[67px] flex-wrap items-center justify-center gap-x-[30px] bg-[#fafafa] px-4 py-3 text-center text-2xl text-heading sm:text-[32px]">
        {{ $trip->origin }}
        <x-icon name="title-arrow" />
        {{ $trip->destination }}
    </h1>

    <x-trips.form
        :action="route('trips.update', $trip)"
        method="PUT"
        submit-label="Salvar alterações"
        :trip="$trip"
        :vehicles="$vehicles"
        :drivers="$drivers"
        :categories="$categories"
    >
        <x-slot:status>
            <div class="mb-5">
                <x-trips.status-select :options="$statuses" :selected="$chosenStatus" />

                @error('status')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </x-slot:status>
    </x-trips.form>
</x-layouts.admin>
