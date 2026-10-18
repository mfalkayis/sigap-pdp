<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Akun DPO (Data Protection Officer)
        User::updateOrCreate(
            ['email' => 'dpo@sigap.test'],
            [
                'name' => 'Farel Alkayis (DPO)',
                'password' => Hash::make('password123'),
                'role' => UserRole::DPO,
                'is_active' => true,
            ]
        );

        // 2. Akun IT Staff (Pencatat bukti teknis)
        User::updateOrCreate(
            ['email' => 'itstaff@sigap.test'],
            [
                'name' => 'Budi Santoso (IT Staff)',
                'password' => Hash::make('password123'),
                'role' => UserRole::IT_STAFF,
                'is_active' => true,
            ]
        );

        // 3. Akun Management (Peninjau ringkasan eksekutif)
        User::updateOrCreate(
            ['email' => 'management@sigap.test'],
            [
                'name' => 'Siti Rahma (Management)',
                'password' => Hash::make('password123'),
                'role' => UserRole::MANAGEMENT,
                'is_active' => true,
            ]
        );
    }
}
