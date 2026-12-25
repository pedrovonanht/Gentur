<?php

namespace App\Http\Controllers;

use App\Enums\SeatType;
use App\Enums\VehicleType;
use App\Http\Requests\Vehicles\VehicleRequest;
use App\Models\Vehicle;
use App\Services\Vehicles\VehicleService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    public function __construct(private readonly VehicleService $vehicleService) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        // Valor que não existe na enum (ex.: ?type=abc) vira null: sem filtro
        $type = $request->enum('type', VehicleType::class);
        $seatType = $request->enum('seat_type', SeatType::class);

        return view('vehicles.index', [
            'vehicles' => $this->vehicleService->list($search, $type, $seatType)->withQueryString(),
            'search' => $search,
            'type' => $type,
            'seatType' => $seatType,
        ]);
    }

    public function store(VehicleRequest $request): RedirectResponse
    {
        $this->vehicleService->create($request->validated());

        return redirect()->route('vehicles.index')->with('success', 'Veículo criado.');
    }

    public function update(VehicleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $this->vehicleService->update($vehicle, $request->validated());

        return redirect()->route('vehicles.index')->with('success', 'Veículo atualizado.');
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        $this->vehicleService->delete($vehicle);

        return redirect()->route('vehicles.index')->with('success', 'Veículo deletado.');
    }
}
