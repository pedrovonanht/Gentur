<?php

use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\travel;

describe('login page', function () {
    it('shows the login form to guests', function () {
        get('/login')
            ->assertOk()
            ->assertSee('E-mail')
            ->assertSee('Senha');
    });

    it('sends logged-in users to the home page', function () {
        actingAs(User::factory()->passwordChanged()->create());

        get('/login')->assertRedirect('/');
    });
});

describe('protected pages', function () {
    it('sends guests to the login page', function () {
        get('/')->assertRedirect('/login');
    });

    it('lets logged-in users in', function () {
        actingAs(User::factory()->passwordChanged()->create());

        get('/')->assertOk();
    });
});

describe('logging in', function () {
    it('logs in with the right email and password', function () {
        $user = User::factory()->passwordChanged()->create(['password' => 'secret-password']);

        attemptLogin($user->email, 'secret-password')->assertRedirect('/');

        assertAuthenticatedAs($user);
    });

    it('refuses a registered email with the wrong password', function () {
        $user = User::factory()->passwordChanged()->create(['password' => 'secret-password']);

        attemptLogin($user->email, 'wrong-password')
            ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);

        assertGuest();
    });

    it('refuses an email that is not registered', function () {
        attemptLogin('nobody@example.com', 'secret-password')
            ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);

        assertGuest();
    });

    it('requires email and password', function () {
        attemptLogin('', '')->assertSessionHasErrors(['email', 'password']);

        assertGuest();
    });

    it('locks out after five failed attempts', function () {
        $user = User::factory()->passwordChanged()->create(['password' => 'secret-password']);
        lockOut($user->email);

        attemptLogin($user->email, 'secret-password')
            ->assertSessionHasErrors(['email' => 'Muitas tentativas. Tente novamente em alguns minutos.']);

        assertGuest();
    });
});

describe('after a lockout', function () {
    it('stays locked before five minutes pass', function () {
        $user = User::factory()->passwordChanged()->create(['password' => 'secret-password']);
        lockOut($user->email);

        travel(4)->minutes();

        attemptLogin($user->email, 'secret-password')
            ->assertSessionHasErrors(['email' => 'Muitas tentativas. Tente novamente em alguns minutos.']);

        assertGuest();
    });

    it('accepts logins again after five minutes', function () {
        $user = User::factory()->passwordChanged()->create(['password' => 'secret-password']);
        lockOut($user->email);

        travel(5)->minutes();

        attemptLogin($user->email, 'secret-password')->assertRedirect('/');

        assertAuthenticatedAs($user);
    });
});
