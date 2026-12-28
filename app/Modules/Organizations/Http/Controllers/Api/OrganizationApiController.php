<?php

namespace App\Modules\Organizations\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Users\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizationApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User || ! $user->isActive() || ! $user->tokenCan('tenant')) {
            abort(403, 'Tenant user token required.');
        }

        $organizations = $user->organizations()
            ->where('organizations.is_active', true)
            ->get()
            ->map(fn (Organization $org) => [
                'id' => $org->id,
                'name' => $org->name,
                'slug' => $org->slug,
                'role' => $org->pivot->role,
                'url' => 'http://'.$org->slug.'.'.config('domains.base'),
            ]);

        return response()->json([
            'data' => $organizations,
        ]);
    }

    public function show(Request $request, string $company): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User || ! $user->isActive() || ! $user->tokenCan('tenant')) {
            abort(403, 'Tenant user token required.');
        }

        $organization = $user->organizations()
            ->where('organizations.slug', strtolower($company))
            ->where('organizations.is_active', true)
            ->firstOrFail();

        return response()->json([
            'data' => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug,
                'role' => $organization->pivot->role,
                'settings' => $organization->settings,
                'url' => 'http://'.$organization->slug.'.'.config('domains.base'),
            ],
        ]);
    }
}
