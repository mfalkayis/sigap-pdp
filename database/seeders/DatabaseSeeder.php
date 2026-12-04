<?php

namespace Database\Seeders;

use App\Enums\IncidentStatus;
use App\Enums\PersonalDataInvolvement;
use App\Enums\UserRole;
use App\Models\Incident;
use App\Models\Organization;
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
        $organization = Organization::firstOrCreate([
            'name' => 'SiGAP-PDP Demo Organization',
        ]);

        // 1. Akun DPO (Data Protection Officer)
        $dpo = User::updateOrCreate(
            ['email' => 'dpo@sigap.test'],
            [
                'organization_id' => $organization->id,
                'name' => 'Farel Alkayis (DPO)',
                'email_verified_at' => now(),
                'password' => Hash::make('password123'),
                'role' => UserRole::DPO,
                'is_active' => true,
            ]
        );

        // 2. Akun IT Staff (Pencatat bukti teknis)
        $itStaff = User::updateOrCreate(
            ['email' => 'itstaff@sigap.test'],
            [
                'organization_id' => $organization->id,
                'name' => 'Budi Santoso (IT Staff)',
                'email_verified_at' => now(),
                'password' => Hash::make('password123'),
                'role' => UserRole::IT_STAFF,
                'is_active' => true,
            ]
        );

        // 3. Akun Management (Peninjau ringkasan eksekutif)
        User::updateOrCreate(
            ['email' => 'management@sigap.test'],
            [
                'organization_id' => $organization->id,
                'name' => 'Siti Rahma (Management)',
                'email_verified_at' => now(),
                'password' => Hash::make('password123'),
                'role' => UserRole::MANAGEMENT,
                'is_active' => true,
            ]
        );

        // 4. Data Dummy Insiden 1: Kasus Kritis Wajib Lapor (Notifiable - Deadline 72 Jam)
        Incident::updateOrCreate(
            ['code' => 'INC-2026-001'],
            [
                'organization_id' => $organization->id,
                'title' => 'Dugaan Kebocoran Database Kredensial Pelanggan',
                'discovered_at' => now()->subHours(20),
                'affected_system' => 'Cluster Database MySQL Produksi',
                'description' => 'Terdeteksi anomali pengunduhan data tabel pelanggan dalam jumlah besar melalui kredensial internal yang terkompromi.',
                'involves_personal_data' => PersonalDataInvolvement::YES,
                'estimated_affected' => 1250,
                'confirmed_affected' => 1250,
                'confirmed_by' => $dpo->id,
                'confirmed_at' => now()->subHours(10),
                'status' => IncidentStatus::NOTIFIABLE,
                'deadline_at' => now()->addHours(52), // Sisa 52 jam dari batas 72 jam
                'created_by' => $dpo->id,
            ]
        );

        // 5. Data Dummy Insiden 2: Kasus Baru Masuk (Under Assessment)
        Incident::updateOrCreate(
            ['code' => 'INC-2026-002'],
            [
                'organization_id' => $organization->id,
                'title' => 'Upaya Serangan Brute Force pada Endpoint Otentikasi API',
                'discovered_at' => now()->subHours(3),
                'affected_system' => 'API Gateway /auth/v1',
                'description' => 'Terjadi lonjakan 40.000 request login gagal dari rentang IP asing dalam kurun waktu 15 menit.',
                'involves_personal_data' => PersonalDataInvolvement::UNSURE,
                'estimated_affected' => null,
                'status' => IncidentStatus::UNDER_ASSESSMENT,
                'deadline_at' => null,
                'created_by' => $itStaff->id,
            ]
        );
    }
}
