<?php

use App\Models\User;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

describe('users page', function () {
    it('sends guests to the login page', function () {
        get('/users')->assertRedirect('/login');
    });

    it('sends users on the temporary password to the first-access page', function () {
        signInWithTemporaryPassword();

        get('/users')->assertRedirect('/first-access');
    });

    it('lists the name and email of every user', function () {
        signIn();
        User::factory()->create(['name' => 'Ana Souza', 'email' => 'ana@example.com']);
        User::factory()->create(['name' => 'Bruno Lima', 'email' => 'bruno@example.com']);

        get('/users')
            ->assertOk()
            ->assertSee('Ana Souza')
            ->assertSee('ana@example.com')
            ->assertSee('Bruno Lima')
            ->assertSee('bruno@example.com');
    });

    it('hides deleted users', function () {
        signIn();
        User::factory()->create(['name' => 'Carla Removida'])->delete();

        get('/users')->assertOk()->assertDontSee('Carla Removida');
    });

    it('shows the confirmation message of the last action', function () {
        signIn();

        post('/users', userFormData());

        get('/users')->assertOk()->assertSee('Usuário criado.');
    });
});

describe('searching', function () {
    it('finds users by part of the name, ignoring uppercase and lowercase', function () {
        signIn();
        User::factory()->create(['name' => 'Ana Souza']);
        User::factory()->create(['name' => 'Bruno Lima']);

        get('/users?search=SOUZ')
            ->assertOk()
            ->assertSee('Ana Souza')
            ->assertDontSee('Bruno Lima');
    });
});

describe('filtering by status', function () {
    beforeEach(function () {
        signIn();
        User::factory()->passwordChanged()->create(['name' => 'Ana Ativa']);
        User::factory()->passwordChanged()->blocked()->create(['name' => 'Bia Bloqueada']);
        User::factory()->create(['name' => 'Caio Pendente']);
    });

    it('shows only active users', function () {
        get('/users?status=active')
            ->assertOk()
            ->assertSee('Ana Ativa')
            ->assertDontSee('Bia Bloqueada')
            ->assertDontSee('Caio Pendente');
    });

    it('shows only blocked users', function () {
        get('/users?status=blocked')
            ->assertOk()
            ->assertSee('Bia Bloqueada')
            ->assertDontSee('Ana Ativa')
            ->assertDontSee('Caio Pendente');
    });

    it('shows only users waiting for the first access', function () {
        get('/users?status=pending')
            ->assertOk()
            ->assertSee('Caio Pendente')
            ->assertDontSee('Ana Ativa')
            ->assertDontSee('Bia Bloqueada');
    });
});
