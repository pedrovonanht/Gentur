<?php

use App\Models\Trip;

use function Pest\Laravel\getJson;
use function Pest\Laravel\travelTo;

describe('trips api', function () {
    it('answers without login, as JSON', function () {
        getJson('/api/v1/trips')
            ->assertOk()
            ->assertJsonStructure(['data', 'links', 'meta']);
    });

    it('returns each trip with its data, the dates in São Paulo time and the status of the clock', function () {
        $vehicle = bus();
        $driver = licensedDriver(name: 'Carlos Roberto');
        $trip = tripBetween('2027-03-30 15:00', '2027-03-30 22:00', [
            'name' => 'ChocoFest',
            'origin' => 'Pelotas',
            'destination' => 'Gramado',
            'category' => 'tourism',
            'status' => null,
            'ticket_price' => '40.00',
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
        ]);
        travelTo(saoPauloTime('2027-03-30 12:00'));

        $response = getJson('/api/v1/trips');

        $response->assertOk()->assertJsonPath('data.0', [
            'id' => $trip->id,
            'name' => 'ChocoFest',
            'origin' => 'Pelotas',
            'destination' => 'Gramado',
            'departure_at' => '2027-03-30T15:00:00-03:00',
            'arrival_at' => '2027-03-30T22:00:00-03:00',
            'status' => ['value' => 'scheduled', 'label' => 'Agendada'],
            'category' => ['value' => 'tourism', 'label' => 'Turismo'],
            'ticket_price' => '40.00',
            'vehicle' => [
                'id' => $vehicle->id,
                'prefix' => '202',
                'name' => 'Ônibus Trucado 125',
                'type' => ['value' => 'bus', 'label' => 'Ônibus Rodoviário'],
            ],
            'driver' => [
                'id' => $driver->id,
                'name' => 'Carlos Roberto',
            ],
        ]);
    });

    it('does not expose the personal data of the driver', function (string $field) {
        Trip::factory()->create();

        $response = getJson('/api/v1/trips');

        $response->assertOk()->assertJsonMissingPath("data.0.driver.{$field}");
    })->with([
        'registration number' => 'registration_number',
        'cpf' => 'cpf',
        'rg' => 'rg',
        'email' => 'email',
        'phone' => 'phone',
        'license number' => 'license_number',
    ]);
});

describe('ordering and pagination', function () {
    it('shows the most recent departure first', function () {
        tripBetween('2027-02-10 08:00', '2027-02-10 18:00', ['name' => 'Fevereiro']);
        tripBetween('2027-04-10 08:00', '2027-04-10 18:00', ['name' => 'Abril']);
        tripBetween('2027-03-10 08:00', '2027-03-10 18:00', ['name' => 'Março']);

        $names = apiTripNames(getJson('/api/v1/trips'));

        expect($names)->toBe(['Abril', 'Março', 'Fevereiro']);
    });

    it('splits the list in pages of 15 trips', function () {
        Trip::factory()->count(16)->create();

        $firstPage = getJson('/api/v1/trips');
        $secondPage = getJson('/api/v1/trips?page=2');

        $firstPage->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('meta.last_page', 2);
        $secondPage->assertOk()->assertJsonCount(1, 'data');
    });
});

describe('search and filters', function () {
    beforeEach(function () {
        $van = van();

        tripBetween('2027-03-29 15:00', '2027-03-29 22:00', ['name' => 'Pelotas de ônibus', 'origin' => 'Pelotas', 'vehicle_id' => bus()->id]);
        tripBetween('2027-03-30 15:00', '2027-03-30 22:00', ['name' => 'Pelotas de van', 'origin' => 'Pelotas', 'vehicle_id' => $van->id]);
        tripBetween('2027-03-31 15:00', '2027-03-31 22:00', ['name' => 'Canela de van', 'origin' => 'Canela', 'vehicle_id' => $van->id, 'status' => 'cancelled']);
    });

    it('works as in the trips page', function (string $query, array $expectedTrips) {
        $names = apiTripNames(getJson("/api/v1/trips?{$query}"));

        expect($names)->toBe($expectedTrips);
    })->with([
        'search' => ['search=pelot', ['Pelotas de van', 'Pelotas de ônibus']],
        'status' => ['status=cancelled', ['Canela de van']],
        'vehicle type' => ['vehicle_type=van', ['Canela de van', 'Pelotas de van']],
        'departure from a day' => ['departure_from=2027-03-31', ['Canela de van']],
        'departure until a day' => ['departure_until=2027-03-29', ['Pelotas de ônibus']],
        'search and vehicle type together' => ['search=pelot&vehicle_type=van', ['Pelotas de van']],
    ]);
});
