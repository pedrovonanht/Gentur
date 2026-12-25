<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\put;

describe('updating name and email', function () {
    it('saves the new data and goes back to the users page', function () {
        signIn();
        $user = User::factory()->passwordChanged()->create();

        put("/users/{$user->id}", userFormData([
            'name' => 'Maria Souza',
            'email' => 'maria@example.com',
            'password' => '',
        ]))->assertRedirect('/users')->assertSessionHas('success', 'Usuário atualizado.');

        assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Maria Souza', 'email' => 'maria@example.com']);
    });

    it('accepts the email the user already has', function () {
        signIn();
        $user = User::factory()->passwordChanged()->create(['email' => 'maria@example.com']);

        put("/users/{$user->id}", userFormData(['name' => 'Maria Souza', 'email' => 'maria@example.com', 'password' => '']))
            ->assertSessionDoesntHaveErrors();

        assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Maria Souza']);
    });

    it('refuses an email used by another user, ignoring uppercase and lowercase', function () {
        signIn();
        User::factory()->create(['email' => 'joao@gmail.com']);
        $user = User::factory()->passwordChanged()->create(['email' => 'maria@example.com']);

        put("/users/{$user->id}", userFormData(['email' => 'Joao@Gmail.com', 'password' => '']))
            ->assertSessionHasErrors(['email' => 'Este e-mail já está em uso.']);

        expect($user->refresh()->email)->toBe('maria@example.com');
    });
});

describe('updating the password', function () {
    it('keeps the current password when the field is left blank', function () {
        signIn();
        $user = User::factory()->passwordChanged()->create(['password' => 'current-password']);

        put("/users/{$user->id}", userFormData(['password' => '']))->assertRedirect('/users');

        $user->refresh();
        expect(Hash::check('current-password', $user->password))->toBeTrue();
        expect($user->must_change_password)->toBeFalse();
    });

    it('sets a new temporary password that the user must change on the next access', function () {
        signIn();
        $user = User::factory()->passwordChanged()->create(['password' => 'current-password']);

        put("/users/{$user->id}", userFormData(['password' => 'new-temporary-pass']));

        $user->refresh();
        expect(Hash::check('new-temporary-pass', $user->password))->toBeTrue();
        expect($user->must_change_password)->toBeTrue();
    });
});
