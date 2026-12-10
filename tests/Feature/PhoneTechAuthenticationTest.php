<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

function phoneTechUser(array $attributes = []): User
{
    static $sequence = 0;

    $sequence++;

    return User::query()->create(array_merge([
        'name' => 'PhoneTech User '.$sequence,
        'email' => 'user'.$sequence.'@example.com',
        'password' => 'password',
        'role' => 'atendente',
        'active' => true,
    ], $attributes));
}

test('login screen uses the PhoneTech authentication page', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertViewIs('login')
        ->assertSee('Bem-vindo de volta');
});

test('active users can log in and log out with a regenerated session', function () {
    $user = phoneTechUser(['active' => true]);
    $sessionId = session()->getId();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
        'remember' => '1',
    ])->assertRedirect('/orders');

    $this->assertAuthenticatedAs($user);
    expect(session()->getId())->not->toBe($sessionId);

    $this->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('inactive users cannot log in or continue an existing session', function () {
    $user = phoneTechUser(['active' => false]);

    $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])
        ->assertSessionHasErrors('email');

    $this->actingAs($user)
        ->get('/orders')
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('login attempts are rate limited by email and address', function () {
    $email = 'limit@example.com';

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('login.store'), [
            'email' => $email,
            'password' => 'incorrect',
        ]);
    }

    $this->post(route('login.store'), [
        'email' => $email,
        'password' => 'incorrect',
    ])->assertSessionHasErrors('email');
});

test('guests can open authentication pages but cannot access the system', function () {
    $this->get('/orders')->assertRedirect(route('login'));
    $this->get('/login')->assertOk()->assertViewIs('login');
    $this->get('/register')->assertOk()->assertViewIs('register');
});

test('password recovery sends the real Laravel reset notification', function () {
    Notification::fake();
    $user = phoneTechUser();

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertRedirect();

    Notification::assertSentTo($user, ResetPassword::class);
});

test('a valid reset token changes the stored password', function () {
    Notification::fake();
    $user = phoneTechUser();
    $token = null;

    $this->post('/forgot-password', ['email' => $user->email])->assertRedirect();

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
        $token = $notification->token;

        return true;
    });

    $this->post('/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'NewPhoneTech2026!Strong',
        'password_confirmation' => 'NewPhoneTech2026!Strong',
    ])->assertRedirect(route('login'));

    expect(Hash::check('NewPhoneTech2026!Strong', $user->fresh()->password))->toBeTrue();
});

test('the three profiles follow the PhoneTech permission matrix', function () {
    $admin = new User(['role' => 'admin']);
    $technician = new User(['role' => 'tecnico']);
    $attendant = new User(['role' => 'atendente']);

    expect($admin->allowed('users', 'delete'))->toBeTrue()
        ->and($technician->allowed('orders', 'edit'))->toBeTrue()
        ->and($technician->allowed('finance', 'view'))->toBeFalse()
        ->and($technician->allowed('users', 'view'))->toBeFalse()
        ->and($attendant->allowed('finance', 'create'))->toBeTrue()
        ->and($attendant->allowed('finance', 'edit'))->toBeFalse()
        ->and($attendant->allowed('users', 'view'))->toBeFalse();
});

test('only administrators can manage users and user passwords are hashed', function () {
    $technician = phoneTechUser(['role' => 'tecnico']);

    $this->actingAs($technician)->get('/users')->assertForbidden();

    $admin = phoneTechUser(['role' => 'admin', 'active' => true]);

    $this->actingAs($admin)->post('/users', [
        'name' => 'Atendente PhoneTech',
        'email' => 'atendente@example.com',
        'password' => 'PhoneTech2026!',
        'role' => 'atendente',
        'active' => '1',
    ])->assertRedirect(route('users.index'));

    $createdUser = User::query()->where('email', 'atendente@example.com')->firstOrFail();

    expect(Hash::check('PhoneTech2026!', $createdUser->password))->toBeTrue()
        ->and($createdUser->role)->toBe('atendente')
        ->and($createdUser->active)->toBeTrue();
});

test('the initial setup command creates one administrator and cannot run again', function () {
    $this->artisan('phone-tech:setup-admin')
        ->expectsQuestion('Nome completo', 'Administrador PhoneTech')
        ->expectsQuestion('E-mail', 'admin@example.com')
        ->expectsQuestion('Senha (mínimo de 12 caracteres)', 'PhoneTech2026!Strong')
        ->expectsQuestion('Confirme a senha', 'PhoneTech2026!Strong')
        ->expectsOutputToContain('Administrador inicial criado com sucesso.')
        ->assertSuccessful();

    $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();

    expect($admin->role)->toBe('admin')
        ->and($admin->active)->toBeTrue()
        ->and(Hash::check('PhoneTech2026!Strong', $admin->password))->toBeTrue();

    $this->artisan('phone-tech:setup-admin')
        ->expectsOutputToContain('já existe um administrador')
        ->assertFailed();
});

test('the initial administrator command remains usable after pending public signups', function () {
    $pendingUser = phoneTechUser(['active' => false]);

    $this->artisan('phone-tech:setup-admin')
        ->expectsQuestion('Nome completo', 'Administrador PhoneTech')
        ->expectsQuestion('E-mail', 'admin@example.com')
        ->expectsQuestion('Senha (mínimo de 12 caracteres)', 'PhoneTech2026!Strong')
        ->expectsQuestion('Confirme a senha', 'PhoneTech2026!Strong')
        ->expectsOutputToContain('Administrador inicial criado com sucesso.')
        ->assertSuccessful();

    expect(User::query()->where('role', 'admin')->where('active', true)->exists())->toBeTrue()
        ->and($pendingUser->fresh()->active)->toBeFalse();
});

test('the final active administrator cannot be demoted or deactivated', function () {
    $admin = phoneTechUser(['role' => 'admin', 'active' => true]);

    $this->actingAs($admin)
        ->put('/users/'.$admin->id, [
            'name' => $admin->name,
            'email' => $admin->email,
            'password' => '',
            'role' => 'atendente',
            'active' => '1',
        ])
        ->assertForbidden();

    expect($admin->fresh()->role)->toBe('admin')
        ->and($admin->fresh()->active)->toBeTrue();
});
