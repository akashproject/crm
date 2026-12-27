<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Organizations\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizationDashboardController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function landing(Request $request): JsonResponse
    {
        $organization = $this->tenantContext->get();
        $user = $request->user();

        return response()->json([
            'portal' => 'organization',
            'organization' => [
                'id' => $organization?->id,
                'name' => $organization?->name,
                'slug' => $organization?->slug,
                'domain' => $request->getHost(),
            ],
            'authenticated' => $user !== null,
            'user' => $user?->only(['id', 'name', 'email']),
            'endpoints' => [
                'token_login' => route('api.v1.auth.login'),
                'dashboard' => route('organization.dashboard'),
                'api_base' => 'http://'.config('domains.api').'/v1',
            ],
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $organization = $this->tenantContext->get();
        $user = $request->user();

        return response()->json([
            'portal' => 'organization_dashboard',
            'organization' => $organization?->only(['id', 'name', 'slug']),
            'user' => $user?->only(['id', 'name', 'email']),
            'role' => $organization ? $user?->roleInOrganization($organization) : null,
        ]);
    }
}
