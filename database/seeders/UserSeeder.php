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
            ['username' => 'admin', 'email' => 'admin@example.com', 'role' => 'admin'],
            ['username' => 'petugas', 'email' => 'petugas@example.com', 'role' => 'petugas'],
            ['username' => 'peserta1', 'email' => 'peserta1@example.com', 'role' => 'peserta'],
            ['username' => 'peserta2', 'email' => 'peserta2@example.com', 'role' => 'peserta'],
            ['username' => 'pembimbing', 'email' => 'pembimbing@example.com', 'role' => 'pembimbing'],
            ['username' => 'kabid', 'email' => 'kabid@example.com', 'role' => 'kabid'],
        ];

        foreach ($users as $data) {
            User::updateOrCreate(
                ['username' => $data['username']],
                [
                    'email' => $data['email'],
                    'password' => Hash::make('password123'),
                    'role' => $data['role'],
                    'is_active' => true,
                ]
            );
        }
    }
}
