<?php

use App\Models\User;

test('the public registration page creates an inactive attendant account', function () {
    $this->get(route('register'))
        ->assertOk()
        ->assertViewIs('register');

    $this->post(route('register.store'), [
        'name' => 'Visitante PhoneTech',
        'email' => 'visitor@example.com',
        'role' => 'admin',
        'active' => true,
        'password' => 'PhoneTech2026!Strong',
        'password_confirmation' => 'PhoneTech2026!Strong',
    ])->assertRedirect(route('login'));

    $user = User::query()->where('email', 'visitor@example.com')->firstOrFail();

    expect($user->role)->toBe('atendente')
        ->and($user->active)->toBeFalse();
});
