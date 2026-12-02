<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = ['admin', 'manager', 'assignee'];
        foreach ($types as $type) {
            Role::firstOrCreate([
                'type' => $type,
            ]);
        }
    }
}
