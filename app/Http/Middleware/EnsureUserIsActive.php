<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->active) {
            DB::table('sessions')->where('user_id', $user->getKey())->delete();
            $user->forceFill(['remember_token' => Str::random(60)])->save();
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'identity' => 'Usuário ou código inválido.',
            ]);
        }

        if ($user) {
            $currentTeam = $user->currentTeam;

            if (! $currentTeam || ! $user->belongsToTeam($currentTeam)) {
                $fallbackTeam = $user->fallbackTeam();

                if ($fallbackTeam) {
                    $user->switchTeam($fallbackTeam);
                }
            }

            $lastActivity = (int) $request->session()->get('auth.last_activity_at', now()->timestamp);

            if (now()->timestamp - $lastActivity >= 900) {
                DB::table('sessions')
                    ->where('user_id', $user->getKey())
                    ->where('id', '!=', $request->session()->getId())
                    ->delete();
                $user->forceFill(['remember_token' => Str::random(60)])->save();
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'identity' => 'Sua sessão expirou. Entre novamente.',
                ]);
            }

            $request->session()->put('auth.last_activity_at', now()->timestamp);

            if (! $user->recovery_code_hash && ! $request->routeIs('recovery-code.*', 'logout')) {
                return redirect()->route('recovery-code.edit');
            }
        }

        return $next($request);
    }
}
