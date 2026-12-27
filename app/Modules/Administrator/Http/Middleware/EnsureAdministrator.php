<?php

namespace App\Modules\Administrator\Http\Middleware;

use App\Modules\Administrator\Models\Administrator;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ensures the request is authenticated by an active SuperAdmin / Administrator.
 */
class EnsureAdministrator
{
    public function handle(Request $request, Closure $next, string $mode = 'web'): Response
    {
        if ($mode === 'api') {
            $user = $request->user();
            if (! $user instanceof Administrator || ! $user->is_active) {
                abort(403, 'Administrator token required.');
            }

            return $next($request);
        }

        $admin = Auth::guard('admin')->user();
        if (! $admin instanceof Administrator || ! $admin->is_active) {
            if ($request->expectsJson()) {
                abort(401, 'Administrator authentication required.');
            }

            return redirect()->route('admin.login');
        }

        return $next($request);
    }
}
