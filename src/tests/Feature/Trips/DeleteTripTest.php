<?php

use function Pest\Laravel\assertModelMissing;
use function Pest\Laravel\delete;

describe('deleting a trip', function () {
    it('removes the trip and goes back to the trips page', function () {
        signIn();
        $trip = tripBetween('2027-03-30 15:00', '2027-03-30 22:00');

        delete("/trips/{$trip->id}")
            ->assertRedirect('/trips')
            ->assertSessionHas('success', 'Viagem deletada.');

        assertModelMissing($trip);
    });
});
