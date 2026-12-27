<?php

namespace App\Services\Statistics;

use App\Enums\Month;
use App\Enums\TripStatus;
use App\Models\Trip;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

class TripStatisticsService
{
    private const MONTHS_IN_A_YEAR = 12;

    /**
     * Conta as viagens do ano pelo status que a lista de viagens mostra (Trip::status()) e pelo mês da saída.
     * A contagem é feita aqui, e não em SQL, para a regra do status ficar só no model.
     * O ano e o mês são os de São Paulo: o banco guarda a saída em UTC.
     */
    public function ofYear(int $year): YearStatistics
    {
        $trips = $this->tripsLeavingIn($year);

        $totals = $this->emptyCounts();
        $months = $this->emptyMonths();

        foreach ($trips as $trip) {
            $status = $trip->status()->value;
            $month = $trip->localDepartureAt()->month;

            $totals['all']++;
            $totals[$status]++;

            $months[$month]['total']++;
            $months[$month][$status]++;
        }

        return new YearStatistics(
            totals: $totals,
            percentages: $this->percentagesOf($totals),
            averagePerMonth: $this->averagePerMonth($totals['all'], $year),
            months: array_values($months),
        );
    }

    /**
     * Os anos que o select da tela oferece, do mais novo ao mais antigo: do ano da primeira
     * ao da última viagem, sempre com o ano atual e o ano escolhido.
     *
     * @return list<int>
     */
    public function availableYears(int $chosenYear): array
    {
        $currentYear = $this->today()->year;

        $firstTrip = Trip::query()->orderBy('departure_at')->first(['id', 'departure_at']);
        $lastTrip = Trip::query()->orderByDesc('departure_at')->first(['id', 'departure_at']);

        $oldestYear = $firstTrip?->localDepartureAt()->year ?? $currentYear;
        $newestYear = $lastTrip?->localDepartureAt()->year ?? $currentYear;

        $years = range(max($newestYear, $currentYear), min($oldestYear, $currentYear));

        // Um ano fora do intervalo (ex.: ?year=1999) continua aparecendo, para o select mostrar o que foi escolhido
        if (! in_array($chosenYear, $years, true)) {
            $years[] = $chosenYear;
            rsort($years);
        }

        return $years;
    }

    /**
     * As viagens que saem entre o início do ano e o início do ano seguinte em São Paulo.
     * Só as colunas que o status e o mês precisam.
     *
     * @return Collection<int, Trip>
     */
    private function tripsLeavingIn(int $year): Collection
    {
        $startOfYear = $this->today()->setDate($year, 1, 1)->startOfDay();
        $startOfNextYear = $startOfYear->addYear();

        return Trip::query()
            ->where('departure_at', '>=', $startOfYear->utc())
            ->where('departure_at', '<', $startOfNextYear->utc())
            ->get(['id', 'status', 'departure_at', 'arrival_at']);
    }

    /**
     * Uma contagem zerada para 'all' e para cada status, na ordem em que a tela mostra os cards.
     *
     * @return array<string, int>
     */
    private function emptyCounts(): array
    {
        $counts = ['all' => 0];

        foreach (TripStatus::cases() as $status) {
            $counts[$status->value] = 0;
        }

        return $counts;
    }

    /**
     * Os 12 meses zerados, indexados pelo número do mês (1 a 12) para a contagem achar cada um direto.
     *
     * @return array<int, array<string, int>>
     */
    private function emptyMonths(): array
    {
        $months = [];

        foreach (Month::cases() as $month) {
            $counts = $this->emptyCounts();
            unset($counts['all']);

            $months[$month->value] = ['month' => $month->value, ...$counts, 'total' => 0];
        }

        return $months;
    }

    /**
     * Cada status em % do total de viagens, arredondado.
     *
     * @param  array<string, int>  $totals
     * @return array<string, int>
     */
    private function percentagesOf(array $totals): array
    {
        $percentages = [];

        foreach (TripStatus::cases() as $status) {
            $trips = $totals[$status->value];

            $percentages[$status->value] = $totals['all'] === 0
                ? 0
                : (int) round($trips * 100 / $totals['all']);
        }

        return $percentages;
    }

    /**
     * No ano atual, divide pelos meses até o atual (inclusive); nos outros anos, por 12.
     * Nunca divide por zero, porque o menor divisor é 1 (janeiro).
     */
    private function averagePerMonth(int $trips, int $year): float
    {
        $today = $this->today();

        $monthsCounted = $year === $today->year ? $today->month : self::MONTHS_IN_A_YEAR;

        return round($trips / $monthsCounted, 1);
    }

    private function today(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone());
    }

    private function timezone(): string
    {
        return config()->string('app.local_timezone');
    }
}
