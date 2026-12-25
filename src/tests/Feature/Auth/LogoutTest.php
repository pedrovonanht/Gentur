<?php

use function Pest\Laravel\assertGuest;
use function Pest\Laravel\post;
use function Pest\Laravel\withSession;

describe('logging out', function () {
    it('logs the user out and sends them to the login page', function () {
        signIn();

        post('/logout')->assertRedirect('/login');

        assertGuest();
    });

    it('clears the whole session', function () {
        signIn();
        withSession(['some-key' => 'some-value']);

        post('/logout')->assertSessionMissing('some-key');
    });

    it('replaces the remember token', function () {
        $user = signIn();
        $oldToken = $user->remember_token;

        post('/logout');

        expect($user->refresh()->remember_token)->not->toBe($oldToken);
    });

    it('also works for users still on the temporary password', function () {
        signInWithTemporaryPassword();

        post('/logout')->assertRedirect('/login');

        assertGuest();
    });

    it('sends guests to the login page', function () {
        post('/logout')->assertRedirect('/login');
    });
});
