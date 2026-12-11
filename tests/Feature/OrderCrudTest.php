<?php

use App\Models\Client;
use App\Models\Device;
use App\Models\ServiceOrder;
use App\Models\Team;
use App\Models\User;

function orderCrudAdmin(): User
{
    return User::factory()->create(['role' => 'admin', 'active' => true]);
}

function orderCrudClient(string $name = 'Cliente PhoneTech'): Client
{
    $teamId = auth()->user()?->current_team_id ?? Team::query()->value('id');

    return Client::query()->create(['name' => $name, 'team_id' => $teamId]);
}

function orderCrudDevice(Client $client): Device
{
    return Device::query()->create([
        'client_id' => $client->id,
        'team_id' => $client->team_id,
        'category' => 'Celular',
        'brand' => 'Apple',
        'model' => 'iPhone 15',
    ]);
}

function orderCrudRecord(Client $client, Device $device, array $attributes = []): ServiceOrder
{
    return ServiceOrder::query()->create(array_merge([
        'client_id' => $client->id,
        'device_id' => $device->id,
        'team_id' => $client->team_id,
        'reported_defect' => 'Falha de teste',
        'status' => 'em_manutencao',
        'labor_cost' => 100,
        'parts_cost' => 50,
        'discount' => 10,
    ], $attributes));
}

test('order list renders related records, calculated total and creation date', function () {
    $admin = orderCrudAdmin();
    $client = orderCrudClient('Cliente da ordem');
    $device = orderCrudDevice($client);
    $technician = User::factory()->create(['name' => 'Técnico da ordem', 'role' => 'tecnico']);
    orderCrudRecord($client, $device, [
        'technician_id' => $technician->id,
        'created_at' => '2026-12-10 14:30:00',
    ]);

    $response = $this->actingAs($admin)->get(route('orders.index'));

    $response->assertOk()
        ->assertSee('Cliente da ordem')
        ->assertSee('Apple iPhone 15')
        ->assertSee('Técnico da ordem')
        ->assertSee('Em reparo')
        ->assertSee('R$ 140,00')
        ->assertSee('10/12/2026 14:30');
});

test('order list search filters results and pagination retains the query', function () {
    $admin = orderCrudAdmin();
    $client = orderCrudClient();
    $device = orderCrudDevice($client);

    orderCrudRecord($client, $device, ['reported_defect' => 'MATCH-ORDER']);
    foreach (range(1, 20) as $index) {
        orderCrudRecord($client, $device, ['reported_defect' => 'OTHER-ORDER-'.$index]);
    }

    $searchResponse = $this->actingAs($admin)->get(route('orders.index', ['q' => 'MATCH-ORDER']));
    $searchResponse->assertOk()->assertSee('MATCH-ORDER')->assertDontSee('OTHER-ORDER');

    $orderNumber = ServiceOrder::query()->where('reported_defect', 'MATCH-ORDER')->value('public_number');
    $numberSearch = $this->get(route('orders.index', ['q' => $orderNumber]));
    $numberSearch->assertOk()->assertSee('MATCH-ORDER')->assertDontSee('OTHER-ORDER');

    $pageResponse = $this->get(route('orders.index', ['q' => 'OTHER-ORDER', 'page' => 2]));
    $pageResponse->assertOk()->assertSee('q=OTHER-ORDER');
});

test('order filters and indicators use the real status and date values', function () {
    $admin = orderCrudAdmin();
    $client = orderCrudClient();
    $device = orderCrudDevice($client);
    orderCrudRecord($client, $device, ['status' => 'em_manutencao', 'reported_defect' => 'FILTER-MAINTENANCE', 'created_at' => '2026-12-10 09:00:00']);
    orderCrudRecord($client, $device, ['status' => 'aguardando_peca', 'reported_defect' => 'FILTER-PARTS', 'created_at' => '2026-12-09 09:00:00']);
    orderCrudRecord($client, $device, ['status' => 'concluido', 'reported_defect' => 'FILTER-DONE', 'created_at' => '2026-12-08 09:00:00']);
    orderCrudRecord($client, $device, ['status' => 'entregue', 'reported_defect' => 'FILTER-DELIVERED', 'labor_cost' => 80, 'parts_cost' => 0, 'discount' => 0, 'created_at' => '2026-12-07 09:00:00']);
    orderCrudRecord($client, $device, ['status' => 'cancelado', 'reported_defect' => 'FILTER-CANCELED', 'created_at' => '2026-12-06 09:00:00']);

    $response = $this->actingAs($admin)->get(route('orders.index', [
        'status' => 'em_manutencao',
        'from' => '2026-12-10',
        'to' => '2026-12-10',
    ]));

    $response->assertOk()
        ->assertSee('Central de Ordens de Serviço')
        ->assertSee('R$ 140,00')
        ->assertSee('Em reparo')
        ->assertSee('FILTER-MAINTENANCE')
        ->assertDontSee('FILTER-PARTS')
        ->assertDontSee('FILTER-CANCELED')
        ->assertSee('Exibindo 1–1 de 1 ordens');
});

