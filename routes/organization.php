<?php

use App\Modules\Organizations\Http\Controllers\OrganizationDashboardController;
use App\Modules\Organizations\Http\Middleware\EnsureOrganizationMember;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Organization Tenant Routes ({company}.{APP_BASE_DOMAIN})
|--------------------------------------------------------------------------
| Tenant users authenticate via Sanctum Bearer tokens (api.{APP_BASE_DOMAIN});
| web session auth is reserved exclusively for SuperAdmin.
*/

Route::get('/', [OrganizationDashboardController::class, 'landing'])->name('landing');

Route::middleware(['auth:sanctum', EnsureOrganizationMember::class])->group(function (): void {
    Route::get('/dashboard', [OrganizationDashboardController::class, 'dashboard'])->name('dashboard');
});
