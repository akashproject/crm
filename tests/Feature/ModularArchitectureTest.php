<?php

use App\Modules\Organizations\Models\Organization;
use App\Modules\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
});

test('main root domain serves web routes', function (): void {
    $this->get('http://crm.local/')
        ->assertOk();
});

test('administrators table is removed and superadmin uses users with spatie roles', function (): void {
    expect(Schema::hasTable('administrators'))->toBeFalse();

    $superAdmin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);
    $regularUser = User::factory()->create(['email' => 'member@crm.local']);

    expect($superAdmin->isSuperAdmin())->toBeTrue()
        ->and($regularUser->isSuperAdmin())->toBeFalse();
});

test('dynamic organization subdomains resolve active tenants and reject unknown ones', function (): void {
    $ica = Organization::create(['name' => 'ICA Edu Skills', 'slug' => 'icaeduskills', 'is_active' => true]);
    $myidcm = Organization::create(['name' => 'MyIDCM', 'slug' => 'myidcm', 'is_active' => true]);
    Organization::create(['name' => 'Suspended Org', 'slug' => 'suspended', 'is_active' => false]);

    $this->get("http://{$ica->slug}.crm.local/")
        ->assertOk()
        ->assertJsonPath('portal', 'organization')
        ->assertJsonPath('organization.slug', 'icaeduskills');

    $this->get("http://{$myidcm->slug}.crm.local/")
        ->assertOk()
        ->assertJsonPath('portal', 'organization')
        ->assertJsonPath('organization.slug', 'myidcm');

    $this->get('http://unknown.crm.local/')->assertNotFound();
    $this->get('http://suspended.crm.local/')->assertNotFound();
});

test('organization subdomain dashboard uses sanctum tokens and isolates tenants without web login', function (): void {
    $ica = Organization::create(['name' => 'ICA Edu Skills', 'slug' => 'icaeduskills', 'is_active' => true]);
    Organization::create(['name' => 'MyIDCM', 'slug' => 'myidcm', 'is_active' => true]);

    $user = User::factory()->create(['email' => 'member@icaeduskills.crm.local']);
    $ica->users()->attach($user->id, ['role' => 'owner', 'is_active' => true]);

    // No web session login route exists for tenant subdomains
    $this->get('http://icaeduskills.crm.local/login')->assertNotFound();
    $this->get('http://icaeduskills.crm.local/dashboard')->assertUnauthorized();

    $token = $this->postJson('http://api.crm.local/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
        'organization' => 'icaeduskills',
    ])->assertOk()->json('token');

    $this->withToken($token)
        ->get('http://icaeduskills.crm.local/dashboard')
        ->assertOk()
        ->assertJsonPath('organization.slug', 'icaeduskills')
        ->assertJsonPath('role', 'owner');

    $this->withToken($token)
        ->get('http://myidcm.crm.local/dashboard')
        ->assertForbidden();
});