test('order detail is available and row actions follow existing permissions', function () {
    $attendant = User::factory()->create(['role' => 'atendente', 'active' => true]);
    $client = orderCrudClient();
    $device = orderCrudDevice($client);
    $order = orderCrudRecord($client, $device, ['expected_completion' => '2026-12-25']);

    $this->actingAs($attendant)->get(route('orders.show', $order))->assertOk()
        ->assertSee('Detalhes da ordem')
        ->assertSee('25/12/2026');
    $this->get(route('orders.index'))->assertOk()
        ->assertSee(route('orders.show', $order), false)
        ->assertSee(route('orders.edit', $order), false)
        ->assertDontSee('aria-label="Excluir ordem OS-'.$order->id.'"', false);
});

test('order can be created edited and deleted through the crud routes', function () {
    $admin = orderCrudAdmin();
    $client = orderCrudClient('CRUD order client');
    $device = orderCrudDevice($client);
    $this->actingAs($admin);

    $this->post(route('orders.store'), [
        'client_id' => $client->id,
        'device_id' => $device->id,
        'status' => 'aguardando_avaliacao',
        'reported_defect' => 'Tela sem imagem',
        'requested_service' => 'Troca de tela',
        'expected_completion' => '2026-12-25',
        'labor_cost' => '100.00',
        'parts_cost' => '50.00',
        'discount' => '10.00',
        'notes' => '',
    ])->assertRedirect(route('orders.index'));

    $order = ServiceOrder::query()->where('reported_defect', 'Tela sem imagem')->firstOrFail();
    $this->assertDatabaseHas('service_orders', ['id' => $order->id, 'total' => 140]);
    $this->get(route('orders.edit', $order))->assertOk()->assertSee('Troca de tela');

    $this->put(route('orders.update', $order), [
        'client_id' => $client->id,
        'device_id' => $device->id,
        'status' => 'em_analise',
        'reported_defect' => 'Tela sem imagem corrigida',
        'requested_service' => 'Troca de tela',
        'expected_completion' => '2026-12-25',
        'labor_cost' => '120.00',
        'parts_cost' => '50.00',
        'discount' => '10.00',
        'notes' => '',
    ])->assertRedirect(route('orders.index'));

    $this->assertDatabaseHas('service_orders', [
        'id' => $order->id,
        'reported_defect' => 'Tela sem imagem corrigida',
        'total' => 160,
    ]);

    $this->delete(route('orders.destroy', $order))->assertRedirect();
    $this->assertDatabaseMissing('service_orders', ['id' => $order->id]);
});

test('all modules using the shared crud list continue to render', function () {
    $admin = orderCrudAdmin();

    foreach (['clients', 'devices', 'orders', 'products', 'finance', 'docs', 'users'] as $module) {
        $this->actingAs($admin)->get(route($module.'.index'))->assertOk();
    }
});

test('the sidebar profile shortcut opens profile settings and orders remain available', function () {
    $admin = orderCrudAdmin();

    $this->actingAs($admin)->get(route('orders.index'))
        ->assertOk()
        ->assertSee('class="pt-profile" href="'.route('profile.edit').'"', false)
        ->assertSee('class="pt-avatar" href="'.route('profile.edit').'"', false)
        ->assertSee('href="'.route('profile.edit').'" aria-label="Configurações do perfil"', false);
});

