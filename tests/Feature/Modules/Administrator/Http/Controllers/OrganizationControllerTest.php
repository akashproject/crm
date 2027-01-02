<?php

use App\Models\Country;
use App\Models\State;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('organizations table contains all columns defined on the Organization model', function (): void {
    $columns = Schema::getColumnListing('organizations');

    expect($columns)->toContain(
        'id',
        'uuid',
        'code',
        'name',
        'slug',
        'organization_type',
        'excerpt',
        'description',
        'logo',
        'website',
        'email',
        'phone',
        'alternate_phone',
        'tax_number',
        'registration_number',
        'address_line_1',
        'address_line_2',
        'state_id',
        'city_id',
        'postal_code',
        'country_id',
        'timezone',
        'currency',
        'locale',
        'date_format',
        'status',
        'is_active',
        'is_verified',
        'verified_at',
        'created_by',
        'settings',
        'metadata',
        'created_at',
        'updated_at',
        'deleted_at',
    );
});

describe('GET /organizations', function (): void {
    it('redirects unauthenticated guests to the superadmin login page', function (): void {
        $this->get('http://admin.crm.local/organizations')
            ->assertRedirect('http://admin.crm.local/login');
    });

    it('redirects non-super-admin users to the superadmin login page', function (): void {
        $user = User::factory()->create(['email' => 'member@crm.local']);

        $this->actingAs($user, 'admin')
            ->get('http://admin.crm.local/organizations')
            ->assertRedirect('http://admin.crm.local/login');
    });

    it('renders the organizations index blade view with stats, member counts, and escaped names', function (): void {
        $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);
        $member = User::factory()->create(['email' => 'member@crm.local']);

        $activeOrg = Organization::create([
            'code' => 'ORG-100',
            'name' => "O'Reilly <script>alert(1)</script>",
            'slug' => 'oreilly',
            'email' => 'hello@oreilly.test',
            'is_active' => true,
            'is_verified' => true,
            'status' => 'active',
        ]);
        $activeOrg->users()->attach($member->id, ['role' => 'owner', 'is_active' => true]);

        Organization::create([
            'name' => 'Paused Workspace',
            'slug' => 'paused',
            'is_active' => false,
            'status' => 'inactive',
        ]);

        $trashedOrg = Organization::create([
            'name' => 'Deleted Workspace',
            'slug' => 'deleted-org',
        ]);
        $trashedOrg->delete();

        $response = $this->actingAs($admin, 'admin')
            ->get('http://admin.crm.local/organizations');

        $response->assertOk()
            ->assertViewIs('administrator::organizations.index')
            ->assertViewHas('stats', [
                'total' => 2,
                'active' => 1,
                'inactive' => 1,
                'trashed' => 1,
            ])
            ->assertSee('ORG-100')
            ->assertSee('oreilly.crm.local')
            ->assertSee('Paused Workspace')
            ->assertDontSee('Deleted Workspace')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    });

    it('always renders blade view rather than json even when json is requested', function (): void {
        $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);

        $response = $this->actingAs($admin, 'admin')
            ->getJson('http://admin.crm.local/organizations');

        $response->assertOk()
            ->assertViewIs('administrator::organizations.index');
    });

    it('filters organizations by search term and status', function (): void {
        $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);

        Organization::create(['name' => 'Alpha Corp', 'slug' => 'alpha', 'status' => 'active', 'is_active' => true]);
        Organization::create(['name' => 'Alpha Pending', 'slug' => 'alpha-old', 'status' => 'pending', 'is_active' => false]);
        Organization::create(['name' => 'Beta Corp', 'slug' => 'beta', 'status' => 'active', 'is_active' => true]);

        $response = $this->actingAs($admin, 'admin')
            ->get('http://admin.crm.local/organizations?search=alpha&status=active');

        $response->assertOk()
            ->assertSee('Alpha Corp')
            ->assertDontSee('Alpha Pending')
            ->assertDontSee('Beta Corp');
    });

    it('paginates organizations when exceeding 15 records', function (): void {
        $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);

        for ($i = 1; $i <= 16; $i++) {
            Organization::create([
                'name' => sprintf('Org %02d', $i),
                'slug' => sprintf('org-%02d', $i),
                'is_active' => true,
            ]);
        }

        $pageTwo = $this->actingAs($admin, 'admin')
            ->get('http://admin.crm.local/organizations?page=2');

        $pageTwo->assertOk()
            ->assertSee('Org 16')
            ->assertDontSee('Org 01');
    });
});

