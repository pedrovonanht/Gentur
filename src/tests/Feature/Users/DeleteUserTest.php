<?php

use App\Models\User;

use function Pest\Laravel\assertGuest;
use function Pest\Laravel\assertNotSoftDeleted;
use function Pest\Laravel\assertSoftDeleted;
use function Pest\Laravel\delete;
use function Pest\Laravel\post;

describe('deleting a user', function () {
    it('keeps the row in the database, only marked as deleted', function () {
        signIn();
        $user = User::factory()->passwordChanged()->create();

        delete("/users/{$user->id}")
            ->assertRedirect('/users')
            ->assertSessionHas('success', 'Usuário deletado.');

        assertSoftDeleted($user);
    });

    it('does not let users delete themselves', function () {
        $admin = signIn();

        delete("/users/{$admin->id}")->assertForbidden();

        assertNotSoftDeleted($admin);
    });
});

describe('a deleted user', function () {
    it('cannot log in', function () {
        $user = User::factory()->passwordChanged()->create(['password' => 'secret-password']);
        $user->delete();
        assertSoftDeleted($user);

        attemptLogin($user->email, 'secret-password')
            ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);

        assertGuest();
    });

    it('frees the email for a new account', function () {
        signIn();
        $oldAccount = User::factory()->create(['email' => 'joao@gmail.com']);
        delete("/users/{$oldAccount->id}");

        post('/users', userFormData(['email' => 'joao@gmail.com']))->assertRedirect('/users');

        assertSoftDeleted($oldAccount);
        expect(User::where('email', 'joao@gmail.com')->count())->toBe(1);
    });
});