test('the orders homepage only lists records from the current team', function () {
    $firstAdmin = orderCrudAdmin();
    $secondAdmin = orderCrudAdmin();

    $firstTeamId = $firstAdmin->current_team_id;
    $secondTeamId = $secondAdmin->current_team_id;
    $firstClient = orderCrudClient('First team customer');
    $firstClient->forceFill(['team_id' => $firstTeamId])->save();
    $firstDevice = orderCrudDevice($firstClient);
    $firstDevice->forceFill(['team_id' => $firstTeamId])->save();
    orderCrudRecord($firstClient, $firstDevice, [
        'team_id' => $firstTeamId,
        'reported_defect' => 'ORDER-FIRST-TEAM',
    ]);

    $secondClient = orderCrudClient('Second team customer');
    $secondClient->forceFill(['team_id' => $secondTeamId])->save();
    $secondDevice = orderCrudDevice($secondClient);
    $secondDevice->forceFill(['team_id' => $secondTeamId])->save();
    orderCrudRecord($secondClient, $secondDevice, [
        'team_id' => $secondTeamId,
        'reported_defect' => 'ORDER-SECOND-TEAM',
    ]);

    $this->actingAs($firstAdmin)->get(route('orders.index'))
        ->assertOk()
        ->assertSee('ORDER-FIRST-TEAM')
        ->assertDontSee('ORDER-SECOND-TEAM');
});

test('updating the order status records the employee, timestamp and comment in its timeline', function () {
    $admin = orderCrudAdmin();
    $client = orderCrudClient();
    $device = orderCrudDevice($client);
    $order = orderCrudRecord($client, $device, ['status' => 'aguardando_avaliacao']);

    $response = $this->actingAs($admin)
        ->from(route('orders.show', $order))
        ->patch(route('orders.status.update', $order), [
            'status' => 'em_analise',
            'status_comment' => 'Técnico iniciou o diagnóstico.',
        ]);

    $response->assertRedirect(route('orders.show', $order));
    $this->assertDatabaseHas('service_orders', [
        'id' => $order->id,
        'status' => 'em_analise',
        'updated_by' => $admin->id,
    ]);
    $this->assertDatabaseHas('service_order_status_histories', [
        'service_order_id' => $order->id,
        'team_id' => $admin->current_team_id,
        'from_status' => 'aguardando_avaliacao',
        'to_status' => 'em_analise',
        'user_id' => $admin->id,
        'comment' => 'Técnico iniciou o diagnóstico.',
    ]);
    expect($order->statusHistories()->count())->toBe(2);

    $this->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee('Histórico do reparo')
        ->assertSee('Aguardando avaliação')
        ->assertSee('Em análise')
        ->assertSee('Técnico iniciou o diagnóstico.')
        ->assertSee($admin->name);
});

test('invalid order status transitions leave the order and its history unchanged', function () {
    $admin = orderCrudAdmin();
    $client = orderCrudClient();
    $device = orderCrudDevice($client);
    $order = orderCrudRecord($client, $device, ['status' => 'aguardando_avaliacao']);

    $this->actingAs($admin)
        ->from(route('orders.show', $order))
        ->patch(route('orders.status.update', $order), ['status' => 'em_manutencao'])
        ->assertRedirect(route('orders.show', $order))
        ->assertSessionHasErrors('status');

    $this->assertDatabaseHas('service_orders', ['id' => $order->id, 'status' => 'aguardando_avaliacao']);
    expect($order->statusHistories()->count())->toBe(1);
});

test('an order status endpoint hides records belonging to another team', function () {
    $firstAdmin = orderCrudAdmin();
    $secondAdmin = orderCrudAdmin();
    $client = orderCrudClient();
    $client->forceFill(['team_id' => $secondAdmin->current_team_id])->save();
    $device = orderCrudDevice($client);
    $device->forceFill(['team_id' => $secondAdmin->current_team_id])->save();
    $order = orderCrudRecord($client, $device, [
        'team_id' => $secondAdmin->current_team_id,
        'status' => 'aguardando_avaliacao',
    ]);

    $this->actingAs($firstAdmin)
        ->patch(route('orders.status.update', $order), ['status' => 'em_analise'])
        ->assertNotFound();

    $this->assertDatabaseHas('service_orders', ['id' => $order->id, 'status' => 'aguardando_avaliacao']);
});
