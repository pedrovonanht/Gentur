<?php

use function Pest\Laravel\get;
use function Pest\Laravel\patch;
use function Pest\Laravel\travelTo;

/*
 * O sino fica no topo de todas as telas do sistema. A lista tem rolagem interna e cada aviso leva para a tela que resolve o problema.
 * Salvo quando o teste diz outra coisa, "agora" é 10/01/2027, 12:00 em São Paulo.
 * Estes testes usam a tela de veículos porque ela não tem links para viagens nem para motoristas: o link visto é o do sino.
 */
beforeEach(function () {
    travelTo(saoPauloTime('2027-01-10 12:00'));
});

describe('notifications of the bell', function () {
    it('shows each notification with the link to what solves it', function () {
        signIn();
        $driver = licensedDriver(expiresAt: '2027-01-15', name: 'João Silva');
        $trip = tripBetween('2027-01-11 08:00', '2027-01-11 12:00', [
            'driver_id' => $driver->id,
            'origin' => 'Pelotas',
            'destination' => 'Porto Alegre',
        ]);
        $driverUrl = route('drivers.index', ['driver' => $driver->id]);
        $tripUrl = route('trips.edit', $trip);

        get('/vehicles')
            ->assertOk()
            ->assertSee('A CNH de João Silva vence em 5 dias')
            ->assertSee("href=\"{$driverUrl}\"", false)
            ->assertSee('Pelotas → Porto Alegre sai amanhã às 8h')
            ->assertSee("href=\"{$tripUrl}\"", false);
    });

    it('counts only the new notifications', function () {
        signIn();
        $driver = licensedDriver(expiresAt: '2027-01-15', name: 'João Silva');
        patch('/notifications/read');
        tripBetween('2027-01-11 08:00', '2027-01-11 12:00', ['driver_id' => $driver->id]);

        get('/vehicles')->assertOk()->assertSee('1 notificação nova');
    });

    it('says when nothing needs attention', function () {
        signIn();

        get('/vehicles')->assertOk()->assertSee('Nenhuma notificação');
    });
});
