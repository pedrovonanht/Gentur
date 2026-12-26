@use('App\Enums\Amenity')
@use('App\Enums\SeatType')
@use('App\Enums\VehicleType')
@use('App\Models\Vehicle')
@use('Illuminate\Support\Str')

@php
    $typeOptions = collect(VehicleType::cases())->mapWithKeys(fn (VehicleType $case) => [$case->value => $case->label()])->all();
    $seatTypeOptions = collect(SeatType::cases())->mapWithKeys(fn (SeatType $case) => [$case->value => $case->label()])->all();

    // Ordem das comodidades no design (Geladeira vem antes de Calefação)
    $amenitiesInDesignOrder = [
        Amenity::Internet,
        Amenity::Wc,
        Amenity::PowerOutlet,
        Amenity::AirConditioning,
        Amenity::Fridge,
        Amenity::Heating,
        Amenity::Video,
    ];

    $filterGroups = [
        ['param' => 'type', 'title' => 'Tipo de veículo', 'options' => $typeOptions, 'current' => $type?->value],
        ['param' => 'seat_type', 'title' => 'Bancada', 'options' => $seatTypeOptions, 'current' => $seatType?->value],
    ];

    // Nome curto do tipo, para a lista no celular: só a primeira palavra (Ônibus Rodoviário → Ônibus)
    $shortTypeName = fn (VehicleType $type) => Str::before($type->label(), ' ');

    // Como o veículo aparece nos menus e no modal de exclusão
    $vehicleLabel = fn (string $prefix, string $name) => "{$prefix} - {$name}";

    // Valores dos campos do formulário para um veículo salvo. A placa vai com hífen, como é exibida
    $formValuesOf = fn (Vehicle $vehicle) => [
        'prefix' => $vehicle->prefix,
        'name' => $vehicle->name,
        'plate' => $vehicle->formattedPlate(),
        'model' => $vehicle->model,
        'chassis' => $vehicle->chassis,
        'capacity' => $vehicle->capacity,
        'type' => $vehicle->type->value,
        'seat_type' => $vehicle->seat_type->value,
        'year' => $vehicle->year,
        'amenities' => $vehicle->amenities ?? [],
    ];

    // Dados de um veículo para o painel de edição e o modal de exclusão
    $editData = fn (int|string $id, string $label, array $values) => [
        'id' => $id,
        'label' => $label,
        'updateUrl' => route('vehicles.update', $id),
        'deleteUrl' => route('vehicles.destroy', $id),
        'values' => $values,
    ];

    // Se o formulário voltou com erro, o painel reabre no mesmo modo (criando ou editando) com o que foi digitado
    $reopenPanel = $errors->any();
    $editedId = old('vehicle_id');

    $oldValues = [
        'prefix' => old('prefix', ''),
        'name' => old('name', ''),
        'plate' => old('plate', ''),
        'model' => old('model', ''),
        'chassis' => old('chassis', ''),
        'capacity' => old('capacity', ''),
        'type' => old('type', ''),
        'seat_type' => old('seat_type', ''),
        'year' => old('year', ''),
        'amenities' => old('amenities', []),
    ];

    $panelState = [
        'createUrl' => route('vehicles.store'),
        'blank' => [
            'prefix' => '',
            'name' => '',
            'plate' => '',
            'model' => '',
            'chassis' => '',
            'capacity' => '',
            'type' => '',
            'seat_type' => '',
            'year' => '',
            'amenities' => [],
        ],
        'open' => $reopenPanel,
        'item' => $reopenPanel && $editedId ? $editData($editedId, $vehicleLabel($oldValues['prefix'], $oldValues['name']), $oldValues) : null,
        'values' => $reopenPanel ? $oldValues : [],
    ];

    $amenitiesError = $errors->first('amenities') ?: $errors->first('amenities.*');
@endphp

