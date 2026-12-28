<?php

use App\Models\Driver;
use App\Models\Trip;
use App\Models\Vehicle;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

/*
 * O veículo e o motorista só podem estar em uma viagem por vez.
 * A viagem que já existe sai às 15:00 e chega às 22:00 de 30/03/2027, em São Paulo.
 */
describe('schedule of the vehicle and of the driver', function () {
    // variaveis declaradas no describe para o larastan não reclamar de tipos
    $vehicle = new Vehicle;
    $driver = new Driver;
    $existingTrip = new Trip;

    beforeEach(function () use (&$vehicle, &$driver, &$existingTrip) {
        signIn();
        $vehicle = bus();
        $driver = licensedDriver();
        $existingTrip = tripBetween('2027-03-30 15:00', '2027-03-30 22:00', [
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
        ]);
    });

    it('refuses a vehicle that is on another trip at the same time', function () use (&$vehicle) {
        $otherDriver = licensedDriver(name: 'Amanda Siqueira');
        $overlappingTime = ['departure_time' => '20:00', 'arrival_date' => '2027-03-31', 'arrival_time' => '02:00'];

        post('/trips', tripFormData($vehicle, $otherDriver, $overlappingTime))
            ->assertSessionHasErrors(['vehicle_id' => 'Este veículo já está em outra viagem nesse horário.']);

        assertDatabaseCount('trips', 1);
    });

    it('refuses a driver who is on another trip at the same time', function () use (&$driver) {
        $otherVehicle = bus(prefix: '404');
        $overlappingTime = ['departure_time' => '10:00', 'arrival_time' => '16:00'];

        post('/trips', tripFormData($otherVehicle, $driver, $overlappingTime))
            ->assertSessionHasErrors(['driver_id' => 'Este motorista já está em outra viagem nesse horário.']);

        assertDatabaseCount('trips', 1);
    });

    it('accepts a trip that touches the other one', function (array $touchingTime) use (&$vehicle, &$driver) {
        post('/trips', tripFormData($vehicle, $driver, $touchingTime))
            ->assertSessionDoesntHaveErrors();

        assertDatabaseCount('trips', 2);
    })->with([
        'starts when the other ends' => [['departure_time' => '22:00', 'arrival_date' => '2027-03-31', 'arrival_time' => '06:00']],
        'ends when the other starts' => [['departure_time' => '08:00', 'arrival_time' => '15:00']],
    ]);

    it('does not count a trip that is cancelled or completed', function (string $status) use (&$vehicle, &$driver, &$existingTrip) {
        $existingTrip->update(['status' => $status]);

        post('/trips', tripFormData($vehicle, $driver))
            ->assertSessionDoesntHaveErrors();

        assertDatabaseCount('trips', 2);
    })->with(['cancelled', 'completed']);

    it('does not make the trip clash with itself when editing it', function () use (&$vehicle, &$driver, &$existingTrip) {
        $sameTimeNewName = tripFormData($vehicle, $driver, ['name' => 'Nome novo']);

        put("/trips/{$existingTrip->id}", $sameTimeNewName)
            ->assertRedirect('/trips')
            ->assertSessionDoesntHaveErrors();

        assertDatabaseHas('trips', ['id' => $existingTrip->id, 'name' => 'Nome novo']);
    });

    it('refuses an edit that moves the trip onto another one', function () use (&$vehicle) {
        $otherDriver = licensedDriver(name: 'Amanda Siqueira');
        $laterTrip = tripBetween('2027-04-02 15:00', '2027-04-02 22:00', [
            'vehicle_id' => bus(prefix: '404')->id,
            'driver_id' => $otherDriver->id,
        ]);

        put("/trips/{$laterTrip->id}", tripFormData($vehicle, $otherDriver))
            ->assertSessionHasErrors(['vehicle_id' => 'Este veículo já está em outra viagem nesse horário.']);
    });
});

describe('schedule of a cancelled trip', function () {
    it('can be cancelled even if the vehicle or the driver is on another trip at the same time', function () {
        signIn();
        $vehicle = bus();
        $driver = licensedDriver();
        tripBetween('2027-03-30 15:00', '2027-03-30 22:00', ['vehicle_id' => $vehicle->id, 'driver_id' => $driver->id]);
        $trip = tripBetween('2027-03-30 10:00', '2027-03-30 16:00', ['vehicle_id' => $vehicle->id, 'driver_id' => $driver->id]);

        put("/trips/{$trip->id}", tripFormData($vehicle, $driver, ['departure_time' => '10:00', 'arrival_time' => '16:00', 'status' => 'cancelled']))
            ->assertSessionDoesntHaveErrors();

        assertDatabaseHas('trips', ['id' => $trip->id, 'status' => 'cancelled']);
    });
});
