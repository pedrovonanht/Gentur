<?php

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

/*
 * O veículo e o motorista só podem estar em uma viagem por vez.
 * A viagem que já existe sai às 15:00 e chega às 22:00 de 30/03/2027, em São Paulo.
 */
describe('schedule of the vehicle and of the driver', function () {
    beforeEach(function () {
        signIn();
        $this->vehicle = bus();
        $this->driver = licensedDriver();
        $this->existingTrip = tripBetween('2027-03-30 15:00', '2027-03-30 22:00', [
            'vehicle_id' => $this->vehicle->id,
            'driver_id' => $this->driver->id,
        ]);
    });

    it('refuses a vehicle that is on another trip at the same time', function () {
        $otherDriver = licensedDriver(name: 'Amanda Siqueira');
        $overlappingTime = ['departure_time' => '20:00', 'arrival_date' => '2027-03-31', 'arrival_time' => '02:00'];

        post('/trips', tripFormData($this->vehicle, $otherDriver, $overlappingTime))
            ->assertSessionHasErrors(['vehicle_id' => 'Este veículo já está em outra viagem nesse horário.']);

        assertDatabaseCount('trips', 1);
    });

    it('refuses a driver who is on another trip at the same time', function () {
        $otherVehicle = bus(prefix: '404');
        $overlappingTime = ['departure_time' => '10:00', 'arrival_time' => '16:00'];

        post('/trips', tripFormData($otherVehicle, $this->driver, $overlappingTime))
            ->assertSessionHasErrors(['driver_id' => 'Este motorista já está em outra viagem nesse horário.']);

        assertDatabaseCount('trips', 1);
    });

    it('accepts a trip that touches the other one', function (array $touchingTime) {
        post('/trips', tripFormData($this->vehicle, $this->driver, $touchingTime))
            ->assertSessionDoesntHaveErrors();

        assertDatabaseCount('trips', 2);
    })->with([
        'starts when the other ends' => [['departure_time' => '22:00', 'arrival_date' => '2027-03-31', 'arrival_time' => '06:00']],
        'ends when the other starts' => [['departure_time' => '08:00', 'arrival_time' => '15:00']],
    ]);

    it('does not count a trip that is cancelled or completed', function (string $status) {
        $this->existingTrip->update(['status' => $status]);

        post('/trips', tripFormData($this->vehicle, $this->driver))
            ->assertSessionDoesntHaveErrors();

        assertDatabaseCount('trips', 2);
    })->with(['cancelled', 'completed']);

    it('does not make the trip clash with itself when editing it', function () {
        $sameTimeNewName = tripFormData($this->vehicle, $this->driver, ['name' => 'Nome novo']);

        put("/trips/{$this->existingTrip->id}", $sameTimeNewName)
            ->assertRedirect('/trips')
            ->assertSessionDoesntHaveErrors();

        assertDatabaseHas('trips', ['id' => $this->existingTrip->id, 'name' => 'Nome novo']);
    });

    it('refuses an edit that moves the trip onto another one', function () {
        $otherDriver = licensedDriver(name: 'Amanda Siqueira');
        $laterTrip = tripBetween('2027-04-02 15:00', '2027-04-02 22:00', [
            'vehicle_id' => bus(prefix: '404')->id,
            'driver_id' => $otherDriver->id,
        ]);

        put("/trips/{$laterTrip->id}", tripFormData($this->vehicle, $otherDriver))
            ->assertSessionHasErrors(['vehicle_id' => 'Este veículo já está em outra viagem nesse horário.']);
    });
});
