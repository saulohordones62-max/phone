<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RememberedAccountController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'max:5'],
            'ids.*' => ['required', 'uuid'],
        ]);

        $accounts = User::query()
            ->whereIn('public_id', array_values(array_unique($validated['ids'])))
            ->where('active', true)
            ->get(['public_id', 'name', 'username', 'email'])
            ->map(fn (User $user): array => [
                'id' => $user->public_id,
                'name' => $user->name,
                'username' => $user->username,
                'identity' => $user->username ?: $user->email,
            ])
            ->values();

        return response()->json(['accounts' => $accounts]);
    }
}
