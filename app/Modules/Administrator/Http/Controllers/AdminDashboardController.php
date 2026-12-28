<?php

namespace App\Modules\Administrator\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Users\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AdminDashboardController extends Controller
{
    public function index(): JsonResponse
    {
        /** @var User|null $admin */
        $admin = Auth::guard('admin')->user();

        return response()->json([
            'portal' => 'superadmin',
            'domain' => config('domains.admin'),
            'authenticated' => $admin !== null,
            'administrator' => $admin ? [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'is_super_admin' => $admin->isSuperAdmin(),
                'roles' => $admin->getRoleNames(),
            ] : null,
            'stats' => [
                'organizations_count' => Organization::query()->count(),
                'users_count' => User::query()->count(),
                'administrators_count' => User::query()
                    ->whereHas('roles', fn (Builder $query) => $query
                        ->where('name', 'super-admin')
                        ->where('guard_name', 'web'))
                    ->count(),
            ],
        ]);
    }
}
