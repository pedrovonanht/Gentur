<?php

namespace App\Http\Controllers;

use App\Enums\Month;
use App\Http\Requests\Statistics\StatisticsRequest;
use App\Services\Statistics\TripStatisticsService;
use Illuminate\Contracts\View\View;

class StatisticsController extends Controller
{
    public function __construct(private readonly TripStatisticsService $statisticsService) {}

    public function index(StatisticsRequest $request): View
    {
        $year = $request->year();

        $statistics = $this->statisticsService->ofYear($year);
        $years = $this->statisticsService->availableYears($year);

        return view('statistics.index', [
            'year' => $year,
            'years' => $years,
            'totals' => $statistics->totals,
            'percentages' => $statistics->percentages,
            'averagePerMonth' => $statistics->averagePerMonth,
            'months' => $statistics->months,
            'monthNames' => Month::options(),
        ]);
    }
}
