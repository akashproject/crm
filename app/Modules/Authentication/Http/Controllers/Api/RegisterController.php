<?php

namespace App\Modules\Authentication\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Authentication\Http\Requests\RegisterRequest;
use App\Modules\Authentication\Services\TokenService;
use App\Modules\Users\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class RegisterController extends Controller
{
    public function __construct(private readonly TokenService $tokenService) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $deviceName = (string) ($validated['device_name'] ?? 'api-token');

        [$user, $token] = DB::transaction(function () use ($validated, $deviceName): array {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'mobile' => $validated['mobile'],
                'password' => $validated['password'],
                'status' => '1',
            ]);

            $role = Role::firstOrCreate([
                'name' => 'organization.owner',
                'guard_name' => $user->guardName(),
            ]);

            $user->assignRole($role);

            $token = $this->tokenService->issueToken($user, $deviceName, ['tenant']);

            return [$user, $token];
        });

        event(new Registered($user));

        return response()->json(
            $this->tokenService->tenantAuthPayload($user, $token, 'Registration successful.'),
            201
        );
    }
}
