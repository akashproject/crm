<?php

namespace Database\Seeders;

use App\Modules\Administrator\Models\Administrator;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Users\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Administrator::query()->updateOrCreate(
            ['email' => 'admin@crm.local'],
            [
                'name' => 'Super Admin',
                'password' => 'password',
                'is_super_admin' => true,
                'is_active' => true,
            ]
        );

        $ica = Organization::query()->updateOrCreate(
            ['slug' => 'icaeduskills'],
            ['name' => 'ICA Edu Skills', 'is_active' => true]
        );

        $myidcm = Organization::query()->updateOrCreate(
            ['slug' => 'myidcm'],
            ['name' => 'MyIDCM', 'is_active' => true]
        );

        $icaUser = User::query()->updateOrCreate(
            ['email' => 'user@icaeduskills.crm.local'],
            [
                'name' => 'ICA Edu Skills User',
                'password' => 'password',
                'email_verified_at' => now(),
            ]
        );
        $ica->users()->syncWithoutDetaching([$icaUser->id => ['role' => 'owner', 'is_active' => true]]);

        $myidcmUser = User::query()->updateOrCreate(
            ['email' => 'user@myidcm.crm.local'],
            [
                'name' => 'MyIDCM User',
                'password' => 'password',
                'email_verified_at' => now(),
            ]
        );
        $myidcm->users()->syncWithoutDetaching([$myidcmUser->id => ['role' => 'owner', 'is_active' => true]]);
    }
}
