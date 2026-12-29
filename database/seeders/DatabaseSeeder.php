<?php

namespace Database\Seeders;

use App\Modules\Users\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            PermissonSeeder::class,
            SuperAdminSeeder::class,
            TimezoneSeeder::class,
            CountrySeeder::class,
            StateSeeder::class,
            OrganizationSeeder::class,
        ]);
        // User::factory(10)->create();
    }
}
