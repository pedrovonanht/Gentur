<?php

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

describe('new trip page', function () {
    it('sends guests to the login page', function () {
        get('/trips/create')->assertRedirect('/login');
    });

    it('has the fields of the design and no status', function () {
        signIn();
        bus();
        licensedDriver();

        get('/trips/create')
            ->assertOk()
            ->assertSee('Nome da viagem')
            ->assertSee('Data de saída')
            ->assertSee('Horário de saída')
            ->assertSee('Data de chegada')
            ->assertSee('Previsão de chegada')
            ->assertSee('Origem')
            ->assertSee('Destino')
            ->assertSee('Regra')
            ->assertSee('Turismo')
            ->assertSee('Faculdade')
            ->assertSee('Veículo')
            ->assertSee('202 - Ônibus Trucado 125')
            ->assertSee('Motorista')
            ->assertSee('Carlos Roberto')
            ->assertSee('Valor da passagem avulsa')
            ->assertSee('Finalizar cadastro')
            ->assertDontSee('Status');
    });
});

describe('creating a trip', function () {
    it('saves the trip with the automatic status and goes back to the trips page', function () {
        signIn();
        $vehicle = bus();
        $driver = licensedDriver();

        post('/trips', tripFormData($vehicle, $driver))
            ->assertRedirect('/trips')
            ->assertSessionHas('success', 'Viagem criada.');

        assertDatabaseHas('trips', [
            'name' => 'ChocoFest',
            'origin' => 'Pelotas',
            'destination' => 'Gramado',
            'category' => 'tourism',
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'ticket_price' => 40,
            'status' => null,
        ]);
    });

    it('reads the typed times as São Paulo time and saves them in UTC', function () {
        signIn();

        post('/trips', tripFormData(bus(), licensedDriver(), [
            'departure_date' => '2027-03-30',
            'departure_time' => '15:00',
            'arrival_date' => '2027-03-30',
            'arrival_time' => '22:00',
        ]));

        assertDatabaseHas('trips', [
            'name' => 'ChocoFest',
            'departure_at' => '2027-03-30 18:00:00+00',
            'arrival_at' => '2027-03-31 01:00:00+00',
        ]);
    });

    it('does not need the ticket price', function () {
        signIn();

        post('/trips', tripFormData(bus(), licensedDriver(), ['ticket_price' => '']))
            ->assertSessionDoesntHaveErrors();

        assertDatabaseHas('trips', ['name' => 'ChocoFest', 'ticket_price' => null]);
    });

    it('accepts an arrival on the next day', function () {
        signIn();

        post('/trips', tripFormData(bus(), licensedDriver(), ['arrival_date' => '2027-03-31', 'arrival_time' => '06:00']))
            ->assertSessionDoesntHaveErrors();

        assertDatabaseCount('trips', 1);
    });
});

describe('refusing invalid data', function () {
    it('requires every field except the ticket price', function () {
        signIn();

        post('/trips', tripFormData(bus(), licensedDriver(), [
            'name' => '',
            'departure_date' => '',
            'departure_time' => '',
            'arrival_date' => '',
            'arrival_time' => '',
            'origin' => '',
            'destination' => '',
            'category' => '',
            'vehicle_id' => '',
            'driver_id' => '',
        ]))->assertSessionHasErrors([
            'name' => 'Informe o nome da viagem.',
            'departure_date' => 'Informe a data de saída.',
            'departure_time' => 'Informe o horário de saída.',
            'arrival_date' => 'Informe a data de chegada.',
            'arrival_time' => 'Informe a previsão de chegada.',
            'origin' => 'Informe a origem.',
            'destination' => 'Informe o destino.',
            'category' => 'Escolha a regra.',
            'vehicle_id' => 'Escolha o veículo.',
            'driver_id' => 'Escolha o motorista.',
        ]);

        assertDatabaseCount('trips', 0);
    });

    it('refuses an arrival that is not after the departure', function (string $arrivalTime) {
        signIn();

        post('/trips', tripFormData(bus(), licensedDriver(), ['departure_time' => '15:00', 'arrival_time' => $arrivalTime]))
            ->assertSessionHasErrors(['arrival_date' => 'A chegada deve ser depois da saída.']);

        assertDatabaseCount('trips', 0);
    })->with([
        'at the same moment' => '15:00',
        'earlier on the same day' => '14:00',
    ]);

    it('refuses a rule, a vehicle and a driver outside the lists', function () {
        signIn();

        post('/trips', tripFormData(bus(), licensedDriver(), [
            'category' => 'cruise',
            'vehicle_id' => '999999',
            'driver_id' => '999999',
        ]))->assertSessionHasErrors([
            'category' => 'Escolha uma regra da lista.',
            'vehicle_id' => 'Escolha um veículo da lista.',
            'driver_id' => 'Escolha um motorista da lista.',
        ]);

        assertDatabaseCount('trips', 0);
    });

    it('refuses a ticket price that is not a positive amount', function (string $ticketPrice) {
        signIn();

        post('/trips', tripFormData(bus(), licensedDriver(), ['ticket_price' => $ticketPrice]))
            ->assertSessionHasErrors(['ticket_price' => 'Informe um valor de passagem válido.']);

        assertDatabaseCount('trips', 0);
    })->with([
        'letters' => 'abc',
        'negative' => '-5,00',
    ]);
});

describe('ticket price in the Brazilian format', function () {
    it('reads the dot as the thousands separator, with or without cents', function (string $typedPrice, float $savedPrice) {
        signIn();

        post('/trips', tripFormData(bus(), licensedDriver(), ['ticket_price' => $typedPrice]))
            ->assertSessionDoesntHaveErrors();

        assertDatabaseHas('trips', ['name' => 'ChocoFest', 'ticket_price' => $savedPrice]);
    })->with([
        'thousands only' => ['1.500', 1500.00],
        'thousands with cents' => ['1.500,50', 1500.50],
        'millions' => ['1.234.567', 1234567.00],
        'with the currency symbol' => ['R$ 1.500', 1500.00],
        'no separator' => ['1500', 1500.00],
    ]);
});
