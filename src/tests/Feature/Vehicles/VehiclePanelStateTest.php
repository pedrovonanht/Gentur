<?php

use App\Models\Vehicle;

use function Pest\Laravel\from;
use function Pest\Laravel\get;

describe('side panel of the vehicles page', function () {
    it('starts closed and in create mode', function () {
        signIn();

        get('/vehicles')->assertViewHas('panelState', function (array $panel) {
            return $panel['open'] === false
                && $panel['item'] === null
                && $panel['values'] === []
                && $panel['createUrl'] === route('vehicles.store')
                && $panel['blank']['amenities'] === [];
        });
    });

    it('reopens in create mode with what was typed when creating fails', function () {
        signIn();

        from('/vehicles')
            ->post('/vehicles', vehicleFormData(['prefix' => 'ZZ9', 'name' => '', 'amenities' => ['wc', 'video']]))
            ->assertSessionHasErrors(['name' => 'Informe o nome de identificação.']);

        get('/vehicles')->assertViewHas('panelState', function (array $panel) {
            return $panel['open'] === true
                && $panel['item'] === null
                && $panel['values']['prefix'] === 'ZZ9'
                && $panel['values']['amenities'] === ['wc', 'video'];
        });
    });

    it('reopens in edit mode, for the saved vehicle, when editing fails', function () {
        signIn();
        $vehicle = Vehicle::factory()->create(['prefix' => '100', 'name' => 'Ônibus Um']);

        from('/vehicles')
            ->put("/vehicles/{$vehicle->id}", vehicleFormData(['vehicle_id' => (string) $vehicle->id, 'capacity' => '', 'model' => 'Modelo editado']))
            ->assertSessionHasErrors(['capacity' => 'Informe a capacidade.']);

        get('/vehicles')->assertViewHas('panelState', function (array $panel) use ($vehicle) {
            return $panel['open'] === true
                && $panel['item']['id'] === $vehicle->id
                && $panel['item']['label'] === '100 - Ônibus Um'
                && $panel['item']['updateUrl'] === route('vehicles.update', $vehicle)
                && $panel['item']['deleteUrl'] === route('vehicles.destroy', $vehicle)
                && $panel['values']['model'] === 'Modelo editado';
        });
    });

    it('reopens in create mode when the vehicle being edited no longer exists', function () {
        signIn();
        $vehicle = Vehicle::factory()->create();

        from('/vehicles')
            ->put("/vehicles/{$vehicle->id}", vehicleFormData(['vehicle_id' => (string) $vehicle->id, 'capacity' => '']));
        $vehicle->delete();

        get('/vehicles')->assertViewHas('panelState', function (array $panel) {
            return $panel['open'] === true && $panel['item'] === null;
        });
    });
});
