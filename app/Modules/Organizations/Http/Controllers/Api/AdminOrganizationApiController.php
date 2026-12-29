<?php

namespace App\Modules\Organizations\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Administrator\Http\Requests\StoreOrganizationRequest;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Http\JsonResponse;

class AdminOrganizationApiController extends Controller
{
    public function index(): JsonResponse
    {
        $organizations = Organization::query()
            ->withCount('users')
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(fn (Organization $organization) => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug,
                'is_active' => $organization->is_active,
                'users_count' => $organization->users_count,
                'url' => 'http://'.$organization->slug.'.'.config('domains.base'),
            ]);

        return response()->json(['data' => $organizations]);
    }

    public function store(StoreOrganizationRequest $request): JsonResponse
    {
        $organization = Organization::query()->create([
            'name' => $request->validated('name'),
            'slug' => $request->validated('slug'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return response()->json([
            'message' => 'Organization created.',
            'data' => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug,
                'is_active' => $organization->is_active,
                'url' => 'http://'.$organization->slug.'.'.config('domains.base'),
            ],
        ], 201);
    }
}
