<?php

use App\Models\Driver;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\from;
use function Pest\Laravel\get;

/*
 * O painel lateral dos motoristas tem três modos, como no design:
 * create (formulário "Finalizar cadastro"), details (só leitura, com "Atualizar foto") e
 * edit (o mesmo formulário, preenchido, aberto pelo lápis dos detalhes).
 * Os formulários de edição e de detalhes levam o id do motorista no campo oculto "driver_id";
 * o de detalhes também leva panel = details.
 */
describe('side panel of the drivers page', function () {
    beforeEach(function () {
        Storage::fake('public');
    });

    it('starts closed and in create mode', function () {
        signIn();

        get('/drivers')->assertViewHas('panelState', function (array $panel) {
            return $panel['open'] === false
                && $panel['mode'] === 'create'
                && $panel['item'] === null
                && $panel['values'] === []
                && $panel['createUrl'] === route('drivers.store');
        });
    });

    it('reopens in create mode with what was typed when creating fails', function () {
        signIn();

        from('/drivers')
            ->post('/drivers', driverFormData(['name' => 'Novo Motorista', 'cpf' => '']))
            ->assertSessionHasErrors(['cpf' => 'Informe o CPF.']);

        get('/drivers')->assertViewHas('panelState', function (array $panel) {
            return $panel['open'] === true
                && $panel['mode'] === 'create'
                && $panel['item'] === null
                && $panel['values']['name'] === 'Novo Motorista';
        });
    });

    it('reopens in edit mode, for the saved driver, when editing fails', function () {
        signIn();
        $photoPath = storedDriverPhoto();
        $driver = Driver::factory()->create(['name' => 'Maria Souza', 'photo_path' => $photoPath]);

        from('/drivers')
            ->put("/drivers/{$driver->id}", driverFormData(['driver_id' => (string) $driver->id, 'name' => 'Maria Editada', 'email' => '']))
            ->assertSessionHasErrors(['email' => 'Informe o e-mail.']);

        get('/drivers')->assertViewHas('panelState', function (array $panel) use ($driver, $photoPath) {
            return $panel['open'] === true
                && $panel['mode'] === 'edit'
                && $panel['item']['id'] === $driver->id
                && $panel['item']['label'] === 'Maria Souza'
                && $panel['item']['updateUrl'] === route('drivers.update', $driver)
                && $panel['item']['deleteUrl'] === route('drivers.destroy', $driver)
                && $panel['item']['photoUpdateUrl'] === route('drivers.photo.update', $driver)
                && $panel['item']['photoUrl'] === Storage::disk('public')->url($photoPath)
                && $panel['values']['name'] === 'Maria Editada';
        });
    });

    it('reopens in details mode, for the saved driver, when the new photo is refused', function () {
        signIn();
        $driver = Driver::factory()->create(['name' => 'Maria Souza']);

        from('/drivers')
            ->patch("/drivers/{$driver->id}/photo", [
                'driver_id' => (string) $driver->id,
                'panel' => 'details',
                'photo' => fakeDriverPhoto(3072),
            ])
            ->assertSessionHasErrors(['photo' => 'A foto deve ter no máximo 2 MB.']);

        get('/drivers')->assertViewHas('panelState', function (array $panel) use ($driver) {
            return $panel['open'] === true
                && $panel['mode'] === 'details'
                && $panel['item']['id'] === $driver->id
                && $panel['item']['label'] === 'Maria Souza'
                && $panel['item']['photoUpdateUrl'] === route('drivers.photo.update', $driver);
        });
    });

    it('reopens in create mode when the driver being edited no longer exists', function () {
        signIn();
        $driver = Driver::factory()->create();

        from('/drivers')
            ->put("/drivers/{$driver->id}", driverFormData(['driver_id' => (string) $driver->id, 'email' => '']));
        $driver->delete();

        get('/drivers')->assertViewHas('panelState', function (array $panel) {
            return $panel['open'] === true
                && $panel['mode'] === 'create'
                && $panel['item'] === null;
        });
    });
});

/*
 * Os avisos do sino abrem o motorista pela URL: /drivers?driver={id} abre o painel já na edição.
 */
describe('side panel opened by the URL', function () {
    it('opens in edit mode for the driver given in the URL', function () {
        signIn();
        $driver = Driver::factory()->create(['name' => 'Maria Souza', 'license_expires_at' => '2027-01-20']);

        get("/drivers?driver={$driver->id}")->assertViewHas('panelState', function (array $panel) use ($driver) {
            return $panel['open'] === true
                && $panel['mode'] === 'edit'
                && $panel['item']['id'] === $driver->id
                && $panel['item']['label'] === 'Maria Souza'
                && $panel['values']['name'] === 'Maria Souza'
                && $panel['values']['license_expires_at'] === '2027-01-20';
        });
    });

    it('stays closed when the driver given in the URL does not exist', function () {
        signIn();

        get('/drivers?driver=999')->assertViewHas('panelState', function (array $panel) {
            return $panel['open'] === false
                && $panel['mode'] === 'create'
                && $panel['item'] === null;
        });
    });
});
