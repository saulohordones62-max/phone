<?php

use App\Mail\PasswordRecoveryCode;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Cache::flush();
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

test('registered email requests receive a six digit code whose database value is hashed', function () {
    Mail::fake();
    $user = User::factory()->create();
    $code = null;

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertRedirect(route('password.code'))
        ->assertSessionHas('status');

    Mail::assertSent(PasswordRecoveryCode::class, function (PasswordRecoveryCode $mail) use ($user, &$code): bool {
        $code = $mail->code;

        return $mail->hasTo($user->email) && preg_match('/^\d{6}$/', $code) === 1;
    });

    $storedToken = DB::table('password_reset_tokens')->where('email', $user->email)->value('token');

    expect($storedToken)->toBeString()
        ->not->toBe($code)
        ->and(strlen($storedToken))->toBe(64);
});

test('known and unknown addresses receive the same response without exposing account existence', function () {
    Mail::fake();
    $user = User::factory()->create();

    $knownResponse = $this->post(route('password.email'), ['email' => $user->email]);
    $unknownResponse = $this->post(route('password.email'), ['email' => 'missing@example.com']);

    $message = 'Se o e-mail estiver cadastrado, enviaremos um código de verificação. Confira sua caixa de entrada.';

    $knownResponse->assertRedirect(route('password.code'))->assertSessionHas('status', $message);
    $unknownResponse->assertRedirect(route('password.code'))->assertSessionHas('status', $message);
    Mail::assertSent(PasswordRecoveryCode::class, 1);
    expect(DB::table('password_reset_tokens')->where('email', 'missing@example.com')->exists())->toBeFalse();
});

test('the code screen is shown and an incorrect code is rejected', function () {
    Mail::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertRedirect(route('password.code'));

    $this->get(route('password.code'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('auth/verify-password-code')
            ->where('email', $user->email));

    $this->from(route('password.code'))
        ->post(route('password.code.verify'), ['code' => '000000'])
        ->assertSessionHasErrors('code');
});

test('an expired code cannot be verified', function () {
    Mail::fake();
    $user = User::factory()->create();
    $code = null;
    $this->travelTo(now()->startOfSecond());

    $this->post(route('password.email'), ['email' => $user->email]);
    Mail::assertSent(PasswordRecoveryCode::class, function (PasswordRecoveryCode $mail) use (&$code): bool {
        $code = $mail->code;

        return true;
    });
    $this->travel(11)->minutes();

    $this->from(route('password.code'))
        ->post(route('password.code.verify'), ['code' => $code])
        ->assertSessionHasErrors('code');

    expect(DB::table('password_reset_tokens')->where('email', $user->email)->exists())->toBeFalse();
});

test('verification stops after five incorrect attempts', function () {
    Mail::fake();
    $user = User::factory()->create();
    $validCode = null;
    $this->post(route('password.email'), ['email' => $user->email]);
    Mail::assertSent(PasswordRecoveryCode::class, function (PasswordRecoveryCode $mail) use (&$validCode): bool {
        $validCode = $mail->code;

        return true;
    });
    $invalidCode = str_pad((string) (((int) $validCode + 1) % 1000000), 6, '0', STR_PAD_LEFT);

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('password.code.verify'), ['code' => $invalidCode])
            ->assertSessionHasErrors('code');
    }

    $this->post(route('password.code.verify'), ['code' => $invalidCode])
        ->assertSessionHasErrors('code');
});

test('resending after the cooldown invalidates the previous code', function () {
    Mail::fake();
    $user = User::factory()->create();
    $codes = [];

    $this->post(route('password.email'), ['email' => $user->email]);
    Mail::assertSent(PasswordRecoveryCode::class, function (PasswordRecoveryCode $mail) use (&$codes): bool {
        $codes[] = $mail->code;

        return true;
    });

    $this->post(route('password.code.resend'))
        ->assertRedirect(route('password.code'));
    Mail::assertSentTimes(PasswordRecoveryCode::class, 1);

    $this->travel(61)->seconds();

    $this->post(route('password.code.resend'))
        ->assertRedirect(route('password.code'));

    $codes = Mail::sent(PasswordRecoveryCode::class)->pluck('code')->all();

    expect($codes)->toHaveCount(2)->and($codes[0])->not->toBe($codes[1]);
    $this->post(route('password.code.verify'), ['code' => $codes[0]])
        ->assertSessionHasErrors('code');
    $this->post(route('password.code.verify'), ['code' => $codes[1]])
        ->assertRedirect(route('password.reset'));
});

