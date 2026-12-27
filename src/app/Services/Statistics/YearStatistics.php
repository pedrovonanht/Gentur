<?php

namespace App\Services\Statistics;

/**
 * As estatísticas de viagens de um ano, prontas para a tela.
 */
final readonly class YearStatistics
{
    /**
     * @param  array<string, int>  $totals  Viagens do ano: 'all' e uma chave por status (scheduled, in_progress, completed, cancelled)
     * @param  array<string, int>  $percentages  Cada status em % do total, arredondado (0 quando o ano não tem viagens)
     * @param  float  $averagePerMonth  Viagens por mês, com uma casa decimal
     * @param  list<array<string, int>>  $months  Os 12 meses, de janeiro a dezembro: 'month' (1 a 12), uma chave por status e 'total'
     */
    public function __construct(
        public array $totals,
        public array $percentages,
        public float $averagePerMonth,
        public array $months,
    ) {}
}
