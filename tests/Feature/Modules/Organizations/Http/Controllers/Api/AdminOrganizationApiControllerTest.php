<?php

use App\Modules\Organizations\Models\Organization;
use App\Modules\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('SuperAdmin Organizations API', function (): void {
    it('returns organizations json for an authenticated super-admin token', function (): void {
        $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);
        Organization::create(['name' => 'ICA Edu Skills', 'slug' => 'icaeduskills', 'is_active' => true]);

        $token = $this->postJson('http://api.crm.local/v1/admin/auth/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertOk()->json('token');

        $this->withToken($token)
            ->getJson('http://api.crm.local/v1/admin/organizations')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'icaeduskills');
    });

    it('creates an organization via super-admin api and returns 201 json', function (): void {
        $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);

        $token = $this->postJson('http://api.crm.local/v1/admin/auth/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertOk()->json('token');

        $this->withToken($token)
            ->postJson('http://api.crm.local/v1/admin/organizations', [
                'name' => 'API Org',
                'slug' => 'api-org',
            ])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'api-org');

        expect(Organization::query()->where('slug', 'api-org')->exists())->toBeTrue();
    });
});
