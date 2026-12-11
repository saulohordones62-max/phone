<?php

use App\Actions\Teams\CreateTeam;
use App\Mail\PasswordRecoveryCode;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

function phoneTechUser(array $attributes = []): User
{
    static $sequence = 0;

    $sequence++;

    $user = User::query()->create(array_merge([
        'name' => 'PhoneTech User '.$sequence,
        'email' => 'user'.$sequence.'@example.com',
        'password' => 'password',
        'role' => 'atendente',
        'active' => true,
    ], $attributes));
    app(CreateTeam::class)->handle($user, $user->name."'s Team", isPersonal: true);

    $recoveryCodeHash = array_key_exists('recovery_code_hash', $attributes)
        ? $attributes['recovery_code_hash']
        : Hash::make('TESTRECOVERYCODE12');
    $user->forceFill(['recovery_code_hash' => $recoveryCodeHash])->save();

    return $user;
}

test('login screen uses the PhoneTech authentication page', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('auth/login')
            ->where('csrfToken', csrf_token()));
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
    $this->assertTrue(session()->get('remember_authenticated_account'));

    $this->get('/orders')
        ->assertOk()
        ->assertViewIs('orders.index')
        ->assertSee('phonetech.remembered-accounts');

    $this->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('login redirects an old dashboard destination to the orders homepage', function () {
    $user = phoneTechUser(['active' => true]);

    $this->withSession(['url.intended' => '/dashboard'])->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect('/orders');

    $this->assertAuthenticatedAs($user);
});

test('the team dashboard route renders the PhoneTech overview', function () {
    $user = phoneTechUser(['active' => true]);

    $this->actingAs($user)
        ->get('/saulo-melo/dashboard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('dashboard'));
});

test('inactive users cannot log in or continue an existing session', function () {
    $user = phoneTechUser(['active' => false]);

    $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])
        ->assertSessionHasErrors('identity');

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
    ])->assertSessionHasErrors('identity');
});

test('guests can open authentication pages but cannot access the system', function () {
    $this->get('/orders')->assertRedirect(route('login'));
    $this->get('/login')->assertOk()->assertInertia(fn ($page) => $page->component('auth/login'));
    $this->get('/register')->assertOk()->assertViewIs('register');
});

test('password recovery sends a six digit PhoneTech verification code', function () {
    Mail::fake();
    config([
        'mail.default' => 'smtp',
        'mail.from.address' => 'phonetech@example.com',
        'mail.mailers.smtp.transport' => 'smtp',
        'mail.mailers.smtp.host' => 'smtp.gmail.com',
        'mail.mailers.smtp.port' => 587,
        'mail.mailers.smtp.scheme' => 'smtp',
        'mail.mailers.smtp.username' => 'phonetech@example.com',
        'mail.mailers.smtp.password' => 'test-app-password',
        'mail.mailers.smtp.require_tls' => true,
    ]);
    $user = phoneTechUser();

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertRedirect(route('password.code'));

    Mail::assertSent(PasswordRecoveryCode::class, fn (PasswordRecoveryCode $mail): bool => $mail->hasTo($user->email) && preg_match('/^\d{6}$/', $mail->code) === 1);
});

