<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Role;
use App\Models\Status;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class Demo extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $verifiedAt = now();
        $this->call(RoleSeeder::class);
        $this->call(OrderStatusSeeder::class);
        $adminRole = Role::firstOrCreate(['type' => 'admin']);
        $managerRole = Role::firstOrCreate(['type' => 'manager']);
        $assigneeRole = Role::firstOrCreate(['type' => 'assignee']);
        $password = 'test123!';

        $admin = User::firstOrCreate(
            ['email' => 'admin@demo.fi'],
            [
                'name' => 'Admin',
                'password' => $password,
                'role_id' => $adminRole->id,
                'email_verified_at' => $verifiedAt,
            ]
        );

        $manager = User::firstOrCreate(
            ['email' => 'petri@demo.fi'],
            [
                'name' => 'Petri Levanen',
                'password' => $password,
                'role_id' => $managerRole->id,
                'email_verified_at' => $verifiedAt,
            ]
        );

        $assignee = User::firstOrCreate(
            ['email' => 'hannu@demo.fi'],
            [
                'name' => 'Hannu Hamalainen',
                'password' => $password,
                'role_id' => $assigneeRole->id,
                'email_verified_at' => $verifiedAt,
            ]
        );

        $assignee = User::firstOrCreate(
            ['email' => 'risto@demo.fi'],
            [
                'name' => 'Risto Hamalainen',
                'password' => $password,
                'role_id' => $assigneeRole->id,
                'email_verified_at' => $verifiedAt,
            ]
        );

        $customer = User::firstOrCreate(
            ['email' => 'customer@demo.fi'],
            [
                'name' => 'Liisa Karhunen',
                'password' => $password,
                'role_id' => null,
                'email_verified_at' => $verifiedAt,
            ]
        );

        $statuses = Status::query()->pluck('id', 'name');

        Order::firstOrCreate(
            [
                'user_id' => $customer->id,
                'title' => 'Muuttosiivous 62 m²',
            ],
            [
                'customer_description' => 'Tyhjä kaksio, ikkunoiden pesu ja uunin puhdistus toivottu.',
                'manager_description' => 'Tarjous sisältää perus- ja ikkunanpesun. Vapaa aika torstaina klo 9.',
                'price' => 245.00,
                'status_id' => $statuses['proposed'],
            ]
        );

        $acceptedOrder = Order::firstOrCreate(
            [
                'user_id' => $customer->id,
                'title' => 'Viikkosiivous omakotitalo',
            ],
            [
                'customer_description' => '110 m², kaksi kylpyhuonetta ja lemmikkieläimiä.',
                'manager_description' => 'Asiakas hyväksyi tarjouksen. Huomioi karvat matoilla.',
                'price' => 165.00,
                'status_id' => $statuses['accepted'],
            ]
        );

        Task::firstOrCreate(
            [
                'order_id' => $acceptedOrder->id,
                'assignee_id' => $assignee->id,
                'description' => 'Imurointi, lattioiden moppaaminen ja molempien kylpyhuoneiden pesu.',
            ],
            [
                'is_completed' => false,
            ]
        );

        Order::firstOrCreate(
            [
                'user_id' => $customer->id,
                'title' => 'Saunan ja pesutilan perusteellinen pesu',
            ],
            [
                'customer_description' => 'Puulämmitteinen sauna ja lasiseinä, tarvitaan kaakelipesu.',
                'manager_description' => null,
                'price' => null,
                'status_id' => $statuses['created'],
            ]
        );

    }
}
