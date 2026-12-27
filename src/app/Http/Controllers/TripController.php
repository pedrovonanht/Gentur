<?php

namespace App\Http\Controllers;

use App\Enums\TripCategory;
use App\Enums\TripStatus;
use App\Enums\VehicleType;
use App\Http\Requests\Trips\TripRequest;
use App\Models\Trip;
use App\Services\Trips\SaveTripResult;
use App\Services\Trips\TripService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TripController extends Controller
{
    public function __construct(private readonly TripService $tripService) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        // Valor que não existe na enum (ex.: ?status=abc) vira null: sem filtro
        $status = $request->enum('status', TripStatus::class);
        $vehicleType = $request->enum('vehicle_type', VehicleType::class);

        $departureFrom = $this->localDayFromQuery($request, 'departure_from');
        $departureUntil = $this->localDayFromQuery($request, 'departure_until');

        $trips = $this->tripService->list($search, $status, $vehicleType, $departureFrom, $departureUntil);

        return view('trips.index', [
            'trips' => $trips->withQueryString(),
            'search' => $search,
            'status' => $status,
            'vehicleType' => $vehicleType,
            'departureFrom' => $departureFrom,
            'departureUntil' => $departureUntil,
        ]);
    }

    public function create(): View
    {
        return view('trips.create', [
            'vehicles' => $this->tripService->vehicleChoices(),
            'drivers' => $this->tripService->driverChoices(),
            'categories' => TripCategory::options(),
        ]);
    }

    public function store(TripRequest $request): RedirectResponse
    {
        $result = $this->tripService->create($request->tripData());

        return $this->respondTo($result, 'Viagem criada.');
    }

    public function edit(Trip $trip): View
    {
        return view('trips.edit', [
            'trip' => $trip->load(['vehicle', 'driver']),
            'vehicles' => $this->tripService->vehicleChoices(),
            'drivers' => $this->tripService->driverChoices(),
            'categories' => TripCategory::options(),
            'statuses' => TripStatus::options(),
        ]);
    }

    public function update(TripRequest $request, Trip $trip): RedirectResponse
    {
        $result = $this->tripService->update($trip, $request->tripData());

        return $this->respondTo($result, 'Viagem atualizada.');
    }

    public function destroy(Trip $trip): RedirectResponse
    {
        $this->tripService->delete($trip);

        return redirect()->route('trips.index')->with('success', 'Viagem deletada.');
    }

    /**
     * Salvou: volta para a lista com o aviso. Bateu numa regra: volta ao formulário, com o erro no campo certo.
     */
    private function respondTo(SaveTripResult $result, string $successMessage): RedirectResponse
    {
        return match ($result) {
            SaveTripResult::Saved => redirect()->route('trips.index')->with('success', $successMessage),
            SaveTripResult::DriverWithoutLicense => $this->backWithError('driver_id', 'Este motorista não tem CNH.'),
            SaveTripResult::MotorcycleLicense => $this->backWithError('driver_id', 'A CNH categoria A não permite dirigir este veículo.'),
            SaveTripResult::LicenseCategoryNotAllowed => $this->backWithError('driver_id', 'Este veículo exige CNH categoria D ou E.'),
            SaveTripResult::LicenseExpiresBeforeTrip => $this->backWithError('driver_id', 'A CNH deste motorista vence antes da viagem.'),
            SaveTripResult::VehicleBusy => $this->backWithError('vehicle_id', 'Este veículo já está em outra viagem nesse horário.'),
            SaveTripResult::DriverBusy => $this->backWithError('driver_id', 'Este motorista já está em outra viagem nesse horário.'),
        };
    }

    private function backWithError(string $field, string $message): RedirectResponse
    {
        return back()->withErrors([$field => $message])->withInput();
    }

    /**
     * O dia digitado no filtro (YYYY-MM-DD) como o início desse dia em São Paulo.
     * Texto que não é uma data (ex.: ?departure_from=abc) vira null: sem filtro.
     */
    private function localDayFromQuery(Request $request, string $field): ?CarbonImmutable
    {
        $typedDay = $request->string($field)->toString();

        if (! CarbonImmutable::canBeCreatedFromFormat($typedDay, 'Y-m-d')) {
            return null;
        }

        // O "!" zera o horário: sem ele, o dia começaria na hora em que a requisição chegou
        return CarbonImmutable::createFromFormat('!Y-m-d', $typedDay, config()->string('app.local_timezone'));
    }
}
