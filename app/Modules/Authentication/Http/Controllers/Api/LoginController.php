<?php

namespace App\Modules\Authentication\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Authentication\Http\Requests\LoginRequest;
use App\Modules\Authentication\Services\TokenService;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Users\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    public function __construct(private readonly TokenService $tokenService) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()
            ->where('email', strtolower(trim((string) $request->validated('email'))))
            ->first();

        $deviceName = (string) ($request->validated('device_name') ?? 'api-token');

        $token = $this->tokenService->attemptIssueToken(
            $user,
            $request->validated('password'),
            $deviceName,
            ['tenant']
        );

        $organizationSlug = $request->validated('organization');
        if ($organizationSlug) {
            $organization = Organization::query()
                ->where('slug', strtolower($organizationSlug))
                ->where('is_active', true)
                ->first();

            if (! $organization || ! $user->belongsToOrganization($organization)) {
                $user->tokens()->latest('id')->first()?->delete();
                abort(403, 'User does not belong to the requested organization.');
            }
        }

        return response()->json($this->tokenService->tenantAuthPayload($user, $token));
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User || ! $user->isActive() || ! $user->tokenCan('tenant')) {
            abort(403, 'Tenant user token required.');
        }

        $this->tokenService->revokeCurrentToken($user);

        return response()->json(['message' => 'Logged out.']);
    }
}
