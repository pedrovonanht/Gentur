<?php

namespace App\Http\Controllers;

use App\Enums\SeatType;
use App\Enums\VehicleType;
use App\Http\Requests\Vehicles\VehicleRequest;
use App\Http\Resources\Vehicles\VehicleRecordResource;
use App\Models\Vehicle;
use App\Services\Vehicles\DeleteVehicleResult;
use App\Services\Vehicles\VehicleService;
use App\Support\CrudPanelState;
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
            'panelState' => $this->panelState($request),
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
        $result = $this->vehicleService->delete($vehicle);

        return match ($result) {
            DeleteVehicleResult::Deleted => redirect()->route('vehicles.index')->with('success', 'Veículo deletado.'),
            DeleteVehicleResult::HasTrips => redirect()->route('vehicles.index')->with('error', 'Não é possível deletar: este veículo tem viagens cadastradas.'),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function panelState(Request $request): array
    {
        $editedVehicle = $this->vehicleBeingEdited($request);
        $editedRecord = $editedVehicle ? VehicleRecordResource::make($editedVehicle)->resolve() : null;

        return CrudPanelState::make(
            $request,
            route('vehicles.store'),
            VehicleRecordResource::blankValues(),
            $editedRecord,
        );
    }

    // O formulário de edição leva o id do veículo no campo oculto "vehicle_id" (ver o painel na view)
    private function vehicleBeingEdited(Request $request): ?Vehicle
    {
        $editedId = $request->old('vehicle_id');

        if (! is_numeric($editedId)) {
            return null;
        }

        return Vehicle::find($editedId);
    }
}
