<?php

use function Pest\Laravel\get;

/*
 * Os itens do menu sem tela (Clientes, Contratos e Pacotes) abrem um popup que explica por que ainda não dá para entrar.
 * Estes testes usam a tela de veículos, que tem o menu como todas as telas do sistema.
 */
beforeEach(function () {
    signIn();
});

describe('menu items without a page yet', function () {
    $itemsWithoutPage = [
        'Clientes' => ['Clientes', 'Aqui você vai cadastrar e consultar os clientes da empresa.'],
        'Contratos' => ['Contratos', 'Aqui você vai consultar e organizar os contratos dos clientes.'],
        'Pacotes' => ['Pacotes', 'Aqui você vai montar e gerenciar os pacotes de viagem.'],
    ];

    it('explains in a popup why the area is not available', function (string $label, string $description) {
        get('/vehicles')
            ->assertOk()
            ->assertSee("Em breve: {$label}")
            ->assertSee($description)
            ->assertSee('Ainda estamos construindo esta área.');
    })->with($itemsWithoutPage);

    it('opens the popup as a dialog with a button to dismiss it', function (string $label) {
        get('/vehicles')
            ->assertOk()
            ->assertSee('role="dialog"', false)
            ->assertSee("aria-label=\"Em breve: {$label}\"", false)
            ->assertSee('Entendi');
    })->with($itemsWithoutPage);
});

describe('menu items with a page', function () {
    it('keep being links, without a popup', function () {
        $driversUrl = route('drivers.index');
        $statisticsUrl = route('statistics.index');

        get('/vehicles')
            ->assertOk()
            ->assertSee("href=\"{$driversUrl}\"", false)
            ->assertSee("href=\"{$statisticsUrl}\"", false)
            ->assertDontSee('Em breve: Motoristas')
            ->assertDontSee('Em breve: Estatísticas');
    });
});
