<?php

use App\Models\User;
use App\Services\Notifications\Notification;
use App\Services\Notifications\NotificationService;

use function Pest\Laravel\travelTo;

/*
 * Cada aviso do sino tem título, texto (message) e o horário que o sino mostra como "há 5 min".
 * Os avisos não são guardados, então o horário vem dos dados: é o momento em que o aviso passou a valer.
 * Salvo quando o teste diz outra coisa, "agora" é 10/01/2027, 12:00 em São Paulo.
 */
beforeEach(function () {
    travelTo(saoPauloTime('2027-01-10 12:00'));
});

function onlyNotification(): Notification
{
    $user = User::factory()->passwordChanged()->create();

    $notifications = app(NotificationService::class)->for($user);

    expect($notifications)->toHaveCount(1);

    return $notifications[0];
}

describe('title', function () {
    it('names each kind of notification', function (Closure $createWarning, string $title) {
        $createWarning();

        expect(onlyNotification()->title)->toBe($title);
    })->with([
        'license expiring' => [fn () => licensedDriver(expiresAt: '2027-01-15'), 'CNH vencendo'],
        'license expired' => [fn () => licensedDriver(expiresAt: '2027-01-05'), 'CNH vencida'],
        'license expired on the trip' => [
            fn () => tripBetween('2027-03-15 08:00', '2027-03-15 18:00', ['driver_id' => licensedDriver(expiresAt: '2027-03-01')->id]),
            'CNH vencida na viagem',
        ],
        'trip leaving soon' => [fn () => tripBetween('2027-01-11 08:00', '2027-01-11 12:00'), 'Viagem saindo em breve'],
    ]);
});

describe('time', function () {
    it('is the day the license entered the 30-day window, while it has not expired', function () {
        licensedDriver(expiresAt: '2027-01-22');

        $occurredAt = onlyNotification()->occurredAt->utc()->toDateTimeString();

        expect($occurredAt)->toBe(saoPauloTime('2026-12-23 00:00')->toDateTimeString());
    });

    it('is the day the license expired, once it has', function () {
        licensedDriver(expiresAt: '2027-01-05');

        $occurredAt = onlyNotification()->occurredAt->utc()->toDateTimeString();

        expect($occurredAt)->toBe(saoPauloTime('2027-01-05 00:00')->toDateTimeString());
    });

    it('is 24 hours before a trip that leaves soon', function () {
        tripBetween('2027-01-11 08:00', '2027-01-11 12:00');

        $occurredAt = onlyNotification()->occurredAt->utc()->toDateTimeString();

        expect($occurredAt)->toBe(saoPauloTime('2027-01-10 08:00')->toDateTimeString());
    });

    it('is the last change of the trip or of its driver, for a license that expires on the trip', function () {
        $driver = licensedDriver(expiresAt: '2027-03-01');
        tripBetween('2027-03-15 08:00', '2027-03-15 18:00', ['driver_id' => $driver->id]);

        travelTo(saoPauloTime('2027-01-10 14:00'));
        $driver->touch();

        $occurredAt = onlyNotification()->occurredAt->utc()->toDateTimeString();

        expect($occurredAt)->toBe(saoPauloTime('2027-01-10 14:00')->toDateTimeString());
    });
});
