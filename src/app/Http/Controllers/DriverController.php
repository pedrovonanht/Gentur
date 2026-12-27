<?php

namespace App\Http\Controllers;

use App\Enums\LicenseCategory;
use App\Enums\LicenseStatus;
use App\Http\Requests\Drivers\DriverPhotoRequest;
use App\Http\Requests\Drivers\DriverRequest;
use App\Http\Resources\Drivers\DriverRecordResource;
use App\Models\Driver;
use App\Services\Drivers\DeleteDriverResult;
use App\Services\Drivers\DriverService;
use App\Support\CrudPanelState;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DriverController extends Controller
{
    public function __construct(private readonly DriverService $driverService) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        // Valor que não existe na enum (ex.: ?license_status=abc) vira null: sem filtro
        $licenseCategory = $request->enum('license_category', LicenseCategory::class);
        $licenseStatus = $request->enum('license_status', LicenseStatus::class);

        return view('drivers.index', [
            'drivers' => $this->driverService->list($search, $licenseCategory, $licenseStatus)->withQueryString(),
            'search' => $search,
            'licenseCategory' => $licenseCategory,
            'licenseStatus' => $licenseStatus,
            'panelState' => $this->panelState($request),
        ]);
    }

    public function store(DriverRequest $request): RedirectResponse
    {
        $driverData = $request->safe()->except('photo');

        $this->driverService->create($driverData, $request->photoFile());

        return redirect()->route('drivers.index')->with('success', 'Motorista criado.');
    }

    public function update(DriverRequest $request, Driver $driver): RedirectResponse
    {
        $driverData = $request->safe()->except('photo');

        $this->driverService->update($driver, $driverData, $request->photoFile());

        return redirect()->route('drivers.index')->with('success', 'Motorista atualizado.');
    }

    public function updatePhoto(DriverPhotoRequest $request, Driver $driver): RedirectResponse
    {
        $newPhoto = $request->photoFile();

        // A foto é obrigatória na validação, então sem arquivo aqui é erro de quem chamou
        abort_if($newPhoto === null, 422);

        $this->driverService->replacePhoto($driver, $newPhoto);

        return redirect()->route('drivers.index')->with('success', 'Foto atualizada.');
    }

    public function destroy(Driver $driver): RedirectResponse
    {
        $result = $this->driverService->delete($driver);

        return match ($result) {
            DeleteDriverResult::Deleted => redirect()->route('drivers.index')->with('success', 'Motorista deletado.'),
            DeleteDriverResult::HasTrips => redirect()->route('drivers.index')->with('error', 'Não é possível deletar: este motorista tem viagens cadastradas.'),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function panelState(Request $request): array
    {
        $editedDriver = $this->driverBeingEdited($request);
        $editedRecord = $editedDriver ? DriverRecordResource::make($editedDriver)->resolve() : null;

        $driverFromUrl = $this->driverOpenedByUrl($request);
        $recordFromUrl = $driverFromUrl ? DriverRecordResource::make($driverFromUrl)->resolve() : null;

        return CrudPanelState::make(
            $request,
            route('drivers.store'),
            DriverRecordResource::blankValues(),
            $editedRecord,
            $recordFromUrl,
        );
    }

    // O link do sino abre o motorista pela URL: /drivers?driver={id}
    private function driverOpenedByUrl(Request $request): ?Driver
    {
        $driverId = $request->query('driver');

        if (! is_numeric($driverId)) {
            return null;
        }

        return Driver::find($driverId);
    }

    // Os formulários de edição e de detalhes levam o id do motorista no campo oculto "driver_id" (ver o painel na view)
    private function driverBeingEdited(Request $request): ?Driver
    {
        $editedId = $request->old('driver_id');

        if (! is_numeric($editedId)) {
            return null;
        }

        return Driver::find($editedId);
    }
}
