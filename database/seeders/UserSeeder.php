<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        $hotelId = 1; // Default hotel ID for staff

        // Super Admin
        User::create([
            'user_name'    => 'Super Admin',
            'email'        => 'superadmin@test.com',
            'role_id'      => 1,
            'hotel_id'     => $hotelId,
            'profile_name' => 'Super Admin',
            'password'     => $password,
        ]);

        // Hotel Admin
        User::create([
            'user_name'    => 'Hotel Admin',
            'email'        => 'hoteladmin@test.com',
            'role_id'      => 2,
            'hotel_id'     => $hotelId,
            'profile_name' => 'Hotel Admin',
            'password'     => $password,
        ]);

        // Manager
        User::create([
            'user_name'    => 'Manager',
            'email'        => 'manager@test.com',
            'role_id'      => 3,
            'hotel_id'     => $hotelId,
            'profile_name' => 'Manager',
            'password'     => $password,
        ]);

        // Waiter
        User::create([
            'user_name'    => 'Waiter',
            'email'        => 'waiter@test.com',
            'role_id'      => 4,
            'hotel_id'     => $hotelId,
            'profile_name' => 'Waiter',
            'password'     => $password,
        ]);

        // Kitchen Staff
        User::create([
            'user_name'    => 'Kitchen Staff',
            'email'        => 'kitchen@test.com',
            'role_id'      => 5,
            'hotel_id'     => $hotelId,
            'profile_name' => 'Kitchen Staff',
            'password'     => $password,
        ]);

        // Cashier
        User::create([
            'user_name'    => 'Cashier',
            'email'        => 'cashier@test.com',
            'role_id'      => 6,
            'hotel_id'     => $hotelId,
            'profile_name' => 'Cashier',
            'password'     => $password,
        ]);

        $this->command->info('✅ Users seeded successfully!');
    }
}
