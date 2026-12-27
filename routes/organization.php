<?php

use App\Modules\Authentication\Http\Controllers\Web\OrganizationAuthController;
use App\Modules\Organizations\Http\Controllers\OrganizationDashboardController;
use App\Modules\Organizations\Http\Middleware\EnsureOrganizationMember;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Organization Tenant Routes ({company}.{APP_BASE_DOMAIN})
|--------------------------------------------------------------------------
*/

Route::get('/', [OrganizationDashboardController::class, 'landing'])->name('landing');

Route::get('/login', [OrganizationAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [OrganizationAuthController::class, 'login'])->name('login.attempt');

Route::middleware(['auth:web', EnsureOrganizationMember::class])->group(function (): void {
    Route::get('/dashboard', [OrganizationDashboardController::class, 'dashboard'])->name('dashboard');
    Route::post('/logout', [OrganizationAuthController::class, 'logout'])->name('logout');
});
