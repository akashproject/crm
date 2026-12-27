<?php

namespace App\Modules\Administrator\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administrator\Models\Administrator;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Users\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AdminDashboardController extends Controller
{
    public function index(): JsonResponse
    {
        /** @var Administrator|null $admin */
        $admin = Auth::guard('admin')->user();

        return response()->json([
            'portal' => 'superadmin',
            'domain' => config('domains.admin'),
            'authenticated' => $admin !== null,
            'administrator' => $admin?->only(['id', 'name', 'email', 'is_super_admin']),
            'stats' => [
                'organizations_count' => Organization::query()->count(),
                'users_count' => User::query()->count(),
                'administrators_count' => Administrator::query()->count(),
            ],
        ]);
    }
}
