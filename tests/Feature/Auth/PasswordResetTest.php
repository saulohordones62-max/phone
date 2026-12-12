<?php

use App\Mail\PasswordRecoveryCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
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
});

test('password recovery screen can be rendered', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('auth/forgot-password'));
});

test('password recovery request sends a code through Laravel mail', function () {
    Mail::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertRedirect(route('password.code'));

    Mail::assertSent(PasswordRecoveryCode::class, fn (PasswordRecoveryCode $mail): bool => $mail->hasTo($user->email) && preg_match('/^\d{6}$/', $mail->code) === 1);
});

test('verification code screen can be rendered after a request', function () {
    Mail::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    $this->get(route('password.code'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('auth/verify-password-code')
            ->where('email', $user->email));
});

test('password can be reset with a valid email verification code', function () {
    Mail::fake();
    $user = User::factory()->create();
    $code = null;

    $this->post(route('password.email'), ['email' => $user->email]);
    Mail::assertSent(PasswordRecoveryCode::class, function (PasswordRecoveryCode $mail) use (&$code): bool {
        $code = $mail->code;

        return true;
    });
    $this->post(route('password.code.verify'), ['code' => $code]);

    $this->post(route('password.update'), [
        'password' => 'NewPhoneTech2026!Strong',
        'password_confirmation' => 'NewPhoneTech2026!Strong',
    ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

    expect(Hash::check('NewPhoneTech2026!Strong', $user->fresh()->password))->toBeTrue();
});

test('password cannot be reset without a verified code', function () {
    $user = User::factory()->create();

    $this->post(route('password.update'), [
        'password' => 'NewPhoneTech2026!Strong',
        'password_confirmation' => 'NewPhoneTech2026!Strong',
    ])->assertRedirect(route('password.request'));

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});
