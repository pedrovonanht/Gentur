<?php

namespace App\Http\Resources\Trips;

use App\Enums\TripCategory;
use App\Enums\TripStatus;
use App\Enums\VehicleType;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A viagem como a API entrega. Só os campos listados aqui saem: o motorista, por exemplo,
 * mostra id e nome, nunca CPF, e-mail ou CNH.
 */
class TripResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Trip $trip */
        $trip = $this->resource;

        $vehicle = $trip->vehicle;
        $driver = $trip->driver;

        return [
            'id' => $trip->id,
            'name' => $trip->name,
            'origin' => $trip->origin,
            'destination' => $trip->destination,
            // Datas no fuso de São Paulo, com o deslocamento (ex.: 2027-03-30T15:00:00-03:00)
            'departure_at' => $trip->localDepartureAt()->toIso8601String(),
            'arrival_at' => $trip->localArrivalAt()->toIso8601String(),
            'status' => $this->valueAndLabel($trip->status()),
            'category' => $this->valueAndLabel($trip->category),
            'ticket_price' => $trip->ticket_price,
            'vehicle' => [
                'id' => $vehicle->id,
                'prefix' => $vehicle->prefix,
                'name' => $vehicle->name,
                'type' => $this->valueAndLabel($vehicle->type),
            ],
            'driver' => [
                'id' => $driver->id,
                'name' => $driver->name,
            ],
        ];
    }

    /**
     * Uma enum no formato que a API usa: o valor guardado e o texto para mostrar.
     *
     * @return array{value: string, label: string}
     */
    private function valueAndLabel(TripStatus|TripCategory|VehicleType $enum): array
    {
        return [
            'value' => $enum->value,
            'label' => $enum->label(),
        ];
    }
}
