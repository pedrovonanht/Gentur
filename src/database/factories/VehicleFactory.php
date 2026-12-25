<?php

namespace Database\Factories;

use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amenities = ['internet', 'wc', 'power_outlet', 'air_conditioning', 'heating', 'fridge', 'video'];

        return [
            'prefix' => 'V'.fake()->unique()->numberBetween(1000, 9999),
            'name' => fake()->words(3, true),
            // Placa no padrão Mercosul, sempre salva em maiúsculas e sem hífen
            'plate' => strtoupper(fake()->unique()->bothify('???#?##')),
            'model' => fake()->word(),
            'chassis' => fake()->word(),
            'capacity' => fake()->numberBetween(10, 60),
            'type' => fake()->randomElement(['bus', 'minibus', 'van']),
            'seat_type' => fake()->randomElement(['conventional', 'executive', 'semi_sleeper', 'sleeper']),
            'year' => fake()->numberBetween(2000, 2025),
            'amenities' => fake()->randomElements($amenities, fake()->numberBetween(0, 3)),
        ];
    }
}
