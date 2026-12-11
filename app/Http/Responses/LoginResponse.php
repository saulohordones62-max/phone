<?php

namespace App\Http\Responses;

use App\Http\Responses\Concerns\RedirectsToOrdersAfterLogin;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract
{
    use RedirectsToOrdersAfterLogin;

    public function toResponse($request): Response
    {
        return $request->wantsJson()
            ? new JsonResponse(['two_factor' => false], 200)
            : $this->redirectAfterLogin($request);
    }
}
