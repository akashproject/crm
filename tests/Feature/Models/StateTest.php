<?php

use App\Models\Country;
use App\Models\State;
use App\Modules\Organizations\Models\Organization;
use Database\Seeders\CountrySeeder;
use Database\Seeders\StateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('states table contains expected columns', function (): void {
    expect(Schema::getColumnListing('states'))->toContain(
        'id',
        'uuid',
        'name',
        'code',
        'country_id',
        'status',
        'created_at',
        'updated_at',
    );
});

test('state seeder populates only India states and union territories with uuids idempotently', function (): void {
    $this->seed(CountrySeeder::class);
    $this->seed(StateSeeder::class);

    $india = Country::query()->where('code', 'IN')->firstOrFail();
    $maharashtra = State::query()->where('code', 'MH')->first();
    $delhi = State::query()->where('code', 'DL')->first();

    expect(State::query()->count())->toBe(36)
        ->and(State::query()->where('country_id', $india->id)->count())->toBe(36)
        ->and(State::query()->where('country_id', '!=', $india->id)->count())->toBe(0)
        ->and(State::query()->where('status', 'active')->count())->toBe(36)
        ->and($maharashtra)->not->toBeNull()
        ->and(Str::isUuid($maharashtra->uuid))->toBeTrue()
        ->and($maharashtra->name)->toBe('Maharashtra')
        ->and($maharashtra->status)->toBe('active')
        ->and($delhi)->not->toBeNull()
        ->and($delhi->name)->toBe('Delhi');

    // Re-running seeder should not duplicate records or mutate existing UUIDs
    $this->seed(StateSeeder::class);

    expect(State::query()->count())->toBe(36)
        ->and(State::query()->where('code', 'MH')->value('uuid'))->toBe($maharashtra->uuid);
});

test('state seeder ensures India exists when run without pre-seeding countries', function (): void {
    $this->seed(StateSeeder::class);

    $india = Country::query()->where('code', 'IN')->first();

    expect($india)->not->toBeNull()
        ->and(State::query()->count())->toBe(36)
        ->and(State::query()->where('country_id', $india->id)->count())->toBe(36);
});

test('state relates to country and organizations and defaults status to active', function (): void {
    $country = Country::query()->create([
        'name' => 'India',
        'code' => 'IN',
        'timezone' => 'Asia/Kolkata',
        'currency' => 'INR',
        'dial_code' => '+91',
    ]);

    $state = State::query()->create([
        'name' => 'Karnataka',
        'code' => 'KA',
        'country_id' => $country->id,
    ])->refresh();

    $organization = Organization::query()->create([
        'name' => 'Acme Bengaluru',
        'slug' => 'acme-bengaluru',
        'country_id' => $country->id,
        'state_id' => $state->id,
    ]);

    expect(Str::isUuid($state->uuid))->toBeTrue()
        ->and($state->status)->toBe('active')
        ->and($state->country->is($country))->toBeTrue()
        ->and($country->states->pluck('id'))->toContain($state->id)
        ->and($organization->state->is($state))->toBeTrue()
        ->and($state->organizations->pluck('id'))->toContain($organization->id);
});
