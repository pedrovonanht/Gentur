<?php

use App\Models\Driver;
use App\Models\Trip;
use App\Models\Vehicle;

use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\travelTo;

describe('trips page', function () {
    it('sends guests to the login page', function () {
        get('/trips')->assertRedirect('/login');
    });

    it('sends users on the temporary password to the first-access page', function () {
        signInWithTemporaryPassword();

        get('/trips')->assertRedirect('/first-access');
    });

    it('has the actions of the design', function () {
        signIn();

        get('/trips')
            ->assertOk()
            ->assertSee('Adicionar viagem')
            ->assertSee('Pesquisar viagem')
            ->assertSee('Filtrar');
    });

    it('lists the main data of every trip, in the order of the design', function () {
        signIn();
        tripBetween('2027-03-30 15:00', '2027-03-30 22:00', [
            'name' => 'ChocoFest',
            'origin' => 'Pelotas',
            'destination' => 'Gramado',
            'category' => 'tourism',
            'vehicle_id' => bus()->id,
            'driver_id' => licensedDriver()->id,
        ]);

        get('/trips')
            ->assertOk()
            ->assertSeeInOrder([
                'ChocoFest',
                '30/03/2027',
                '15:00',
                'Pelotas',
                'Gramado',
                '202 - Ônibus Trucado 125',
                'Turismo',
                'Carlos Roberto',
            ]);
    });

    it('shows the date and the time in São Paulo time', function () {
        signIn();
        // 01:00 UTC de 31/03 são 22:00 de 30/03 em São Paulo
        Trip::factory()->create([
            'departure_at' => '2027-03-31 01:00:00+00',
            'arrival_at' => '2027-03-31 02:00:00+00',
        ]);

        get('/trips')
            ->assertOk()
            ->assertSeeInOrder(['30/03/2027', '22:00'])
            ->assertDontSee('31/03/2027');
    });

    it('carries the data of the details panel', function () {
        signIn();
        $vehicle = Vehicle::factory()->create(['plate' => 'IVS2622', 'model' => 'MarcoPolo', 'capacity' => 41]);
        $driver = Driver::factory()->create(['registration_number' => '12548793']);
        tripBetween('2027-03-30 15:00', '2027-03-30 16:30', [
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
        ]);

        get('/trips')
            ->assertOk()
            ->assertSee('Previsão de chegada')
            ->assertSee('16:30')
            ->assertSee('IVS-2622')
            ->assertSee('MarcoPolo')
            ->assertSee('41')
            ->assertSee('12548793');
    });

    it('shows the confirmation message of the last action', function () {
        signIn();

        post('/trips', tripFormData(bus(), licensedDriver()));

        get('/trips')->assertOk()->assertSee('Viagem criada.');
    });
});

describe('ordering', function () {
    it('shows the most recent departure first', function () {
        signIn();
        tripBetween('2027-02-10 08:00', '2027-02-10 18:00', ['name' => 'Fevereiro']);
        tripBetween('2027-04-10 08:00', '2027-04-10 18:00', ['name' => 'Abril']);
        tripBetween('2027-03-10 08:00', '2027-03-10 18:00', ['name' => 'Março']);

        $names = listedTripNames(get('/trips'));

        expect($names)->toBe(['Abril', 'Março', 'Fevereiro']);
    });
});

describe('searching', function () {
    it('finds trips by part of the name, origin, destination or driver, ignoring uppercase and lowercase', function (string $term) {
        signIn();
        Trip::factory()->for(licensedDriver(name: 'Carlos Roberto'))->create([
            'name' => 'ChocoFest',
            'origin' => 'Pelotas',
            'destination' => 'Gramado',
        ]);
        Trip::factory()->for(licensedDriver(name: 'Amanda Siqueira'))->create([
            'name' => 'Prova FURG',
            'origin' => 'Rio Grande',
            'destination' => 'Canela',
        ]);

        $names = listedTripNames(get("/trips?search={$term}"));

        expect($names)->toBe(['ChocoFest']);
    })->with([
        'name' => 'CHOCO',
        'origin' => 'pelot',
        'destination' => 'GRAMA',
        'driver' => 'carlos',
    ]);
});

