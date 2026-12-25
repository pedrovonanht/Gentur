<?php

use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\patch;

describe('blocking and unblocking', function () {
    it('blocks a user', function () {
        signIn();
        $user = User::factory()->passwordChanged()->create();

        patch("/users/{$user->id}/block")
            ->assertRedirect('/users')
            ->assertSessionHas('success', 'Usuário bloqueado.');

        expect($user->refresh()->blocked_at)->not->toBeNull();
    });

    it('unblocks a user', function () {
        signIn();
        $user = User::factory()->passwordChanged()->blocked()->create();

        patch("/users/{$user->id}/unblock")
            ->assertRedirect('/users')
            ->assertSessionHas('success', 'Usuário desbloqueado.');

        expect($user->refresh()->blocked_at)->toBeNull();
    });

    it('does not let users block themselves', function () {
        $admin = signIn();

        patch("/users/{$admin->id}/block")->assertForbidden();

        expect($admin->refresh()->blocked_at)->toBeNull();
    });
});

describe('a blocked user', function () {
    it('cannot log in, even with the right password', function () {
        $user = User::factory()->passwordChanged()->blocked()->create(['password' => 'secret-password']);

        attemptLogin($user->email, 'secret-password')
            ->assertSessionHasErrors(['email' => 'Usuário bloqueado. Procure um administrador.']);

        assertGuest();
    });

    it('gets the generic error with a wrong password, so the block is not revealed', function () {
        $user = User::factory()->passwordChanged()->blocked()->create(['password' => 'secret-password']);

        attemptLogin($user->email, 'wrong-password')
            ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);

        assertGuest();
    });

    it('is logged out on the next page they open', function () {
        actingAs(User::factory()->passwordChanged()->blocked()->create());

        get('/')->assertRedirect('/login');

        assertGuest();
    });
});