<x-layouts.admin title="Veículos">
    <x-slot:toolbar>
        {{-- No design estes dois botões ficam mais juntos (10px) do que o resto da barra --}}
        <div class="flex items-center gap-2.5">
            <x-add-button class="w-[174px]">Adicionar veículo</x-add-button>
            <x-filter-menu :groups="$filterGroups" />
        </div>
        <x-search-input placeholder="Pesquisar veículo" :value="$search" :filters="['type' => $type?->value, 'seat_type' => $seatType?->value]" />
    </x-slot:toolbar>

    <div x-data="crudPage(@js($panelState))" @open-create-panel.window="openCreate()" @keydown.escape.window="escape()">
        {{-- Lista: até 1319px é uma caixa de linhas que deslizam e mostram Editar/Deletar; a partir daí é uma tabela de colunas --}}
        <section class="mt-6 px-4 lg:px-[25px] wide:mt-[31px] wide:pr-0 wide:pl-[15px]" aria-label="Veículos">
            <div class="hidden grid-cols-[143px_155px_175px_146px_180px_154px_1fr_31px] border-b border-line pr-10 pb-[17px] pl-[30px] text-base leading-6 wide:grid">
                <span>Prefixo</span>
                <span>Placa</span>
                <span>Modelo</span>
                <span>Chassi</span>
                <span>Tipo de veículo</span>
                <span>Capacidade</span>
                <span>Ano</span>
            </div>

            <ul class="overflow-hidden rounded-[5px] bg-white shadow-[0_0_9px_rgba(0,0,0,0.1)] wide:overflow-visible wide:rounded-none wide:shadow-none">
                @forelse ($vehicles as $vehicle)
                    {{-- "record" guarda os dados da linha para os botões abrirem o painel e o modal.
                         Só uma linha fica deslizada por vez; Esc e clique fora fecham --}}
                    <li
                        x-data="swipeRow({ record: @js($editData($vehicle->id, $vehicleLabel($vehicle->prefix, $vehicle->name), $formValuesOf($vehicle))) })"
                        @swipe-row-opened.window="closeIfAnotherOpened($event.detail)"
                        @keydown.escape.window="close()"
                        @click.outside="close()"
                        class="relative overflow-hidden border-b border-line wide:overflow-visible"
                    >
                        {{-- Celular e tablet: os botões ficam atrás da linha e aparecem quando ela desliza --}}
                        <div class="wide:hidden">
                            <div class="absolute inset-y-0 right-0 flex w-[128px]" @focusin="reveal()">
                                <button
                                    type="button"
                                    @click="close(); openEdit(record)"
                                    aria-label="Editar {{ $vehicleLabel($vehicle->prefix, $vehicle->name) }}"
                                    class="flex w-16 cursor-pointer flex-col items-center justify-center gap-1.5 bg-edit-action text-xs font-medium text-white focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-white"
                                >
                                    <x-icon name="edit" class="size-[21px] brightness-0 invert" />
                                    Editar
                                </button>

                                <button
                                    type="button"
                                    @click="close(); askDelete(record)"
                                    aria-label="Deletar {{ $vehicleLabel($vehicle->prefix, $vehicle->name) }}"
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
                                <span class="w-[72px] shrink-0 truncate text-[28px] leading-none font-bold text-primary">{{ $vehicle->prefix }}</span>

                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-base font-bold text-ink">{{ $vehicle->formattedPlate() }}</p>
                                    <p class="truncate text-sm text-heading/70">{{ $vehicle->model }}, {{ $vehicle->chassis }}</p>
                                </div>

                                <div class="shrink-0 text-right">
                                    <p class="text-[13px] font-bold text-ink">{{ $shortTypeName($vehicle->type) }} {{ $vehicle->year }}</p>
                                    <p class="text-sm text-muted">{{ $vehicle->capacity }} lugares</p>
                                </div>
                            </div>
                        </div>

                        {{-- Desktop: uma coluna para cada dado e o menu "⋯" na última --}}
                        <div class="hidden min-h-[66px] grid-cols-[143px_155px_175px_146px_180px_154px_1fr_31px] items-center pr-10 pl-[30px] wide:grid">
                            <span class="truncate text-base leading-6 text-muted">{{ $vehicle->prefix }}</span>
                            <span class="truncate text-base leading-6 text-muted">{{ $vehicle->formattedPlate() }}</span>
                            <span class="truncate text-base leading-6 text-muted">{{ $vehicle->model }}</span>
                            <span class="truncate text-base leading-6 text-muted">{{ $vehicle->chassis }}</span>
                            <span class="truncate text-base leading-6 text-muted">{{ $vehicle->type->label() }}</span>
                            <span class="truncate text-base leading-6 text-muted">{{ $vehicle->capacity }}</span>
                            <span class="truncate text-base leading-6 text-muted">{{ $vehicle->year }}</span>

                            <x-action-menu :label="$vehicleLabel($vehicle->prefix, $vehicle->name)">
                                <x-action-menu.item icon="edit" label="Editar veículo" @click="open = false; openEdit(record)" />
                                <x-action-menu.item icon="trash" label="Deletar veículo" @click="open = false; askDelete(record)" />
                            </x-action-menu>
                        </div>
                    </li>
                @empty
                    <li class="border-b border-line px-4 py-6 text-base text-muted wide:pl-[30px]">Nenhum veículo encontrado.</li>
                @endforelse
            </ul>
        </section>

        {{ $vehicles->links('partials.pagination') }}

        {{-- Cadastro e edição usam o mesmo formulário; na edição ele vira PUT /vehicles/{id} --}}
        <form method="POST" :action="formAction">
            @csrf

            <template x-if="editing">
                <div>
                    <input type="hidden" name="_method" value="PUT">
                    <input type="hidden" name="vehicle_id" :value="editing.id">
                </div>
            </template>

            <x-side-panel title="Veículo">
                <x-slot:action>
                    <button x-show="editing" type="button" @click="askDelete(editing)" aria-label="Deletar veículo" class="cursor-pointer focus-visible:outline-2 focus-visible:outline-primary">
                        <x-icon name="trash-panel" class="size-[21px]" />
                    </button>
                </x-slot:action>

                <div class="flex flex-col gap-5">
                    <x-form.input name="prefix" label="Prefixo:" x-model="form.prefix" autocomplete="off" required />
                    <x-form.input name="name" label="Nome de identificação:" x-model="form.name" autocomplete="off" required />
                    <x-form.input name="plate" label="Placa:" x-model="form.plate" autocomplete="off" required />
                    <x-form.input name="model" label="Modelo:" x-model="form.model" autocomplete="off" required />
                    <x-form.input name="chassis" label="Chassi:" x-model="form.chassis" autocomplete="off" required />
                    <x-form.input name="capacity" label="Capacidade:" type="number" min="1" x-model="form.capacity" autocomplete="off" required />

                    <x-form.select name="type" label="Tipo de veículo:" x-model="form.type" required>
                        <option value="">Selecione</option>
                        @foreach ($typeOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-form.select>

                    <x-form.select name="seat_type" label="Bancada:" x-model="form.seat_type" required>
                        <option value="">Selecione</option>
                        @foreach ($seatTypeOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-form.select>

                    <x-form.input name="year" label="Ano:" type="number" x-model="form.year" autocomplete="off" required />
                </div>

                {{-- Cada comodidade é uma caixa de marcar escondida; o cartão (label) mostra se está marcada --}}
                <fieldset class="mt-[30px] pb-2">
                    <legend class="sr-only">Comodidades</legend>

                    <div class="flex flex-wrap justify-center gap-x-5 gap-y-[15px]">
                        @foreach ($amenitiesInDesignOrder as $amenity)
                            <label class="flex h-[37px] w-[calc(50%-10px)] max-w-[175px] cursor-pointer items-center justify-center gap-[7px] rounded-[5px] border border-line bg-white font-menu text-sm text-muted has-checked:border-primary has-checked:text-primary has-focus-visible:outline-2 has-focus-visible:outline-primary">
                                <input type="checkbox" name="amenities[]" value="{{ $amenity->value }}" x-model="form.amenities" class="peer sr-only">
                                <img src="{{ asset("images/icons/amenity-{$amenity->value}.svg") }}" alt="" class="grayscale brightness-[.46] peer-checked:brightness-100 peer-checked:grayscale-0">
                                {{ $amenity->label() }}
                            </label>
                        @endforeach
                    </div>

                    @if ($amenitiesError)
                        <p class="mt-2 text-center text-sm text-red-600">{{ $amenitiesError }}</p>
                    @endif
                </fieldset>

                <x-slot:footer>
                    <button
                        type="submit"
                        x-text="editing ? 'Salvar alterações' : 'Finalizar cadastro'"
                        class="h-[38px] cursor-pointer rounded-[5px] bg-primary text-base text-white hover:bg-primary/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    ></button>
                    <button
                        type="button"
                        @click="closePanel()"
                        class="h-[38px] cursor-pointer rounded-[5px] border border-ink bg-white text-base text-ink hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    >
                        Cancelar
                    </button>
                </x-slot:footer>
            </x-side-panel>
        </form>

        <x-confirm-modal show="deleting" title="Deletar veículo">
            Tem certeza que deseja deletar <strong class="font-medium text-heading" x-text="deleting?.label"></strong>?
            Esta ação não pode ser desfeita.

            <x-slot:actions>
                <form method="POST" :action="deleting?.deleteUrl">
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        class="h-[38px] w-full cursor-pointer rounded-[5px] bg-primary text-base text-white hover:bg-primary/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    >
                        Deletar
                    </button>
                </form>
                <button
                    type="button"
                    @click="cancelDelete()"
                    class="h-[38px] cursor-pointer rounded-[5px] border border-ink bg-white text-base text-ink hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                >
                    Cancelar
                </button>
            </x-slot:actions>
        </x-confirm-modal>
    </div>
</x-layouts.admin>
