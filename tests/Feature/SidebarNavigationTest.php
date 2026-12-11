<?php

use App\Models\User;

test('the PhoneTech sidebar shows navigation groups and existing destinations in the requested order', function () {
    $administrator = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($administrator)->get(route('clients.index'));

    $response->assertOk()
        ->assertSeeInOrder([
            'Visão geral',
            'Painel',
            'Atendimento',
            'Clientes',
            'Aparelhos',
            'Ordens de serviço',
            'Operação',
            'Estoque e produtos',
            'Financeiro',
            'Conhecimento',
            'Biblioteca técnica',
            'Gestão',
            'Usuários',
            'Equipes',
            'Permissões',
            'Sistema',
            'Configurações',
        ])
        ->assertSee('data-nav-group="overview"', escape: false)
        ->assertSee('aria-controls="nav-group-knowledge"', escape: false)
        ->assertSee('aria-controls="nav-group-management"', escape: false)
        ->assertSee('aria-current="page"', escape: false)
        ->assertSee('aria-label="Abrir menu"', escape: false);

    foreach ([
        'dashboard',
        'clients.index',
        'devices.index',
        'orders.index',
        'products.index',
        'finance.index',
        'docs.index',
        'users.index',
        'teams.index',
        'teams.edit',
        'profile.edit',
    ] as $routeName) {
        $parameters = $routeName === 'teams.edit' ? $administrator->currentTeam->slug : [];

        $this->get(route($routeName, $parameters))->assertOk();
    }
});

test('the PhoneTech sidebar hides modules the signed-in role cannot access', function () {
    $technician = User::factory()->create(['role' => 'tecnico']);

    $response = $this->actingAs($technician)->get(route('clients.index'));

    $response->assertOk()
        ->assertSee('Clientes')
        ->assertSee('Aparelhos')
        ->assertSee('Ordens de serviço')
        ->assertSee('Estoque e produtos')
        ->assertSee('Biblioteca técnica')
        ->assertDontSee('href="'.route('finance.index').'"', escape: false)
        ->assertDontSee('href="'.route('users.index').'"', escape: false);
});

test('team management links only appear for verified team members', function () {
    $user = User::factory()->unverified()->create(['role' => 'atendente']);

    $response = $this->actingAs($user)->get(route('clients.index'));

    $response->assertOk()
        ->assertDontSee('href="'.route('teams.index').'"', escape: false)
        ->assertDontSee('Permissões');
});
