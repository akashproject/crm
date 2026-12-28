<?php

namespace App\Modules\Administrator\Http\Middleware;

use App\Modules\Users\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ensures the request is authenticated by an active SuperAdmin user.
 */
class EnsureAdministrator
{
    public function handle(Request $request, Closure $next, string $mode = 'web'): Response
    {
        if ($mode === 'api') {
            $user = $request->user();
            if (! $user instanceof User || ! $user->isActive() || ! $user->isSuperAdmin() || ! $user->tokenCan('admin:*')) {
                abort(403, 'Administrator token required.');
            }

            return $next($request);
        }

        $admin = Auth::guard('admin')->user();
        if (! $admin instanceof User || ! $admin->isActive() || ! $admin->isSuperAdmin()) {
            if ($request->expectsJson()) {
                abort(401, 'Administrator authentication required.');
            }

            return redirect()->guest(route('admin.login'));
        }

        return $next($request);
    }
}