test('the password reset step expires ten minutes after code verification', function () {
    Mail::fake();
    $user = User::factory()->create();
    $code = null;

    $this->post(route('password.email'), ['email' => $user->email]);
    Mail::assertSent(PasswordRecoveryCode::class, function (PasswordRecoveryCode $mail) use (&$code): bool {
        $code = $mail->code;

        return true;
    });
    $this->post(route('password.code.verify'), ['code' => $code]);
    $this->travel(11)->minutes();

    $this->get(route('password.reset'))
        ->assertRedirect(route('password.request'));
});

test('validating the code permits one password reset and invalidates the code', function () {
    Mail::fake();
    $user = User::factory()->create(['password' => 'OriginalPassword2026!']);
    $code = null;
    $oldRememberToken = $user->remember_token;

    DB::table('sessions')->insert([
        'id' => 'old-password-session',
        'user_id' => $user->getKey(),
        'ip_address' => '127.0.0.1',
        'user_agent' => 'test',
        'payload' => '',
        'last_activity' => now()->timestamp,
    ]);

    $this->post(route('password.email'), ['email' => $user->email]);
    Mail::assertSent(PasswordRecoveryCode::class, function (PasswordRecoveryCode $mail) use (&$code): bool {
        $code = $mail->code;

        return true;
    });

    $this->post(route('password.code.verify'), ['code' => $code])
        ->assertRedirect(route('password.reset'));
    expect(DB::table('password_reset_tokens')->where('email', $user->email)->exists())->toBeFalse();

    $this->get(route('password.reset'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('auth/reset-password'));

    $this->post(route('password.update'), [
        'password' => 'NewPhoneTech2026!Strong',
        'password_confirmation' => 'NewPhoneTech2026!Strong',
    ])->assertRedirect(route('login'));

    expect(Hash::check('NewPhoneTech2026!Strong', $user->fresh()->password))->toBeTrue()
        ->and($user->fresh()->remember_token)->not->toBe($oldRememberToken)
        ->and(DB::table('sessions')->where('user_id', $user->getKey())->exists())->toBeFalse();

    $this->post(route('password.code.verify'), ['code' => $code])
        ->assertRedirect(route('password.request'));
});

test('passwords that do not meet strength requirements are rejected', function () {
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
        'password' => 'weakpassword',
        'password_confirmation' => 'weakpassword',
    ])->assertSessionHasErrors('password');
});

test('recovery does not send mail or store a code while SMTP is unconfigured', function () {
    Mail::fake();
    config(['mail.default' => 'log']);
    $user = User::factory()->create();

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHasErrors('email');

    Mail::assertNothingSent();
    expect(DB::table('password_reset_tokens')->where('email', $user->email)->exists())->toBeFalse();
});

test('SMTP delivery failures show an error and discard the pending code', function () {
    $user = User::factory()->create();
    Log::shouldReceive('warning')
        ->once()
        ->with('Password recovery email delivery failed.', ['exception' => RuntimeException::class]);
    Mail::shouldReceive('to')
        ->once()
        ->with($user->email)
        ->andThrow(new RuntimeException('smtp-secret-password'));

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => $user->email])
        ->assertRedirect(route('password.request'))
        ->assertSessionHasErrors([
            'email' => 'Não foi possível enviar o código agora. Verifique a configuração SMTP e tente novamente mais tarde.',
        ])
        ->assertSessionMissing('status');

    expect(DB::table('password_reset_tokens')->where('email', $user->email)->exists())->toBeFalse();
});

test('SMTP resend failures are shown on the verification screen', function () {
    Mail::fake();
    $user = User::factory()->create();
    $this->post(route('password.email'), ['email' => $user->email]);
    $this->travel(61)->seconds();
    Mail::shouldReceive('to')
        ->once()
        ->with($user->email)
        ->andThrow(new RuntimeException('smtp-secret-password'));

    $this->from(route('password.code'))
        ->post(route('password.code.resend'))
        ->assertRedirect(route('password.code'))
        ->assertSessionHasErrors('email')
        ->assertSessionMissing('status');

    expect(DB::table('password_reset_tokens')->where('email', $user->email)->exists())->toBeFalse();
});

test('the recovery code email uses the PhoneTech Pro branded template', function () {
    $mail = new PasswordRecoveryCode('123456');

    expect($mail->render())
        ->toContain('PhoneTech Pro', '10 minutos', '123456');
});
