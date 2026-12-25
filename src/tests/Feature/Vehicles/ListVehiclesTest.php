<?php

use App\Models\Vehicle;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

describe('vehicles page', function () {
    it('sends guests to the login page', function () {
        get('/vehicles')->assertRedirect('/login');
    });

    it('sends users on the temporary password to the first-access page', function () {
        signInWithTemporaryPassword();

        get('/vehicles')->assertRedirect('/first-access');
    });

    it('lists the main data of every vehicle', function () {
        signIn();
        Vehicle::factory()->create([
            'prefix' => '202',
            'plate' => 'IVS2622',
            'model' => 'MarcoPolo',
            'chassis' => 'Scania',
            'type' => 'bus',
            'capacity' => 45,
            'year' => 2006,
        ]);

        get('/vehicles')
            ->assertOk()
            ->assertSeeInOrder(['202', 'IVS-2622', 'MarcoPolo', 'Scania', 'Ônibus Rodoviário', '45', '2006']);
    });

    it('shows the confirmation message of the last action', function () {
        signIn();

        post('/vehicles', vehicleFormData());

        get('/vehicles')->assertOk()->assertSee('Veículo criado.');
    });
});

describe('searching', function () {
    it('finds vehicles by part of the prefix, name, plate or model, ignoring uppercase and lowercase', function (string $term) {
        signIn();
        Vehicle::factory()->create([
            'prefix' => 'A101',
            'name' => 'Ônibus Alfa',
            'plate' => 'AAA1A11',
            'model' => 'Paradiso',
        ]);
        Vehicle::factory()->create([
            'prefix' => 'B202',
            'name' => 'Van Beta',
            'plate' => 'BBB2B22',
            'model' => 'Sprinter',
        ]);

        get("/vehicles?search={$term}")
            ->assertOk()
            ->assertSee('Paradiso')
            ->assertDontSee('Sprinter');
    })->with([
        'prefix' => 'a10',
        'name' => 'ALFA',
        'plate' => 'aaa1a',
        'model' => 'PARADI',
    ]);
});

describe('filtering', function () {
    beforeEach(function () {
        signIn();
        Vehicle::factory()->create(['model' => 'Paradiso', 'type' => 'bus', 'seat_type' => 'executive']);
        Vehicle::factory()->create(['model' => 'Viale', 'type' => 'bus', 'seat_type' => 'semi_sleeper']);
        Vehicle::factory()->create(['model' => 'Sprinter', 'type' => 'van', 'seat_type' => 'executive']);
        Vehicle::factory()->create(['model' => 'Master', 'type' => 'van', 'seat_type' => 'semi_sleeper']);
    });

    it('shows only vehicles of the chosen type', function () {
        get('/vehicles?type=van')
            ->assertOk()
            ->assertSee('Sprinter')
            ->assertSee('Master')
            ->assertDontSee('Paradiso')
            ->assertDontSee('Viale');
    });

    it('shows only vehicles with the chosen seat type', function () {
        get('/vehicles?seat_type=executive')
            ->assertOk()
            ->assertSee('Paradiso')
            ->assertSee('Sprinter')
            ->assertDontSee('Viale')
            ->assertDontSee('Master');
    });

    it('combines type and seat type', function () {
        get('/vehicles?type=van&seat_type=executive')
            ->assertOk()
            ->assertSee('Sprinter')
            ->assertDontSee('Paradiso')
            ->assertDontSee('Viale')
            ->assertDontSee('Master');
    });

    it('combines the search with the filters', function () {
        Vehicle::factory()->create(['prefix' => 'BUS-MP', 'model' => 'MarcoPolo', 'type' => 'bus']);
        Vehicle::factory()->create(['prefix' => 'VAN-MP', 'model' => 'MarcoPolo', 'type' => 'van']);

        get('/vehicles?search=marco&type=van')
            ->assertOk()
            ->assertSee('VAN-MP')
            ->assertDontSee('BUS-MP')
            ->assertDontSee('Sprinter');
    });
});
