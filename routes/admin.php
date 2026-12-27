<?php

use App\Modules\Administrator\Http\Controllers\AdminDashboardController;
use App\Modules\Administrator\Http\Controllers\OrganizationManagementController;
use App\Modules\Administrator\Http\Middleware\EnsureAdministrator;
use App\Modules\Authentication\Http\Controllers\Web\AdminAuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| SuperAdmin Routes (admin.{APP_BASE_DOMAIN})
|--------------------------------------------------------------------------
*/

Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AdminAuthController::class, 'login'])->name('login.attempt');

Route::middleware([EnsureAdministrator::class.':web'])->group(function (): void {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

    Route::get('/organizations', [OrganizationManagementController::class, 'index'])->name('organizations.index');
    Route::post('/organizations', [OrganizationManagementController::class, 'store'])->name('organizations.store');
});
