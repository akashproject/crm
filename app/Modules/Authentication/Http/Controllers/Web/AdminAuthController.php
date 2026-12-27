<?php

namespace App\Modules\Authentication\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Administrator\Models\Administrator;
use App\Modules\Authentication\Http\Requests\LoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAuthController extends Controller
{
    public function showLogin(): JsonResponse
    {
        return response()->json([
            'portal' => 'superadmin',
            'message' => 'POST credentials to /login on '.config('domains.admin').' or use POST http://'.config('domains.api').'/v1/admin/auth/login for Sanctum token auth.',
        ]);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->only(['email', 'password']);

        if (! Auth::guard('admin')->attempt($credentials)) {
            return response()->json(['message' => 'Invalid administrator credentials.'], 422);
        }

        /** @var Administrator $admin */
        $admin = Auth::guard('admin')->user();
        if (! $admin->is_active) {
            Auth::guard('admin')->logout();

            return response()->json(['message' => 'Administrator account is inactive.'], 403);
        }

        $request->session()->regenerate();

        return response()->json([
            'message' => 'Administrator authenticated.',
            'administrator' => $admin->only(['id', 'name', 'email', 'is_super_admin']),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Administrator logged out.']);
    }
}
