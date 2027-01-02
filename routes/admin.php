<?php

use App\Http\Controllers\AssetController;
use App\Modules\Administrator\Http\Controllers\DashboardController;
use App\Modules\Administrator\Http\Controllers\OrganizationController;
use App\Modules\Administrator\Http\Controllers\SettingController;
use App\Modules\Administrator\Http\Middleware\EnsureAdministrator;
use App\Modules\Authentication\Http\Controllers\Web\AuthController;
use App\Modules\Administrator\Http\Controllers\RoleController;
use App\Modules\Administrator\Http\Controllers\PermissionController;
use App\Modules\Administrator\Http\Controllers\UserController;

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
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::prefix('organizations')->name('organizations.')->group(function (): void {
        Route::get('/', [OrganizationController::class, 'index'])->name('index');
        Route::get('/add', [OrganizationController::class, 'add'])->name('add');
        Route::get('/trash', [OrganizationController::class, 'trash'])->name('trash');
        Route::post('/', [OrganizationController::class, 'create'])->name('store');
        Route::post('/create', [OrganizationController::class, 'create'])->name('create');
        Route::put('/update', [OrganizationController::class, 'update'])->name('update');
        Route::delete('/delete', [OrganizationController::class, 'delete'])->name('delete');
        Route::put('/restore', [OrganizationController::class, 'restore'])->name('restore');
        Route::put('/restore-all', [OrganizationController::class, 'restoreAll'])->name('restore_all');
        Route::get('/{uuid}', [OrganizationController::class, 'show'])->name('show');
    });

    Route::get('/settings', [SettingController::class, 'show'])->name('settings.show');
    Route::post('/save-settings', [SettingController::class, 'save'])->name('settings.save');

    //Users
    Route::get('/user/{mail}', [UserController::class, 'view'])->name('users.view');
    Route::post('/create/user', [RoleController::class, 'create'])->name('users.create');

    //Roles & Permissions
    Route::get('/roles', [RoleController::class, 'index'])->name('roles');
    Route::post('/create-role', [RoleController::class, 'create'])->name('role.create');
    Route::post('/assign-user-role', [RoleController::class, 'assignRole'])->name('role.assign.user.role');
    Route::post('/update-role/{id}', [RoleController::class, 'update'])->name('role.update');
    Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions');
    Route::post('/create-permission', [PermissionController::class, 'create'])->name('permission.create');
});
