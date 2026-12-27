<?php

namespace App\Models;

use App\Enums\TripCategory;
use App\Enums\TripStatus;
use Carbon\CarbonImmutable;
use Database\Factories\TripFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $vehicle_id
 * @property int $driver_id
 * @property CarbonImmutable $departure_at
 * @property CarbonImmutable $arrival_at
 * @property TripStatus|null $status Status escolhido à mão; null quando é automático
 * @property TripCategory $category
 * @property string|null $ticket_price
 * @property Vehicle $vehicle
 * @property Driver $driver
 */
class Trip extends Model
{
    /** @use HasFactory<TripFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vehicle_id',
        'driver_id',
        'name',
        'origin',
        'destination',
        'departure_at',
        'arrival_at',
        'status',
        'category',
        'ticket_price',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'departure_at' => 'immutable_datetime',
            'arrival_at' => 'immutable_datetime',
            'status' => TripStatus::class,
            'category' => TripCategory::class,
            'ticket_price' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Vehicle, $this>
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * @return BelongsTo<Driver, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * O status que a tela mostra. O escolhido à mão vale mais; sem ele, o status segue o relógio:
     * antes da saída está Agendada, da saída até a chegada está Em andamento e, a partir da chegada, Concluída.
     * Ao mudar esta regra, mude também o filtro de status em TripService.
     */
    public function status(): TripStatus
    {
        if ($this->status !== null) {
            return $this->status;
        }

        $now = CarbonImmutable::now();

        if ($now->lessThan($this->departure_at)) {
            return TripStatus::Scheduled;
        }

        if ($now->lessThan($this->arrival_at)) {
            return TripStatus::InProgress;
        }

        return TripStatus::Completed;
    }

    public function localDepartureAt(): CarbonImmutable
    {
        return $this->departure_at->setTimezone(config()->string('app.local_timezone'));
    }

    public function localArrivalAt(): CarbonImmutable
    {
        return $this->arrival_at->setTimezone(config()->string('app.local_timezone'));
    }
}
