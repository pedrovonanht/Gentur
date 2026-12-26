<?php

namespace App\Http\Controllers;

use App\Enums\LicenseCategory;
use App\Enums\LicenseStatus;
use App\Http\Requests\Drivers\DriverPhotoRequest;
use App\Http\Requests\Drivers\DriverRequest;
use App\Http\Resources\Drivers\DriverRecordResource;
use App\Models\Driver;
use App\Services\Drivers\DriverService;
use App\Support\CrudPanelState;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DriverController extends Controller
{
    private const MODE_CREATE = 'create';

    private const MODE_EDIT = 'edit';

    private const MODE_DETAILS = 'details';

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
        $this->driverService->delete($driver);

        return redirect()->route('drivers.index')->with('success', 'Motorista deletado.');
    }

    /**
     * O painel lateral tem três modos: create (cadastro), edit (formulário preenchido) e details (só leitura).
     *
     * @return array<string, mixed>
     */
    private function panelState(Request $request): array
    {
        $editedDriver = $this->driverBeingEdited($request);
        $editedRecord = $editedDriver ? DriverRecordResource::make($editedDriver)->resolve() : null;

        $panelState = CrudPanelState::make(
            $request,
            route('drivers.store'),
            DriverRecordResource::blankValues(),
            $editedRecord,
        );

        $panelState['mode'] = $this->panelMode($request, $panelState['item']);

        return $panelState;
    }

    /**
     * Sem motorista no painel, o modo é create. Com motorista, o formulário de detalhes avisa com panel=details.
     *
     * @param  array<string, mixed>|null  $item
     */
    private function panelMode(Request $request, ?array $item): string
    {
        if ($item === null) {
            return self::MODE_CREATE;
        }

        if ($request->old('panel') === self::MODE_DETAILS) {
            return self::MODE_DETAILS;
        }

        return self::MODE_EDIT;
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
