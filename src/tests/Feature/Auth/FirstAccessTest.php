<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\get;

describe('logging in with a temporary password', function () {
    it('logs in but keeps the user on the first-access page', function () {
        $user = User::factory()->create(['password' => 'temporary-pass']);

        attemptLogin($user->email, 'temporary-pass');

        assertAuthenticatedAs($user);
        get('/')->assertRedirect('/first-access');
    });
});

describe('first-access page', function () {
    it('shows the new password form', function () {
        signInWithTemporaryPassword();

        get('/first-access')
            ->assertOk()
            ->assertSee('Nova senha')
            ->assertSee('Repetir senha');
    });

    it('sends users who already changed their password home', function () {
        actingAs(User::factory()->passwordChanged()->create());

        get('/first-access')->assertRedirect('/');
    });

    it('sends guests to the login page', function () {
        get('/first-access')->assertRedirect('/login');
    });
});

describe('choosing a new password', function () {
    it('saves the new password and lets the user in', function () {
        $user = signInWithTemporaryPassword();

        submitNewPassword('new-password-123')->assertRedirect('/');

        $user->refresh();
        expect(Hash::check('new-password-123', $user->password))->toBeTrue();
        expect($user->must_change_password)->toBeFalse();
        get('/')->assertOk();
    });

    it('requires at least 8 characters', function () {
        $user = signInWithTemporaryPassword();

        submitNewPassword('short')
            ->assertSessionHasErrors(['password' => 'A senha deve ter pelo menos 8 caracteres.']);

        expect($user->refresh()->must_change_password)->toBeTrue();
    });

    it('requires both fields to match', function () {
        $user = signInWithTemporaryPassword();

        submitNewPassword('new-password-123', 'another-password-456')
            ->assertSessionHasErrors(['password' => 'As senhas não coincidem.']);

        expect($user->refresh()->must_change_password)->toBeTrue();
    });

    it('refuses the temporary password', function () {
        $user = signInWithTemporaryPassword();

        submitNewPassword('temporary-pass')
            ->assertSessionHasErrors(['password' => 'A nova senha deve ser diferente da senha provisória.']);

        expect($user->refresh()->must_change_password)->toBeTrue();
    });
});
