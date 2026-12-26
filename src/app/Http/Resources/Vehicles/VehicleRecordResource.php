<?php

namespace App\Http\Resources\Vehicles;

use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * O veículo como a tela de veículos precisa dele: para abrir o painel de edição e o modal de exclusão.
 */
class VehicleRecordResource extends JsonResource
{
    /**
     * Campos do formulário em branco: a lista única de campos do painel.
     *
     * @return array<string, mixed>
     */
    public static function blankValues(): array
    {
        return [
            'prefix' => '',
            'name' => '',
            'plate' => '',
            'model' => '',
            'chassis' => '',
            'capacity' => '',
            'type' => '',
            'seat_type' => '',
            'year' => '',
            'amenities' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Vehicle $vehicle */
        $vehicle = $this->resource;

        return [
            'id' => $vehicle->id,
            'label' => "{$vehicle->prefix} - {$vehicle->name}",
            'updateUrl' => route('vehicles.update', $vehicle->id),
            'deleteUrl' => route('vehicles.destroy', $vehicle->id),
            'values' => [
                'prefix' => $vehicle->prefix,
                'name' => $vehicle->name,
                // A placa vai com hífen, como é exibida
                'plate' => $vehicle->formattedPlate(),
                'model' => $vehicle->model,
                'chassis' => $vehicle->chassis,
                'capacity' => $vehicle->capacity,
                'type' => $vehicle->type->value,
                'seat_type' => $vehicle->seat_type->value,
                'year' => $vehicle->year,
                'amenities' => $vehicle->amenities ?? [],
            ],
        ];
    }
}
