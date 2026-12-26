<?php

use App\Models\Vehicle;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

describe('new vehicle form', function () {
    it('is on the vehicles page', function () {
        signIn();

        get('/vehicles')
            ->assertOk()
            ->assertSee('Prefixo')
            ->assertSee('Nome de identificação')
            ->assertSee('Placa')
            ->assertSee('Modelo')
            ->assertSee('Chassi')
            ->assertSee('Capacidade')
            ->assertSee('Tipo de veículo')
            ->assertSee('Bancada')
            ->assertSee('Ano')
            ->assertSee('Comodidades')
            ->assertSee('Ar Condicionado');
    });
});

describe('creating a vehicle', function () {
    it('saves the vehicle and goes back to the vehicles page', function () {
        signIn();

        post('/vehicles', vehicleFormData(['prefix' => '305', 'model' => 'Paradiso']))
            ->assertRedirect('/vehicles')
            ->assertSessionHas('success', 'Veículo criado.');

        assertDatabaseHas('vehicles', ['prefix' => '305', 'model' => 'Paradiso', 'type' => 'bus']);
    });

    it('saves the plate in uppercase and without the hyphen', function () {
        signIn();

        post('/vehicles', vehicleFormData(['plate' => 'ivs-2622']));

        assertDatabaseHas('vehicles', ['plate' => 'IVS2622']);
    });

    it('saves the chosen amenities', function () {
        signIn();

        post('/vehicles', vehicleFormData(['amenities' => ['internet', 'wc']]));

        $vehicle = Vehicle::where('plate', 'IVS2622')->firstOrFail();
        expect($vehicle->amenities)->toEqualCanonicalizing(['internet', 'wc']);
    });
});

describe('refusing invalid data', function () {
    it('requires every field except the amenities', function () {
        signIn();

        post('/vehicles', vehicleFormData([
            'prefix' => '',
            'name' => '',
            'plate' => '',
            'model' => '',
            'chassis' => '',
            'capacity' => '',
            'type' => '',
            'seat_type' => '',
            'year' => '',
            'amenities' => [],
        ]))->assertSessionHasErrors([
            'prefix' => 'Informe o prefixo.',
            'name' => 'Informe o nome de identificação.',
            'plate' => 'Informe a placa.',
            'model' => 'Informe o modelo.',
            'chassis' => 'Informe o chassi.',
            'capacity' => 'Informe a capacidade.',
            'type' => 'Escolha o tipo de veículo.',
            'seat_type' => 'Escolha a bancada.',
            'year' => 'Informe o ano.',
        ]);

        assertDatabaseCount('vehicles', 0);
    });

    it('refuses a plate outside the Brazilian formats', function () {
        signIn();

        post('/vehicles', vehicleFormData(['plate' => 'ABC-12']))
            ->assertSessionHasErrors(['plate' => 'Informe uma placa válida, como ABC-1234 ou ABC1D23.']);
    });

    it('refuses a plate already in use, ignoring uppercase, lowercase and the hyphen', function () {
        signIn();
        Vehicle::factory()->create(['plate' => 'IVS2622']);

        post('/vehicles', vehicleFormData(['plate' => 'ivs-2622']))
            ->assertSessionHasErrors(['plate' => 'Esta placa já está em uso.']);

        assertDatabaseCount('vehicles', 1);
    });

    it('refuses a prefix already in use', function () {
        signIn();
        Vehicle::factory()->create(['prefix' => '202']);

        post('/vehicles', vehicleFormData(['prefix' => '202']))
            ->assertSessionHasErrors(['prefix' => 'Este prefixo já está em uso.']);

        assertDatabaseCount('vehicles', 1);
    });

    it('refuses a type, seat type or amenity outside the lists', function () {
        signIn();

        post('/vehicles', vehicleFormData(['type' => 'spaceship', 'seat_type' => 'hammock', 'amenities' => ['sauna']]))
            ->assertSessionHasErrors([
                'type' => 'Escolha um tipo de veículo da lista.',
                'seat_type' => 'Escolha uma bancada da lista.',
                'amenities.0' => 'Escolha comodidades da lista.',
            ]);
    });

    it('refuses a capacity of zero', function () {
        signIn();

        post('/vehicles', vehicleFormData(['capacity' => '0']))
            ->assertSessionHasErrors(['capacity' => 'A capacidade deve ser um número inteiro maior que zero.']);
    });

    it('refuses a year out of range', function () {
        signIn();
        $lastValidYear = now()->year + 1;

        post('/vehicles', vehicleFormData(['year' => '1949']))
            ->assertSessionHasErrors(['year' => "Informe um ano entre 1950 e {$lastValidYear}."]);
    });
});
