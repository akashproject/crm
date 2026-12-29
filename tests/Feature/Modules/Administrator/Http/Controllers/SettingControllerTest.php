<?php

use App\Modules\Administrator\Models\Setting;
use App\Modules\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('redirects guests from admin settings to login', function (): void {
    $this->get('http://admin.crm.local/settings')
        ->assertRedirect('http://admin.crm.local/login');
});

it('redirects non-super-admin users from admin settings to login', function (): void {
    $user = User::factory()->create(['email' => 'member@crm.local']);

    $this->actingAs($user, 'admin')
        ->get('http://admin.crm.local/settings')
        ->assertRedirect('http://admin.crm.local/login');
});

it('renders the admin settings page via admin.settings.show route', function (): void {
    $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);

    $this->actingAs($admin, 'admin')
        ->get(route('admin.settings.show'))
        ->assertOk()
        ->assertViewIs('administrator::settings.show');
});

it('renders all settings tabs, blade components, timezones, and escaped setting values', function (): void {
    $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);

    DB::table('timezone')->insert([
        ['name' => '(GMT+00:00) Greenwich Mean Time', 'value' => 'Europe/London'],
        ['name' => '(GMT+05:30) India Standard Time', 'value' => 'Asia/Kolkata'],
    ]);

    Setting::query()->create(['key' => 'email', 'value' => 'ops@crm.local']);
    Setting::query()->create(['key' => 'pagination', 'value' => '25']);
    Setting::query()->create(['key' => 'timezone', 'value' => 'Asia/Kolkata']);
    Setting::query()->create(['key' => 'footer_about', 'value' => "About <script>alert('xss')</script>"]);

    $response = $this->actingAs($admin, 'admin')
        ->get(route('admin.settings.show'));

    $response
        ->assertOk()
        ->assertViewIs('administrator::settings.show')
        ->assertSee('action="http://admin.crm.local/save-settings"', false)
        ->assertSee('enctype="multipart/form-data"', false)
        ->assertSeeInOrder(['General', 'Contact', 'Social', 'Payment', 'SEO'])
        ->assertSee('form-control', false)
        ->assertSee('form-select', false)
        ->assertSee('form-label', false)
        ->assertSee('(GMT+00:00) Greenwich Mean Time')
        ->assertSee('(GMT+05:30) India Standard Time')
        ->assertSee('ops@crm.local')
        ->assertSee('25')
        ->assertDontSee("<script>alert('xss')</script>", false);

    expect($response->getContent())->toContain('&lt;script&gt;alert(');
});

it('redirects guests from saving admin settings to login without writing records', function (): void {
    $this->post('http://admin.crm.local/save-settings', [
        'email' => 'ops@crm.local',
    ])->assertRedirect('http://admin.crm.local/login');

    $this->assertDatabaseCount('settings', 0);
});

it('redirects non-super-admin users from saving admin settings to login without writing records', function (): void {
    $user = User::factory()->create(['email' => 'member@crm.local']);

    $this->actingAs($user, 'admin')
        ->post('http://admin.crm.local/save-settings', [
            'email' => 'ops@crm.local',
        ])->assertRedirect('http://admin.crm.local/login');

    $this->assertDatabaseCount('settings', 0);
});

it('validates email, pagination, and uploaded logo files when saving admin settings', function (): void {
    Storage::fake('public');
    $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);

    $response = $this->actingAs($admin, 'admin')
        ->from(route('admin.settings.show'))
        ->post(route('admin.settings.save'), [
            'email' => 'not-an-email',
            'pagination' => 'invalid-number',
            'header_logo' => UploadedFile::fake()->create('header.pdf', 50, 'application/pdf'),
            'footer_logo' => UploadedFile::fake()->create('footer.txt', 10, 'text/plain'),
        ]);

    $response
        ->assertRedirect(route('admin.settings.show'))
        ->assertSessionHasErrors(['email', 'pagination', 'header_logo', 'footer_logo']);

    $this->assertDatabaseCount('settings', 0);
    expect(Storage::disk('public')->allFiles('settings'))->toBeEmpty();
});

it('persists settings and uploaded logos then redirects back with success flash', function (): void {
    Storage::fake('public');
    $admin = User::factory()->superAdmin()->create(['email' => 'admin@crm.local']);

    Setting::query()->create(['key' => 'email', 'value' => 'old@crm.local']);

    $headerLogo = UploadedFile::fake()->image('header-logo.png', 120, 40);
    $footerLogo = UploadedFile::fake()->image('footer-logo.jpg', 120, 40);

    $response = $this->actingAs($admin, 'admin')
        ->post(route('admin.settings.save'), [
            'email' => 'support@crm.local',
            'pagination' => '50',
            'timezone' => 'Asia/Kolkata',
            'footer_about' => 'CRM Footer Description',
            'header_logo' => $headerLogo,
            'footer_logo' => $footerLogo,
        ]);

    $response
        ->assertRedirect(route('admin.settings.show'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('settings', ['key' => 'email', 'value' => 'support@crm.local']);
    $this->assertDatabaseHas('settings', ['key' => 'pagination', 'value' => '50']);
    $this->assertDatabaseHas('settings', ['key' => 'timezone', 'value' => 'Asia/Kolkata']);
    $this->assertDatabaseHas('settings', ['key' => 'footer_about', 'value' => 'CRM Footer Description']);

    $storedHeaderPath = Setting::query()->where('key', 'header_logo')->value('value');
    $storedFooterPath = Setting::query()->where('key', 'footer_logo')->value('value');

    expect($storedHeaderPath)->toBeString()->toStartWith('storage/settings/');
    expect($storedFooterPath)->toBeString()->toStartWith('storage/settings/');

    Storage::disk('public')->assertExists(substr($storedHeaderPath, strlen('storage/')));
    Storage::disk('public')->assertExists(substr($storedFooterPath, strlen('storage/')));
});
