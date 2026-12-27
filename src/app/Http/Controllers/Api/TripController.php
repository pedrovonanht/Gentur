<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Trips\TripFiltersRequest;
use App\Http\Resources\Trips\TripResource;
use App\Services\Trips\TripService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TripController extends Controller
{
    public function __construct(private readonly TripService $tripService) {}

    public function index(TripFiltersRequest $request): AnonymousResourceCollection
    {
        $trips = $this->tripService->list(
            $request->search(),
            $request->status(),
            $request->vehicleType(),
            $request->departureFrom(),
            $request->departureUntil(),
        );

        // Os links de página mantêm a busca e os filtros
        return TripResource::collection($trips->withQueryString());
    }
}
