<?php

use App\Models\Driver;

use function Pest\Laravel\travelTo;

/*
 * O sino avisa o que precisa de atenção: CNH vencida ou perto de vencer, viagem com a CNH do motorista vencida
 * e viagem que sai logo. As datas são as de São Paulo.
 * Salvo quando o teste diz outra coisa, "agora" é 10/01/2027, 12:00 em São Paulo.
 */
beforeEach(function () {
    travelTo(saoPauloTime('2027-01-10 12:00'));
});

describe('license expiring', function () {
    it('warns about a license that expires within 30 days', function (string $expiresAt, string $message) {
        $driver = licensedDriver(expiresAt: $expiresAt, name: 'João Silva');

        $notifications = notifications();

        expect($notifications)->toBe([
            ['message' => $message, 'url' => route('drivers.index', ['driver' => $driver->id])],
        ]);
    })->with([
        'in 12 days' => ['2027-01-22', 'A CNH de João Silva vence em 12 dias'],
        'in 30 days, the last day warned' => ['2027-02-09', 'A CNH de João Silva vence em 30 dias'],
    ]);

    it('says today and tomorrow instead of a number of days', function (string $expiresAt, string $message) {
        licensedDriver(expiresAt: $expiresAt, name: 'João Silva');

        $messages = array_column(notifications(), 'message');

        expect($messages)->toBe([$message]);
    })->with([
        'today' => ['2027-01-10', 'A CNH de João Silva vence hoje'],
        'tomorrow' => ['2027-01-11', 'A CNH de João Silva vence amanhã'],
    ]);

    it('warns about an expired license, counting the days since it expired', function (string $expiredAt, string $message) {
        licensedDriver(expiresAt: $expiredAt, name: 'João Silva');

        $messages = array_column(notifications(), 'message');

        expect($messages)->toBe([$message]);
    })->with([
        'yesterday' => ['2027-01-09', 'A CNH de João Silva venceu ontem'],
        '5 days ago' => ['2027-01-05', 'A CNH de João Silva venceu há 5 dias'],
    ]);

    it('ignores licenses that expire after 30 days and drivers without a license', function () {
        licensedDriver(expiresAt: '2027-02-10');
        Driver::factory()->withoutLicense()->create();

        expect(notifications())->toBe([]);
    });
});

describe('license expiring before a trip', function () {
    it('warns when the license expires before the trip arrives', function (string $expiresAt, string $departure, string $arrival) {
        $driver = licensedDriver(expiresAt: $expiresAt, name: 'João Silva');
        $trip = tripBetween($departure, $arrival, ['driver_id' => $driver->id]);

        $notifications = notifications();

        expect($notifications)->toBe([
            [
                'message' => 'João Silva estará com a CNH vencida na viagem de 15/03',
                'url' => route('trips.edit', $trip),
            ],
        ]);
    })->with([
        'expired before the departure' => ['2027-03-01', '2027-03-15 08:00', '2027-03-15 18:00'],
        'expires on the departure day and the trip arrives the next day' => ['2027-03-15', '2027-03-15 20:00', '2027-03-16 06:00'],
    ]);

    it('does not warn when the license lasts until the day of the arrival', function () {
        $driver = licensedDriver(expiresAt: '2027-03-15');
        tripBetween('2027-03-15 08:00', '2027-03-15 18:00', ['driver_id' => $driver->id]);

        expect(notifications())->toBe([]);
    });

    it('ignores cancelled trips', function () {
        $driver = licensedDriver(expiresAt: '2027-03-01');
        tripBetween('2027-03-15 08:00', '2027-03-15 18:00', ['driver_id' => $driver->id, 'status' => 'cancelled']);

        expect(notifications())->toBe([]);
    });
});

describe('trips leaving soon', function () {
    it('warns about a trip that leaves within 24 hours', function (string $departure, string $arrival, string $message) {
        $trip = tripBetween($departure, $arrival, ['origin' => 'Pelotas', 'destination' => 'Porto Alegre']);

        $notifications = notifications();

        expect($notifications)->toBe([
            ['message' => $message, 'url' => route('trips.edit', $trip)],
        ]);
    })->with([
        'today' => ['2027-01-10 15:00', '2027-01-10 19:00', 'Pelotas → Porto Alegre sai hoje às 15h'],
        'tomorrow' => ['2027-01-11 08:30', '2027-01-11 12:00', 'Pelotas → Porto Alegre sai amanhã às 8h30'],
    ]);

    it('ignores trips that leave after 24 hours, already left or were cancelled', function () {
        tripBetween('2027-01-11 12:01', '2027-01-11 18:00');
        tripBetween('2027-01-10 11:00', '2027-01-10 18:00');
        tripBetween('2027-01-10 15:00', '2027-01-10 19:00', ['status' => 'cancelled']);

        expect(notifications())->toBe([]);
    });
});

describe('order', function () {
    it('lists the trips leaving soon first, then the trips at risk, then the licenses', function () {
        licensedDriver(expiresAt: '2027-01-15', name: 'Ana Souza');
        $driverAtRisk = licensedDriver(expiresAt: '2027-03-01', name: 'João Silva');
        tripBetween('2027-03-15 08:00', '2027-03-15 18:00', ['driver_id' => $driverAtRisk->id]);
        tripBetween('2027-01-11 08:00', '2027-01-11 12:00', ['origin' => 'Pelotas', 'destination' => 'Porto Alegre']);

        $messages = array_column(notifications(), 'message');

        expect($messages)->toBe([
            'Pelotas → Porto Alegre sai amanhã às 8h',
            'João Silva estará com a CNH vencida na viagem de 15/03',
            'A CNH de Ana Souza vence em 5 dias',
        ]);
    });
});
