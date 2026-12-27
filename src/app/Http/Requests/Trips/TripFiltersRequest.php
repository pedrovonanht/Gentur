<?php

namespace App\Http\Requests\Trips;

use App\Enums\TripStatus;
use App\Enums\VehicleType;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Lê a busca e os filtros da lista de viagens (query string), para a tela e para a API.
 * Não rejeita nada: valor que não faz sentido (ex.: ?status=abc) vira "sem filtro".
 */
class TripFiltersRequest extends FormRequest
{
    /**
     * @return array<string, never>
     */
    public function rules(): array
    {
        return [];
    }

    public function search(): string
    {
        return $this->string('search')->trim()->toString();
    }

    public function status(): ?TripStatus
    {
        return $this->enum('status', TripStatus::class);
    }

    public function vehicleType(): ?VehicleType
    {
        return $this->enum('vehicle_type', VehicleType::class);
    }

    public function departureFrom(): ?CarbonImmutable
    {
        return $this->localDay('departure_from');
    }

    public function departureUntil(): ?CarbonImmutable
    {
        return $this->localDay('departure_until');
    }

    /**
     * O dia digitado no filtro (YYYY-MM-DD) como o início desse dia em São Paulo.
     * Texto que não é uma data (ex.: ?departure_from=abc) vira null: sem filtro.
     */
    private function localDay(string $field): ?CarbonImmutable
    {
        $typedDay = $this->string($field)->toString();

        if (! CarbonImmutable::canBeCreatedFromFormat($typedDay, 'Y-m-d')) {
            return null;
        }

        // O "!" zera o horário: sem ele, o dia começaria na hora em que a requisição chegou
        return CarbonImmutable::createFromFormat('!Y-m-d', $typedDay, config()->string('app.local_timezone'));
    }
}
