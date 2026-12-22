<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Trust Administrator',
                'username' => 'admin',
                'email' => 'admin@kanivutrust.org',
                'password' => Hash::make('Kanivu@2026'),
                'role' => User::ROLE_ADMIN,
                'phone' => '+91 94470 11001',
                'is_active' => true,
            ],
            [
                'name' => 'Meera Nair (Office Staff)',
                'username' => 'staff',
                'email' => 'staff@kanivutrust.org',
                'password' => Hash::make('Staff@2026'),
                'role' => User::ROLE_STAFF,
                'phone' => '+91 94470 11002',
                'is_active' => true,
            ],
            [
                'name' => 'Suresh Kumar (Senior Caretaker)',
                'username' => 'caretaker',
                'email' => 'caretaker@kanivutrust.org',
                'password' => Hash::make('Care@2026'),
                'role' => User::ROLE_CARETAKER,
                'phone' => '+91 94470 11003',
                'is_active' => true,
            ],
            [
                'name' => 'Rajan Menon (Trust Accountant)',
                'username' => 'accountant',
                'email' => 'accounts@kanivutrust.org',
                'password' => Hash::make('Audit@2026'),
                'role' => User::ROLE_ACCOUNTANT,
                'phone' => '+91 94470 11004',
                'is_active' => true,
            ],
        ];

        foreach ($users as $data) {
            User::updateOrCreate(
                ['username' => $data['username']],
                $data
            );
        }
    }
}

