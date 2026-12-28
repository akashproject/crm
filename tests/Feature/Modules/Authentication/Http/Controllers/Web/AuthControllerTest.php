<?php

use App\Modules\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
});

describe('GET /login', function (): void {
    it('renders the blade login form with administrator theme and csrf protection for guests', function (): void {
        $response = $this->get('http://admin.crm.local/login');

        $response->assertOk()
            ->assertViewIs('authentication::login')
            ->assertSee('authentication-wrapper authentication-basic', false)
            ->assertSee('assets/administrator/vendor/css/core.css', false)
            ->assertSee('assets/administrator/vendor/css/pages/page-auth.css', false)
            ->assertSee('assets/administrator/js/main.js', false)
            ->assertSee('action="http://admin.crm.local/login"', false)
            ->assertSee('method="POST"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="remember"', false);
    });

    it('redirects an already authenticated active super-admin to the dashboard', function (): void {
        $admin = User::factory()->superAdmin()->create([
            'name' => 'Super Admin',
            'email' => 'admin@crm.local',
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get('http://admin.crm.local/login');

        $response->assertRedirect('http://admin.crm.local');
    });

    it('renders the login form instead of looping when an inactive super-admin has a session', function (): void {
        $admin = User::factory()->superAdmin()->inactive()->create([
            'name' => 'Inactive Admin',
            'email' => 'inactive@crm.local',
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get('http://admin.crm.local/login');

        $response->assertOk()
            ->assertViewIs('authentication::login');
    });

    it('renders the login form when an active non-super-admin user is on the admin guard', function (): void {
        $user = User::factory()->create(['email' => 'member@crm.local']);

        $response = $this->actingAs($user, 'admin')
            ->get('http://admin.crm.local/login');

        $response->assertOk()
            ->assertViewIs('authentication::login');
    });

    it('does not treat a tenant user web session as an authenticated administrator', function (): void {
        $user = User::factory()->superAdmin()->create(['email' => 'tenant@crm.local']);

        $response = $this->actingAs($user, 'web')
            ->get('http://admin.crm.local/login');

        $response->assertOk()
            ->assertViewIs('authentication::login');
        $this->assertGuest('admin');
    });

    it('escapes flashed old email input in the login form', function (): void {
        $payload = '"><script>alert(1)</script>';

        $response = $this->withSession(['_old_input' => ['email' => $payload]])
            ->get('http://admin.crm.local/login');

        $response->assertOk()
            ->assertSee('&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    });
});

describe('POST /login', function (): void {
    it('requires email and password on submission', function (): void {
        $response = $this->from('http://admin.crm.local/login')
            ->post('http://admin.crm.local/login', []);

        $response->assertRedirect('http://admin.crm.local/login')
            ->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest('admin');
    });

    it('rejects a malformed email address', function (): void {
        $response = $this->from('http://admin.crm.local/login')
            ->post('http://admin.crm.local/login', [
                'email' => 'not-an-email',
                'password' => 'password',
            ]);

        $response->assertRedirect('http://admin.crm.local/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest('admin');
    });

    it('rejects invalid credentials, preserves the submitted email, and renders the error on the form', function (): void {
        User::factory()->superAdmin()->create([
            'name' => 'Super Admin',
            'email' => 'admin@crm.local',
        ]);

        $response = $this->from('http://admin.crm.local/login')
            ->followingRedirects()
            ->post('http://admin.crm.local/login', [
                'email' => 'admin@crm.local',
                'password' => 'wrong-password',
            ]);

        $response->assertOk()
            ->assertViewIs('authentication::login')
            ->assertSee('value="admin@crm.local"', false)
            ->assertSee('Invalid administrator credentials.');
        $this->assertGuest('admin');
    });

    it('rejects an inactive super-admin account', function (): void {
        User::factory()->superAdmin()->inactive()->create([
            'name' => 'Inactive Admin',
            'email' => 'inactive@crm.local',
        ]);

        $response = $this->from('http://admin.crm.local/login')
            ->post('http://admin.crm.local/login', [
                'email' => 'inactive@crm.local',
                'password' => 'password',
            ]);

        $response->assertRedirect('http://admin.crm.local/login')
            ->assertSessionHasErrors(['email' => 'Administrator account is inactive.']);
        $this->assertGuest('admin');
    });

    it('rejects users without the super-admin role on the superadmin login form', function (): void {
        User::factory()->create([
            'email' => 'tenant@crm.local',
            'password' => 'password',
        ]);

        $response = $this->from('http://admin.crm.local/login')
            ->post('http://admin.crm.local/login', [
                'email' => 'tenant@crm.local',
                'password' => 'password',
            ]);

        $response->assertRedirect('http://admin.crm.local/login')
            ->assertSessionHasErrors(['email' => 'Invalid administrator credentials.']);
        $this->assertGuest('admin');
    });

    it('authenticates an active super-admin, supports remember me, and redirects to the intended url', function (): void {
        $admin = User::factory()->superAdmin()->create([
            'name' => 'Super Admin',
            'email' => 'admin@crm.local',
        ]);

        $this->get('http://admin.crm.local/organizations')
            ->assertRedirect('http://admin.crm.local/login');

        $response = $this->post('http://admin.crm.local/login', [
            'email' => 'admin@crm.local',
            'password' => 'password',
            'remember' => '1',
        ]);

        $response->assertRedirect('http://admin.crm.local/organizations');
        $this->assertAuthenticatedAs($admin, 'admin');
        expect($admin->fresh()->getRememberToken())->not->toBeNull();
    });

    it('returns 422 json on invalid credentials when expecting json', function (): void {
        User::factory()->superAdmin()->create([
            'name' => 'Super Admin',
            'email' => 'admin@crm.local',
        ]);

        $response = $this->postJson('http://admin.crm.local/login', [
            'email' => 'admin@crm.local',
            'password' => 'wrong',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('message', 'Invalid administrator credentials.');
        $this->assertGuest('admin');
    });

    it('returns 403 json for an inactive super-admin when expecting json', function (): void {
        User::factory()->superAdmin()->inactive()->create([
            'name' => 'Inactive Admin',
            'email' => 'inactive@crm.local',
        ]);

        $response = $this->postJson('http://admin.crm.local/login', [
            'email' => 'inactive@crm.local',
            'password' => 'password',
        ]);

        $response->assertForbidden()
            ->assertJsonPath('message', 'Administrator account is inactive.');
        $this->assertGuest('admin');
    });

    it('returns 200 json on valid login when expecting json', function (): void {
        $admin = User::factory()->superAdmin()->create([
            'name' => 'Super Admin',
            'email' => 'admin@crm.local',
        ]);

        $response = $this->postJson('http://admin.crm.local/login', [
            'email' => 'admin@crm.local',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('administrator.email', $admin->email)
            ->assertJsonPath('administrator.is_super_admin', true)
            ->assertJsonPath('administrator.roles.0', 'super-admin');
        $this->assertAuthenticatedAs($admin, 'admin');
    });
});

describe('POST /logout', function (): void {
    it('logs out the super-admin and renders the status message on the login form', function (): void {
        $admin = User::factory()->superAdmin()->create([
            'name' => 'Super Admin',
            'email' => 'admin@crm.local',
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->followingRedirects()
            ->post('http://admin.crm.local/logout');

        $response->assertOk()
            ->assertViewIs('authentication::login')
            ->assertSee('You have been signed out.');
        $this->assertGuest('admin');
    });

    it('returns 200 json on logout when expecting json', function (): void {
        $admin = User::factory()->superAdmin()->create([
            'name' => 'Super Admin',
            'email' => 'admin@crm.local',
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->postJson('http://admin.crm.local/logout');

        $response->assertOk()
            ->assertJsonPath('message', 'Administrator logged out.');
        $this->assertGuest('admin');
    });
});
