<?php

namespace App\Http\Controllers;

use App\Actions\Fortify\ResetUserPassword;
use App\Mail\PasswordRecoveryCode;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class PasswordRecoveryController extends Controller
{
    private const EMAIL_SESSION_KEY = 'password_recovery.email';

    private const VERIFIED_EMAIL_SESSION_KEY = 'password_recovery.verified_email';

    private const VERIFIED_AT_SESSION_KEY = 'password_recovery.verified_at';

    public function requestForm(): Response
    {
        return Inertia::render('auth/forgot-password');
    }

    public function sendCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $email = Str::lower(trim($validated['email']));

        return $this->issueCode($request, $email);
    }

    public function verificationForm(Request $request): Response|RedirectResponse
    {
        $email = $request->session()->get(self::EMAIL_SESSION_KEY);

        if (! is_string($email)) {
            return to_route('password.request');
        }

        $resendKey = $this->resendLimiterKey($email);

        return Inertia::render('auth/verify-password-code', [
            'email' => $email,
            'resendAvailableIn' => RateLimiter::availableIn($resendKey),
        ]);
    }

    public function verifyCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);
        $email = $request->session()->get(self::EMAIL_SESSION_KEY);

        if (! is_string($email)) {
            return to_route('password.request')->withErrors([
                'email' => 'Solicite um novo código para continuar.',
            ]);
        }

        $attemptKey = $this->verificationLimiterKey($email);

        if (RateLimiter::tooManyAttempts($attemptKey, 5)) {
            return back()->withErrors([
                'code' => 'Limite de tentativas atingido. Solicite um novo código mais tarde.',
            ]);
        }

        RateLimiter::hit($attemptKey, 600);

        $codeHash = $this->hashCode($validated['code']);
        $isValid = DB::transaction(function () use ($email, $codeHash): bool {
            $token = DB::table('password_reset_tokens')
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            $expiresAt = $token?->created_at
                ? Carbon::parse($token->created_at)->addMinutes(10)
                : null;

            if (! $token || ! $expiresAt || $expiresAt->lessThanOrEqualTo(now())) {
                DB::table('password_reset_tokens')->where('email', $email)->delete();

                return false;
            }

            if (! hash_equals($token->token, $codeHash)) {
                return false;
            }

            DB::table('password_reset_tokens')->where('email', $email)->delete();

            return true;
        });

        if (! $isValid) {
            return back()->withErrors([
                'code' => 'Código inválido ou expirado. Confira os dígitos ou solicite outro código.',
            ]);
        }

        RateLimiter::clear($attemptKey);
        $request->session()->regenerate();
        $request->session()->forget(self::EMAIL_SESSION_KEY);
        $request->session()->put([
            self::VERIFIED_EMAIL_SESSION_KEY => $email,
            self::VERIFIED_AT_SESSION_KEY => now()->timestamp,
        ]);

        return to_route('password.reset');
    }

    public function resendCode(Request $request): RedirectResponse
    {
        $email = $request->session()->get(self::EMAIL_SESSION_KEY);

        if (! is_string($email)) {
            return to_route('password.request');
        }

        return $this->issueCode($request, $email);
    }

    public function resetForm(Request $request): Response|RedirectResponse
    {
        if (! $this->hasVerifiedCode($request)) {
            $this->forgetVerifiedState($request);

            return to_route('password.request')->withErrors([
                'email' => 'Sua verificação expirou. Solicite um novo código.',
            ]);
        }

        return Inertia::render('auth/reset-password', [
            'passwordRules' => 'minlength=12; required: lower, upper, digit, special',
        ]);
    }

    public function resetPassword(Request $request, ResetUserPassword $resetUserPassword): RedirectResponse
    {
        if (! $this->hasVerifiedCode($request)) {
            $this->forgetVerifiedState($request);

            return to_route('password.request')->withErrors([
                'email' => 'Sua verificação expirou. Solicite um novo código.',
            ]);
        }

        $validated = $request->validate([
            'password' => [
                'required',
                'string',
                Password::min(12)->mixedCase()->numbers()->symbols(),
                Password::defaults(),
                'confirmed',
            ],
        ]);
        $email = $request->session()->get(self::VERIFIED_EMAIL_SESSION_KEY);
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $this->forgetVerifiedState($request);

            return to_route('password.request')->withErrors([
                'email' => 'Não foi possível concluir a redefinição. Solicite um novo código.',
            ]);
        }

        $resetUserPassword->reset($user, [
            'password' => $validated['password'],
            'password_confirmation' => $request->string('password_confirmation')->toString(),
        ]);
        $this->forgetVerifiedState($request);
        $request->session()->regenerateToken();

        return to_route('login')->with('status', 'Senha redefinida com sucesso. Entre com sua nova senha.');
    }

    private function issueCode(Request $request, string $email): RedirectResponse
    {
        if (! $this->smtpIsConfigured()) {
            return back()->withErrors([
                'email' => 'O envio de e-mail ainda não está configurado. Preencha os dados SMTP no arquivo .env.',
            ])->onlyInput('email');
        }

        $request->session()->put(self::EMAIL_SESSION_KEY, $email);

        $emailLimiterKey = $this->requestLimiterKey($email);
        $resendLimiterKey = $this->resendLimiterKey($email);
        $ipLimiterKey = 'password-recovery:ip:'.hash('sha256', (string) $request->ip());

        if (
            RateLimiter::tooManyAttempts($emailLimiterKey, 3)
            || RateLimiter::tooManyAttempts($resendLimiterKey, 1)
            || RateLimiter::tooManyAttempts($ipLimiterKey, 10)
        ) {
            $redirect = $request->routeIs('password.code.resend')
                ? to_route('password.code')
                : back();

            return $redirect->withErrors([
                'email' => 'O limite de solicitações foi atingido. Aguarde antes de pedir outro código.',
            ])->onlyInput('email');
        }

        RateLimiter::hit($emailLimiterKey, 900);
        RateLimiter::hit($resendLimiterKey, 60);
        RateLimiter::hit($ipLimiterKey, 600);

        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();

            return to_route('password.code')->with('status', $this->genericRequestMessage());
        }

        $previousHash = DB::table('password_reset_tokens')->where('email', $email)->value('token');

        do {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $codeHash = $this->hashCode($code);
        } while (is_string($previousHash) && hash_equals($previousHash, $codeHash));

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => $codeHash,
                'created_at' => now(),
            ],
        );

        try {
            Mail::to($user->email)->send(new PasswordRecoveryCode($code));
        } catch (Throwable $exception) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            Log::warning('Password recovery email delivery failed.', [
                'exception' => $exception::class,
            ]);

            $redirect = $request->routeIs('password.code.resend')
                ? to_route('password.code')
                : back();

            return $redirect->withErrors([
                'email' => 'Não foi possível enviar o código agora. Verifique a configuração SMTP e tente novamente mais tarde.',
            ])->onlyInput('email');
        }

        return to_route('password.code')->with('status', $this->genericRequestMessage());
    }

    private function smtpIsConfigured(): bool
    {
        $mailer = config('mail.mailers.smtp');

        return config('mail.default') === 'smtp'
            && is_array($mailer)
            && ($mailer['transport'] ?? null) === 'smtp'
            && is_string($mailer['host'] ?? null)
            && $mailer['host'] !== ''
            && is_numeric($mailer['port'] ?? null)
            && (int) $mailer['port'] > 0
            && in_array($mailer['scheme'] ?? null, ['smtp', 'smtps'], true)
            && ($mailer['require_tls'] ?? false) === true
            && is_string($mailer['username'] ?? null)
            && $mailer['username'] !== ''
            && is_string($mailer['password'] ?? null)
            && $mailer['password'] !== ''
            && filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL) !== false;
    }

    private function hasVerifiedCode(Request $request): bool
    {
        $verifiedEmail = $request->session()->get(self::VERIFIED_EMAIL_SESSION_KEY);
        $verifiedAt = $request->session()->get(self::VERIFIED_AT_SESSION_KEY);

        return is_string($verifiedEmail)
            && is_int($verifiedAt)
            && now()->timestamp - $verifiedAt < 600;
    }

    private function forgetVerifiedState(Request $request): void
    {
        $request->session()->forget([
            self::VERIFIED_EMAIL_SESSION_KEY,
            self::VERIFIED_AT_SESSION_KEY,
        ]);
    }

    private function hashCode(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    private function genericRequestMessage(): string
    {
        return 'Se o e-mail estiver cadastrado, enviaremos um código de verificação. Confira sua caixa de entrada.';
    }

    private function requestLimiterKey(string $email): string
    {
        return 'password-recovery:request:'.hash('sha256', $email);
    }

    private function resendLimiterKey(string $email): string
    {
        return 'password-recovery:resend:'.hash('sha256', $email);
    }

    private function verificationLimiterKey(string $email): string
    {
        return 'password-recovery:verify:'.hash('sha256', $email);
    }
}