test('password reset is denied before the email code has been verified', function () {
    $user = phoneTechUser();

    $this->post(route('password.update'), [
        'password' => 'NewPhoneTech2026!Strong',
        'password_confirmation' => 'NewPhoneTech2026!Strong',
    ])->assertRedirect(route('password.request'));

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

test('the three profiles follow the PhoneTech permission matrix', function () {
    $admin = new User(['role' => 'admin']);
    $technician = new User(['role' => 'tecnico']);
    $attendant = new User(['role' => 'atendente']);

    expect($admin->allowed('users', 'delete'))->toBeTrue()
        ->and((new User(['role' => 'proprietario']))->allowed('users', 'delete'))->toBeTrue()
        ->and($technician->allowed('orders', 'edit'))->toBeTrue()
        ->and($technician->allowed('finance', 'view'))->toBeFalse()
        ->and($technician->allowed('users', 'view'))->toBeFalse()
        ->and($attendant->allowed('finance', 'create'))->toBeFalse()
        ->and($attendant->allowed('finance', 'edit'))->toBeFalse()
        ->and($attendant->allowed('users', 'view'))->toBeFalse();
});

test('only administrators can manage users and user passwords are hashed', function () {
    $technician = phoneTechUser(['role' => 'tecnico']);

    $this->actingAs($technician)->get('/users')->assertForbidden();

    $admin = phoneTechUser(['role' => 'admin', 'active' => true]);

    $this->actingAs($admin)->post('/users', [
        'name' => 'Atendente PhoneTech',
        'username' => 'atendente',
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
        ->expectsQuestion('Nome de usuÃ¡rio', 'admin')
        ->expectsQuestion('E-mail', 'admin@example.com')
        ->expectsQuestion('Senha (mínimo de 12 caracteres)', 'PhoneTech2026!Strong')
        ->expectsQuestion('Confirme a senha', 'PhoneTech2026!Strong')
        ->expectsConfirmation('VocÃª anotou o cÃ³digo de recuperaÃ§Ã£o?', 'yes')
        ->expectsOutputToContain('Administrador inicial criado com sucesso.')
        ->assertSuccessful();

    $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();

    expect($admin->role)->toBe('admin')
        ->and($admin->active)->toBeTrue()
        ->and(Hash::check('PhoneTech2026!Strong', $admin->password))->toBeTrue()
        ->and($admin->recovery_code_hash)->not->toBeNull()
        ->and($admin->recovery_code_hash)->not->toBe('');

    $this->artisan('phone-tech:setup-admin')
        ->expectsOutputToContain('já existe um administrador')
        ->assertFailed();
});

test('the initial administrator command remains usable after pending public signups', function () {
    $pendingUser = phoneTechUser(['active' => false]);

    $this->artisan('phone-tech:setup-admin')
        ->expectsQuestion('Nome completo', 'Administrador PhoneTech')
        ->expectsQuestion('Nome de usuÃ¡rio', 'admin')
        ->expectsQuestion('E-mail', 'admin@example.com')
        ->expectsQuestion('Senha (mínimo de 12 caracteres)', 'PhoneTech2026!Strong')
        ->expectsQuestion('Confirme a senha', 'PhoneTech2026!Strong')
        ->expectsConfirmation('VocÃª anotou o cÃ³digo de recuperaÃ§Ã£o?', 'yes')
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
            'username' => $admin->username,
            'email' => $admin->email,
            'password' => '',
            'role' => 'atendente',
            'active' => '1',
        ])
        ->assertForbidden();

    expect($admin->fresh()->role)->toBe('admin')
        ->and($admin->fresh()->active)->toBeTrue();
});

test('users can authenticate with their username and failed attempts lock the account for ten minutes', function () {
    $user = phoneTechUser(['username' => 'repair.tech']);

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('login.store'), [
            'identity' => 'repair.tech',
            'password' => 'incorrect',
        ])->assertSessionHasErrors('identity');
    }

    expect($user->fresh()->failed_login_attempts)->toBe(5)
        ->and($user->fresh()->locked_until)->not->toBeNull();

    $this->post(route('login.store'), [
        'identity' => 'repair.tech',
        'password' => 'password',
    ])->assertSessionHasErrors('identity');

    $this->travel(11)->minutes();
    $this->post(route('login.store'), [
        'identity' => 'repair.tech',
        'password' => 'password',
    ])->assertRedirect('/orders');

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->failed_login_attempts)->toBe(0)
        ->and($user->fresh()->locked_until)->toBeNull();
});

