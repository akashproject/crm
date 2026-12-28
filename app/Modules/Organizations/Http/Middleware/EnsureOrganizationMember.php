<?php

namespace App\Modules\Organizations\Http\Middleware;

use App\Modules\Organizations\Services\TenantContext;
use App\Modules\Users\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ensures the authenticated tenant user belongs to the active organization.
 */
class EnsureOrganizationMember
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $organization = $this->tenantContext->get();
        $user = $request->user();

        if (! $organization || ! $user instanceof User || ! $user->isActive() || ! $user->tokenCan('tenant') || ! $user->belongsToOrganization($organization)) {
            abort(403, 'You do not have access to this organization.');
        }

        return $next($request);
    }
}
