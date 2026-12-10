<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Laravel\Fortify\Features;

class AuthController extends Controller
{
    public function showLoginForm(Request $request): View
    {
        return view('login', [
            'status' => $request->session()->get('status'),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $email = Str::lower($credentials['email']);
        $throttleKey = Str::transliterate($email.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return back()->withErrors([
                'email' => 'Muitas tentativas de acesso. Aguarde alguns minutos e tente novamente.',
            ])->onlyInput('email');
        }

        if (! Auth::attempt([
            'email' => $email,
            'password' => $credentials['password'],
            'active' => true,
        ], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 900);

            return back()->withErrors([
                'email' => 'E-mail ou senha inválidos, ou a conta ainda aguarda aprovação.',
            ])->onlyInput('email');
        }

        RateLimiter::clear($throttleKey);
        $user = $request->user();

        if (Features::enabled(Features::twoFactorAuthentication()) && $user instanceof User && $user->hasEnabledTwoFactorAuthentication()) {
            Auth::logout();
            $request->session()->put([
                'login.id' => $user->getKey(),
                'login.remember' => $request->boolean('remember'),
            ]);

            return redirect()->route('two-factor.login');
        }

        $request->session()->regenerate();

        return redirect()->intended('/orders');
    }

    public function showRegistrationForm(): View
    {
        return view('register');
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ]);

        User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'atendente',
            'active' => false,
        ]);

        return to_route('login')->with('status', 'Conta criada. Ela ficará disponível após a aprovação de um administrador.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
