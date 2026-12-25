<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

describe('new user form', function () {
    it('is on the users page', function () {
        signIn();

        get('/users')
            ->assertOk()
            ->assertSee('Nome completo')
            ->assertSee('E-mail')
            ->assertSee('Senha provisória');
    });
});

describe('creating a user', function () {
    it('saves the user and goes back to the users page', function () {
        signIn();

        post('/users', userFormData(['name' => 'João Silva', 'email' => 'joao@example.com']))
            ->assertRedirect('/users')
            ->assertSessionHas('success', 'Usuário criado.');

        assertDatabaseHas('users', ['name' => 'João Silva', 'email' => 'joao@example.com']);
    });

    it('stores the temporary password encrypted and asks for a new one on first access', function () {
        signIn();

        post('/users', userFormData(['password' => 'temporary-pass']));

        $user = User::where('email', 'joao@example.com')->firstOrFail();
        expect(Hash::check('temporary-pass', $user->password))->toBeTrue();
        expect($user->must_change_password)->toBeTrue();
    });

    it('saves the email in lowercase', function () {
        signIn();

        post('/users', userFormData(['email' => 'Joao@Gmail.com']));

        assertDatabaseHas('users', ['email' => 'joao@gmail.com']);
    });
});

describe('refusing invalid data', function () {
    it('requires name, email and temporary password', function () {
        signIn();

        post('/users', userFormData(['name' => '', 'email' => '', 'password' => '']))
            ->assertSessionHasErrors([
                'name' => 'Informe o nome completo.',
                'email' => 'Informe o e-mail.',
                'password' => 'Informe a senha provisória.',
            ]);
    });

    it('refuses an email that is not valid', function () {
        signIn();

        post('/users', userFormData(['email' => 'not-an-email']))
            ->assertSessionHasErrors(['email' => 'Informe um e-mail válido.']);
    });

    it('refuses an email already in use, ignoring uppercase and lowercase', function () {
        signIn();
        User::factory()->create(['email' => 'joao@gmail.com']);

        post('/users', userFormData(['email' => 'Joao@Gmail.com']))
            ->assertSessionHasErrors(['email' => 'Este e-mail já está em uso.']);

        assertDatabaseCount('users', 2);
    });

    it('requires a temporary password of at least 8 characters', function () {
        signIn();

        post('/users', userFormData(['password' => 'short']))
            ->assertSessionHasErrors(['password' => 'A senha deve ter pelo menos 8 caracteres.']);
    });
});
