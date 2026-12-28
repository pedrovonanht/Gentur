<?php

use App\Models\Driver;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

/*
 * O cadastro de motoristas aceita CNH vencida de propósito: é aqui, ao escolher o motorista da viagem, que a CNH é conferida.
 * Salvo quando o teste diz outra coisa, a viagem sai às 15:00 e chega às 22:00 de 30/03/2027, em São Paulo.
 */
describe('license validity', function () {
    it('refuses a driver without a license', function () {
        signIn();
        $driverWithoutLicense = Driver::factory()->withoutLicense()->create();

        post('/trips', tripFormData(bus(), $driverWithoutLicense))
            ->assertSessionHasErrors(['driver_id' => 'Este motorista não tem CNH.']);

        assertDatabaseCount('trips', 0);
    });

    it('refuses a license that expires before the arrival', function (string $expiresAt, string $arrivalDate) {
        signIn();
        $driver = licensedDriver(expiresAt: $expiresAt);

        post('/trips', tripFormData(bus(), $driver, ['arrival_date' => $arrivalDate]))
            ->assertSessionHasErrors(['driver_id' => 'A CNH deste motorista vence antes da viagem.']);

        assertDatabaseCount('trips', 0);
    })->with([
        'expired before the departure' => ['2027-03-29', '2027-03-30'],
        'expires on the departure day, and the trip arrives the next day' => ['2027-03-30', '2027-03-31'],
    ]);

    it('accepts a license that expires on the day of the arrival', function () {
        signIn();
        $driver = licensedDriver(expiresAt: '2027-03-30');

        post('/trips', tripFormData(bus(), $driver, ['arrival_date' => '2027-03-30']))
            ->assertSessionDoesntHaveErrors();

        assertDatabaseCount('trips', 1);
    });

    it('also refuses an expired license when editing a trip', function () {
        signIn();
        $vehicle = bus();
        $currentDriver = licensedDriver();
        $trip = tripBetween('2027-03-30 15:00', '2027-03-30 22:00', ['vehicle_id' => $vehicle->id, 'driver_id' => $currentDriver->id]);
        $driverWithExpiredLicense = Driver::factory()->withExpiredLicense()->create(['license_category' => 'D']);

        put("/trips/{$trip->id}", tripFormData($vehicle, $driverWithExpiredLicense))
            ->assertSessionHasErrors(['driver_id' => 'A CNH deste motorista vence antes da viagem.']);

        assertDatabaseHas('trips', ['id' => $trip->id, 'driver_id' => $currentDriver->id]);
    });
});

/*
 * Quem leva mais de 8 passageiros precisa de CNH D ou E. A categoria A é só de moto.
 */
describe('license category', function () {
    it('refuses a license without D or E for a vehicle with more than 8 seats', function (string $category, int $seats) {
        signIn();
        $driver = licensedDriver($category);

        post('/trips', tripFormData(bus($seats), $driver))
            ->assertSessionHasErrors(['driver_id' => 'Este veículo exige CNH categoria D ou E.']);

        assertDatabaseCount('trips', 0);
    })->with([
        'B in a bus' => ['B', 45],
        'B in a vehicle with 9 seats' => ['B', 9],
    ]);

    it('accepts D and E, alone or together with A, for a bus', function (string $category) {
        signIn();
        $driver = licensedDriver($category);

        post('/trips', tripFormData(bus(), $driver))->assertSessionDoesntHaveErrors();

        assertDatabaseCount('trips', 1);
    })->with(['D', 'E', 'AD', 'AE']);

    it('accepts a regular car license for a vehicle with 8 seats', function () {
        signIn();
        $driver = licensedDriver('B');

        post('/trips', tripFormData(van(capacity: 8), $driver))->assertSessionDoesntHaveErrors();

        assertDatabaseCount('trips', 1);
    });

    it('refuses a motorcycle license, even for a vehicle with 8 seats', function () {
        signIn();
        $driver = licensedDriver('A');

        post('/trips', tripFormData(van(capacity: 8), $driver))
            ->assertSessionHasErrors(['driver_id' => 'A CNH categoria A não permite dirigir este veículo.']);

        assertDatabaseCount('trips', 0);
    });
});

/*
 * Uma viagem cancelada não vai acontecer, então a CNH do motorista não importa mais.
 */
describe('cancelled trip', function () {
    it('can be cancelled even if the license expires before the trip', function () {
        signIn();
        $vehicle = bus();
        $driverWithExpiredLicense = Driver::factory()->withExpiredLicense()->create(['license_category' => 'D']);
        $trip = tripBetween('2027-03-30 15:00', '2027-03-30 22:00', ['vehicle_id' => $vehicle->id, 'driver_id' => $driverWithExpiredLicense->id]);

        put("/trips/{$trip->id}", tripFormData($vehicle, $driverWithExpiredLicense, ['status' => 'cancelled']))
            ->assertSessionDoesntHaveErrors();

        assertDatabaseHas('trips', ['id' => $trip->id, 'status' => 'cancelled']);
    });

    it('can be cancelled even if the driver has no license or the wrong category', function () {
        signIn();
        $vehicle = bus();
        $driverWithoutLicense = Driver::factory()->withoutLicense()->create();
        $trip = tripBetween('2027-03-30 15:00', '2027-03-30 22:00', ['vehicle_id' => $vehicle->id, 'driver_id' => $driverWithoutLicense->id]);

        put("/trips/{$trip->id}", tripFormData($vehicle, $driverWithoutLicense, ['status' => 'cancelled']))
            ->assertSessionDoesntHaveErrors();

        assertDatabaseHas('trips', ['id' => $trip->id, 'status' => 'cancelled']);
    });

    it('still checks the license when the status is not cancelled', function () {
        signIn();
        $vehicle = bus();
        $driverWithExpiredLicense = Driver::factory()->withExpiredLicense()->create(['license_category' => 'D']);
        $trip = tripBetween('2027-03-30 15:00', '2027-03-30 22:00', ['vehicle_id' => $vehicle->id, 'driver_id' => $driverWithExpiredLicense->id]);

        put("/trips/{$trip->id}", tripFormData($vehicle, $driverWithExpiredLicense, ['status' => 'scheduled']))
            ->assertSessionHasErrors(['driver_id' => 'A CNH deste motorista vence antes da viagem.']);
    });
});
