<?php

use App\Models\Client;
use App\Models\Device;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Http;

function clientDeviceIntakeUser(): User
{
    return User::factory()->create(['role' => 'admin', 'active' => true]);
}

function validClientIntakeData(array $overrides = []): array
{
    return array_merge([
        'name' => '  Maria   da Silva  ',
        'cpf' => '529.982.247-25',
        'phone' => '(11) 3333-4444',
        'whatsapp' => '(11) 99999-8888',
        'email' => 'MARIA@EXAMPLE.COM',
        'cep' => '01310-100',
        'state' => 'sp',
        'city' => 'São Paulo',
        'district' => 'Bela Vista',
        'street' => 'Avenida Paulista',
        'address_number' => '1000',
        'complement' => 'Sala 2',
        'notes' => '',
    ], $overrides);
}

function validDeviceIntakeData(int $clientId, array $overrides = []): array
{
    return array_merge([
        'client_id' => $clientId,
        'category' => 'Celular',
        'brand' => 'Apple',
        'model' => 'Modelo personalizado 2026',
        'imei1' => '490154203237518',
        'imei2' => '',
        'serial_number' => 'ABC12345',
        'color' => 'Azul',
        'storage' => '256 GB',
        'storage_custom' => '',
        'physical_condition' => 'Bom',
        'battery_health' => '88',
        'battery_condition' => '',
        'screen_lock' => 'Biometria',
        'screen_lock_observations' => 'Cliente acompanha o acesso.',
        'accessories' => ['Carregador', 'Cabo USB'],
        'accessories_observations' => '',
        'notes' => '',
    ], $overrides);
}

test('a complete client registration normalizes contact fields and keeps a full address', function () {
    Http::preventStrayRequests();
    $user = clientDeviceIntakeUser();

    $this->actingAs($user)->post(route('clients.store'), validClientIntakeData())
        ->assertRedirect(route('clients.index'));

    $client = Client::query()->firstOrFail();
    expect($client->name)->toBe('Maria da Silva')
        ->and($client->cpf)->toBe('52998224725')
        ->and($client->phone)->toBe('1133334444')
        ->and($client->whatsapp)->toBe('11999998888')
        ->and($client->email)->toBe('maria@example.com')
        ->and($client->address)->toContain('Avenida Paulista, 1000', 'Bela Vista', 'São Paulo - SP', 'CEP 01310100');
    $this->assertDatabaseHas('clients', ['id' => $client->id, 'team_id' => $user->current_team_id]);
});

test('a valid cep lookup returns the address from ViaCEP', function () {
    Http::fake([
        'viacep.com.br/ws/01310100/json/' => Http::response([
            'uf' => 'SP', 'localidade' => 'Sao Paulo', 'bairro' => 'Bela Vista', 'logradouro' => 'Avenida Paulista',
        ]),
    ]);

    $this->actingAs(clientDeviceIntakeUser())->getJson(route('clients.cep.lookup', ['cep' => '01310100']))
        ->assertOk()
        ->assertExactJson(['state' => 'SP', 'city' => 'Sao Paulo', 'district' => 'Bela Vista', 'street' => 'Avenida Paulista']);

    Http::assertSent(fn ($request) => str_contains($request->url(), 'viacep.com.br/ws/01310100/json/'));
});

test('cep lookup reports missing and incomplete postal codes without calling ViaCEP', function () {
    Http::fake(['viacep.com.br/*' => Http::response(['erro' => true])]);
    $user = clientDeviceIntakeUser();

    $this->actingAs($user)->getJson(route('clients.cep.lookup', ['cep' => '99999999']))
        ->assertNotFound()->assertJsonPath('message', 'CEP não encontrado.');
    $this->actingAs($user)->getJson(route('clients.cep.lookup', ['cep' => '1234']))->assertUnprocessable();

    Http::assertSentCount(1);
});

