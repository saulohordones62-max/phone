<?php

use App\Models\Client;
use App\Models\Device;
use App\Models\ServiceOrder;
use App\Models\User;

function orderCrudAdmin(): User
{
    return User::factory()->create(['role' => 'admin', 'active' => true]);
}

function orderCrudClient(string $name = 'Cliente PhoneTech'): Client
{
    return Client::query()->create(['name' => $name]);
}

function orderCrudDevice(Client $client): Device
{
    return Device::query()->create([
        'client_id' => $client->id,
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
        ->assertSee('Em manutencao')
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

    $pageResponse = $this->get(route('orders.index', ['q' => 'OTHER-ORDER', 'page' => 2]));
    $pageResponse->assertOk()->assertSee('q=OTHER-ORDER');
});

test('order can be created edited and deleted through the crud routes', function () {
    $admin = orderCrudAdmin();
    $client = orderCrudClient('CRUD order client');
    $device = orderCrudDevice($client);
    $this->actingAs($admin);

    $this->post(route('orders.store'), [
        'client_id' => $client->id,
        'device_id' => $device->id,
        'status' => 'em_manutencao',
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
        'status' => 'concluido',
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
