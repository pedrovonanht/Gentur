<?php

use App\Models\Driver;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\patch;

describe('updating only the photo of a driver', function () {
    beforeEach(function () {
        Storage::fake('public');
    });

    it('saves the new photo, deletes the old file and goes back to the drivers page', function () {
        signIn();
        $oldPhotoPath = storedDriverPhoto();
        $driver = Driver::factory()->create(['photo_path' => $oldPhotoPath]);

        patch("/drivers/{$driver->id}/photo", ['photo' => fakeDriverPhoto()])
            ->assertRedirect('/drivers')
            ->assertSessionHas('success', 'Foto atualizada.');

        $newPhotoPath = (string) $driver->refresh()->photo_path;
        expect($newPhotoPath)->not->toBe($oldPhotoPath);
        Storage::disk('public')->assertExists($newPhotoPath);
        Storage::disk('public')->assertMissing($oldPhotoPath);
    });

    it('saves the first photo of a driver who had none', function () {
        signIn();
        $driver = Driver::factory()->create(['photo_path' => null]);

        patch("/drivers/{$driver->id}/photo", ['photo' => fakeDriverPhoto()]);

        $photoPath = (string) $driver->refresh()->photo_path;
        expect($photoPath)->not->toBe('');
        Storage::disk('public')->assertExists($photoPath);
    });

    it('requires a photo and keeps the current one', function () {
        signIn();
        $photoPath = storedDriverPhoto();
        $driver = Driver::factory()->create(['photo_path' => $photoPath]);

        patch("/drivers/{$driver->id}/photo", [])
            ->assertSessionHasErrors(['photo' => 'Escolha uma foto.']);

        expect($driver->refresh()->photo_path)->toBe($photoPath);
        Storage::disk('public')->assertExists($photoPath);
    });

    it('refuses a file that is not an image and keeps the current photo', function () {
        signIn();
        $photoPath = storedDriverPhoto();
        $driver = Driver::factory()->create(['photo_path' => $photoPath]);
        $document = UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf');

        patch("/drivers/{$driver->id}/photo", ['photo' => $document])
            ->assertSessionHasErrors(['photo' => 'A foto deve ser uma imagem JPG, PNG ou WEBP.']);

        expect($driver->refresh()->photo_path)->toBe($photoPath);
        Storage::disk('public')->assertExists($photoPath);
    });
});
