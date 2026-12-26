<?php

use App\Models\Vehicle;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\put;

describe('updating a vehicle', function () {
    it('saves the new data and goes back to the vehicles page', function () {
        signIn();
        $vehicle = Vehicle::factory()->create();

        put("/vehicles/{$vehicle->id}", vehicleFormData(['name' => 'Van Executiva', 'type' => 'van', 'capacity' => '16']))
            ->assertRedirect('/vehicles')
            ->assertSessionHas('success', 'Veículo atualizado.');

        assertDatabaseHas('vehicles', ['id' => $vehicle->id, 'name' => 'Van Executiva', 'type' => 'van', 'capacity' => 16]);
    });

    it('accepts the prefix and plate the vehicle already has', function () {
        signIn();
        $vehicle = Vehicle::factory()->create(['prefix' => '202', 'plate' => 'IVS2622']);

        put("/vehicles/{$vehicle->id}", vehicleFormData(['prefix' => '202', 'plate' => 'IVS-2622', 'name' => 'Novo nome']))
            ->assertSessionDoesntHaveErrors();

        assertDatabaseHas('vehicles', ['id' => $vehicle->id, 'name' => 'Novo nome']);
    });

    it('refuses a plate used by another vehicle, ignoring uppercase, lowercase and the hyphen', function () {
        signIn();
        Vehicle::factory()->create(['plate' => 'IVS2622']);
        $vehicle = Vehicle::factory()->create(['plate' => 'ABC1D23']);

        put("/vehicles/{$vehicle->id}", vehicleFormData(['plate' => 'ivs-2622']))
            ->assertSessionHasErrors(['plate' => 'Esta placa já está em uso.']);

        expect($vehicle->refresh()->plate)->toBe('ABC1D23');
    });

    it('removes every amenity when none is checked', function () {
        signIn();
        $vehicle = Vehicle::factory()->create(['amenities' => ['internet', 'wc']]);

        put("/vehicles/{$vehicle->id}", vehicleFormData(['amenities' => []]))
            ->assertRedirect('/vehicles');

        expect($vehicle->refresh()->amenities)->toBeEmpty();
    });
});
