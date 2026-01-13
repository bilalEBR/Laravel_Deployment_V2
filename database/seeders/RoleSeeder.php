<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'role_id'         => 1,
                'role_name'       => 'Super Admin',
                'display_name'    => 'Super Administrator',
                'role_description'=> 'Full control over the system.',
            ],
            [
                'role_id'         => 2,
                'role_name'       => 'Hotel Admin',
                'display_name'    => 'Hotel Administrator',
                'role_description'=> 'Manages hotel operations and staff.',
            ],
            [
                'role_id'         => 3,
                'role_name'       => 'Manager',
                'display_name'    => 'Hotel Manager',
                'role_description'=> 'Manages daily hotel operations.',
            ],
            [
                'role_id'         => 4,
                'role_name'       => 'Waiter',
                'display_name'    => 'Waiter Staff',
                'role_description'=> 'Handles guest service in dining.',
            ],
            [
                'role_id'         => 5,
                'role_name'       => 'Kitchen Staff',
                'display_name'    => 'Kitchen Staff',
                'role_description'=> 'Prepares food in the kitchen.',
            ],
            [
                'role_id'         => 6,
                'role_name'       => 'Cashier',
                'display_name'    => 'Cashier Staff',
                'role_description'=> 'Handles billing and payments.',
            ],
            [
                'role_id'         => 7,
                'role_name'       => 'Customer',
                'display_name'    => 'Customer',
                'role_description'=> 'Regular customer browsing menus and placing orders.',
            ],
        ];

        foreach ($roles as $role) {
            DB::table('roles')->updateOrInsert(
                ['role_id' => $role['role_id']],
                array_merge($role, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }

        $this->command->info('✅ Roles seeded successfully!');
    }
}
