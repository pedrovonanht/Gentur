@use('App\Enums\TripStatus')
@use('App\Enums\VehicleType')

@php
    $filterGroups = [
        ['param' => 'status', 'title' => 'Status', 'options' => TripStatus::options(), 'current' => $status?->value],
        ['param' => 'vehicle_type', 'title' => 'Tipo de veículo', 'options' => VehicleType::options(), 'current' => $vehicleType?->value],
    ];

    // Os dias do filtro voltam para a tela como o navegador os escreve (AAAA-MM-DD)
    $departureFromDay = $departureFrom?->format('Y-m-d');
    $departureUntilDay = $departureUntil?->format('Y-m-d');

    $dateFieldClass = 'mt-1 h-[37px] w-full rounded-md border border-primary/40 bg-white px-3 text-sm text-ink focus:outline-2 focus:outline-primary';
@endphp

<x-layouts.admin title="Viagens">
    <x-slot:toolbar>
        {{-- No design estes dois botões ficam mais juntos (10px) do que o resto da barra --}}
        <div class="flex items-center gap-2.5">
            <x-add-button :href="route('trips.create')" class="w-[174px] whitespace-nowrap">Adicionar viagem</x-add-button>

            <x-filter-menu :groups="$filterGroups" :extra-params="['departure_from', 'departure_until']">
                <x-slot:extra>
                    <fieldset>
                        <legend class="text-base font-medium text-ink">Data de saída</legend>

                        <div class="mt-3 grid grid-cols-2 gap-3">
                            <div>
                                <label for="departure_from" class="block text-sm text-muted">De</label>
                                <input type="date" id="departure_from" name="departure_from" value="{{ $departureFromDay }}" class="{{ $dateFieldClass }}">
                            </div>

                            <div>
                                <label for="departure_until" class="block text-sm text-muted">Até</label>
                                <input type="date" id="departure_until" name="departure_until" value="{{ $departureUntilDay }}" class="{{ $dateFieldClass }}">
                            </div>
                        </div>
                    </fieldset>
                </x-slot:extra>
            </x-filter-menu>
        </div>

        <x-search-input
            placeholder="Pesquisar viagem"
            :value="$search"
            :filters="[
                'status' => $status?->value,
                'vehicle_type' => $vehicleType?->value,
                'departure_from' => $departureFromDay,
                'departure_until' => $departureUntilDay,
            ]"
        />
    </x-slot:toolbar>

    {{-- Aqui só a exclusão usa o estado da página (cadastro e edição são páginas à parte): "deleting" é a viagem
         que aguarda a confirmação, como no crudPage das outras telas, e o x-crud.delete-modal lê os mesmos nomes --}}
    <div
        x-data="{
            deleting: null,
            askDelete(record) { this.deleting = record; },
            cancelDelete() { this.deleting = null; },
        }"
        @keydown.escape.window="cancelDelete()"
    >
        {{-- Lista: até 1319px é uma caixa de linhas que deslizam e mostram Editar/Deletar; a partir daí é uma tabela de colunas --}}
        <section class="mt-6 px-4 lg:px-[25px] wide:mt-[31px] wide:px-0" aria-label="Viagens">
            <div class="hidden trip-columns border-b border-line pr-10 pb-[17px] pl-[30px] text-base leading-6 text-ink wide:grid">
                <span>Status</span>
                <span>Nome</span>
                <span>Data</span>
                <span>Horário</span>
                <span>Rota</span>
                <span>Veículo</span>
                <span>Regra</span>
                <span>Motorista</span>
            </div>

            <ul class="overflow-hidden rounded-[5px] bg-white shadow-[0_0_9px_rgba(0,0,0,0.1)] wide:overflow-visible wide:rounded-none wide:shadow-none">
                @forelse ($trips as $trip)
                    @php
                        // "record" guarda os dados da linha para os botões abrirem o modal de exclusão
                        $record = ['label' => $trip->name, 'deleteUrl' => route('trips.destroy', $trip)];
                        $departureDate = $trip->localDepartureAt()->format('d/m/Y');
                        $departureTime = $trip->localDepartureAt()->format('H:i');
                        $vehicleLabel = "{$trip->vehicle->prefix} - {$trip->vehicle->name}";
                    @endphp

                    {{-- Só uma linha fica deslizada por vez; Esc e clique fora fecham --}}
                    <li
                        x-data="swipeRow({ record: @js($record) })"
                        @swipe-row-opened.window="closeIfAnotherOpened($event.detail)"
                        @keydown.escape.window="close()"
                        @click.outside="close()"
                        class="relative overflow-hidden border-b border-line wide:overflow-visible"
                    >
                        {{-- Celular e tablet: os botões ficam atrás da linha e aparecem quando ela desliza --}}
                        <div class="wide:hidden">
                            <div class="absolute inset-y-0 right-0 flex w-[128px]" @focusin="reveal()">
                                <a
                                    href="{{ route('trips.edit', $trip) }}"
                                    aria-label="Editar {{ $trip->name }}"
                                    class="flex w-16 cursor-pointer flex-col items-center justify-center gap-1.5 bg-edit-action text-xs font-medium text-white focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-white"
                                >
                                    <x-icon name="edit" class="size-[21px] brightness-0 invert" />
                                    Editar
                                </a>

                                <button
                                    type="button"
                                    @click="close(); askDelete(record)"
                                    aria-label="Deletar {{ $trip->name }}"
                                    class="flex w-16 cursor-pointer flex-col items-center justify-center gap-1.5 bg-danger text-xs font-medium text-white focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-white"
                                >
                                    <x-icon name="trash" class="size-[21px] brightness-0 invert" />
                                    Deletar
                                </button>
                            </div>

                            <div
                                :style="rowStyle"
                                :class="{ 'bg-row-active': revealed, 'bg-white': ! revealed, 'transition-transform duration-200': dragOffset === null }"
                                @pointerdown="startDrag($event)"
                                @pointermove="drag($event)"
                                @pointerup="endDrag()"
                                @pointercancel="endDrag()"
                                @click="tap()"
                                class="relative flex min-h-[85px] touch-pan-y items-center gap-4 px-4 py-3 select-none"
                            >
                                <div class="w-[72px] shrink-0">
                                    <p class="text-xl leading-6 font-bold text-primary">{{ $departureTime }}</p>
                                    <p class="text-xs text-muted">{{ $departureDate }}</p>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-base font-bold text-ink">{{ $trip->name }}</p>
                                    <p class="flex items-center gap-2 text-sm text-heading/70">
                                        <span class="truncate">{{ $trip->origin }}</span>
                                        <x-icon name="route-arrow" class="shrink-0" />
                                        <span class="truncate">{{ $trip->destination }}</span>
                                    </p>
                                </div>

                                <div class="max-w-[110px] shrink-0 text-right">
                                    <p class="truncate text-[13px] font-bold text-ink">{{ $trip->status()->label() }}</p>
                                    <p class="truncate text-sm text-muted">{{ $trip->category->label() }}</p>
                                </div>
                            </div>
                        </div>

                        {{-- Desktop: uma coluna para cada dado e o menu "⋯" na última --}}
                        <div class="hidden min-h-[66px] trip-columns items-center pr-10 pl-[30px] wide:grid">
                            <span class="truncate text-base leading-6 text-muted">{{ $trip->status()->label() }}</span>
                            <span class="truncate text-base leading-6 text-muted">{{ $trip->name }}</span>
                            <span class="truncate text-base leading-6 text-muted">{{ $departureDate }}</span>
                            <span class="truncate text-base leading-6 text-muted">{{ $departureTime }}</span>

                            <span class="flex min-w-0 items-center gap-[11px] text-base leading-6 text-muted">
                                <span class="truncate">{{ $trip->origin }}</span>
                                <x-icon name="route-arrow" class="shrink-0" />
                                <span class="truncate">{{ $trip->destination }}</span>
                            </span>

                            <span class="truncate text-base leading-6 text-muted">{{ $vehicleLabel }}</span>
                            <span class="truncate text-base leading-6 text-muted">{{ $trip->category->label() }}</span>
                            <span class="truncate text-base leading-6 text-muted">{{ $trip->driver->name }}</span>

                            <x-action-menu :label="$trip->name">
                                <x-action-menu.item icon="edit" label="Editar viagem" :href="route('trips.edit', $trip)" />
                                <x-action-menu.item icon="trash" label="Deletar viagem" @click="open = false; askDelete(record)" />
                            </x-action-menu>
                        </div>
                    </li>
                @empty
                    <li class="border-b border-line px-4 py-6 text-base text-muted wide:pl-[30px]">Nenhuma viagem encontrada.</li>
                @endforelse
            </ul>
        </section>

        {{ $trips->links('partials.pagination') }}

        <x-crud.delete-modal title="Deletar viagem">
            Esta ação não pode ser desfeita.
        </x-crud.delete-modal>
    </div>
</x-layouts.admin>