describe('GET /organizations/add and POST /organizations/create', function (): void {
    it('renders the add organization blade form with timezone, country, and active state options', function (): void {
        $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);
        DB::table('timezone')->insert([
            'name' => '(GMT+05:30) Kolkata',
            'value' => 'Asia/Kolkata',
        ]);
        $india = Country::query()->create([
            'name' => 'India',
            'code' => 'IN',
            'timezone' => 'Asia/Kolkata',
            'currency' => 'INR',
            'dial_code' => '+91',
        ]);
        State::query()->create([
            'name' => 'West Bengal',
            'code' => 'WB',
            'country_id' => $india->id,
            'status' => 'active',
        ]);
        State::query()->create([
            'name' => 'Inactive State',
            'code' => 'IS',
            'country_id' => $india->id,
            'status' => 'inactive',
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get('http://admin.crm.local/organizations/add');

        $response->assertOk()
            ->assertViewIs('administrator::organizations.add')
            ->assertSee('Asia/Kolkata')
            ->assertSee('India (IN +91)')
            ->assertSee('name="state_id"', false)
            ->assertSee("data-country-id=\"{$india->id}\"", false)
            ->assertSee('West Bengal (WB)')
            ->assertDontSee('Inactive State (IS)')
            ->assertSee('id="org-tab-owner"', false)
            ->assertSee('name="owner_name"', false)
            ->assertSee('name="owner_email"', false)
            ->assertSee('name="owner_mobile"', false)
            ->assertSee('name="owner_password"', false)
            ->assertSee('name="owner_password_confirmation"', false)
            ->assertSee('name="owner_status"', false)
            ->assertSee('organization.owner')
            ->assertSee('action="http://admin.crm.local/organizations/create"', false);
    });

    it('creates an organization with all model fields, logo upload, and json settings', function (): void {
        Storage::fake('public');
        $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);
        $country = Country::query()->create([
            'name' => 'India',
            'code' => 'IN',
            'timezone' => 'Asia/Kolkata',
            'currency' => 'INR',
            'dial_code' => '+91',
        ]);
        $state = State::query()->create([
            'name' => 'West Bengal',
            'code' => 'WB',
            'country_id' => $country->id,
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->from('http://admin.crm.local/organizations/add')
            ->post('http://admin.crm.local/organizations/create', [
                'code' => 'ACME-01',
                'name' => 'Acme Workspace',
                'slug' => '  Acme-Workspace  ',
                'organization_type' => 'company',
                'excerpt' => 'Short summary',
                'description' => 'Detailed description',
                'logo_file' => UploadedFile::fake()->image('logo.png', 100, 100),
                'website' => 'https://acme.example.com',
                'email' => 'hello@acme.example.com',
                'phone' => '+91 9876543210',
                'alternate_phone' => '+91 9876543211',
                'tax_number' => 'GSTIN12345',
                'registration_number' => 'REG9988',
                'address_line_1' => '100 Main St',
                'address_line_2' => 'Suite 200',
                'country_id' => $country->id,
                'state_id' => $state->id,
                'city_id' => 55,
                'postal_code' => '700001',
                'timezone' => 'Asia/Kolkata',
                'currency' => 'INR',
                'locale' => 'en_IN',
                'date_format' => 'd-m-Y',
                'status' => 'active',
                'is_active' => '1',
                'is_verified' => '1',
                'settings_json' => '{"allow_sso": true}',
                'metadata_json' => '{"tier": "enterprise"}',
            ]);

        $response->assertRedirect('http://admin.crm.local/organizations')
            ->assertSessionHas('success', 'Organization "Acme Workspace" created successfully.');

        $organization = Organization::query()->where('slug', 'acme-workspace')->first();
        expect($organization)->not->toBeNull()
            ->and($organization->uuid)->not->toBeEmpty()
            ->and($organization->code)->toBe('ACME-01')
            ->and($organization->organization_type)->toBe('company')
            ->and($organization->website)->toBe('https://acme.example.com')
            ->and($organization->tax_number)->toBe('GSTIN12345')
            ->and($organization->country_id)->toBe($country->id)
            ->and($organization->state_id)->toBe($state->id)
            ->and($organization->state->is($state))->toBeTrue()
            ->and($organization->timezone)->toBe('Asia/Kolkata')
            ->and($organization->currency)->toBe('INR')
            ->and($organization->is_active)->toBeTrue()
            ->and($organization->is_verified)->toBeTrue()
            ->and($organization->verified_at)->not->toBeNull()
            ->and($organization->created_by)->toBe($admin->id)
            ->and($organization->settings)->toBe(['allow_sso' => true])
            ->and($organization->metadata)->toBe(['tier' => 'enterprise'])
            ->and($organization->logo)->toStartWith('storage/organizations/logos/');

        Storage::disk('public')->assertExists(str_replace('storage/', '', $organization->logo));
    });

    it('creates a new owner user with organization.owner role and connects them on organization creation', function (): void {
        $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);

        $response = $this->actingAs($admin, 'admin')
            ->from('http://admin.crm.local/organizations/add')
            ->post('http://admin.crm.local/organizations/create', [
                'name' => 'Owner Workspace',
                'slug' => 'owner-workspace',
                'owner_name' => 'Riya Sen',
                'owner_email' => '  Riya@OwnerWorkspace.test ',
                'owner_mobile' => '9876543210',
                'owner_password' => 'SecretPass123',
                'owner_password_confirmation' => 'SecretPass123',
                'owner_status' => '1',
            ]);

        $response->assertRedirect('http://admin.crm.local/organizations')
            ->assertSessionHas('success', 'Organization "Owner Workspace" created successfully.');

        $organization = Organization::query()->where('slug', 'owner-workspace')->firstOrFail();
        $owner = User::query()->where('email', 'riya@ownerworkspace.test')->first();

        expect($owner)->not->toBeNull()
            ->and($owner->name)->toBe('Riya Sen')
            ->and($owner->mobile)->toBe('9876543210')
            ->and($owner->isActive())->toBeTrue()
            ->and(Hash::check('SecretPass123', $owner->password))->toBeTrue()
            ->and($owner->hasRole('organization.owner'))->toBeTrue()
            ->and(Role::query()->where('name', 'organization.owner')->count())->toBe(1)
            ->and($owner->belongsToOrganization($organization))->toBeTrue()
            ->and($owner->roleInOrganization($organization))->toBe('owner')
            ->and($organization->created_by)->toBe($admin->id);

        $this->postJson('http://api.crm.local/v1/auth/login', [
            'email' => 'riya@ownerworkspace.test',
            'password' => 'SecretPass123',
            'organization' => 'owner-workspace',
        ])->assertOk()
            ->assertJsonPath('organizations.0.slug', 'owner-workspace')
            ->assertJsonPath('organizations.0.role', 'owner');
    });

    it('validates partial or duplicate owner fields without creating orphaned organizations', function (): void {
        $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);

        $this->actingAs($admin, 'admin')
            ->from('http://admin.crm.local/organizations/add')
            ->post('http://admin.crm.local/organizations/create', [
                'name' => 'Partial Owner Org',
                'slug' => 'partial-owner-org',
                'owner_name' => 'Only Name',
            ])
            ->assertRedirect('http://admin.crm.local/organizations/add')
            ->assertSessionHasErrors(['owner_email', 'owner_mobile', 'owner_password']);

        $this->actingAs($admin, 'admin')
            ->from('http://admin.crm.local/organizations/add')
            ->post('http://admin.crm.local/organizations/create', [
                'name' => 'Duplicate Owner Email Org',
                'slug' => 'duplicate-owner-email',
                'owner_name' => 'Existing Email Owner',
                'owner_email' => 'admin@crm.local',
                'owner_mobile' => '9876543210',
                'owner_password' => 'SecretPass123',
                'owner_password_confirmation' => 'Mismatch123',
            ])
            ->assertRedirect('http://admin.crm.local/organizations/add')
            ->assertSessionHasErrors(['owner_email', 'owner_password']);

        expect(Organization::query()->count())->toBe(0)
            ->and(User::query()->count())->toBe(1);
    });

    it('rejects a state that does not exist or does not belong to the selected country', function (): void {
        $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);
        $india = Country::query()->create(['name' => 'India', 'code' => 'IN']);
        $unitedStates = Country::query()->create(['name' => 'United States', 'code' => 'US']);
        $maharashtra = State::query()->create([
            'name' => 'Maharashtra',
            'code' => 'MH',
            'country_id' => $india->id,
            'status' => 'active',
        ]);

        $this->actingAs($admin, 'admin')
            ->from('http://admin.crm.local/organizations/add')
            ->post('http://admin.crm.local/organizations/create', [
                'name' => 'Missing State Org',
                'slug' => 'missing-state-org',
                'state_id' => 99999,
            ])
            ->assertRedirect('http://admin.crm.local/organizations/add')
            ->assertSessionHasErrors('state_id');

        $this->actingAs($admin, 'admin')
            ->from('http://admin.crm.local/organizations/add')
            ->post('http://admin.crm.local/organizations/create', [
                'name' => 'Mismatched Country Org',
                'slug' => 'mismatched-country-org',
                'country_id' => $unitedStates->id,
                'state_id' => $maharashtra->id,
            ])
            ->assertRedirect('http://admin.crm.local/organizations/add')
            ->assertSessionHasErrors([
                'state_id' => 'The selected state does not belong to the selected country.',
            ]);

        expect(Organization::query()->count())->toBe(0);
    });

    it('rejects invalid json in settings_json or metadata_json', function (): void {
        $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);

        $response = $this->actingAs($admin, 'admin')
            ->from('http://admin.crm.local/organizations/add')
            ->post('http://admin.crm.local/organizations/create', [
                'name' => 'Bad JSON Org',
                'slug' => 'bad-json',
                'settings_json' => '{invalid',
            ]);

        $response->assertRedirect('http://admin.crm.local/organizations/add')
            ->assertSessionHasErrors('settings_json');
        expect(Organization::query()->where('slug', 'bad-json')->exists())->toBeFalse();
    });

    it('rejects reserved and duplicate slugs on web form submission', function (string $slug): void {
        $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);
        Organization::create(['name' => 'Existing', 'slug' => 'existing', 'is_active' => true]);

        $response = $this->actingAs($admin, 'admin')
            ->from('http://admin.crm.local/organizations/add')
            ->post('http://admin.crm.local/organizations', [
                'name' => 'Invalid Org',
                'slug' => $slug,
            ]);

        $response->assertRedirect('http://admin.crm.local/organizations/add')
            ->assertSessionHasErrors('slug');
        expect(Organization::query()->count())->toBe(1);
    })->with([
        'reserved admin' => 'admin',
        'reserved api' => 'api',
        'duplicate' => 'existing',
        'invalid characters' => 'bad_slug!',
    ]);
});

