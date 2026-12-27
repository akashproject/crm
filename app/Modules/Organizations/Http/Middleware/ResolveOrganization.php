<?php

namespace App\Modules\Organizations\Http\Middleware;

use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the active tenant organization from the {company} subdomain parameter.
 */
class ResolveOrganization
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $slug = strtolower((string) $request->route('company'));

        if ($slug === '' || in_array($slug, config('domains.reserved_subdomains', []), true)) {
            abort(404, 'Organization not found.');
        }

        $organization = Organization::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();

        if (! $organization) {
            abort(404, 'Organization not found or inactive.');
        }

        $this->tenantContext->set($organization);
        $request->attributes->set('organization', $organization);

        URL::defaults(['company' => $organization->slug]);
        $request->route()?->forgetParameter('company');

        return $next($request);
    }
}
