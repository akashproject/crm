<?php

namespace Database\Seeders;

use App\Modules\Users\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        $role = Role::firstOrCreate(['name' => 'super-admin']);
        $role->givePermissionTo(Permission::all());

        $user = User::query()->where('email', 'akashdutta.scriptcrown@gmail.com')->first();
        if (! $user) {
            $user = User::factory()->create([
                'name' => 'Akash Dutta',
                'email' => 'akashdutta.scriptcrown@gmail.com',
                'mobile' => '6290565997',
                'password' => Hash::make('SE~you@9062'),
            ]);
        }
        $user->assignRole($role);

    }
}
