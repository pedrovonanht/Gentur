<?php

namespace Database\Factories;

use App\Models\Driver;
use App\Models\Trip;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Trip>
 */
class TripFactory extends Factory
{
    /**
     * Define the model's default state.
     * The status stays empty (automatic). Tests that depend on the vehicle, the driver or the times set them.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $departureAt = CarbonImmutable::now()->addDays(fake()->numberBetween(1, 60))->setTime(fake()->numberBetween(5, 20), 0);
        $arrivalAt = $departureAt->addHours(fake()->numberBetween(2, 10));

        return [
            'vehicle_id' => Vehicle::factory(),
            'driver_id' => Driver::factory(),
            'name' => fake()->words(2, true),
            'origin' => fake()->city(),
            'destination' => fake()->city(),
            'departure_at' => $departureAt,
            'arrival_at' => $arrivalAt,
            'status' => null,
            'category' => fake()->randomElement(['tourism', 'college']),
            'ticket_price' => fake()->randomFloat(2, 20, 300),
        ];
    }
}
