<?php

use App\Modules\Organizations\Models\Organization;
use App\Modules\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('user can register standalone via api and access authenticated profile', function (): void {
    $response = $this->postJson('http://api.crm.local/v1/auth/register', [
        'name' => 'Jane Doe',
        'email' => 'Jane@Example.com',
        'mobile' => '9876543210',
        'password' => 'SecretPass123',
        'password_confirmation' => 'SecretPass123',
        'device_name' => 'react-web',
    ]);

    $response->assertCreated()
        ->assertJsonPath('message', 'Registration successful.')
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.email', 'jane@example.com')
        ->assertJsonPath('user.mobile', '9876543210')
        ->assertJsonPath('organizations', []);

    $token = $response->json('token');
    expect($token)->toBeString()->not->toBeEmpty();

    $this->withToken($token)
        ->get('http://api.crm.local/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('user.email', 'jane@example.com');
});

test('user can register with a new organization and access its tenant dashboard', function (): void {
    $response = $this->postJson('http://api.crm.local/v1/auth/register', [
        'name' => 'Org Owner',
        'email' => 'owner@acme.crm.local',
        'mobile' => '9123456789',
        'password' => 'SecretPass123',
        'password_confirmation' => 'SecretPass123',
        'organization_name' => 'Acme Corp',
        'organization_slug' => 'acme',
    ]);

    $response->assertCreated()
        ->assertJsonPath('organizations.0.slug', 'acme')
        ->assertJsonPath('organizations.0.role', 'owner');

    $token = $response->json('token');

    $this->withToken($token)
        ->get('http://acme.crm.local/dashboard')
        ->assertOk()
        ->assertJsonPath('organization.slug', 'acme')
        ->assertJsonPath('role', 'owner');
});

test('registration validates required fields, duplicate emails, and reserved organization slugs', function (): void {
    User::factory()->create(['email' => 'existing@crm.local']);

    $this->postJson('http://api.crm.local/v1/auth/register', [
        'name' => 'Bad User',
        'email' => 'existing@crm.local',
        'password' => 'short',
        'password_confirmation' => 'mismatch',
        'organization_name' => 'Admin Portal',
        'organization_slug' => 'admin',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'mobile', 'password', 'organization_slug']);
});

test('user can login with valid credentials, enforce organization membership, and logout', function (): void {
    $ica = Organization::create(['name' => 'ICA Edu Skills', 'slug' => 'icaeduskills', 'is_active' => true]);
    Organization::create(['name' => 'MyIDCM', 'slug' => 'myidcm', 'is_active' => true]);

    $user = User::factory()->create([
        'email' => 'member@icaeduskills.crm.local',
        'mobile' => '9988776655',
    ]);
    $ica->users()->attach($user->id, ['role' => 'admin', 'is_active' => true]);

    // Wrong password
    $this->postJson('http://api.crm.local/v1/auth/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertUnprocessable()->assertJsonValidationErrors(['email']);

    // Organization membership mismatch returns 403 and revokes token
    $this->postJson('http://api.crm.local/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
        'organization' => 'myidcm',
    ])->assertForbidden();

    expect($user->tokens()->count())->toBe(0);

    // Valid login
    $loginResponse = $this->postJson('http://api.crm.local/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
        'organization' => 'icaeduskills',
    ])->assertOk()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.email', $user->email)
        ->assertJsonPath('organizations.0.slug', 'icaeduskills');

    $token = $loginResponse->json('token');

    $this->withToken($token)
        ->postJson('http://api.crm.local/v1/auth/logout')
        ->assertOk()
        ->assertJsonPath('message', 'Logged out.');

    $this->app['auth']->forgetGuards();

    $this->withToken($token)
        ->get('http://api.crm.local/v1/auth/me')
        ->assertUnauthorized();
});

test('inactive user cannot login via api', function (): void {
    $user = User::factory()->inactive()->create(['email' => 'inactive@crm.local']);

    $this->postJson('http://api.crm.local/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
});
