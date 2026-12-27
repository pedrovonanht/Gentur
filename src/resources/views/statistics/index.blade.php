@php
    // Os status na ordem dos cards. As classes de cor ficam escritas por extenso para o Tailwind encontrá-las
    $statuses = [
        ['key' => 'scheduled', 'label' => 'Agendadas', 'singular' => 'agendada', 'plural' => 'agendadas', 'colorClass' => 'bg-status-scheduled'],
        ['key' => 'in_progress', 'label' => 'Em andamento', 'singular' => 'em andamento', 'plural' => 'em andamento', 'colorClass' => 'bg-status-in-progress'],
        ['key' => 'completed', 'label' => 'Concluídas', 'singular' => 'concluída', 'plural' => 'concluídas', 'colorClass' => 'bg-status-completed'],
        ['key' => 'cancelled', 'label' => 'Canceladas', 'singular' => 'cancelada', 'plural' => 'canceladas', 'colorClass' => 'bg-status-cancelled'],
    ];

    // A média vem com uma casa decimal: 3.0 aparece como "3" e 2.5 como "2,5"
    if (floor($averagePerMonth) === $averagePerMonth) {
        $averageText = (string) (int) $averagePerMonth;
    } else {
        $averageText = number_format($averagePerMonth, 1, ',', '.');
    }

    // O primeiro card mostra todas as viagens; os outros, um status cada
    $cards = [
        ['key' => 'all', 'label' => 'Todas', 'total' => $totals['all'], 'note' => "Média de {$averageText} por mês", 'colorClass' => null],
    ];

    foreach ($statuses as $status) {
        $cards[] = [
            'key' => $status['key'],
            'label' => $status['label'],
            'total' => $totals[$status['key']],
            'note' => "{$percentages[$status['key']]}% do total",
            'colorClass' => $status['colorClass'],
        ];
    }

    $yearOptions = [];

    foreach ($years as $availableYear) {
        $yearOptions[$availableYear] = (string) $availableYear;
    }

    $filterGroups = [
        ['param' => 'year', 'title' => 'Ano', 'options' => $yearOptions, 'current' => $year, 'allOption' => false],
    ];
@endphp