test('cep lookup handles an unavailable ViaCEP connection', function () {
    Http::fake(['viacep.com.br/*' => Http::failedConnection()]);

    $this->actingAs(clientDeviceIntakeUser())->getJson(route('clients.cep.lookup', ['cep' => '01310100']))
        ->assertStatus(503)
        ->assertJsonPath('message', 'A consulta de CEP está indisponível no momento.');
});

test('a changed cep can be looked up and a client address can still be entered manually', function () {
    Http::fake([
        'viacep.com.br/ws/01310100/json/' => Http::response(['uf' => 'SP', 'localidade' => 'Sao Paulo', 'bairro' => 'Bela Vista', 'logradouro' => 'Avenida Paulista']),
        'viacep.com.br/ws/20040002/json/' => Http::response(['uf' => 'RJ', 'localidade' => 'Rio de Janeiro', 'bairro' => 'Centro', 'logradouro' => 'Rua da Assembleia']),
    ]);
    $user = clientDeviceIntakeUser();

    $this->actingAs($user)->getJson(route('clients.cep.lookup', ['cep' => '01310100']))->assertOk()->assertJsonPath('city', 'Sao Paulo');
    $this->actingAs($user)->getJson(route('clients.cep.lookup', ['cep' => '20040002']))->assertOk()->assertJsonPath('city', 'Rio de Janeiro');
    $this->actingAs($user)->post(route('clients.store'), validClientIntakeData(['cep' => '20040002', 'state' => 'RJ', 'city' => 'Cidade manual', 'district' => 'Bairro manual', 'street' => 'Rua manual']))
        ->assertRedirect(route('clients.index'));

    $this->assertDatabaseHas('clients', ['team_id' => $user->current_team_id, 'address' => 'Rua manual, 1000, Sala 2, Bairro manual, Cidade manual - RJ, CEP 20040002']);
    Http::assertSentCount(2);
});

test('an invalid cpf is rejected with a clear validation message', function () {
    $this->actingAs(clientDeviceIntakeUser())->post(route('clients.store'), validClientIntakeData(['cpf' => '11111111111']))
        ->assertSessionHasErrors(['cpf' => 'Informe um CPF válido.']);
});

test('a cpf containing nonnumeric characters is not silently accepted', function () {
    $this->actingAs(clientDeviceIntakeUser())->post(route('clients.store'), validClientIntakeData(['cpf' => 'abc529.982.247-25']))
        ->assertSessionHasErrors('cpf');
});

test('a duplicate cpf is rejected even when an existing record is formatted', function () {
    $user = clientDeviceIntakeUser();
    Client::query()->create(['team_id' => $user->current_team_id, 'name' => 'Cliente antigo', 'cpf' => '529.982.247-25']);

    $this->actingAs($user)->post(route('clients.store'), validClientIntakeData())
        ->assertSessionHasErrors(['cpf' => 'Este CPF já está cadastrado nesta equipe.']);
});

test('the database enforces normalized cpf uniqueness within a team', function () {
    $user = clientDeviceIntakeUser();
    $this->actingAs($user)->post(route('clients.store'), validClientIntakeData())->assertRedirect(route('clients.index'));

    $this->expectException(QueryException::class);
    Client::query()->create([
        'team_id' => $user->current_team_id,
        'name' => 'Outra pessoa',
        'cpf' => '52998224725',
        'cpf_normalized' => '52998224725',
    ]);
});

test('client contacts email and address fields are required and validated', function () {
    $this->actingAs(clientDeviceIntakeUser())->post(route('clients.store'), validClientIntakeData([
        'phone' => '119999999', 'whatsapp' => '119999999', 'email' => 'email-invalido', 'cep' => '',
        'state' => '', 'city' => '', 'district' => '', 'street' => '', 'address_number' => '',
    ]))->assertSessionHasErrors(['phone', 'whatsapp', 'email', 'cep', 'state', 'city', 'district', 'street', 'address_number']);
});

