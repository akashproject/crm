<?php

namespace App\Modules\Authentication\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Authentication\Http\Requests\LoginRequest;
use App\Modules\Organizations\Services\TenantContext;
use App\Modules\Users\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrganizationAuthController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function showLogin(): JsonResponse
    {
        $organization = $this->tenantContext->get();

        return response()->json([
            'portal' => 'organization',
            'organization' => $organization?->only(['id', 'name', 'slug']),
            'message' => 'POST credentials to /login or use POST http://'.config('domains.api').'/v1/auth/login for Sanctum token auth.',
        ]);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $organization = $this->tenantContext->get();
        $credentials = $request->only(['email', 'password']);

        if (! Auth::guard('web')->attempt($credentials)) {
            return response()->json(['message' => 'Invalid credentials.'], 422);
        }

        /** @var User $user */
        $user = Auth::guard('web')->user();
        if (! $organization || ! $user->belongsToOrganization($organization)) {
            Auth::guard('web')->logout();

            return response()->json(['message' => 'User does not belong to this organization.'], 403);
        }

        $request->session()->regenerate();

        return response()->json([
            'message' => 'Authenticated.',
            'organization' => $organization->only(['id', 'name', 'slug']),
            'user' => $user->only(['id', 'name', 'email']),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Logged out.']);
    }
}
