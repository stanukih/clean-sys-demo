<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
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
        $this->call(RoleSeeder::class);

        $adminRole = Role::where('type', 'admin')->firstOrFail();

        User::firstOrCreate([            
            'email' => 'admin@cleaning_system.com',            
        ],
        [
            'name' => 'admin',
            'password' => 'test',
            'role_id' => $adminRole->id,
        ]);
    }
}
