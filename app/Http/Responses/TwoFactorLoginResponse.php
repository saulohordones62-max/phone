<?php

namespace App\Http\Responses;

use App\Http\Responses\Concerns\RedirectsToOrdersAfterLogin;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class TwoFactorLoginResponse implements TwoFactorLoginResponseContract
{
    use RedirectsToOrdersAfterLogin;

    public function toResponse($request): Response
    {
        if ($request->user() && Schema::hasTable('activity_logs')) {
            DB::table('activity_logs')->insert([
                'user_id' => $request->user()->getKey(),
                'team_id' => $request->user()->current_team_id,
                'action' => 'login',
                'module' => 'auth',
                'details' => json_encode(['ip' => $request->ip()], JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $request->wantsJson()
            ? new JsonResponse(['two_factor' => false], 200)
            : $this->redirectAfterLogin($request);
    }
}
