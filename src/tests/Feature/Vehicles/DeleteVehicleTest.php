<?php

use App\Models\Trip;
use App\Models\Vehicle;

use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\assertModelMissing;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;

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

describe('deleting a vehicle that has trips', function () {
    it('refuses, keeps the vehicle and says why', function () {
        signIn();
        $vehicle = Vehicle::factory()->create();
        Trip::factory()->for($vehicle)->create();

        delete("/vehicles/{$vehicle->id}")
            ->assertRedirect('/vehicles')
            ->assertSessionHas('error', 'Não é possível deletar: este veículo tem viagens cadastradas.');

        assertModelExists($vehicle);
    });

    it('shows the reason on the vehicles page', function () {
        signIn();
        $vehicle = Vehicle::factory()->create();
        Trip::factory()->for($vehicle)->create();

        delete("/vehicles/{$vehicle->id}");

        get('/vehicles')->assertOk()->assertSee('Não é possível deletar: este veículo tem viagens cadastradas.');
    });
});
