<?php

namespace Database\Factories;

use App\Models\Driver;
use Faker\Provider\pt_BR\Person as BrazilianPerson;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Driver>
 */
class DriverFactory extends Factory
{
    /**
     * Define the model's default state.
     * The driver has a valid license; use withoutLicense() or withExpiredLicense() for the other cases.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $licenseCategories = ['A', 'B', 'C', 'D', 'E', 'AB', 'AC', 'AD', 'AE'];
        $brazilianPerson = new BrazilianPerson(fake('pt_BR'));

        return [
            'name' => fake()->name(),
            'birth_date' => fake()->dateTimeBetween('-60 years', '-25 years')->format('Y-m-d'),
            // 7 dígitos, para nunca colidir com a matrícula padrão dos testes (6 dígitos)
            'registration_number' => fake()->unique()->numerify('#######'),
            // CPF com dígitos verificadores corretos, salvo sem máscara (a chance de repetir é de 1 em 1 bilhão)
            'cpf' => $brazilianPerson->cpf(false),
            'rg' => fake()->numerify('##########'),
            'photo_path' => null,
            'zip_code' => fake()->numerify('########'),
            'street' => fake()->streetName(),
            'number' => fake()->numerify('###'),
            'city' => fake()->city(),
            'state' => fake()->randomElement(['RS', 'SC', 'PR', 'SP']),
            'email' => fake()->unique()->safeEmail(),
            // DDD 53 e celular com 9 dígitos, salvo só com números
            'phone' => fake()->numerify('539########'),
            'has_license' => true,
            'license_category' => fake()->randomElement($licenseCategories),
            'license_number' => fake()->unique()->numerify('###########'),
            'license_expires_at' => fake()->dateTimeBetween('+1 year', '+5 years')->format('Y-m-d'),
        ];
    }

    /**
     * Indicate that the driver has no license: the three license fields stay empty.
     */
    public function withoutLicense(): static
    {
        return $this->state(fn (array $attributes) => [
            'has_license' => false,
            'license_category' => null,
            'license_number' => null,
            'license_expires_at' => null,
        ]);
    }

    /**
     * Indicate that the license expired in the past.
     */
    public function withExpiredLicense(): static
    {
        return $this->state(fn (array $attributes) => [
            'license_expires_at' => fake()->dateTimeBetween('-3 years', '-1 month')->format('Y-m-d'),
        ]);
    }
}
