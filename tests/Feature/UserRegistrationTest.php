<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

function registrationTestUser(string $role, string $email): User
{
    return User::query()->create([
        'name' => 'PhoneTech '.$role,
        'email' => $email,
        'password' => 'InitialPhoneTech2026!',
        'role' => $role,
        'active' => true,
    ]);
}

test('guests can open the login and registration pages', function () {
    $this->get('/login')->assertOk()->assertViewIs('login');
    $this->get('/register')->assertOk()->assertViewIs('register')->assertSee('Confirmar senha');
});

test('public registration creates an inactive attendant regardless of submitted role', function () {
    $password = 'PhoneTech2026!Strong';

    $this->post('/register', [
        'name' => 'Pessoa aguardando aprovação',
        'email' => 'pending@example.com',
        'role' => 'admin',
        'active' => '1',
        'password' => $password,
        'password_confirmation' => $password,
    ])->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Conta criada. Ela ficará disponível após a aprovação de um administrador.');

    $pendingUser = User::query()->where('email', 'pending@example.com')->firstOrFail();

    expect($pendingUser->role)->toBe('atendente')
        ->and($pendingUser->active)->toBeFalse()
        ->and(Hash::check($password, $pendingUser->password))->toBeTrue();

    $this->assertGuest();
    $this->get('/login')->assertSee('após a aprovação de um administrador');
});

test('public registration rejects duplicate email and mismatched password', function () {
    registrationTestUser('atendente', 'existing@example.com');

    $this->from('/register')->post('/register', [
        'name' => 'Novo funcionário',
        'email' => 'existing@example.com',
        'password' => 'PhoneTech2026!Strong',
        'password_confirmation' => 'PhoneTech2026!Strong',
    ])->assertSessionHasErrors('email');

    $this->post('/register', [
        'name' => 'Novo funcionário',
        'email' => 'new@example.com',
        'password' => 'PhoneTech2026!Strong',
        'password_confirmation' => 'DifferentPhoneTech2026!',
    ])->assertSessionHasErrors('password');

    $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
});

test('administrator approval activates an account that can then log in and out', function () {
    $admin = registrationTestUser('admin', 'admin@example.com');

    $this->post('/register', [
        'name' => 'Novo atendente',
        'email' => 'new-attendant@example.com',
        'password' => 'PhoneTech2026!Strong',
        'password_confirmation' => 'PhoneTech2026!Strong',
    ])->assertRedirect(route('login'));

    $pendingUser = User::query()->where('email', 'new-attendant@example.com')->firstOrFail();

    $this->post(route('login.store'), [
        'email' => $pendingUser->email,
        'password' => 'PhoneTech2026!Strong',
    ])->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->actingAs($admin)->put('/users/'.$pendingUser->id, [
        'name' => $pendingUser->name,
        'email' => $pendingUser->email,
        'password' => '',
        'role' => 'atendente',
        'active' => '1',
    ])->assertRedirect(route('users.index'));

    expect($pendingUser->fresh()->active)->toBeTrue();

    $this->post(route('logout'))->assertRedirect(route('login'));

    $this->post(route('login.store'), [
        'email' => $pendingUser->email,
        'password' => 'PhoneTech2026!Strong',
    ])->assertRedirect();
    $this->assertAuthenticatedAs($pendingUser);

    $this->post(route('logout'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('guests cannot access protected PhoneTech pages', function () {
    $this->get('/orders')->assertRedirect(route('login'));
    $this->get('/')->assertRedirect(route('login'));
});
