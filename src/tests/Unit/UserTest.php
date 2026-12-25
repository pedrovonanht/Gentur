<?php

use App\Models\User;

describe('first name', function () {
    it('is the first word of the name', function () {
        $user = new User(['name' => 'Pedro Quadros']);

        expect($user->firstName())->toBe('Pedro');
    });
});

describe('initials', function () {
    it('joins the first letters of the first and last names', function () {
        $user = new User(['name' => 'Pedro von Quadros']);

        expect($user->initials())->toBe('PQ');
    });

    it('uses a single letter when there is only one name', function () {
        $user = new User(['name' => 'pedro']);

        expect($user->initials())->toBe('P');
    });
});
