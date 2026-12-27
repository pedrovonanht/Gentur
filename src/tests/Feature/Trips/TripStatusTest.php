<?php

use Carbon\CarbonImmutable;

use function Pest\Laravel\travelTo;

/*
 * Sem status escolhido à mão (coluna null), o status segue o relógio:
 * antes da saída a viagem está Agendada, da saída até a chegada está Em andamento e, a partir da chegada, Concluída.
 * A viagem destes testes sai às 15:00 e chega às 22:00 de 30/03/2027, em São Paulo.
 */
describe('automatic status', function () {
    it('follows the clock', function (string $now, string $expectedStatus) {
        $trip = tripBetween('2027-03-30 15:00', '2027-03-30 22:00', ['status' => null]);
        travelTo(saoPauloTime($now));

        expect($trip->status()->value)->toBe($expectedStatus);
    })->with([
        'a minute before the departure' => ['2027-03-30 14:59', 'scheduled'],
        'at the departure' => ['2027-03-30 15:00', 'in_progress'],
        'during the trip' => ['2027-03-30 18:00', 'in_progress'],
        'at the arrival' => ['2027-03-30 22:00', 'completed'],
    ]);

    it('uses the São Paulo time to know if the trip has left', function () {
        $trip = tripBetween('2027-03-30 15:00', '2027-03-30 22:00', ['status' => null]);
        // 16:00 em UTC são 13:00 em São Paulo: a viagem das 15:00 ainda não saiu
        travelTo(CarbonImmutable::parse('2027-03-30 16:00', 'UTC'));

        expect($trip->status()->value)->toBe('scheduled');
    });
});

describe('status chosen by hand', function () {
    it('wins over the clock', function (string $chosenStatus, string $now) {
        $trip = tripBetween('2027-03-30 15:00', '2027-03-30 22:00', ['status' => $chosenStatus]);
        travelTo(saoPauloTime($now));

        expect($trip->status()->value)->toBe($chosenStatus);
    })->with([
        'cancelled while the trip is on the road' => ['cancelled', '2027-03-30 18:00'],
        'completed before the arrival' => ['completed', '2027-03-30 10:00'],
    ]);
});
