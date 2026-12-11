<?php

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Models\UserDashboardPreference;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $user = User::factory()->create();
    $team = $user->currentTeam;

    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $team = $user->currentTeam;

    $response = $this
        ->actingAs($user)
        ->get(route('dashboard'));

    $response->assertOk();
});

test('dashboard only includes navigation modules allowed for the user', function () {
    $attendant = User::factory()->create(['role' => 'atendente']);
    $administrator = User::factory()->create(['role' => 'admin']);

    $this->actingAs($attendant)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('navigationModules', ['clients', 'devices', 'products', 'docs'])
            ->where('createModules', ['clients', 'devices']),
        );

    $this->actingAs($administrator)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('navigationModules', ['clients', 'devices', 'products', 'finance', 'docs', 'users'])
            ->where('createModules', ['clients', 'devices', 'products', 'finance', 'docs', 'users']),
        );
});

test('all dashboard navigation destinations are available to administrators', function () {
    $administrator = User::factory()->create(['role' => 'admin']);

    foreach (['clients.index', 'devices.index', 'products.index', 'finance.index', 'docs.index', 'users.index'] as $routeName) {
        $this->actingAs($administrator)
            ->get(route($routeName))
            ->assertOk();
    }
});

test('dashboard quick actions open the existing create forms for administrators', function () {
    $administrator = User::factory()->create(['role' => 'admin']);

    foreach (['clients.create', 'devices.create', 'products.create', 'finance.create', 'docs.create', 'users.create'] as $routeName) {
        $this->actingAs($administrator)
            ->get(route($routeName))
            ->assertOk();
    }
});

