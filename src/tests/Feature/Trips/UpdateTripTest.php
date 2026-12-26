<?php

use App\Models\Driver;
use App\Models\Trip;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\get;
use function Pest\Laravel\put;

describe('edit trip page', function () {
    it('sends guests to the login page', function () {
        $trip = tripBetween('2027-03-30 15:00', '2027-03-30 22:00');

        get("/trips/{$trip->id}/edit")->assertRedirect('/login');
    });

    it('shows the saved data of the trip in São Paulo time', function () {
        signIn();
        $trip = Trip::factory()->create([
            'name' => 'ChocoFest',
            'origin' => 'Pelotas',
            'destination' => 'Gramado',
            'ticket_price' => 40,
            // 15:00 e 22:00 de 30/03 em São Paulo
            'departure_at' => '2027-03-30 18:00:00+00',
            'arrival_at' => '2027-03-31 01:00:00+00',
        ]);

        get("/trips/{$trip->id}/edit")
            ->assertOk()
            ->assertSee('ChocoFest')
            ->assertSee('Pelotas')
            ->assertSee('Gramado')
            ->assertSee('40,00')
            ->assertSee('2027-03-30')
            ->assertSee('15:00')
            ->assertSee('22:00')
            ->assertDontSee('18:00');
    });

    it('shows the number of passengers and the registration number only to read', function () {
        signIn();
        $vehicle = bus(capacity: 37);
        $driver = Driver::factory()->create(['registration_number' => '12548793']);
        $trip = tripBetween('2027-03-30 15:00', '2027-03-30 22:00', ['vehicle_id' => $vehicle->id, 'driver_id' => $driver->id]);

        get("/trips/{$trip->id}/edit")
            ->assertOk()
            ->assertSee('Número de passageiros')
            ->assertSee('37')
            ->assertSee('Matrícula')
            ->assertSee('12548793');
    });

    it('has the status select and the buttons of the design', function () {
        signIn();
        $trip = tripBetween('2027-03-30 15:00', '2027-03-30 22:00');

        get("/trips/{$trip->id}/edit")
            ->assertOk()
            ->assertSeeInOrder(['Status', 'Automático', 'Agendada', 'Em andamento', 'Concluída', 'Cancelada'])
            ->assertSee('Salvar alterações')
            ->assertSee('Voltar');
    });
});

describe('updating a trip', function () {
    it('saves the new data and goes back to the trips page', function () {
        signIn();
        $vehicle = bus();
        $driver = licensedDriver();
        $trip = tripBetween('2027-03-30 15:00', '2027-03-30 22:00', ['vehicle_id' => $vehicle->id, 'driver_id' => $driver->id]);

        put("/trips/{$trip->id}", tripFormData($vehicle, $driver, ['name' => 'Beto Carrero', 'category' => 'college', 'ticket_price' => '55,50']))
            ->assertRedirect('/trips')
            ->assertSessionHas('success', 'Viagem atualizada.');

        assertDatabaseHas('trips', [
            'id' => $trip->id,
            'name' => 'Beto Carrero',
            'category' => 'college',
            'ticket_price' => 55.50,
        ]);
    });

    it('reads the typed times as São Paulo time and saves them in UTC', function () {
        signIn();
        $vehicle = bus();
        $driver = licensedDriver();
        $trip = tripBetween('2027-03-30 15:00', '2027-03-30 22:00', ['vehicle_id' => $vehicle->id, 'driver_id' => $driver->id]);

        put("/trips/{$trip->id}", tripFormData($vehicle, $driver, [
            'departure_date' => '2027-04-01',
            'departure_time' => '08:00',
            'arrival_date' => '2027-04-01',
            'arrival_time' => '12:30',
        ]));

        assertDatabaseHas('trips', [
            'id' => $trip->id,
            'departure_at' => '2027-04-01 11:00:00+00',
            'arrival_at' => '2027-04-01 15:30:00+00',
        ]);
    });

    it('saves the status chosen by hand', function () {
        signIn();
        $vehicle = bus();
        $driver = licensedDriver();
        $trip = tripBetween('2027-03-30 15:00', '2027-03-30 22:00', ['vehicle_id' => $vehicle->id, 'driver_id' => $driver->id, 'status' => null]);

        put("/trips/{$trip->id}", tripFormData($vehicle, $driver, ['status' => 'cancelled']))
            ->assertSessionDoesntHaveErrors();

        assertDatabaseHas('trips', ['id' => $trip->id, 'status' => 'cancelled']);
    });

    it('goes back to the automatic status when the status comes empty', function () {
        signIn();
        $vehicle = bus();
        $driver = licensedDriver();
        $trip = tripBetween('2027-03-30 15:00', '2027-03-30 22:00', ['vehicle_id' => $vehicle->id, 'driver_id' => $driver->id, 'status' => 'cancelled']);

        put("/trips/{$trip->id}", tripFormData($vehicle, $driver, ['status' => '']))
            ->assertSessionDoesntHaveErrors();

        assertDatabaseHas('trips', ['id' => $trip->id, 'status' => null]);
    });
});

describe('refusing invalid data when editing', function () {
    it('refuses a status outside the list', function () {
        signIn();
        $vehicle = bus();
        $driver = licensedDriver();
        $trip = tripBetween('2027-03-30 15:00', '2027-03-30 22:00', ['vehicle_id' => $vehicle->id, 'driver_id' => $driver->id, 'status' => null]);

        put("/trips/{$trip->id}", tripFormData($vehicle, $driver, ['status' => 'lost']))
            ->assertSessionHasErrors(['status' => 'Escolha um status da lista.']);

        assertDatabaseHas('trips', ['id' => $trip->id, 'status' => null]);
    });

    it('validates the same fields as the creation', function () {
        signIn();
        $vehicle = bus();
        $driver = licensedDriver();
        $trip = tripBetween('2027-03-30 15:00', '2027-03-30 22:00', ['vehicle_id' => $vehicle->id, 'driver_id' => $driver->id, 'name' => 'Nome antigo']);

        put("/trips/{$trip->id}", tripFormData($vehicle, $driver, ['name' => '']))
            ->assertSessionHasErrors(['name' => 'Informe o nome da viagem.']);

        assertDatabaseHas('trips', ['id' => $trip->id, 'name' => 'Nome antigo']);
    });
});
