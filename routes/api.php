<?php

use App\Modules\Administrator\Http\Middleware\EnsureAdministrator;
use App\Modules\Authentication\Http\Controllers\Api\AdminTokenAuthController;
use App\Modules\Authentication\Http\Controllers\Api\LoginController;
use App\Modules\Authentication\Http\Controllers\Api\RegisterController;
use App\Modules\Organizations\Http\Controllers\Api\AdminOrganizationApiController;
use App\Modules\Organizations\Http\Controllers\Api\IndexController;
use App\Modules\Users\Http\Controllers\Api\UserProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Sanctum Token-Based API Routes (api.{APP_BASE_DOMAIN})
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function (): void {
    Route::get('/health', fn () => response()->json([
        'status' => 'ok',
        'service' => 'crm-api',
        'domain' => config('domains.api'),
        'auth' => 'sanctum-bearer-token',
    ]))->name('v1.health');

    // Tenant user token auth
    Route::post('/auth/register', [RegisterController::class, 'register'])->name('v1.auth.register');
    Route::post('/auth/login', [LoginController::class, 'login'])->name('v1.auth.login');

    // SuperAdmin token auth
    Route::post('/admin/auth/login', [AdminTokenAuthController::class, 'login'])->name('v1.admin.auth.login');

    // Authenticated tenant user APIs (Bearer token)
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/auth/me', [UserProfileController::class, 'show'])->name('v1.auth.me');
        Route::post('/auth/logout', [LoginController::class, 'logout'])->name('v1.auth.logout');

        Route::get('/organizations', [IndexController::class, 'index'])->name('v1.organizations.index');
        Route::get('/organizations/{company}', [IndexController::class, 'show'])->name('v1.organizations.show');
    });

    // Authenticated SuperAdmin APIs (Administrator Bearer token)
    Route::prefix('admin')
        ->middleware(['auth:sanctum', EnsureAdministrator::class.':api'])
        ->group(function (): void {
            Route::get('/auth/me', [AdminTokenAuthController::class, 'me'])->name('v1.admin.auth.me');
            Route::post('/auth/logout', [AdminTokenAuthController::class, 'logout'])->name('v1.admin.auth.logout');

            Route::get('/organizations', [AdminOrganizationApiController::class, 'index'])->name('v1.admin.organizations.index');
            Route::post('/organizations', [AdminOrganizationApiController::class, 'store'])->name('v1.admin.organizations.store');
        });
});