test('a client edit form keeps the existing registration and address fields available', function () {
    $user = clientDeviceIntakeUser();
    $client = Client::query()->create(array_merge(validClientIntakeData(), [
        'team_id' => $user->current_team_id,
        'name' => 'Maria da Silva',
        'cpf' => '52998224725',
        'phone' => '1133334444',
        'whatsapp' => '11999998888',
        'email' => 'maria@example.com',
        'address' => 'Avenida Paulista, 1000',
        'address_number' => '1000',
    ]));

    $this->actingAs($user)->get(route('clients.edit', $client))->assertOk()
        ->assertSee('Editar cliente')
        ->assertSee('Avenida Paulista')
        ->assertSee('value="01310-100"', false)
        ->assertSee('value="sp"', false)
        ->assertSee('value="Bela Vista"', false)
        ->assertSee('name="address_number"', false);
});

test('a client can update its own normalized cpf without a false duplicate error', function () {
    $user = clientDeviceIntakeUser();
    $client = Client::query()->create(array_merge(validClientIntakeData(), [
        'team_id' => $user->current_team_id,
        'name' => 'Maria da Silva',
        'cpf' => '52998224725',
        'cpf_normalized' => '52998224725',
        'phone' => '1133334444',
        'whatsapp' => '11999998888',
        'email' => 'maria@example.com',
        'address' => 'Endereço antigo',
    ]));

    $this->actingAs($user)->put(route('clients.update', $client), validClientIntakeData(['name' => 'Maria da Silva']))
        ->assertRedirect(route('clients.index'));
    $this->assertDatabaseHas('clients', ['id' => $client->id, 'cpf_normalized' => '52998224725', 'address' => 'Avenida Paulista, 1000, Sala 2, Bela Vista, São Paulo - SP, CEP 01310100']);
});

test('a custom device model and valid phone records save for celular tablet and notebook', function (string $category, string $brand, string $model) {
    $user = clientDeviceIntakeUser();
    $client = Client::query()->create(['team_id' => $user->current_team_id, 'name' => 'Cliente do aparelho']);
    $payload = validDeviceIntakeData($client->id, ['category' => $category, 'brand' => $brand, 'model' => $model]);

    if ($category !== 'Celular') {
        $payload['imei1'] = '';
        $payload['battery_health'] = '';
    }

    $this->actingAs($user)->post(route('devices.store'), $payload)->assertRedirect(route('devices.index'));
    $this->assertDatabaseHas('devices', [
        'client_id' => $client->id,
        'team_id' => $user->current_team_id,
        'category' => $category,
        'brand' => $brand,
        'model' => $model,
    ]);
    expect(Device::query()->firstOrFail()->accessories)->toBe('Carregador, Cabo USB');
})->with([
    'celular' => ['Celular', 'Apple', 'iPhone Custom 2030'],
    'tablet' => ['Tablet', 'Samsung', 'Galaxy Tab Custom'],
    'notebook' => ['Notebook', 'Dell', 'Latitude Custom'],
]);

test('a device brand must be available for its selected category', function () {
    $user = clientDeviceIntakeUser();
    $client = Client::query()->create(['team_id' => $user->current_team_id, 'name' => 'Cliente do aparelho']);

    $this->actingAs($user)->post(route('devices.store'), validDeviceIntakeData($client->id, ['category' => 'Notebook', 'brand' => 'Motorola']))
        ->assertSessionHasErrors(['brand' => 'Selecione uma marca disponível para a categoria informada.']);
});

test('a known device model cannot be submitted under a different category or brand', function () {
    $user = clientDeviceIntakeUser();
    $client = Client::query()->create(['team_id' => $user->current_team_id, 'name' => 'Cliente do aparelho']);
    Device::query()->create([
        'team_id' => $user->current_team_id,
        'client_id' => $client->id,
        'category' => 'Celular',
        'brand' => 'Apple',
        'model' => 'Modelo catalogado',
    ]);

    $this->actingAs($user)->post(route('devices.store'), validDeviceIntakeData($client->id, [
        'category' => 'Notebook', 'brand' => 'Dell', 'model' => 'Modelo catalogado', 'imei1' => '',
    ]))->assertSessionHasErrors('model');
});

