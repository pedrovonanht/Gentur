<?php

use App\Models\Vehicle;

use function Pest\Laravel\assertModelMissing;
use function Pest\Laravel\delete;

describe('deleting a vehicle', function () {
    it('removes the vehicle and goes back to the vehicles page', function () {
        signIn();
        $vehicle = Vehicle::factory()->create();

        delete("/vehicles/{$vehicle->id}")
            ->assertRedirect('/vehicles')
            ->assertSessionHas('success', 'Veículo deletado.');

        assertModelMissing($vehicle);
    });
});
