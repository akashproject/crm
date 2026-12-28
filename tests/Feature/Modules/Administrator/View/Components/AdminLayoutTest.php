<?php

use App\Modules\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;

uses(RefreshDatabase::class);

it('renders the authenticated administrator layout with sidebar, navbar, breadcrumbs, and footer', function (): void {
    $admin = User::factory()->superAdmin()->create([
        'name' => 'Super Admin',
        'email' => 'admin@crm.local',
    ]);

    $this->actingAs($admin, 'admin');

    $html = Blade::render('<x-admin-layout>Dashboard Body</x-admin-layout>');

    expect($html)
        ->toContain('layout-wrapper layout-content-navbar')
        ->toContain('layout-menu')
        ->toContain('layout-navbar')
        ->toContain('Super Admin')
        ->toContain('SuperAdmin')
        ->toContain('Dashboard Body')
        ->toContain('content-footer');
});