<x-layouts.admin title="Estatísticas">
    <x-slot:toolbar>
        <x-filter-menu :groups="$filterGroups" />
    </x-slot:toolbar>

    <div class="px-4 pt-6 pb-8 lg:px-[25px] lg:pt-[31px] lg:pb-10">
        <h1 class="mb-[15px] text-base leading-6 font-medium text-ink">Viagens em {{ $year }}</h1>

        {{-- Escolher um card filtra o gráfico pelo status dele (o statisticsChart cuida disso) --}}
        <div x-data="statisticsChart({ months: @js($months), monthNames: @js($monthNames), statuses: @js($statuses) })">
            <div class="grid grid-cols-2 gap-[15px] md:grid-cols-4 xl:grid-cols-5">
                @foreach ($cards as $card)
                    <button
                        type="button"
                        @click="choose('{{ $card['key'] }}')"
                        :aria-pressed="isChosen('{{ $card['key'] }}')"
                        :class="isChosen('{{ $card['key'] }}') ? 'border-primary bg-row-active' : 'border-transparent bg-white'"
                        @class([
                            'flex cursor-pointer flex-col rounded-[5px] border p-3.5 text-left shadow-[0_0_9px_rgba(0,0,0,0.1)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary md:p-[18px]',
                            'col-span-2 md:col-span-4 xl:col-span-1' => $card['key'] === 'all',
                        ])
                    >
                        <span class="flex items-center gap-2 text-base leading-6 font-medium text-ink">
                            @if ($card['colorClass'])
                                <span aria-hidden="true" class="size-3 shrink-0 rounded-[3px] {{ $card['colorClass'] }}"></span>
                            @endif
                            {{ $card['label'] }}
                        </span>
                        <span class="mt-3 text-[28px] leading-8 font-bold text-primary">{{ $card['total'] }}</span>
                        <span class="mt-1 text-sm leading-5 text-subtle">{{ $card['note'] }}</span>
                    </button>
                @endforeach
            </div>

            <section aria-label="Viagens por mês" class="mt-[25px] rounded-[5px] bg-white px-3 py-[18px] shadow-[0_0_9px_rgba(0,0,0,0.1)] md:px-[25px]">
                <div class="flex flex-wrap justify-between gap-x-[15px] gap-y-1">
                    <h2 class="text-base leading-6 font-medium text-ink">Viagens por mês</h2>

                    <div class="flex flex-wrap gap-x-[18px] gap-y-1 text-sm text-subtle">
                        <template x-for="status in legend" :key="status.key">
                            <span class="flex items-center gap-[7px]">
                                <span aria-hidden="true" :class="status.colorClass" class="size-3 rounded-[3px]"></span>
                                <span x-text="status.label"></span>
                            </span>
                        </template>
                    </div>
                </div>

                {{-- As barras só repetem os números da tabela (ou da lista, no celular) logo abaixo --}}
                <div aria-hidden="true" class="mt-5 grid grid-cols-12 gap-1 md:gap-[15px]">
                    <template x-for="bar in bars" :key="bar.month">
                        <div class="flex h-[250px] flex-col items-center justify-end">
                            <span class="text-sm leading-5 text-heading" x-text="bar.value"></span>

                            <div class="mt-1 flex w-full max-w-10 flex-col gap-0.5 overflow-hidden rounded-t-[5px]">
                                <template x-for="segment in bar.segments" :key="segment.key">
                                    <div :class="segment.colorClass" :style="{ height: segment.height + 'px' }"></div>
                                </template>
                            </div>

                            <div class="-mx-2 self-stretch border-t border-line"></div>
                            <span class="mt-2 text-sm leading-5 text-subtle" x-text="bar.shortName"></span>
                        </div>
                    </template>
                </div>
            </section>
        </div>

        {{-- Desktop e tablet: uma linha por mês e uma coluna por status --}}
        <section aria-label="Status por mês" class="mt-[31px] hidden md:block">
            <table class="w-full text-left text-base leading-6">
                <caption class="sr-only">Viagens por mês e status em {{ $year }}</caption>

                <thead>
                    <tr class="border-b border-line text-ink">
                        <th scope="col" class="w-[22%] pr-4 pb-[17px] pl-[30px] font-normal">Mês</th>
                        @foreach ($statuses as $status)
                            <th scope="col" class="pr-4 pb-[17px] font-normal">{{ $status['label'] }}</th>
                        @endforeach
                        <th scope="col" class="pr-4 pb-[17px] font-normal">Total</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($months as $month)
                        <tr class="h-12 border-b border-line text-subtle">
                            <th scope="row" class="pr-4 pl-[30px] font-normal">{{ $monthNames[$month['month']] }}</th>
                            @foreach ($statuses as $status)
                                <td class="pr-4">{{ $month[$status['key']] }}</td>
                            @endforeach
                            <td class="pr-4 font-medium text-heading">{{ $month['total'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        {{-- Celular: uma linha por mês, com o total em destaque e o detalhe por status --}}
        <section aria-label="Status por mês" class="mt-6 overflow-hidden rounded-[5px] bg-white shadow-[0_0_9px_rgba(0,0,0,0.1)] md:hidden">
            <ul>
                @foreach ($months as $month)
                    @php
                        $tripsByStatus = [];

                        foreach ($statuses as $status) {
                            $trips = $month[$status['key']];

                            if ($trips === 0) {
                                continue;
                            }

                            if ($trips === 1) {
                                $statusName = $status['singular'];
                            } else {
                                $statusName = $status['plural'];
                            }

                            $tripsByStatus[] = "{$trips} {$statusName}";
                        }

                        if ($tripsByStatus === []) {
                            $detail = 'Nenhuma viagem';
                        } else {
                            $detail = implode(', ', $tripsByStatus);
                        }

                        if ($month['total'] === 1) {
                            $tripsUnit = 'viagem';
                        } else {
                            $tripsUnit = 'viagens';
                        }
                    @endphp

                    <li class="flex min-h-[72px] items-center gap-4 border-b border-line px-4 py-2.5">
                        <div class="w-12 shrink-0 text-center">
                            <p class="text-[28px] leading-8 font-bold text-primary">{{ $month['total'] }}</p>
                            <p class="text-[13px] leading-4 text-subtle">{{ $tripsUnit }}</p>
                        </div>

                        <div class="min-w-0">
                            <p class="font-bold text-ink">{{ $monthNames[$month['month']] }}</p>
                            <p class="text-sm leading-5 text-subtle">{{ $detail }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-layouts.admin>
