<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Users\Models\User;
use Illuminate\Database\Seeder;

class OrganizationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Organization::withTrashed()
            ->where('slug', 'icaeduskills')
            ->orWhere('code', 'ICA')
            ->exists()) {
            return;
        }

        $indiaId = Country::query()->where('code', 'IN')->value('id');
        $creatorId = User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', 'super-admin'))
            ->value('id') ?? User::query()->value('id');

        Organization::query()->create([
            'code' => 'ICA',
            'name' => 'ICA Edu Skills',
            'slug' => 'icaeduskills',
            'organization_type' => 'academy',
            'country_id' => $indiaId,
            'timezone' => 'Asia/Kolkata',
            'currency' => 'INR',
            'locale' => 'en_IN',
            'date_format' => 'd-m-Y',
            'status' => 'active',
            'is_active' => true,
            'is_verified' => true,
            'verified_at' => now(),
            'created_by' => $creatorId,
        ]);
    }
}
