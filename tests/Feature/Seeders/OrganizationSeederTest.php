<?php

use App\Models\Country;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Users\Models\User;
use Database\Seeders\CountrySeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('creates the active ICA Edu Skills organization record with india defaults and resolves its subdomain', function (): void {
    $this->seed([
        SuperAdminSeeder::class,
        CountrySeeder::class,
        OrganizationSeeder::class,
    ]);

    $india = Country::query()->where('code', 'IN')->firstOrFail();
    $admin = User::query()->where('email', 'akashdutta.scriptcrown@gmail.com')->firstOrFail();
    $organization = Organization::query()->where('slug', 'icaeduskills')->first();

    expect($organization)->not->toBeNull()
        ->and(Str::isUuid($organization->uuid))->toBeTrue()
        ->and($organization->code)->toBe('ICA')
        ->and($organization->name)->toBe('ICA Edu Skills')
        ->and($organization->organization_type)->toBe('academy')
        ->and($organization->country_id)->toBe($india->id)
        ->and($organization->timezone)->toBe('Asia/Kolkata')
        ->and($organization->currency)->toBe('INR')
        ->and($organization->locale)->toBe('en_IN')
        ->and($organization->status)->toBe('active')
        ->and($organization->is_active)->toBeTrue()
        ->and($organization->is_verified)->toBeTrue()
        ->and($organization->verified_at)->not->toBeNull()
        ->and($organization->created_by)->toBe($admin->id);

    $this->get('http://icaeduskills.crm.local/')
        ->assertOk()
        ->assertJsonPath('portal', 'organization')
        ->assertJsonPath('organization.slug', 'icaeduskills');
});

it('is idempotent when re-run even if ICA Edu Skills already exists or is soft deleted', function (): void {
    $this->seed(OrganizationSeeder::class);

    $organization = Organization::query()->where('slug', 'icaeduskills')->firstOrFail();
    $originalUuid = $organization->uuid;

    $this->seed(OrganizationSeeder::class);

    expect(Organization::query()->count())->toBe(1)
        ->and(Organization::query()->where('slug', 'icaeduskills')->value('uuid'))->toBe($originalUuid);

    $organization->delete();

    $this->seed(OrganizationSeeder::class);

    expect(Organization::withTrashed()->count())->toBe(1)
        ->and(Organization::onlyTrashed()->where('slug', 'icaeduskills')->exists())->toBeTrue();
});
