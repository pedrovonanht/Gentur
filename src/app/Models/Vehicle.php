<?php

namespace App\Models;

use App\Enums\SeatType;
use App\Enums\VehicleType;
use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property VehicleType $type
 * @property SeatType $seat_type
 */
class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'prefix',
        'name',
        'plate',
        'model',
        'chassis',
        'capacity',
        'type',
        'seat_type',
        'year',
        'amenities',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => VehicleType::class,
            'seat_type' => SeatType::class,
            'amenities' => 'array',
            'capacity' => 'integer',
            'year' => 'integer',
        ];
    }

    /**
     * @return HasMany<Trip, $this>
     */
    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }

    /**
     * Placa antiga (3 letras e 4 números) é mostrada com hífen: IVS2622 vira IVS-2622.
     * Placa Mercosul (ABC1D23) é mostrada como está.
     */
    public function formattedPlate(): string
    {
        $isOldFormat = preg_match('/^[A-Z]{3}[0-9]{4}$/', $this->plate) === 1;

        if ($isOldFormat) {
            return substr($this->plate, 0, 3).'-'.substr($this->plate, 3);
        }

        return $this->plate;
    }
}
