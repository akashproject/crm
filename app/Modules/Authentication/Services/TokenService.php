<?php

namespace App\Modules\Authentication\Services;

use App\Modules\Administrator\Models\Administrator;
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
        User|Administrator|null $authenticatable,
        string $password,
        string $tokenName = 'api',
        array $abilities = ['*']
    ): string {
        if (! $authenticatable || ! Hash::check($password, $authenticatable->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if ($authenticatable instanceof Administrator && ! $authenticatable->is_active) {
            throw ValidationException::withMessages([
                'email' => ['This administrator account is inactive.'],
            ]);
        }

        return $authenticatable->createToken($tokenName, $abilities)->plainTextToken;
    }

    public function revokeCurrentToken(User|Administrator $authenticatable): void
    {
        $authenticatable->currentAccessToken()?->delete();
    }
}
