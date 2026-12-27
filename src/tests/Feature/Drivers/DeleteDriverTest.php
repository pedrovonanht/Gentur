<?php

use App\Models\Driver;
use App\Models\Trip;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\assertModelMissing;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;

describe('deleting a driver', function () {
    beforeEach(function () {
        Storage::fake('public');
    });

    it('removes the driver and goes back to the drivers page', function () {
        signIn();
        $driver = Driver::factory()->create();

        delete("/drivers/{$driver->id}")
            ->assertRedirect('/drivers')
            ->assertSessionHas('success', 'Motorista deletado.');

        assertModelMissing($driver);
    });

    it('deletes the photo file together with the driver', function () {
        signIn();
        $photoPath = storedDriverPhoto();
        $driver = Driver::factory()->create(['photo_path' => $photoPath]);

        delete("/drivers/{$driver->id}");

        Storage::disk('public')->assertMissing($photoPath);
    });
});

describe('deleting a driver who has trips', function () {
    it('refuses, keeps the driver and the photo, and says why', function () {
        Storage::fake('public');
        signIn();
        $photoPath = storedDriverPhoto();
        $driver = Driver::factory()->create(['photo_path' => $photoPath]);
        Trip::factory()->for($driver)->create();

        delete("/drivers/{$driver->id}")
            ->assertRedirect('/drivers')
            ->assertSessionHas('error', 'Não é possível deletar: este motorista tem viagens cadastradas.');

        assertModelExists($driver);
        Storage::disk('public')->assertExists($photoPath);
    });

    it('shows the reason on the drivers page', function () {
        signIn();
        $driver = Driver::factory()->create();
        Trip::factory()->for($driver)->create();

        delete("/drivers/{$driver->id}");

        get('/drivers')->assertOk()->assertSee('Não é possível deletar: este motorista tem viagens cadastradas.');
    });
});
