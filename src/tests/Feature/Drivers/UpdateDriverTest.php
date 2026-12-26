<?php

use App\Models\Driver;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\put;

describe('updating a driver', function () {
    it('saves the new data, including the license, and goes back to the drivers page', function () {
        signIn();
        $driver = Driver::factory()->create();

        put("/drivers/{$driver->id}", driverFormData([
            'name' => 'Nome Novo',
            'city' => 'Rio Grande',
            'license_category' => 'E',
            'license_number' => '99999999999',
            'license_expires_at' => '2031-06-30',
        ]))
            ->assertRedirect('/drivers')
            ->assertSessionHas('success', 'Motorista atualizado.');

        assertDatabaseHas('drivers', [
            'id' => $driver->id,
            'name' => 'Nome Novo',
            'city' => 'Rio Grande',
            'license_category' => 'E',
            'license_number' => '99999999999',
            'license_expires_at' => '2031-06-30',
        ]);
    });

    it('accepts the CPF, the registration number and the license number the driver already has', function () {
        signIn();
        $driver = Driver::factory()->create([
            'cpf' => '52998224725',
            'registration_number' => '123456',
            'license_number' => '12345678901',
        ]);

        put("/drivers/{$driver->id}", driverFormData(['name' => 'Nome Novo']))
            ->assertSessionDoesntHaveErrors();

        assertDatabaseHas('drivers', ['id' => $driver->id, 'name' => 'Nome Novo']);
    });

    it('refuses a CPF used by another driver', function () {
        signIn();
        Driver::factory()->create(['cpf' => '52998224725']);
        $driver = Driver::factory()->create(['cpf' => '11144477735']);

        put("/drivers/{$driver->id}", driverFormData(['cpf' => '529.982.247-25']))
            ->assertSessionHasErrors(['cpf' => 'Este CPF já está em uso.']);

        expect($driver->refresh()->cpf)->toBe('11144477735');
    });

    it('refuses a license number used by another driver', function () {
        signIn();
        Driver::factory()->create(['license_number' => '12345678901']);
        $driver = Driver::factory()->create(['license_number' => '10987654321']);

        put("/drivers/{$driver->id}", driverFormData(['license_number' => '12345678901']))
            ->assertSessionHasErrors(['license_number' => 'Este número de CNH já está em uso.']);

        expect($driver->refresh()->license_number)->toBe('10987654321');
    });

    it('forgets the license data when the driver no longer has a license', function () {
        signIn();
        $driver = Driver::factory()->create();

        put("/drivers/{$driver->id}", driverFormData(['has_license' => '0']))
            ->assertRedirect('/drivers');

        $driver->refresh();
        expect($driver->license_category)->toBeNull()
            ->and($driver->license_number)->toBeNull()
            ->and($driver->license_expires_at)->toBeNull();
    });
});

describe('the photo of an updated driver', function () {
    beforeEach(function () {
        Storage::fake('public');
    });

    it('stays the same when no new photo is sent', function () {
        signIn();
        $photoPath = storedDriverPhoto();
        $driver = Driver::factory()->create(['photo_path' => $photoPath]);

        put("/drivers/{$driver->id}", driverFormData(['name' => 'Nome Novo']));

        expect($driver->refresh()->photo_path)->toBe($photoPath);
        Storage::disk('public')->assertExists($photoPath);
    });

    it('is replaced when a new photo is sent, and the old file is deleted', function () {
        signIn();
        $oldPhotoPath = storedDriverPhoto();
        $driver = Driver::factory()->create(['photo_path' => $oldPhotoPath]);

        put("/drivers/{$driver->id}", driverFormData(['photo' => fakeDriverPhoto()]));

        $newPhotoPath = (string) $driver->refresh()->photo_path;
        expect($newPhotoPath)->not->toBe($oldPhotoPath);
        Storage::disk('public')->assertExists($newPhotoPath);
        Storage::disk('public')->assertMissing($oldPhotoPath);
    });
});
