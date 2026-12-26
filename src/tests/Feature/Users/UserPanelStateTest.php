<?php

use App\Models\User;

use function Pest\Laravel\from;
use function Pest\Laravel\get;

describe('side panel of the users page', function () {
    it('starts closed and in create mode', function () {
        signIn();

        get('/users')->assertViewHas('panelState', function (array $panel) {
            return $panel['open'] === false
                && $panel['item'] === null
                && $panel['values'] === []
                && $panel['createUrl'] === route('users.store');
        });
    });

    it('reopens in create mode with what was typed when creating fails', function () {
        signIn();

        from('/users')
            ->post('/users', userFormData(['name' => 'Novo Usuário', 'email' => '']))
            ->assertSessionHasErrors(['email' => 'Informe o e-mail.']);

        get('/users')->assertViewHas('panelState', function (array $panel) {
            return $panel['open'] === true
                && $panel['item'] === null
                && $panel['values']['name'] === 'Novo Usuário';
        });
    });

    it('reopens in edit mode, for the saved user, when editing fails', function () {
        signIn();
        $user = User::factory()->passwordChanged()->create(['name' => 'Maria Souza']);

        from('/users')
            ->put("/users/{$user->id}", userFormData(['user_id' => (string) $user->id, 'name' => 'Maria Editada', 'email' => '']))
            ->assertSessionHasErrors(['email' => 'Informe o e-mail.']);

        get('/users')
            ->assertOk()
            ->assertViewHas('panelState', function (array $panel) use ($user) {
                return $panel['open'] === true
                    && $panel['item']['id'] === $user->id
                    && $panel['item']['label'] === 'Maria Souza'
                    && $panel['item']['updateUrl'] === route('users.update', $user)
                    && $panel['values']['name'] === 'Maria Editada';
            });
    });
});
