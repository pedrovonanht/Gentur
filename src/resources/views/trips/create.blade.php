<x-layouts.admin title="Nova viagem">
    <x-slot:toolbar>
        <x-back-button :href="route('trips.index')" />
    </x-slot:toolbar>

    <h1 class="mt-[30px] flex min-h-[67px] items-center justify-center bg-[#fafafa] px-4 py-3 text-center text-2xl text-heading sm:text-[32px]">
        Nova viagem
    </h1>

    <x-trips.form
        :action="route('trips.store')"
        submit-label="Finalizar cadastro"
        :vehicles="$vehicles"
        :drivers="$drivers"
        :categories="$categories"
    />
</x-layouts.admin>