describe('GET /organizations/{uuid} and PUT /organizations/update', function (): void {
    it('renders the show edit page for an existing organization and returns 404 for unknown uuid', function (): void {
        $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);
        $org = Organization::create([
            'code' => 'SHOW-01',
            'name' => 'Show Workspace',
            'slug' => 'show-workspace',
            'email' => 'show@workspace.test',
        ]);

        $this->actingAs($admin, 'admin')
            ->get("http://admin.crm.local/organizations/{$org->uuid}")
            ->assertOk()
            ->assertViewIs('administrator::organizations.show')
            ->assertSee('Show Workspace')
            ->assertSee('SHOW-01')
            ->assertSee('id="org-tab-owner"', false)
            ->assertSee('name="owner_name"', false)
            ->assertSee('name="owner_email"', false);

        $this->actingAs($admin, 'admin')
            ->get('http://admin.crm.local/organizations/00000000-0000-0000-0000-000000000000')
            ->assertNotFound();
    });

    it('updates an existing organization without falsely triggering unique slug or code errors', function (): void {
        $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);
        $org = Organization::create([
            'code' => 'UPD-01',
            'name' => 'Original Name',
            'slug' => 'original-slug',
            'is_active' => true,
            'is_verified' => false,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->from("http://admin.crm.local/organizations/{$org->uuid}")
            ->put('http://admin.crm.local/organizations/update', [
                'uuid' => $org->uuid,
                'code' => 'UPD-01',
                'name' => 'Updated Name',
                'slug' => 'original-slug',
                'status' => 'suspended',
                'is_active' => '0',
                'is_verified' => '1',
                'currency' => 'EUR',
            ]);

        $response->assertRedirect("http://admin.crm.local/organizations/{$org->uuid}")
            ->assertSessionHas('success', 'Organization "Updated Name" updated successfully.');

        $org->refresh();
        expect($org->name)->toBe('Updated Name')
            ->and($org->status)->toBe('suspended')
            ->and($org->is_active)->toBeFalse()
            ->and($org->is_verified)->toBeTrue()
            ->and($org->verified_at)->not->toBeNull()
            ->and($org->currency)->toBe('EUR');
    });

    it('renders the organization edit page with its selected state including legacy inactive states and updates state_id', function (): void {
        $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);
        $india = Country::query()->create(['name' => 'India', 'code' => 'IN', 'dial_code' => '+91']);
        $legacyState = State::query()->create([
            'name' => 'Legacy State',
            'code' => 'LG',
            'country_id' => $india->id,
            'status' => 'inactive',
        ]);
        $karnataka = State::query()->create([
            'name' => 'Karnataka',
            'code' => 'KA',
            'country_id' => $india->id,
            'status' => 'active',
        ]);

        $org = Organization::create([
            'code' => 'EDIT-ST',
            'name' => 'Edit State Org',
            'slug' => 'edit-state-org',
            'country_id' => $india->id,
            'state_id' => $legacyState->id,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get("http://admin.crm.local/organizations/{$org->uuid}");

        $response->assertOk()
            ->assertViewIs('administrator::organizations.show')
            ->assertSee('State: Legacy State (LG)')
            ->assertSee('Legacy State (LG)')
            ->assertSee('Karnataka (KA)');

        expect($response->getContent())->toMatch(
            '/<option\s+value="'.$legacyState->id.'"[^>]*\bselected\b/s'
        );

        $this->actingAs($admin, 'admin')
            ->from("http://admin.crm.local/organizations/{$org->uuid}")
            ->put('http://admin.crm.local/organizations/update', [
                'uuid' => $org->uuid,
                'name' => 'Edit State Org',
                'slug' => 'edit-state-org',
                'country_id' => $india->id,
                'state_id' => $karnataka->id,
            ])
            ->assertRedirect("http://admin.crm.local/organizations/{$org->uuid}")
            ->assertSessionHas('success');

        expect($org->fresh()->state_id)->toBe($karnataka->id);

        $this->actingAs($admin, 'admin')
            ->from("http://admin.crm.local/organizations/{$org->uuid}")
            ->put('http://admin.crm.local/organizations/update', [
                'uuid' => $org->uuid,
                'name' => 'Edit State Org',
                'slug' => 'edit-state-org',
                'country_id' => '',
                'state_id' => '',
            ])
            ->assertRedirect("http://admin.crm.local/organizations/{$org->uuid}")
            ->assertSessionHas('success');

        $org->refresh();
        expect($org->country_id)->toBeNull()
            ->and($org->state_id)->toBeNull();
    });

    it('creates and connects a new owner user with organization.owner role when updating an organization', function (): void {
        $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);
        $org = Organization::create([
            'code' => 'EDIT-OWN',
            'name' => 'Legacy Org Name',
            'slug' => 'legacy-org-name',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->from("http://admin.crm.local/organizations/{$org->uuid}")
            ->put('http://admin.crm.local/organizations/update', [
                'uuid' => $org->uuid,
                'name' => 'Renamed Org Name',
                'slug' => 'legacy-org-name',
                'is_active' => '1',
                'owner_name' => 'Arjun Bose',
                'owner_email' => '  Arjun@LegacyOrg.test ',
                'owner_mobile' => '9876501234',
                'owner_password' => 'SecretPass123',
                'owner_password_confirmation' => 'SecretPass123',
                'owner_status' => '1',
            ]);

        $response->assertRedirect("http://admin.crm.local/organizations/{$org->uuid}")
            ->assertSessionHas('success', 'Organization "Renamed Org Name" updated successfully.');

        $org->refresh();
        $owner = User::query()->where('email', 'arjun@legacyorg.test')->first();

        expect($org->name)->toBe('Renamed Org Name')
            ->and($owner)->not->toBeNull()
            ->and($owner->name)->toBe('Arjun Bose')
            ->and($owner->mobile)->toBe('9876501234')
            ->and(Hash::check('SecretPass123', $owner->password))->toBeTrue()
            ->and($owner->hasRole('organization.owner'))->toBeTrue()
            ->and($owner->belongsToOrganization($org))->toBeTrue()
            ->and($owner->roleInOrganization($org))->toBe('owner');

        $this->actingAs($admin, 'admin')
            ->get("http://admin.crm.local/organizations/{$org->uuid}")
            ->assertOk()
            ->assertSee('Connected Owners')
            ->assertSee('Arjun Bose')
            ->assertSee('arjun@legacyorg.test')
            ->assertSee('organization.owner');

        $this->postJson('http://api.crm.local/v1/auth/login', [
            'email' => 'arjun@legacyorg.test',
            'password' => 'SecretPass123',
            'organization' => 'legacy-org-name',
        ])->assertOk()
            ->assertJsonPath('organizations.0.slug', 'legacy-org-name')
            ->assertJsonPath('organizations.0.role', 'owner');
    });

    it('validates partial or duplicate owner fields on organization update without modifying the organization', function (): void {
        $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);
        $org = Organization::create([
            'name' => 'Stable Name',
            'slug' => 'stable-name',
        ]);

        $this->actingAs($admin, 'admin')
            ->from("http://admin.crm.local/organizations/{$org->uuid}")
            ->put('http://admin.crm.local/organizations/update', [
                'uuid' => $org->uuid,
                'name' => 'Should Not Save',
                'slug' => 'stable-name',
                'owner_name' => 'Partial Owner',
            ])
            ->assertRedirect("http://admin.crm.local/organizations/{$org->uuid}")
            ->assertSessionHasErrors(['owner_email', 'owner_mobile', 'owner_password']);

        $this->actingAs($admin, 'admin')
            ->from("http://admin.crm.local/organizations/{$org->uuid}")
            ->put('http://admin.crm.local/organizations/update', [
                'uuid' => $org->uuid,
                'name' => 'Should Not Save',
                'slug' => 'stable-name',
                'owner_name' => 'Duplicate Owner',
                'owner_email' => 'admin@crm.local',
                'owner_mobile' => '9876501234',
                'owner_password' => 'SecretPass123',
                'owner_password_confirmation' => 'Mismatch123',
            ])
            ->assertRedirect("http://admin.crm.local/organizations/{$org->uuid}")
            ->assertSessionHasErrors(['owner_email', 'owner_password']);

        expect($org->fresh()->name)->toBe('Stable Name')
            ->and(User::query()->count())->toBe(1);
    });
});

describe('Soft Delete, Trash, Restore, and Restore All', function (): void {
    it('moves an organization to trash and lists it in the trash view', function (): void {
        $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);
        $org = Organization::create(['name' => 'Trash Me', 'slug' => 'trash-me']);

        $this->actingAs($admin, 'admin')
            ->delete('http://admin.crm.local/organizations/delete', ['uuid' => $org->uuid])
            ->assertRedirect('http://admin.crm.local/organizations')
            ->assertSessionHas('success');

        $this->assertSoftDeleted($org);

        $this->actingAs($admin, 'admin')
            ->get('http://admin.crm.local/organizations/trash')
            ->assertOk()
            ->assertViewIs('administrator::organizations.trash')
            ->assertSee('Trash Me');
    });

    it('restores a single trashed organization by uuid', function (): void {
        $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);
        $org = Organization::create(['name' => 'Restore Me', 'slug' => 'restore-me']);
        $org->delete();

        $this->actingAs($admin, 'admin')
            ->put('http://admin.crm.local/organizations/restore', ['uuid' => $org->uuid])
            ->assertRedirect('http://admin.crm.local/organizations/trash')
            ->assertSessionHas('success');

        $this->assertNotSoftDeleted($org);
    });

    it('restores all trashed organizations at once', function (): void {
        $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);
        $orgOne = Organization::create(['name' => 'First', 'slug' => 'first']);
        $orgTwo = Organization::create(['name' => 'Second', 'slug' => 'second']);
        $orgOne->delete();
        $orgTwo->delete();

        $this->actingAs($admin, 'admin')
            ->put('http://admin.crm.local/organizations/restore-all')
            ->assertRedirect('http://admin.crm.local/organizations')
            ->assertSessionHas('success', '2 trashed organization(s) restored.');

        expect(Organization::onlyTrashed()->count())->toBe(0)
            ->and(Organization::query()->count())->toBe(2);
    });
});
