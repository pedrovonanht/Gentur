<?php

namespace App\Services\Vehicles;

use App\Enums\SeatType;
use App\Enums\VehicleType;
use App\Models\Vehicle;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class VehicleService
{
    private const PER_PAGE = 15;

    /**
     * @return LengthAwarePaginator<int, Vehicle>
     */
    public function list(string $search = '', ?VehicleType $type = null, ?SeatType $seatType = null): LengthAwarePaginator
    {
        return Vehicle::query()
            ->when($search !== '', fn (Builder $query) => $this->filterBySearch($query, $search))
            ->when($type, fn (Builder $query, VehicleType $type) => $query->where('type', $type))
            ->when($seatType, fn (Builder $query, SeatType $seatType) => $query->where('seat_type', $seatType))
            ->orderBy('prefix')
            ->paginate(self::PER_PAGE);
    }

    /**
     * @param  array<string, mixed>  $data  Dados já validados pelo VehicleRequest
     */
    public function create(array $data): Vehicle
    {
        return Vehicle::create($data);
    }

    /**
     * @param  array<string, mixed>  $data  Dados já validados pelo VehicleRequest
     */
    public function update(Vehicle $vehicle, array $data): void
    {
        $vehicle->update($data);
    }

    public function delete(Vehicle $vehicle): void
    {
        $vehicle->delete();
    }

    /**
     * Procura o texto no prefixo, no nome, na placa ou no modelo.
     * O grupo (where com função) mantém o OR dentro dos parênteses e não atrapalha os filtros.
     *
     * @param  Builder<Vehicle>  $query
     */
    private function filterBySearch(Builder $query, string $search): void
    {
        $query->where(function (Builder $group) use ($search) {
            // whereLike no Postgres ignora maiúsculas e minúsculas (vira ILIKE)
            $group->whereLike('prefix', "%{$search}%")
                ->orWhereLike('name', "%{$search}%")
                ->orWhereLike('plate', "%{$search}%")
                ->orWhereLike('model', "%{$search}%");
        });
    }
}
