<?php

use App\Models\Driver;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\assertModelMissing;
use function Pest\Laravel\delete;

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
