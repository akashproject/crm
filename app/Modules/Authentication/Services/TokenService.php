<?php

namespace App\Modules\Authentication\Services;

use App\Modules\Organizations\Models\Organization;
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

        return $this->issueToken($authenticatable, $tokenName, $abilities);
    }

    /**
     * Issue a Sanctum personal access token for an already-verified user.
     *
     * @param  array<int, string>  $abilities
     */
    public function issueToken(User $user, string $tokenName = 'api', array $abilities = ['*']): string
    {
        return $user->createToken($tokenName, $abilities)->plainTextToken;
    }

    public function revokeCurrentToken(User $authenticatable): void
    {
        $authenticatable->currentAccessToken()?->delete();
    }

    /**
     * Build the standardized JSON response payload for tenant API auth endpoints.
     *
     * @return array<string, mixed>
     */
    public function tenantAuthPayload(User $user, string $token, ?string $message = null): array
    {
        $payload = [];

        if ($message !== null) {
            $payload['message'] = $message;
        }

        $payload['token'] = $token;
        $payload['token_type'] = 'Bearer';
        $payload['user'] = $user->only(['id', 'name', 'email', 'mobile']);
        $payload['organizations'] = $user->organizations()
            ->where('organizations.is_active', true)
            ->get()
            ->map(fn (Organization $org) => [
                'id' => $org->id,
                'name' => $org->name,
                'slug' => $org->slug,
                'role' => $org->pivot->role,
            ])
            ->values()
            ->all();

        return $payload;
    }
}
