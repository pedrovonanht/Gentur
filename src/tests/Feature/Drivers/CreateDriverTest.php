<?php

use App\Models\Driver;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

describe('new driver form', function () {
    it('is on the drivers page', function () {
        signIn();

        get('/drivers')
            ->assertOk()
            ->assertSee('Dados pessoais')
            ->assertSee('Nome completo')
            ->assertSee('Data de nascimento')
            ->assertSee('Matrícula')
            ->assertSee('CPF')
            ->assertSee('RG')
            ->assertSee('Endereço')
            ->assertSee('CEP')
            ->assertSee('Logradouro')
            ->assertSee('Número')
            ->assertSee('Cidade')
            ->assertSee('Estado')
            ->assertSee('Contato')
            ->assertSee('Email')
            ->assertSee('Telefone')
            ->assertSee('CNH')
            ->assertSee('Categoria')
            ->assertSee('Número da CNH')
            ->assertSee('Validade')
            ->assertSee('Foto de perfil')
            ->assertSee('Escolher foto')
            ->assertSee('Finalizar cadastro');
    });
});

describe('creating a driver', function () {
    beforeEach(function () {
        Storage::fake('public');
    });

    it('saves the driver and goes back to the drivers page', function () {
        signIn();

        post('/drivers', driverFormData(['name' => 'Amanda Siqueira', 'registration_number' => '654321']))
            ->assertRedirect('/drivers')
            ->assertSessionHas('success', 'Motorista criado.');

        assertDatabaseHas('drivers', [
            'name' => 'Amanda Siqueira',
            'registration_number' => '654321',
            'license_category' => 'D',
            'license_number' => '12345678901',
            'license_expires_at' => '2030-12-31',
        ]);
    });

    it('saves the CPF, the ZIP code and the phone only with numbers', function () {
        signIn();

        post('/drivers', driverFormData([
            'cpf' => '529.982.247-25',
            'zip_code' => '96010-000',
            'phone' => '(53) 99999-8888',
        ]));

        assertDatabaseHas('drivers', ['cpf' => '52998224725', 'zip_code' => '96010000', 'phone' => '53999998888']);
    });

    it('saves the profile photo on the public disk', function () {
        signIn();

        post('/drivers', driverFormData(['photo' => fakeDriverPhoto()]));

        $driver = Driver::where('cpf', '52998224725')->firstOrFail();
        expect($driver->photo_path)->not->toBeNull();
        Storage::disk('public')->assertExists((string) $driver->photo_path);
    });

    it('does not need a photo', function () {
        signIn();

        post('/drivers', driverFormData())->assertSessionDoesntHaveErrors();

        assertDatabaseHas('drivers', ['cpf' => '52998224725', 'photo_path' => null]);
    });

    it('forgets the license data when the driver has no license', function () {
        signIn();

        post('/drivers', driverFormData(['has_license' => '0']));

        assertDatabaseHas('drivers', [
            'cpf' => '52998224725',
            'license_category' => null,
            'license_number' => null,
            'license_expires_at' => null,
        ]);
    });

    it('accepts an expired license', function () {
        signIn();

        post('/drivers', driverFormData(['license_expires_at' => '2020-01-31']))
            ->assertSessionDoesntHaveErrors();

        assertDatabaseCount('drivers', 1);
    });

    it('accepts a driver who turns 18 today', function () {
        signIn();
        $eighteenToday = now()->subYears(18)->toDateString();

        post('/drivers', driverFormData(['birth_date' => $eighteenToday]))
            ->assertSessionDoesntHaveErrors();

        assertDatabaseCount('drivers', 1);
    });
});

