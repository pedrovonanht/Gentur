<?php

use App\Models\Trip;
use Carbon\CarbonImmutable;

use function Pest\Laravel\get;
use function Pest\Laravel\travelTo;

/*
 * A tela de estatísticas conta as viagens de um ano, pelo mesmo status que a lista de viagens mostra
 * (o escolhido à mão vale mais; sem ele, o relógio decide) e pelo dia da saída em São Paulo.
 * Salvo quando o teste diz outra coisa, "hoje" é 15/06/2027, 12:00 em São Paulo.
 */
beforeEach(function () {
    travelTo(saoPauloTime('2027-06-15 12:00'));
});

describe('statistics page', function () {
    it('sends guests to the login page', function () {
        get('/statistics')->assertRedirect('/login');
    });

    it('sends users on the temporary password to the first-access page', function () {
        signInWithTemporaryPassword();

        get('/statistics')->assertRedirect('/first-access');
    });

    it('is reached by the Estatísticas item of the menu', function () {
        signIn();
        $statisticsUrl = url('/statistics');

        get('/trips')->assertOk()->assertSee("href=\"{$statisticsUrl}\"", false);
    });

    it('has a card for each status', function () {
        signIn();

        get('/statistics')
            ->assertOk()
            ->assertSeeInOrder(['Todas', 'Agendadas', 'Em andamento', 'Concluídas', 'Canceladas']);
    });

    it('shows the current year of São Paulo by default', function () {
        signIn();
        // 02:00 UTC de 01/01/2027 são 23:00 de 31/12/2026 em São Paulo
        travelTo(CarbonImmutable::parse('2027-01-01 02:00', 'UTC'));

        $response = get('/statistics');

        $response->assertOk()->assertSee('Viagens em 2026');
        expect($response->viewData('year'))->toBe(2026);
    });
});

describe('totals by status', function () {
    it('counts the trips of the year by the status the trips list shows', function () {
        signIn();
        tripBetween('2027-06-10 08:00', '2027-06-10 12:00', ['status' => null]);
        tripBetween('2027-07-10 08:00', '2027-07-10 12:00', ['status' => 'completed']);
        tripBetween('2027-06-15 10:00', '2027-06-15 18:00', ['status' => null]);
        tripBetween('2027-06-20 10:00', '2027-06-20 18:00', ['status' => null]);
        tripBetween('2027-05-10 08:00', '2027-05-10 12:00', ['status' => 'cancelled']);

        $totals = statisticsTotals(get('/statistics'));

        expect($totals)->toBe([
            'all' => 5,
            'scheduled' => 1,
            'in_progress' => 1,
            'completed' => 2,
            'cancelled' => 1,
        ]);
    });

    it('leaves out the trips of other years, using the departure in São Paulo time', function () {
        signIn();
        // Saem às 22:00 de São Paulo, mas em UTC já é o dia 1º de janeiro do ano seguinte
        tripBetween('2026-12-31 22:00', '2027-01-01 06:00', ['name' => 'Fim de 2026']);
        tripBetween('2027-12-31 22:00', '2028-01-01 06:00', ['name' => 'Fim de 2027']);
        tripBetween('2028-01-01 08:00', '2028-01-01 12:00', ['name' => 'Início de 2028']);

        $totals = statisticsTotals(get('/statistics'));

        expect($totals['all'])->toBe(1);
    });

    it('shows each status as a rounded percentage of the total', function () {
        signIn();
        tripBetween('2027-03-10 08:00', '2027-03-10 12:00', ['status' => 'completed']);
        tripBetween('2027-03-11 08:00', '2027-03-11 12:00', ['status' => 'cancelled']);
        tripBetween('2027-03-12 08:00', '2027-03-12 12:00', ['status' => 'cancelled']);

        get('/statistics')
            ->assertOk()
            ->assertSee('33% do total')
            ->assertSee('67% do total');
    });

    it('shows zeros when the year has no trips', function () {
        signIn();

        $response = get('/statistics');

        $response->assertOk()->assertSee('0% do total')->assertSee('Média de 0 por mês');
        expect(statisticsTotals($response))->toBe([
            'all' => 0,
            'scheduled' => 0,
            'in_progress' => 0,
            'completed' => 0,
            'cancelled' => 0,
        ]);
    });
});

describe('average per month', function () {
    it('divides by the months already passed in the current year', function () {
        signIn();
        travelTo(saoPauloTime('2027-04-10 12:00'));
        Trip::factory()->count(12)->create([
            'departure_at' => saoPauloTime('2027-02-10 08:00'),
            'arrival_at' => saoPauloTime('2027-02-10 12:00'),
        ]);

        get('/statistics')->assertOk()->assertSee('Média de 3 por mês');
    });

    it('divides by twelve in a past year', function () {
        signIn();
        travelTo(saoPauloTime('2027-04-10 12:00'));
        Trip::factory()->count(12)->create([
            'departure_at' => saoPauloTime('2026-02-10 08:00'),
            'arrival_at' => saoPauloTime('2026-02-10 12:00'),
        ]);

        get('/statistics?year=2026')->assertOk()->assertSee('Média de 1 por mês');
    });
});

describe('trips per month', function () {
    it('lists the twelve months in order, with zeros in the months without trips', function () {
        signIn();
        tripBetween('2027-03-10 08:00', '2027-03-10 12:00', ['status' => 'completed']);

        $response = get('/statistics');

        $monthNumbers = array_column(statisticsMonths($response), 'month');
        expect($monthNumbers)->toBe(range(1, 12));
        expect(statisticsOfMonth($response, 2)['total'])->toBe(0);
        $response->assertSeeInOrder([
            'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho',
            'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro',
        ]);
    });

    it('counts each month by status, using the departure in São Paulo time', function () {
        signIn();
        tripBetween('2027-03-10 08:00', '2027-03-10 12:00', ['status' => 'completed']);
        tripBetween('2027-03-20 08:00', '2027-03-20 12:00', ['status' => 'completed']);
        // Sai às 22:00 de 31/03 em São Paulo, mas em UTC já é abril
        tripBetween('2027-03-31 22:00', '2027-04-01 06:00', ['status' => 'cancelled']);

        $response = get('/statistics');

        expect(statisticsOfMonth($response, 3))->toMatchArray([
            'scheduled' => 0,
            'in_progress' => 0,
            'completed' => 2,
            'cancelled' => 1,
            'total' => 3,
        ]);
        expect(statisticsOfMonth($response, 4)['total'])->toBe(0);
    });
});

describe('choosing the year', function () {
    it('shows the trips of the chosen year', function () {
        signIn();
        tripBetween('2026-05-10 08:00', '2026-05-10 12:00', ['name' => 'Do ano passado']);
        tripBetween('2027-05-10 08:00', '2027-05-10 12:00', ['name' => 'Deste ano']);
        tripBetween('2027-05-11 08:00', '2027-05-11 12:00', ['name' => 'Também deste ano']);

        $response = get('/statistics?year=2026');

        $response->assertOk()->assertSee('Viagens em 2026');
        expect(statisticsTotals($response)['all'])->toBe(1);
    });

    it('falls back to the current year when the year is not valid', function () {
        signIn();

        $response = get('/statistics?year=abc');

        $response->assertOk()->assertSee('Viagens em 2027');
        expect($response->viewData('year'))->toBe(2027);
    });
});