test('superadmin domain isolates administrator session and validates reserved slugs', function (): void {
    $admin = User::factory()->superAdmin()->create([
        'name' => 'Super Admin',
        'email' => 'admin@crm.local',
    ]);

    $regularUser = User::factory()->create([
        'email' => 'regular@crm.local',
    ]);

    $this->get('http://admin.crm.local/')->assertRedirect('http://admin.crm.local/login');

    $this->actingAs($regularUser, 'admin')
        ->get('http://admin.crm.local/')
        ->assertRedirect('http://admin.crm.local/login');

    $this->app['auth']->forgetGuards();

    $this->get('http://admin.crm.local/login')
        ->assertOk()
        ->assertViewIs('authentication::login');

    $this->post('http://admin.crm.local/login', [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertRedirect('http://admin.crm.local');

    $this->get('http://admin.crm.local/')
        ->assertOk()
        ->assertViewIs('administrator::dashboard');

    $this->from('http://admin.crm.local/organizations')
        ->post('http://admin.crm.local/organizations', [
            'name' => 'Reserved',
            'slug' => 'admin',
        ])->assertRedirect('http://admin.crm.local/organizations')
        ->assertSessionHasErrors('slug');

    $this->from('http://admin.crm.local/organizations')
        ->post('http://admin.crm.local/organizations', [
            'name' => 'New Tenant',
            'slug' => 'newtenant',
        ])->assertRedirect('http://admin.crm.local/organizations')
        ->assertSessionHas('success');

    expect(Organization::query()->where('slug', 'newtenant')->exists())->toBeTrue();
});

test('sanctum token APIs work for tenant users and block admin endpoints', function (): void {
    $ica = Organization::create(['name' => 'ICA Edu Skills', 'slug' => 'icaeduskills', 'is_active' => true]);
    $user = User::factory()->create(['email' => 'api@icaeduskills.crm.local']);
    $ica->users()->attach($user->id, ['role' => 'admin', 'is_active' => true]);

    $this->get('http://api.crm.local/v1/health')
        ->assertOk()
        ->assertJsonPath('auth', 'sanctum-bearer-token');

    $this->get('http://api.crm.local/v1/auth/me')->assertUnauthorized();

    $tenantToken = $this->postJson('http://api.crm.local/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
        'organization' => 'icaeduskills',
    ])->assertOk()->json('token');

    $this->withToken($tenantToken)
        ->get('http://api.crm.local/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('user.email', $user->email)
        ->assertJsonPath('organizations.0.slug', 'icaeduskills');

    $this->withToken($tenantToken)
        ->get('http://api.crm.local/v1/organizations/icaeduskills')
        ->assertOk()
        ->assertJsonPath('data.slug', 'icaeduskills');

    // Tenant token cannot call SuperAdmin API
    $this->withToken($tenantToken)
        ->get('http://api.crm.local/v1/admin/organizations')
        ->assertForbidden();

    $this->withToken($tenantToken)
        ->postJson('http://api.crm.local/v1/auth/logout')
        ->assertOk();
});

test('sanctum token APIs work for superadmin and isolate tenant endpoints', function (): void {
    $ica = Organization::create(['name' => 'ICA Edu Skills', 'slug' => 'icaeduskills', 'is_active' => true]);
    $admin = User::factory()->superAdmin()->create([
        'name' => 'Super Admin',
        'email' => 'super@crm.local',
    ]);
    $ica->users()->attach($admin->id, ['role' => 'owner', 'is_active' => true]);

    $regularUser = User::factory()->create(['email' => 'nonadmin@crm.local']);

    $this->postJson('http://api.crm.local/v1/admin/auth/login', [
        'email' => $regularUser->email,
        'password' => 'password',
    ])->assertUnprocessable();

    $adminToken = $this->postJson('http://api.crm.local/v1/admin/auth/login', [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertOk()->json('token');

    $this->withToken($adminToken)
        ->get('http://api.crm.local/v1/admin/auth/me')
        ->assertOk()
        ->assertJsonPath('administrator.email', $admin->email)
        ->assertJsonPath('administrator.is_super_admin', true)
        ->assertJsonPath('administrator.roles.0', 'super-admin');

    $this->withToken($adminToken)
        ->postJson('http://api.crm.local/v1/admin/organizations', [
            'name' => 'API Created Org',
            'slug' => 'apicreated',
        ])->assertCreated()->assertJsonPath('data.slug', 'apicreated');

    // SuperAdmin token cannot impersonate tenant endpoints
    $this->withToken($adminToken)
        ->get('http://api.crm.local/v1/auth/me')
        ->assertForbidden();

    $this->withToken($adminToken)
        ->get('http://icaeduskills.crm.local/dashboard')
        ->assertForbidden();

    $this->withToken($adminToken)
        ->postJson('http://api.crm.local/v1/admin/auth/logout')
        ->assertOk();
});

test('tenant token issued to a superadmin user cannot access superadmin APIs', function (): void {
    $ica = Organization::create(['name' => 'ICA Edu Skills', 'slug' => 'icaeduskills', 'is_active' => true]);
    $admin = User::factory()->superAdmin()->create([
        'name' => 'Super Admin',
        'email' => 'super@crm.local',
    ]);
    $ica->users()->attach($admin->id, ['role' => 'owner', 'is_active' => true]);

    $tenantToken = $this->postJson('http://api.crm.local/v1/auth/login', [
        'email' => $admin->email,
        'password' => 'password',
        'organization' => 'icaeduskills',
    ])->assertOk()->json('token');

    $this->withToken($tenantToken)
        ->get('http://api.crm.local/v1/admin/organizations')
        ->assertForbidden();
});
