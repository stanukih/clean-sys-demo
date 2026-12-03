<?php

namespace Database\Seeders;

use App\Models\OrderStatus;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class OrderStatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $names = [
            'created', 
            'discussed', 
            'proposed',
            'accepted',
            'cancelled',
            'completed'
        ];
        foreach ($names as $name) {
            OrderStatus::firstOrCreate([
                'name' => $name,
            ]);
        }
    }
}
