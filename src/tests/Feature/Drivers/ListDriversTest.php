<?php

use App\Models\Driver;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

describe('drivers page', function () {
    it('sends guests to the login page', function () {
        get('/drivers')->assertRedirect('/login');
    });

    it('sends users on the temporary password to the first-access page', function () {
        signInWithTemporaryPassword();

        get('/drivers')->assertRedirect('/first-access');
    });

    it('has the actions of the design', function () {
        signIn();

        get('/drivers')
            ->assertOk()
            ->assertSee('Adicionar motorista')
            ->assertSee('Pesquisar motorista')
            ->assertSee('Filtrar');
    });

    it('lists the name and email of every driver', function () {
        signIn();
        Driver::factory()->create(['name' => 'Carlos Roberto', 'email' => 'carlos.r@example.com']);
        Driver::factory()->create(['name' => 'Amanda Siqueira', 'email' => 'amanda.siq@example.com']);

        get('/drivers')
            ->assertOk()
            ->assertSeeInOrder(['Amanda Siqueira', 'amanda.siq@example.com'])
            ->assertSeeInOrder(['Carlos Roberto', 'carlos.r@example.com']);
    });

    it('shows the photo of the drivers who have one', function () {
        Storage::fake('public');
        signIn();
        Driver::factory()->create(['photo_path' => storedDriverPhoto('drivers/photos/carlos.jpg')]);

        get('/drivers')
            ->assertOk()
            ->assertSee(Storage::disk('public')->url('drivers/photos/carlos.jpg'));
    });

    it('shows the confirmation message of the last action', function () {
        Storage::fake('public');
        signIn();

        post('/drivers', driverFormData());

        get('/drivers')->assertOk()->assertSee('Motorista criado.');
    });
});

describe('searching', function () {
    it('finds drivers by part of the name, email, registration number or CPF, ignoring uppercase and lowercase', function (string $term) {
        signIn();
        Driver::factory()->create([
            'name' => 'Amanda Siqueira',
            'email' => 'amanda@example.com',
            'registration_number' => '1111111',
            'cpf' => '52998224725',
        ]);
        Driver::factory()->create([
            'name' => 'Bruno Lima',
            'email' => 'bruno@example.com',
            'registration_number' => '2222222',
            'cpf' => '11144477735',
        ]);

        get("/drivers?search={$term}")
            ->assertOk()
            ->assertSee('Amanda Siqueira')
            ->assertDontSee('Bruno Lima');
    })->with([
        'name' => 'SIQUEI',
        'email' => 'AMANDA@exa',
        'registration number' => '1111',
        'CPF' => '529982',
    ]);
});

describe('filtering by license', function () {
    beforeEach(function () {
        signIn();
        Driver::factory()->create(['name' => 'Ana Valida', 'license_category' => 'B']);
        Driver::factory()->create(['name' => 'Bruno Valido', 'license_category' => 'D']);
        Driver::factory()->withExpiredLicense()->create(['name' => 'Carla Vencida', 'license_category' => 'B']);
        Driver::factory()->withoutLicense()->create(['name' => 'Dora Sem']);
    });

    it('shows only drivers with the chosen license category', function () {
        get('/drivers?license_category=B')
            ->assertOk()
            ->assertSee('Ana Valida')
            ->assertSee('Carla Vencida')
            ->assertDontSee('Bruno Valido')
            ->assertDontSee('Dora Sem');
    });

    it('shows only drivers with a valid license', function () {
        get('/drivers?license_status=valid')
            ->assertOk()
            ->assertSee('Ana Valida')
            ->assertSee('Bruno Valido')
            ->assertDontSee('Carla Vencida')
            ->assertDontSee('Dora Sem');
    });

    it('shows only drivers with an expired license', function () {
        get('/drivers?license_status=expired')
            ->assertOk()
            ->assertSee('Carla Vencida')
            ->assertDontSee('Ana Valida')
            ->assertDontSee('Bruno Valido')
            ->assertDontSee('Dora Sem');
    });

    it('shows only drivers without a license', function () {
        get('/drivers?license_status=none')
            ->assertOk()
            ->assertSee('Dora Sem')
            ->assertDontSee('Ana Valida')
            ->assertDontSee('Bruno Valido')
            ->assertDontSee('Carla Vencida');
    });

    it('combines category and status', function () {
        get('/drivers?license_category=B&license_status=valid')
            ->assertOk()
            ->assertSee('Ana Valida')
            ->assertDontSee('Bruno Valido')
            ->assertDontSee('Carla Vencida')
            ->assertDontSee('Dora Sem');
    });

    it('combines the search with the filters', function () {
        get('/drivers?search=valid&license_category=B')
            ->assertOk()
            ->assertSee('Ana Valida')
            ->assertDontSee('Bruno Valido')
            ->assertDontSee('Carla Vencida')
            ->assertDontSee('Dora Sem');
    });
});
