@props(['action', 'method' => 'POST', 'submitLabel', 'trip' => null, 'vehicles', 'drivers', 'categories'])

@php
    $departureAt = $trip?->localDepartureAt();
    $arrivalAt = $trip?->localArrivalAt();

    // Nome do veículo e do motorista nas listas; capacidade e matrícula alimentam os campos só de leitura
    $vehicleOptions = [];
    $capacities = [];
    foreach ($vehicles as $vehicle) {
        $vehicleOptions[$vehicle->id] = "{$vehicle->prefix} - {$vehicle->name}";
        $capacities[$vehicle->id] = $vehicle->capacity;
    }

    $driverOptions = [];
    $registrationNumbers = [];
    foreach ($drivers as $driver) {
        $driverOptions[$driver->id] = $driver->name;
        $registrationNumbers[$driver->id] = $driver->registration_number;
    }

    // old() devolve o que a pessoa digitou depois de um erro; na primeira visita vale o que está salvo
    $selectedVehicleId = (string) old('vehicle_id', $trip?->vehicle_id);
    $selectedDriverId = (string) old('driver_id', $trip?->driver_id);

    $savedTicketPrice = '';
    if ($trip?->ticket_price !== null) {
        $savedTicketPrice = number_format((float) $trip->ticket_price, 2, ',', '.');
    }
@endphp

{{-- Formulário de viagem das páginas de cadastro e edição (página inteira, como no design).
     O x-data guarda o veículo e o motorista escolhidos: a capacidade e a matrícula, só para leitura, acompanham a escolha.
     O slot "status" (só na edição) fica acima dos campos --}}
<form
    method="POST"
    action="{{ $action }}"
    x-data="{
        vehicleId: @js($selectedVehicleId),
        driverId: @js($selectedDriverId),
        capacities: @js($capacities),
        registrationNumbers: @js($registrationNumbers),
    }"
    class="px-4 pt-[42px] pb-[30px] lg:px-[30px]"
>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    {{ $status ?? '' }}

    <section aria-labelledby="trip-info-title">
        <h2 id="trip-info-title" class="text-xl leading-[23px] text-heading">Informações da viagem:</h2>

        <div class="mt-5 grid grid-cols-1 gap-x-[70px] gap-y-5 md:grid-cols-2">
            <div class="md:col-span-2">
                <x-form.input name="name" label="Nome da viagem:" large value="{{ old('name', $trip?->name) }}" required />
            </div>

            <x-form.select name="category" label="Regra:" large :options="$categories" :selected="old('category', $trip?->category->value)" required />
            <x-form.input name="departure_date" label="Data de saída:" type="date" large value="{{ old('departure_date', $departureAt?->format('Y-m-d')) }}" required />

            <x-form.input name="departure_time" label="Horário de saída:" type="time" large value="{{ old('departure_time', $departureAt?->format('H:i')) }}" required />
            <x-form.input name="origin" label="Origem:" large value="{{ old('origin', $trip?->origin) }}" required />

            <x-form.input name="destination" label="Destino:" large value="{{ old('destination', $trip?->destination) }}" required />
            <x-form.input name="ticket_price" label="Valor da passagem avulsa:" large inputmode="decimal" placeholder="R$ 0,00" value="{{ old('ticket_price', $savedTicketPrice) }}" />

            <x-form.input name="arrival_date" label="Data de chegada:" type="date" large value="{{ old('arrival_date', $arrivalAt?->format('Y-m-d')) }}" required />
            <x-form.input name="arrival_time" label="Previsão de chegada:" type="time" large value="{{ old('arrival_time', $arrivalAt?->format('H:i')) }}" required />
        </div>
    </section>

    <section aria-labelledby="trip-vehicle-title" class="mt-[30px]">
        <h2 id="trip-vehicle-title" class="text-xl leading-[23px] text-heading">Dados do veículo:</h2>

        <div class="mt-5 grid grid-cols-1 gap-x-[70px] gap-y-5 md:grid-cols-2">
            <x-form.select name="vehicle_id" label="Veículo:" large :options="$vehicleOptions" :selected="$selectedVehicleId" x-model="vehicleId" required />
            <x-form.input
                name="passenger_count"
                label="Número de passageiros:"
                large
                disabled
                value="{{ $capacities[$selectedVehicleId] ?? '' }}"
                x-bind:value="capacities[vehicleId] ?? ''"
            />
        </div>
    </section>

    <section aria-labelledby="trip-driver-title" class="mt-[30px]">
        <h2 id="trip-driver-title" class="text-xl leading-[23px] text-heading">Motorista:</h2>

        <div class="mt-5 grid grid-cols-1 gap-x-[70px] gap-y-5 md:grid-cols-2">
            <x-form.select name="driver_id" label="Nome:" large :options="$driverOptions" :selected="$selectedDriverId" x-model="driverId" required />
            <x-form.input
                name="registration_number"
                label="Matrícula:"
                large
                disabled
                value="{{ $registrationNumbers[$selectedDriverId] ?? '' }}"
                x-bind:value="registrationNumbers[driverId] ?? ''"
            />
        </div>
    </section>

    <div class="mt-12 flex flex-col gap-4 sm:flex-row sm:gap-5">
        <x-button type="submit" class="w-full sm:w-[330px]">{{ $submitLabel }}</x-button>
        <x-button variant="secondary" :href="route('trips.index')" class="w-full sm:w-[330px]">Cancelar</x-button>
    </div>
</form>
