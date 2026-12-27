<?php

namespace App\Modules\Authentication\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Administrator\Models\Administrator;
use App\Modules\Authentication\Http\Requests\LoginRequest;
use App\Modules\Authentication\Services\TokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminTokenAuthController extends Controller
{
    public function __construct(private readonly TokenService $tokenService) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $admin = Administrator::query()->where('email', $request->validated('email'))->first();
        $deviceName = (string) ($request->validated('device_name') ?? 'admin-api-token');

        $token = $this->tokenService->attemptIssueToken(
            $admin,
            $request->validated('password'),
            $deviceName,
            ['admin:*']
        );

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'administrator' => $admin->only(['id', 'name', 'email', 'is_super_admin']),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $admin = $request->user();
        if (! $admin instanceof Administrator) {
            abort(403, 'Administrator token required.');
        }

        return response()->json([
            'administrator' => $admin->only(['id', 'name', 'email', 'is_super_admin', 'is_active']),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $admin = $request->user();
        if (! $admin instanceof Administrator) {
            abort(403, 'Administrator token required.');
        }

        $this->tokenService->revokeCurrentToken($admin);

        return response()->json(['message' => 'Administrator logged out.']);
    }
}
