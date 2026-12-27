<?php

use App\Modules\Organizations\Http\Middleware\ResolveOrganization;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        using: function (): void {
            $baseDomain = (string) config('domains.base', 'crm.local');

            Route::middleware('api')
                ->domain((string) config('domains.api', 'api.'.$baseDomain))
                ->name('api.')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->domain((string) config('domains.admin', 'admin.'.$baseDomain))
                ->name('admin.')
                ->group(base_path('routes/admin.php'));

            Route::middleware(['web', ResolveOrganization::class])
                ->domain('{company}.'.$baseDomain)
                ->where(['company' => '^(?!admin$|api$|www$)[a-z0-9-]+$'])
                ->name('organization.')
                ->group(base_path('routes/organization.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Redirect unauthenticated requests on tenant subdomains to that tenant's /login
        $middleware->redirectGuestsTo(function (Request $request): string {
            if ($request->attributes->has('organization')) {
                return route('organization.login');
            }

            if ($request->getHost() === config('domains.admin')) {
                return route('admin.login');
            }

            return '/';
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->getHost() === config('domains.api')
                || $request->is('api/*', 'v1/*')
                || $request->expectsJson(),
        );
    })->create();
