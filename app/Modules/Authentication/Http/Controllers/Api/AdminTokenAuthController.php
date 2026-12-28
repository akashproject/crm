<?php

namespace App\Modules\Authentication\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Authentication\Http\Requests\LoginRequest;
use App\Modules\Authentication\Services\TokenService;
use App\Modules\Users\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminTokenAuthController extends Controller
{
    public function __construct(private readonly TokenService $tokenService) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $admin = User::query()->where('email', $request->validated('email'))->first();
        $deviceName = (string) ($request->validated('device_name') ?? 'admin-api-token');

        if (! $admin || ! $admin->isSuperAdmin()) {
            $admin = null;
        }

        $token = $this->tokenService->attemptIssueToken(
            $admin,
            $request->validated('password'),
            $deviceName,
            ['admin:*']
        );

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'administrator' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'is_super_admin' => true,
                'roles' => $admin->getRoleNames(),
                'permissions' => $admin->getAllPermissions()->pluck('name'),
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $admin = $request->user();
        if (! $admin instanceof User || ! $admin->isActive() || ! $admin->isSuperAdmin() || ! $admin->tokenCan('admin:*')) {
            abort(403, 'Administrator token required.');
        }

        return response()->json([
            'administrator' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'is_super_admin' => true,
                'is_active' => $admin->isActive(),
                'roles' => $admin->getRoleNames(),
                'permissions' => $admin->getAllPermissions()->pluck('name'),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $admin = $request->user();
        if (! $admin instanceof User || ! $admin->isActive() || ! $admin->isSuperAdmin() || ! $admin->tokenCan('admin:*')) {
            abort(403, 'Administrator token required.');
        }

        $this->tokenService->revokeCurrentToken($admin);

        return response()->json(['message' => 'Administrator logged out.']);
    }
}
