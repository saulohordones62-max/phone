<?php

namespace App\Http\Controllers;

use App\Http\Responses\Concerns\RedirectsToOrdersAfterLogin;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Features;

class AuthController extends Controller
{
    use RedirectsToOrdersAfterLogin;

    public function showLoginForm(Request $request): Response
    {
        return Inertia::render('auth/login', [
            'canResetPassword' => true,
            'csrfToken' => $request->session()->token(),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'identity' => ['required_without:email', 'nullable', 'string', 'max:255'],
            'email' => ['required_without:identity', 'nullable', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $identity = Str::lower(trim((string) ($credentials['identity'] ?? $credentials['email'])));
        $throttleKey = Str::transliterate($identity.'|'.$request->ip());
        $user = User::query()->where(function ($query) use ($identity): void {
            $query->where('email', $identity)->orWhere('username', $identity);
        })->first();

        if (RateLimiter::tooManyAttempts($throttleKey, 5) || $user?->locked_until?->isFuture()) {
            if ($user) {
                $this->recordAuthEvent($request, $user, 'login_failed');
            }

            return back()->withErrors(['identity' => 'Usuário ou código inválido.'])->onlyInput('identity');
        }

        if ($user && $user->locked_until?->isPast()) {
            $user->forceFill(['failed_login_attempts' => 0, 'locked_until' => null])->save();
        }

        $credentialsKey = filter_var($identity, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        if (! $user || ! $user->active || ! Auth::attempt([
            $credentialsKey => $identity,
            'password' => $credentials['password'],
            'active' => true,
        ])) {
            RateLimiter::hit($throttleKey, 600);

            if ($user) {
                $locked = $this->incrementFailedAttempts($user);
                $this->recordAuthEvent($request, $user, $locked ? 'account_locked' : 'login_failed');
            } else {
                $this->recordAuthEvent($request, null, 'login_failed');
            }

            return back()->withErrors(['identity' => 'Usuário ou código inválido.'])->onlyInput('identity');
        }

        RateLimiter::clear($throttleKey);
        $user = $request->user();
        $user->forceFill(['failed_login_attempts' => 0, 'locked_until' => null])->save();

        if (Features::enabled(Features::twoFactorAuthentication()) && $user->hasEnabledTwoFactorAuthentication()) {
            $this->recordAuthEvent($request, $user, 'login_2fa_pending');
            Auth::logout();
            $request->session()->put([
                'login.id' => $user->getKey(),
                'login.remember' => $request->boolean('remember'),
            ]);

            return redirect()->route('two-factor.login');
        }

        $this->recordAuthEvent($request, $user, 'login');
        $request->session()->regenerate();
        $request->session()->put('auth.last_activity_at', now()->timestamp);
        $request->session()->flash('remember_authenticated_account', $request->boolean('remember'));

        return $this->redirectAfterLogin($request);
    }

    public function showRecoveryForm(): Response
    {
        return Inertia::render('auth/recover-account');
    }

    public function recoverAccount(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'recovery_code' => ['required', 'string', 'size:16', 'alpha_num:ascii'],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers(), 'confirmed'],
        ]);
        $username = Str::lower(trim($validated['username']));
        $throttleKey = Str::transliterate($username.'|'.$request->ip());
        $user = User::query()
            ->where('username', $username)
            ->orWhere('email', $username)
            ->first();

        if (RateLimiter::tooManyAttempts($throttleKey, 5) || $user?->locked_until?->isFuture()) {
            return back()->withErrors(['username' => 'Usuário ou código inválido.'])->onlyInput('username');
        }

        if (! $user || ! $user->active || ! $user->recovery_code_hash || ! Hash::check($validated['recovery_code'], $user->recovery_code_hash)) {
            RateLimiter::hit($throttleKey, 600);
            if ($user) {
                $locked = $this->incrementFailedAttempts($user);
                $this->recordAuthEvent($request, $user, $locked ? 'account_locked' : 'recovery_failed');
            } else {
                $this->recordAuthEvent($request, null, 'recovery_failed');
            }

            return back()->withErrors(['username' => 'Usuário ou código inválido.'])->onlyInput('username');
        }

        $user->forceFill([
            'password' => $validated['password'],
            'recovery_code_hash' => null,
            'remember_token' => Str::random(60),
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();
        DB::table('sessions')->where('user_id', $user->getKey())->delete();
        RateLimiter::clear($throttleKey);
        $this->recordAuthEvent($request, $user, 'password_recovered');

        return to_route('login')->with('status', 'Senha alterada. No próximo acesso, configure um novo código de recuperação.');
    }

    public function showRegistrationForm(): View
    {
        return view('register');
    }

    public function register(Request $request): RedirectResponse
    {
        $requestedUsername = Str::lower(trim((string) $request->input('username', '')));
        if ($requestedUsername === '') {
            $requestedUsername = preg_replace('/[^a-z0-9._-]/', '', Str::lower(Str::before((string) $request->input('email', ''), '@'))) ?: 'user';
            $requestedUsername = substr($requestedUsername, 0, 50);
            if (strlen($requestedUsername) < 3) {
                $requestedUsername = 'user';
            }
            $baseUsername = $requestedUsername;
            for ($suffix = 2; User::query()->where('username', $requestedUsername)->exists(); $suffix++) {
                $requestedUsername = substr($baseUsername, 0, 50 - strlen((string) $suffix)).$suffix;
            }
        }
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email', ''))),
            'username' => $requestedUsername,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'atendente',
            'active' => false,
        ]);
        $this->recordAuthEvent($request, $user, 'user_created');

        return to_route('login')->with('status', 'Conta criada. Ela ficará disponível após a aprovação de um administrador.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->recordAuthEvent($request, $user, 'logout');
        $user?->forceFill(['remember_token' => Str::random(60)])->save();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function recordAuthEvent(Request $request, ?User $user, string $action): void
    {
        if (! Schema::hasTable('activity_logs')) {
            return;
        }

        DB::table('activity_logs')->insert([
            'user_id' => $user?->getKey(),
            'team_id' => $user?->current_team_id,
            'action' => $action,
            'module' => 'auth',
            'record_type' => $user ? User::class : null,
            'record_id' => $user?->getKey(),
            'ip' => $request->ip(),
            'details' => json_encode(['ip' => $request->ip()], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function incrementFailedAttempts(User $user): bool
    {
        return DB::transaction(function () use ($user): bool {
            $lockedUser = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $attempts = min($lockedUser->failed_login_attempts + 1, 5);
            $locked = $attempts >= 5;
            $lockedUser->forceFill([
                'failed_login_attempts' => $attempts,
                'locked_until' => $locked ? now()->addMinutes(10) : null,
                ...($locked ? ['remember_token' => Str::random(60)] : []),
            ])->save();

            if ($locked) {
                DB::table('sessions')->where('user_id', $lockedUser->getKey())->delete();
            }

            return $locked;
        });
    }
}
