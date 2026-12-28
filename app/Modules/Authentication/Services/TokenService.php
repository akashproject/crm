<?php

namespace App\Modules\Authentication\Services;

use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class TokenService
{
    /**
     * Validate credentials and issue a Sanctum personal access token.
     *
     * @param  array<int, string>  $abilities
     */
    public function attemptIssueToken(
        ?User $authenticatable,
        string $password,
        string $tokenName = 'api',
        array $abilities = ['*']
    ): string {
        if (! $authenticatable || ! Hash::check($password, $authenticatable->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (! $authenticatable->isActive()) {
            throw ValidationException::withMessages([
                'email' => ['This account is inactive.'],
            ]);
        }

        return $authenticatable->createToken($tokenName, $abilities)->plainTextToken;
    }

    public function revokeCurrentToken(User $authenticatable): void
    {
        $authenticatable->currentAccessToken()?->delete();
    }
}