test('device imei must pass the luhn check and model can remain manually entered', function () {
    $user = clientDeviceIntakeUser();
    $client = Client::query()->create(['team_id' => $user->current_team_id, 'name' => 'Cliente do aparelho']);

    $this->actingAs($user)->post(route('devices.store'), validDeviceIntakeData($client->id, ['imei1' => '490154203237519']))
        ->assertSessionHasErrors('imei1');
});

test('device intake requires condition accessories and a screen lock', function (array $overrides, array $errors) {
    $user = clientDeviceIntakeUser();
    $client = Client::query()->create(['team_id' => $user->current_team_id, 'name' => 'Cliente do aparelho']);

    $this->actingAs($user)->post(route('devices.store'), validDeviceIntakeData($client->id, $overrides))
        ->assertSessionHasErrors($errors);
})->with([
    'category' => [['category' => ''], ['category']],
    'physical condition' => [['physical_condition' => ''], ['physical_condition']],
    'accessories' => [['accessories' => []], ['accessories']],
    'screen lock' => [['screen_lock' => ''], ['screen_lock']],
]);

test('an imei without the luhn digit and a selected none accessory cannot be combined', function () {
    $user = clientDeviceIntakeUser();
    $client = Client::query()->create(['team_id' => $user->current_team_id, 'name' => 'Cliente do aparelho']);

    $this->actingAs($user)->post(route('devices.store'), validDeviceIntakeData($client->id, [
        'imei1' => '123456789012345',
        'accessories' => ['Nenhum acessório', 'Carregador'],
    ]))->assertSessionHasErrors(['imei1', 'accessories']);
});

test('device edits render saved details and a user from another team cannot access them', function () {
    $owner = clientDeviceIntakeUser();
    $client = Client::query()->create(['team_id' => $owner->current_team_id, 'name' => 'Cliente aparelho']);
    $deviceData = validDeviceIntakeData($client->id);
    unset($deviceData['storage_custom']);
    $deviceData['accessories'] = 'Carregador, Cabo USB';
    $device = Device::query()->create(array_merge($deviceData, [
        'team_id' => $owner->current_team_id,
        'accessories' => 'Carregador, Cabo USB',
    ]));
    $otherUser = clientDeviceIntakeUser();

    $this->actingAs($owner)->get(route('devices.edit', $device))->assertOk()
        ->assertSee('Modelo personalizado 2026')
        ->assertSee('Estado e características')
        ->assertSee('name="accessories[]"', false);
    $this->actingAs($otherUser)->get(route('devices.edit', $device))->assertNotFound();
});

test('a device can be updated without losing team ownership or accessory details', function () {
    $owner = clientDeviceIntakeUser();
    $client = Client::query()->create(['team_id' => $owner->current_team_id, 'name' => 'Cliente aparelho']);
    $device = Device::query()->create([
        'team_id' => $owner->current_team_id,
        'client_id' => $client->id,
        'category' => 'Celular',
        'brand' => 'Apple',
        'model' => 'iPhone Atual',
        'physical_condition' => 'Bom',
        'screen_lock' => 'Biometria',
        'accessories' => 'Carregador',
    ]);

    $this->actingAs($owner)->put(route('devices.update', $device), validDeviceIntakeData($client->id, ['imei1' => '', 'accessories' => ['Carregador', 'Película']]))
        ->assertRedirect(route('devices.index'));
    $this->assertDatabaseHas('devices', [
        'id' => $device->id,
        'team_id' => $owner->current_team_id,
        'model' => 'Modelo personalizado 2026',
        'accessories' => 'Carregador, Película',
    ]);
});
