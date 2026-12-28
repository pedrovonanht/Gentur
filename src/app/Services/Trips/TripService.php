<?php

namespace App\Services\Trips;

use App\Enums\TripStatus;
use App\Enums\VehicleType;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class TripService
{
    private const PER_PAGE = 15;

    // Quem leva mais passageiros que isso precisa de CNH D ou E
    private const MAX_SEATS_WITH_REGULAR_LICENSE = 8;

    /**
     * Os dias do filtro de saída são dias de São Paulo (CarbonImmutable no fuso local): o intervalo vai
     * do início do primeiro dia até o fim do último, e só depois é convertido para UTC, como o banco guarda.
     *
     * @return LengthAwarePaginator<int, Trip>
     */
    public function list(
        string $search = '',
        ?TripStatus $status = null,
        ?VehicleType $vehicleType = null,
        ?CarbonImmutable $departureFrom = null,
        ?CarbonImmutable $departureUntil = null,
    ): LengthAwarePaginator {
        return Trip::query()
            ->with(['vehicle', 'driver'])
            ->when($search !== '', fn (Builder $query) => $this->filterBySearch($query, $search))
            ->when($status, fn (Builder $query, TripStatus $status) => $this->filterByStatus($query, $status))
            ->when($vehicleType, fn (Builder $query, VehicleType $type) => $this->filterByVehicleType($query, $type))
            ->when($departureFrom, fn (Builder $query, CarbonImmutable $day) => $query->where('departure_at', '>=', $day->startOfDay()->utc()))
            ->when($departureUntil, fn (Builder $query, CarbonImmutable $day) => $query->where('departure_at', '<', $day->addDay()->startOfDay()->utc()))
            ->orderByDesc('departure_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);
    }

    /**
     * @param  array<string, mixed>  $tripData  Dados já validados pelo TripRequest, com departure_at e arrival_at em UTC
     */
    public function create(array $tripData): SaveTripResult
    {
        $trip = new Trip($tripData);

        return $this->saveIfAllowed($trip);
    }

    /**
     * @param  array<string, mixed>  $tripData  Dados já validados pelo TripRequest, com departure_at e arrival_at em UTC
     */
    public function update(Trip $trip, array $tripData): SaveTripResult
    {
        $trip->fill($tripData);

        return $this->saveIfAllowed($trip);
    }

    public function delete(Trip $trip): void
    {
        $trip->delete();
    }

    /**
     * Os veículos que o formulário oferece, na ordem do prefixo.
     *
     * @return Collection<int, Vehicle>
     */
    public function vehicleChoices(): Collection
    {
        return Vehicle::query()->orderBy('prefix')->get();
    }

    /**
     * Os motoristas que o formulário oferece, na ordem do nome. A CNH só é conferida ao salvar.
     *
     * @return Collection<int, Driver>
     */
    public function driverChoices(): Collection
    {
        return Driver::query()->orderBy('name')->get();
    }

    /**
     * Procura o texto no nome, na origem, no destino ou no nome do motorista.
     * O grupo (where com função) mantém o OR dentro dos parênteses e não atrapalha os filtros.
     *
     * @param  Builder<Trip>  $query
     */
    private function filterBySearch(Builder $query, string $search): void
    {
        $query->where(function (Builder $group) use ($search) {
            // whereLike no Postgres ignora maiúsculas e minúsculas (vira ILIKE)
            $group->whereLike('name', "%{$search}%")
                ->orWhereLike('origin', "%{$search}%")
                ->orWhereLike('destination', "%{$search}%")
                ->orWhereHas('driver', fn (Builder $driver) => $driver->whereLike('name', "%{$search}%"));
        });
    }

    /**
     * Repete em SQL a regra de Trip::status(): vale o status escolhido à mão; sem ele, o relógio decide.
     *
     * @param  Builder<Trip>  $query
     */
    private function filterByStatus(Builder $query, TripStatus $status): void
    {
        if ($status === TripStatus::Cancelled) {
            // O relógio nunca cancela uma viagem: Cancelada só existe quando foi escolhida à mão
            $query->where('status', $status);

            return;
        }

        $now = CarbonImmutable::now();

        $query->where(function (Builder $group) use ($status, $now) {
            $group->where('status', $status)
                ->orWhere(function (Builder $automatic) use ($status, $now) {
                    $automatic->whereNull('status');

                    match ($status) {
                        TripStatus::Scheduled => $automatic->where('departure_at', '>', $now),
                        TripStatus::InProgress => $automatic->where('departure_at', '<=', $now)->where('arrival_at', '>', $now),
                        TripStatus::Completed => $automatic->where('arrival_at', '<=', $now),
                    };
                });
        });
    }

    /**
     * @param  Builder<Trip>  $query
     */
    private function filterByVehicleType(Builder $query, VehicleType $type): void
    {
        $query->whereHas('vehicle', fn (Builder $vehicle) => $vehicle->where('type', $type));
    }

    /**
     * Confere as regras de negócio e só então salva. A viagem já vem com os dados novos, ainda não salvos.
     */
    private function saveIfAllowed(Trip $trip): SaveTripResult
    {
        $problem = $this->findProblem($trip);

        if ($problem !== null) {
            return $problem;
        }

        $trip->save();

        return SaveTripResult::Saved;
    }

    private function findProblem(Trip $trip): ?SaveTripResult
    {
        // Viagem cancelada não vai acontecer: CNH e agenda deixam de importar
        if ($trip->status === TripStatus::Cancelled) {
            return null;
        }

        $driver = Driver::findOrFail($trip->driver_id);
        $vehicle = Vehicle::findOrFail($trip->vehicle_id);

        $licenseProblem = $this->findLicenseProblem($trip, $driver, $vehicle);

        if ($licenseProblem !== null) {
            return $licenseProblem;
        }

        if ($this->overlappingTrips($trip)->where('vehicle_id', $trip->vehicle_id)->exists()) {
            return SaveTripResult::VehicleBusy;
        }

        if ($this->overlappingTrips($trip)->where('driver_id', $trip->driver_id)->exists()) {
            return SaveTripResult::DriverBusy;
        }

        return null;
    }

    private function findLicenseProblem(Trip $trip, Driver $driver, Vehicle $vehicle): ?SaveTripResult
    {
        $category = $driver->license_category;
        $expiresAt = $driver->license_expires_at;

        if (! $driver->has_license || $category === null || $expiresAt === null) {
            return SaveTripResult::DriverWithoutLicense;
        }

        if ($category->isMotorcycleOnly()) {
            return SaveTripResult::MotorcycleLicense;
        }

        $needsDOrE = $vehicle->capacity > self::MAX_SEATS_WITH_REGULAR_LICENSE;

        if ($needsDOrE && ! $category->allowsMoreThanEightPassengers()) {
            return SaveTripResult::LicenseCategoryNotAllowed;
        }

        // A CNH vale até o fim do dia da validade; compara o dia dela com o dia da chegada em São Paulo
        $arrivalDay = $trip->localArrivalAt()->toDateString();

        if ($expiresAt->toDateString() < $arrivalDay) {
            return SaveTripResult::LicenseExpiresBeforeTrip;
        }

        return null;
    }

    /**
     * As outras viagens que ocupam o mesmo período. Quem só encosta (uma chega quando a outra sai) não conta,
     * nem a viagem cancelada ou concluída (escolhida à mão) e nem a própria viagem, ao editar.
     *
     * @return Builder<Trip>
     */
    private function overlappingTrips(Trip $trip): Builder
    {
        $finishedStatuses = [TripStatus::Cancelled, TripStatus::Completed];

        return Trip::query()
            ->where('departure_at', '<', $trip->arrival_at)
            ->where('arrival_at', '>', $trip->departure_at)
            ->where(function (Builder $group) use ($finishedStatuses) {
                $group->whereNull('status')->orWhereNotIn('status', $finishedStatuses);
            })
            ->when($trip->exists, fn (Builder $query) => $query->whereKeyNot($trip->id));
    }
}
