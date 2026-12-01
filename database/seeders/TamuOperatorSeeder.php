<?php

namespace Database\Seeders;

use App\Models\TamuOperator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TamuOperatorSeeder extends Seeder
{
    public function run(): void
    {
        TamuOperator::updateOrCreate(
            ['username' => 'operator'],
            [
                'nama' => 'Operator Buku Tamu',
                'email' => 'operator@example.com',
                'password' => Hash::make('password123'),
                'is_active' => true,
            ]
        );
    }
}
