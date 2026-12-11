<?php

namespace App\Http\Responses;

use App\Http\Responses\Concerns\RedirectsToOrdersAfterLogin;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse as PasskeyLoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class PasskeyLoginResponse implements PasskeyLoginResponseContract
{
    use RedirectsToOrdersAfterLogin;

    public function toResponse($request): Response
    {
        $user = $request->user();

        if (! $user || ! $user->active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['identity' => 'Usuário ou código inválido.']);
        }

        $request->session()->put('auth.last_activity_at', now()->timestamp);
        if (Schema::hasTable('activity_logs')) {
            DB::table('activity_logs')->insert([
                'user_id' => $user->getKey(),
                'team_id' => $user->current_team_id,
                'action' => 'login',
                'module' => 'auth',
                'details' => json_encode(['ip' => $request->ip(), 'method' => 'passkey'], JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $redirect = $this->redirectAfterLogin($request);

        return $request->wantsJson()
            ? new JsonResponse(['redirect' => $redirect->getTargetUrl()], 200)
            : $redirect;
    }
}
