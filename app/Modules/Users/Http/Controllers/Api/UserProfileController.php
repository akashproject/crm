<?php

namespace App\Modules\Users\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Users\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User || ! $user->isActive() || ! $user->tokenCan('tenant')) {
            abort(403, 'Tenant user token required.');
        }

        return response()->json([
            'user' => $user->only(['id', 'name', 'email', 'created_at']),
            'organizations' => $user->organizations()
                ->where('organizations.is_active', true)
                ->get()
                ->map(fn ($org) => [
                    'id' => $org->id,
                    'name' => $org->name,
                    'slug' => $org->slug,
                    'role' => $org->pivot->role,
                ]),
        ]);
    }
}
