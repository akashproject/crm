<?php

use App\Models\Country;
use App\Modules\Organizations\Models\Organization;
use Database\Seeders\CountrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('countries table contains expected columns', function (): void {
    expect(Schema::getColumnListing('countries'))->toContain(
        'id',
        'uuid',
        'name',
        'code',
        'timezone',
        'currency',
        'dial_code',
        'created_at',
        'updated_at',
    );
});

test('country seeder populates countries with uuids idempotently', function (): void {
    $this->seed(CountrySeeder::class);

    $firstCount = Country::query()->count();
    $india = Country::query()->where('code', 'IN')->first();

    expect($firstCount)->toBeGreaterThan(150)
        ->and($india)->not->toBeNull()
        ->and(Str::isUuid($india->uuid))->toBeTrue()
        ->and($india->name)->toBe('India')
        ->and($india->timezone)->toBe('Asia/Kolkata')
        ->and($india->currency)->toBe('INR')
        ->and($india->dial_code)->toBe('+91');

    // Re-running seeder should not duplicate records or mutate existing UUIDs
    $this->seed(CountrySeeder::class);

    expect(Country::query()->count())->toBe($firstCount)
        ->and(Country::query()->where('code', 'IN')->value('uuid'))->toBe($india->uuid);
});

test('country and organization models relate through country_id', function (): void {
    $country = Country::query()->create([
        'name' => 'India',
        'code' => 'IN',
        'timezone' => 'Asia/Kolkata',
        'currency' => 'INR',
        'dial_code' => '+91',
    ]);

    $organization = Organization::query()->create([
        'name' => 'Acme India',
        'slug' => 'acme-india',
        'country_id' => $country->id,
    ]);

    expect($organization->country->is($country))->toBeTrue()
        ->and($country->organizations->pluck('id'))->toContain($organization->id);
});
