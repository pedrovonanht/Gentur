<?php

use function Pest\Laravel\get;

it('returns a successful response on the home page', function () {
    get('/')->assertOk();
});
