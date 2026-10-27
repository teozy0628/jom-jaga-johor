<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'Johor Tourism Officer (Super Admin)',
                'email' => 'admin@johortourism.gov.my',
                'phone' => '+60197001001',
                'role' => 'admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'MBJB Heritage Officer',
                'email' => 'officer.mbjb@johortourism.gov.my',
                'phone' => '+60197002002',
                'role' => 'admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Ahmad bin Zulkifli (Resident)',
                'email' => 'ahmad@example.com',
                'phone' => '+60123456789',
                'role' => 'user',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Sarah Lim Wei Ling (Tourist)',
                'email' => 'sarah.lim@example.com',
                'phone' => '+60178889999',
                'role' => 'user',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        DB::table('users')->upsert($users, ['email'], ['name', 'phone', 'role', 'password', 'updated_at']);
    }
}