test('dashboard indicators use records from the active team and hide restricted financial data', function () {
    $user = User::factory()->create(['role' => 'atendente']);
    $teamId = $user->current_team_id;
    $clientId = DB::table('clients')->insertGetId([
        'team_id' => $teamId,
        'name' => 'Cliente de teste',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('devices')->insert([
        'team_id' => $teamId,
        'client_id' => $clientId,
        'category' => 'Celular',
        'brand' => 'PhoneTech',
        'model' => 'One',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('products')->insert([
        'team_id' => $teamId,
        'name' => 'Tela de reposição',
        'quantity' => 1,
        'min_stock' => 2,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('technical_docs')->insert([
        'team_id' => $teamId,
        'title' => 'Manual de reparo',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('financial_entries')->insert([
        'team_id' => $teamId,
        'type' => 'entrada',
        'category' => 'Serviço',
        'description' => 'Lançamento privado',
        'amount' => 1234.56,
        'date' => now()->toDateString(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('activity_logs')->insert([
        [
            'user_id' => $user->getKey(),
            'team_id' => $teamId,
            'action' => 'updated',
            'module' => 'clients',
            'record_id' => $clientId,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'user_id' => $user->getKey(),
            'team_id' => $teamId,
            'action' => 'updated',
            'module' => 'finance',
            'record_id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.clients', 1)
            ->where('stats.devices', 1)
            ->where('stats.products', 1)
            ->where('stats.lowStock', 1)
            ->where('stats.docs', 1)
            ->missing('stats.finance')
            ->has('notifications', 4)
            ->where('notifications.3.key', 'important-updates')
            ->where('notifications.3.count', 1)
            ->where('activities.0.module', 'Clientes'),
        );
});

test('administrators see finance and active-user indicators for their team', function () {
    $administrator = User::factory()->create(['role' => 'admin']);
    $coworker = User::factory()->create(['role' => 'atendente']);
    $coworker->teams()->syncWithoutDetaching([$administrator->current_team_id => ['role' => 'member']]);
    $now = now();

    DB::table('financial_entries')->insert([
        [
            'team_id' => $administrator->current_team_id,
            'type' => 'entrada',
            'category' => 'Serviço',
            'description' => 'Registro da equipe',
            'amount' => 10,
            'date' => $now->toDateString(),
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'team_id' => $coworker->current_team_id,
            'type' => 'entrada',
            'category' => 'Serviço',
            'description' => 'Registro de outra equipe',
            'amount' => 5000,
            'date' => $now->toDateString(),
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ]);

    $this->actingAs($administrator)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.finance', 1)
            ->where('stats.users', 2),
        );
});

test('global search returns only permitted records from the active team', function () {
    $user = User::factory()->create(['role' => 'atendente']);
    $otherUser = User::factory()->create(['role' => 'admin']);
    $teamId = $user->current_team_id;

    $clientId = DB::table('clients')->insertGetId([
        'team_id' => $teamId,
        'name' => 'Alex Cliente',
        'email' => 'alex@example.com',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('clients')->insert([
        'team_id' => $otherUser->current_team_id,
        'name' => 'Alex Privado',
        'email' => 'private@example.com',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('devices')->insert([
        'team_id' => $teamId,
        'client_id' => $clientId,
        'category' => 'Celular',
        'brand' => 'Alex',
        'model' => 'Phone',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('products')->insert([
        'team_id' => $teamId,
        'name' => 'Alex display',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('technical_docs')->insert([
        'team_id' => $teamId,
        'title' => 'Alex repair guide',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($user)
        ->getJson(route('dashboard.search', ['q' => 'Alex']))
        ->assertOk()
        ->assertJsonCount(4, 'results')
        ->assertJsonPath('results.0.title', 'Alex Cliente')
        ->assertJsonPath('results.0.module', 'clients')
        ->assertJsonPath('results.0.href', route('clients.edit', $clientId))
        ->assertJsonPath('results.1.module', 'devices')
        ->assertJsonPath('results.2.module', 'products')
        ->assertJsonPath('results.3.module', 'docs');
});

test('dashboard preferences are saved per user and cannot favorite forbidden areas', function () {
    $user = User::factory()->create(['role' => 'atendente']);
    $otherUser = User::factory()->create(['role' => 'atendente']);
    $payload = [
        'favorites' => ['clients', 'devices'],
        'module_order' => ['devices', 'clients', 'products', 'finance', 'docs', 'users'],
        'compact' => true,
        'layout' => 'list',
    ];

    $this->actingAs($user)
        ->patch(route('dashboard.preferences.update'), $payload)
        ->assertRedirect(route('dashboard', $user->currentTeam->slug));

    $preference = UserDashboardPreference::query()->where('user_id', $user->getKey())->firstOrFail();
    expect($preference->favorites)->toBe(['clients', 'devices'])
        ->and($preference->module_order)->toBe($payload['module_order'])
        ->and($preference->compact)->toBeTrue()
        ->and($preference->layout)->toBe('list');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('preferences.favorites', ['clients', 'devices'])
            ->where('preferences.moduleOrder', $payload['module_order'])
            ->where('preferences.compact', true)
            ->where('preferences.layout', 'list'),
        );

    $this->actingAs($user)
        ->patch(route('dashboard.preferences.update'), [...$payload, 'favorites' => ['finance']])
        ->assertSessionHasErrors('favorites.0');

    expect(UserDashboardPreference::query()->where('user_id', $user->getKey())->firstOrFail()->favorites)
        ->toBe(['clients', 'devices']);

    $this->assertDatabaseMissing('user_dashboard_preferences', ['user_id' => $otherUser->getKey()]);
});

test('dashboard activity includes only records from the active team', function () {
    $user = User::factory()->create(['role' => 'admin']);
    $otherUser = User::factory()->create(['role' => 'admin']);
    DB::table('activity_logs')->insert([
        [
            'user_id' => $user->getKey(),
            'team_id' => $user->current_team_id,
            'action' => 'created',
            'module' => 'clients',
            'record_id' => 99,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'user_id' => $otherUser->getKey(),
            'team_id' => $otherUser->current_team_id,
            'action' => 'created',
            'module' => 'clients',
            'record_id' => 100,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('activities', 1)
            ->where('activities.0.userName', $user->name)
            ->where('activities.0.href', route('clients.edit', 99)),
        );
});

test('read-only dashboard activity links filter the related record in its module', function () {
    $user = User::factory()->create(['role' => 'tecnico']);
    $clientId = DB::table('clients')->insertGetId([
        'team_id' => $user->current_team_id,
        'name' => 'Alex Assistência',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('activity_logs')->insert([
        'user_id' => $user->getKey(),
        'team_id' => $user->current_team_id,
        'action' => 'created',
        'module' => 'clients',
        'record_id' => $clientId,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('activities.0.href', route('clients.index', ['q' => $clientId])),
        );

    $this->get(route('clients.index', ['q' => $clientId]))
        ->assertOk()
        ->assertSee('Alex Assistência');
});

test('dashboard includes pending invitations for the authenticated user', function () {
    $owner = User::factory()->create(['name' => 'Taylor Otwell']);
    $invitedUser = User::factory()->create(['email' => 'invited@example.com']);
    $team = Team::factory()->create(['name' => 'Laravel Team']);

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

    $invitation = TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'email' => 'invited@example.com',
        'invited_by' => $owner->id,
    ]);

    $response = $this
        ->actingAs($invitedUser)
        ->get(route('dashboard'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('dashboard')
        ->has('pendingInvitations', 1)
        ->where('pendingInvitations.0.code', $invitation->code)
        ->where('pendingInvitations.0.inviterName', 'Taylor Otwell')
        ->where('pendingInvitations.0.team.name', 'Laravel Team')
        ->where('pendingInvitations.0.team.slug', $team->slug)
        ->missing('pendingInvitations.0.teamName'),
    );
});

test('dashboard does not include accepted invitations', function () {
    $owner = User::factory()->create();
    $invitedUser = User::factory()->create(['email' => 'invited@example.com']);
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

    TeamInvitation::factory()->accepted()->create([
        'team_id' => $team->id,
        'email' => 'invited@example.com',
        'invited_by' => $owner->id,
    ]);

    $response = $this
        ->actingAs($invitedUser)
        ->get(route('dashboard'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('dashboard')
        ->has('pendingInvitations', 0),
    );
});

test('dashboard excludes expired invitations without deleting them', function () {
    $owner = User::factory()->create();
    $invitedUser = User::factory()->create(['email' => 'invited@example.com']);
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

    $invitation = TeamInvitation::factory()->expired()->create([
        'team_id' => $team->id,
        'email' => 'invited@example.com',
        'invited_by' => $owner->id,
    ]);

    $response = $this
        ->actingAs($invitedUser)
        ->get(route('dashboard'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('dashboard')
        ->has('pendingInvitations', 0),
    );

    $this->assertDatabaseHas('team_invitations', [
        'id' => $invitation->id,
    ]);
});

test('dashboard does not include or delete other users invitations', function () {
    $owner = User::factory()->create();
    $invitedUser = User::factory()->create(['email' => 'invited@example.com']);
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

    $invitation = TeamInvitation::factory()->expired()->create([
        'team_id' => $team->id,
        'email' => 'someone@example.com',
        'invited_by' => $owner->id,
    ]);

    $response = $this
        ->actingAs($invitedUser)
        ->get(route('dashboard'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('dashboard')
        ->has('pendingInvitations', 0),
    );

    $this->assertDatabaseHas('team_invitations', [
        'id' => $invitation->id,
    ]);
});
