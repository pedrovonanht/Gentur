<?php

use App\Models\User;

use function Pest\Laravel\patch;
use function Pest\Laravel\travelTo;

/*
 * As notificações novas aparecem com outra cor no sino. Abrir o sino marca como vistas as que estavam na lista,
 * e cada usuário tem as suas. Uma notificação volta a ser nova quando o que ela avisa muda.
 * Salvo quando o teste diz outra coisa, "agora" é 10/01/2027, 12:00 em São Paulo, e há um aviso: a CNH de João Silva vence em 5 dias.
 */
beforeEach(function () {
    travelTo(saoPauloTime('2027-01-10 12:00'));
});

describe('new notifications', function () {
    it('are all new for a user who never opened the bell', function () {
        licensedDriver(expiresAt: '2027-01-15', name: 'João Silva');
        $user = signIn();

        $newMessages = newNotificationMessages($user);

        expect($newMessages)->toBe(['A CNH de João Silva vence em 5 dias']);
    });

    it('stop being new after the bell is opened, but stay in the list', function () {
        licensedDriver(expiresAt: '2027-01-15', name: 'João Silva');
        $user = signIn();

        patch('/notifications/read')->assertNoContent();

        expect(newNotificationMessages($user))->toBe([]);
        expect(notifications($user))->toHaveCount(1);
    });

    it('stay new for the other users', function () {
        licensedDriver(expiresAt: '2027-01-15', name: 'João Silva');
        signIn();
        $otherUser = User::factory()->passwordChanged()->create();

        patch('/notifications/read');

        expect(newNotificationMessages($otherUser))->toBe(['A CNH de João Silva vence em 5 dias']);
    });

    it('come back as new when what they warn about changes', function () {
        $driver = licensedDriver(expiresAt: '2027-01-15', name: 'João Silva');
        $user = signIn();
        patch('/notifications/read');

        $driver->update(['license_expires_at' => '2027-01-20']);

        expect(newNotificationMessages($user))->toBe(['A CNH de João Silva vence em 10 dias']);
    });

    it('include only what appeared after the bell was opened', function () {
        $driver = licensedDriver(expiresAt: '2027-01-15', name: 'João Silva');
        $user = signIn();
        patch('/notifications/read');

        tripBetween('2027-01-11 08:00', '2027-01-11 12:00', [
            'driver_id' => $driver->id,
            'origin' => 'Pelotas',
            'destination' => 'Porto Alegre',
        ]);

        expect(newNotificationMessages($user))->toBe(['Pelotas → Porto Alegre sai amanhã às 8h']);
    });
});

describe('marking as read', function () {
    it('sends guests to the login page', function () {
        patch('/notifications/read')->assertRedirect('/login');
    });
});
