<?php

use App\Http\Controllers\AssetController;
use App\Modules\Administrator\Http\Controllers\AdminDashboardController;
use App\Modules\Administrator\Http\Controllers\OrganizationManagementController;
use App\Modules\Administrator\Http\Middleware\EnsureAdministrator;
use App\Modules\Authentication\Http\Controllers\Web\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| SuperAdmin Routes (admin.{APP_BASE_DOMAIN})
|--------------------------------------------------------------------------
*/

Route::get('/assets/{path}', [AssetController::class, 'show'])
    ->where('path', '.*')
    ->name('assets.show');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');

Route::middleware([EnsureAdministrator::class.':web'])->group(function (): void {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/organizations', [OrganizationManagementController::class, 'index'])->name('organizations.index');
    Route::post('/organizations', [OrganizationManagementController::class, 'store'])->name('organizations.store');
});
