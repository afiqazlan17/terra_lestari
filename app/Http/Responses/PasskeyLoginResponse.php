<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse as PasskeyLoginResponseContract;

/**
 * Mirrors AuthenticatedSessionController::store()'s redirect so logging in
 * via passkey lands in the same place a password login would.
 */
class PasskeyLoginResponse implements PasskeyLoginResponseContract
{
    public function toResponse($request): JsonResponse
    {
        $home = route('dashboard', absolute: false);

        return new JsonResponse(['redirect' => $home]);
    }
}
