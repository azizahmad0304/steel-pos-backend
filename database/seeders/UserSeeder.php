<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@steelpos.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('password'),
                'status' => 'active',
            ]
        );
        $admin->assignRole('admin');

        $manager = User::firstOrCreate(
            ['email' => 'manager@steelpos.com'],
            [
                'name' => 'Manager',
                'password' => Hash::make('password'),
                'status' => 'active',
            ]
        );
        $manager->assignRole('manager');

        $salesman = User::firstOrCreate(
            ['email' => 'salesman@steelpos.com'],
            [
                'name' => 'Salesman',
                'password' => Hash::make('password'),
                'status' => 'active',
            ]
        );
        $salesman->assignRole('salesman');
    }
}