describe('filtering by status', function () {
    beforeEach(function () {
        signIn();
        travelTo(saoPauloTime('2027-03-30 12:00'));

        tripBetween('2027-03-29 08:00', '2027-03-29 12:00', ['name' => 'Saiu ontem']);
        tripBetween('2027-03-30 10:00', '2027-03-30 18:00', ['name' => 'Rodando agora']);
        tripBetween('2027-03-30 15:00', '2027-03-30 22:00', ['name' => 'Sai à tarde']);
        // Ainda não saiu: pelo relógio estaria Agendada, mas o status escolhido à mão vale mais
        tripBetween('2027-03-31 08:00', '2027-03-31 12:00', ['name' => 'Cancelada amanhã', 'status' => 'cancelled']);
    });

    it('shows only the trips with the chosen status', function (string $status, string $expectedTrip) {
        $names = listedTripNames(get("/trips?status={$status}"));

        expect($names)->toBe([$expectedTrip]);
    })->with([
        'scheduled' => ['scheduled', 'Sai à tarde'],
        'in progress' => ['in_progress', 'Rodando agora'],
        'completed' => ['completed', 'Saiu ontem'],
        'cancelled' => ['cancelled', 'Cancelada amanhã'],
    ]);
});

describe('filtering by vehicle type', function () {
    it('shows only the trips of vehicles of the chosen type', function () {
        signIn();
        tripBetween('2027-03-30 15:00', '2027-03-30 22:00', ['name' => 'De ônibus', 'vehicle_id' => bus()->id]);
        tripBetween('2027-03-31 15:00', '2027-03-31 22:00', ['name' => 'De van', 'vehicle_id' => van()->id]);

        $names = listedTripNames(get('/trips?vehicle_type=van'));

        expect($names)->toBe(['De van']);
    });
});

describe('filtering by departure date', function () {
    beforeEach(function () {
        signIn();

        tripBetween('2027-03-29 10:00', '2027-03-29 18:00', ['name' => 'Dia 29']);
        // Sai às 22:00 em São Paulo, mas em UTC já é dia 31
        tripBetween('2027-03-30 22:00', '2027-03-31 06:00', ['name' => 'Noite do dia 30']);
        tripBetween('2027-03-31 10:00', '2027-03-31 18:00', ['name' => 'Dia 31']);
    });

    it('uses the days of São Paulo, from and until the chosen days', function (string $query, array $expectedTrips) {
        $names = listedTripNames(get("/trips?{$query}"));

        expect($names)->toBe($expectedTrips);
    })->with([
        'from a day' => ['departure_from=2027-03-30', ['Dia 31', 'Noite do dia 30']],
        'until a day' => ['departure_until=2027-03-30', ['Noite do dia 30', 'Dia 29']],
        'between two days' => ['departure_from=2027-03-30&departure_until=2027-03-30', ['Noite do dia 30']],
    ]);
});

describe('combining the search with the filters', function () {
    it('applies the search and the vehicle type together', function () {
        signIn();
        $van = van();
        tripBetween('2027-03-30 15:00', '2027-03-30 22:00', ['name' => 'Pelotas de ônibus', 'origin' => 'Pelotas', 'vehicle_id' => bus()->id]);
        tripBetween('2027-03-31 15:00', '2027-03-31 22:00', ['name' => 'Pelotas de van', 'origin' => 'Pelotas', 'vehicle_id' => $van->id]);
        tripBetween('2027-04-01 15:00', '2027-04-01 22:00', ['name' => 'Canela de van', 'origin' => 'Canela', 'vehicle_id' => $van->id]);

        $names = listedTripNames(get('/trips?search=pelotas&vehicle_type=van'));

        expect($names)->toBe(['Pelotas de van']);
    });
});
