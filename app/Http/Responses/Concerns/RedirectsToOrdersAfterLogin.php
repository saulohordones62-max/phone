<?php

namespace App\Http\Responses\Concerns;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait RedirectsToOrdersAfterLogin
{
    protected function redirectAfterLogin(Request $request): RedirectResponse
    {
        $intendedUrl = $request->session()->get('url.intended');
        $intendedPath = is_string($intendedUrl) ? parse_url($intendedUrl, PHP_URL_PATH) : null;

        if (is_string($intendedPath) && preg_match('#^/(?:[^/]+/)?dashboard/?$#D', $intendedPath) === 1) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended(route('orders.index', absolute: false));
    }
}