describe('refusing invalid data', function () {
    beforeEach(function () {
        Storage::fake('public');
    });

    it('requires every field except the photo and, without a license, the license data', function () {
        signIn();

        post('/drivers', driverFormData([
            'name' => '',
            'birth_date' => '',
            'registration_number' => '',
            'cpf' => '',
            'rg' => '',
            'zip_code' => '',
            'street' => '',
            'number' => '',
            'city' => '',
            'state' => '',
            'email' => '',
            'phone' => '',
            'has_license' => '0',
            'license_category' => '',
            'license_number' => '',
            'license_expires_at' => '',
        ]))->assertSessionHasErrors([
            'name' => 'Informe o nome completo.',
            'birth_date' => 'Informe a data de nascimento.',
            'registration_number' => 'Informe a matrícula.',
            'cpf' => 'Informe o CPF.',
            'rg' => 'Informe o RG.',
            'zip_code' => 'Informe o CEP.',
            'street' => 'Informe o logradouro.',
            'number' => 'Informe o número.',
            'city' => 'Informe a cidade.',
            'state' => 'Escolha o estado.',
            'email' => 'Informe o e-mail.',
            'phone' => 'Informe o telefone.',
        ]);

        assertDatabaseCount('drivers', 0);
    });

    it('requires the license data when the driver has a license', function () {
        signIn();

        post('/drivers', driverFormData([
            'has_license' => '1',
            'license_category' => '',
            'license_number' => '',
            'license_expires_at' => '',
        ]))->assertSessionHasErrors([
            'license_category' => 'Escolha a categoria da CNH.',
            'license_number' => 'Informe o número da CNH.',
            'license_expires_at' => 'Informe a validade da CNH.',
        ]);

        assertDatabaseCount('drivers', 0);
    });

    it('refuses a CPF that does not exist', function (string $cpf) {
        signIn();

        post('/drivers', driverFormData(['cpf' => $cpf]))
            ->assertSessionHasErrors(['cpf' => 'Informe um CPF válido.']);

        assertDatabaseCount('drivers', 0);
    })->with([
        'wrong check digit' => '529.982.247-26',
        'repeated digits' => '111.111.111-11',
        'too short' => '5299822',
    ]);

    it('refuses a CPF already in use, with or without the mask', function (string $cpf) {
        signIn();
        Driver::factory()->create(['cpf' => '52998224725']);

        post('/drivers', driverFormData(['cpf' => $cpf]))
            ->assertSessionHasErrors(['cpf' => 'Este CPF já está em uso.']);

        assertDatabaseCount('drivers', 1);
    })->with([
        'with the mask' => '529.982.247-25',
        'without the mask' => '52998224725',
    ]);

    it('refuses a registration number already in use', function () {
        signIn();
        Driver::factory()->create(['registration_number' => '123456']);

        post('/drivers', driverFormData(['registration_number' => '123456']))
            ->assertSessionHasErrors(['registration_number' => 'Esta matrícula já está em uso.']);

        assertDatabaseCount('drivers', 1);
    });

    it('refuses a license number already in use', function () {
        signIn();
        Driver::factory()->create(['license_number' => '12345678901']);

        post('/drivers', driverFormData(['license_number' => '12345678901']))
            ->assertSessionHasErrors(['license_number' => 'Este número de CNH já está em uso.']);

        assertDatabaseCount('drivers', 1);
    });

    it('refuses a driver under 18', function () {
        signIn();
        $turns18Tomorrow = now()->subYears(18)->addDay()->toDateString();

        post('/drivers', driverFormData(['birth_date' => $turns18Tomorrow]))
            ->assertSessionHasErrors(['birth_date' => 'O motorista deve ter pelo menos 18 anos.']);

        assertDatabaseCount('drivers', 0);
    });

    it('refuses a state or a license category outside the lists', function () {
        signIn();

        post('/drivers', driverFormData(['state' => 'XX', 'license_category' => 'Z']))
            ->assertSessionHasErrors([
                'state' => 'Escolha um estado da lista.',
                'license_category' => 'Escolha uma categoria da lista.',
            ]);
    });

    it('refuses a ZIP code, a phone and a license number in the wrong format', function () {
        signIn();

        post('/drivers', driverFormData(['zip_code' => '9601', 'phone' => '1234', 'license_number' => '123']))
            ->assertSessionHasErrors([
                'zip_code' => 'Informe um CEP válido, com 8 números.',
                'phone' => 'Informe um telefone válido, com DDD.',
                'license_number' => 'O número da CNH deve ter 11 números.',
            ]);
    });

    it('refuses a photo that is not an image', function () {
        signIn();
        $document = UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf');

        post('/drivers', driverFormData(['photo' => $document]))
            ->assertSessionHasErrors(['photo' => 'A foto deve ser uma imagem JPG, PNG ou WEBP.']);

        assertDatabaseCount('drivers', 0);
    });

    it('refuses a photo over 2 MB', function () {
        signIn();
        $threeMegabytes = fakeDriverPhoto(3072);

        post('/drivers', driverFormData(['photo' => $threeMegabytes]))
            ->assertSessionHasErrors(['photo' => 'A foto deve ter no máximo 2 MB.']);

        assertDatabaseCount('drivers', 0);
    });
});