test('authenticated sessions expire after fifteen minutes without activity', function () {
    $user = phoneTechUser();

    $this->actingAs($user)
        ->withSession(['auth.last_activity_at' => now()->subMinutes(16)->timestamp])
        ->get('/orders')
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('profile photos are resized to public square jpeg files and can be removed', function () {
    Storage::fake('public');
    $user = phoneTechUser();

    $this->actingAs($user)
        ->post(route('profile.avatar.upload'), ['avatar' => UploadedFile::fake()->image('portrait.png', 320, 240)])
        ->assertRedirect(route('profile.edit'));

    $user->refresh();
    expect($user->avatar_path)->toEndWith('.jpg')
        ->and(getimagesize(Storage::disk('public')->path($user->avatar_path))[0])->toBe(192)
        ->and(getimagesize(Storage::disk('public')->path($user->avatar_path))[1])->toBe(192);

    $this->actingAs($user)->get(route('profile.avatar'))->assertOk()->assertHeader('content-type', 'image/jpeg');

    $this->delete(route('profile.avatar.remove'))->assertRedirect(route('profile.edit'));
    expect($user->fresh()->avatar_path)->toBeNull();
});

test('legacy users confirm identity before a recovery code hash is configured', function () {
    $user = phoneTechUser(['recovery_code_hash' => null]);
    $recoveryCode = null;

    $this->actingAs($user)->get(route('recovery-code.edit'))
        ->assertOk()
        ->assertInertia(function ($page) use ($user, &$recoveryCode): void {
            $page->component('settings/recovery-code')->where('email', $user->email);
            $recoveryCode = $page->toArray()['props']['code'];
        });

    expect($recoveryCode)->toMatch('/^[A-Z0-9]{16}$/');

    $this->post(route('recovery-code.store'), [
        'email' => $user->email,
        'current_password' => 'password',
        'recovery_code_confirmation' => $recoveryCode,
    ])->assertRedirect(route('profile.edit'));

    expect(Hash::check($recoveryCode, $user->fresh()->recovery_code_hash))->toBeTrue()
        ->and($user->fresh()->recovery_code_hash)->not->toBe($recoveryCode);
});

test('recovery codes are single use and password recovery requires a new code after login', function () {
    $user = phoneTechUser(['username' => 'service.tech']);
    $recoveryCode = 'RECOVERYCODE1234';
    $user->forceFill(['recovery_code_hash' => Hash::make($recoveryCode)])->save();

    $this->post(route('recovery.store'), [
        'username' => 'service.tech',
        'recovery_code' => $recoveryCode,
        'password' => 'StrongPhoneTech2040!',
        'password_confirmation' => 'StrongPhoneTech2040!',
    ])->assertRedirect(route('login'));

    expect(Hash::check('StrongPhoneTech2040!', $user->fresh()->password))->toBeTrue()
        ->and($user->fresh()->recovery_code_hash)->toBeNull();

    $this->post(route('recovery.store'), [
        'username' => 'service.tech',
        'recovery_code' => $recoveryCode,
        'password' => 'AnotherPhoneTech2040!',
        'password_confirmation' => 'AnotherPhoneTech2040!',
    ])->assertSessionHasErrors('username');

    $this->post(route('login.store'), [
        'identity' => 'service.tech',
        'password' => 'StrongPhoneTech2040!',
    ])->assertRedirect('/orders');

    $this->get('/orders')->assertRedirect(route('recovery-code.edit'));
});

test('remembered account metadata is verified against active accounts only', function () {
    $user = phoneTechUser(['username' => 'saved.tech']);

    $this->get(route('remembered-accounts.index', ['ids' => [$user->public_id]]))
        ->assertOk()
        ->assertJsonPath('accounts.0.name', $user->name)
        ->assertJsonPath('accounts.0.username', 'saved.tech')
        ->assertJsonMissingPath('accounts.0.password');

    $user->forceFill(['active' => false])->save();

    $this->get(route('remembered-accounts.index', ['ids' => [$user->public_id]]))
        ->assertOk()
        ->assertJsonPath('accounts', []);
});

test('authentication audit records actions without sensitive fields', function () {
    $user = phoneTechUser(['username' => 'audit.tech']);

    $this->post(route('login.store'), [
        'identity' => 'audit.tech',
        'password' => 'incorrect',
    ])->assertSessionHasErrors('identity');

    $this->post(route('login.store'), [
        'identity' => 'audit.tech',
        'password' => 'password',
    ])->assertRedirect('/orders');

    $this->post(route('logout'))->assertRedirect(route('login'));

    $events = DB::table('activity_logs')->where('user_id', $user->id)->pluck('action')->all();

    expect($events)->toContain('login_failed', 'login', 'logout');
    expect(DB::table('activity_logs')->where('user_id', $user->id)->pluck('details')->implode(' '))
        ->not->toContain('incorrect', 'password');
});

test('only privileged users can view an employee audit history', function () {
    $employee = phoneTechUser(['username' => 'employee.audit']);
    $admin = phoneTechUser(['role' => 'admin']);
    $technician = phoneTechUser(['role' => 'tecnico']);
    $employee->teams()->syncWithoutDetaching([$admin->current_team_id => ['role' => 'member']]);
    $employee->forceFill(['current_team_id' => $admin->current_team_id])->save();
    $technician->teams()->syncWithoutDetaching([$admin->current_team_id => ['role' => 'member']]);

    $this->post(route('login.store'), [
        'identity' => 'employee.audit',
        'password' => 'password',
    ])->assertRedirect('/orders');
    $this->post(route('logout'));

    $this->actingAs($admin)
        ->get(route('users.activity', $employee->id))
        ->assertOk()
        ->assertJsonFragment(['action' => 'login']);

    $this->actingAs($technician)
        ->get(route('users.activity', $employee->id))
        ->assertForbidden();
});
