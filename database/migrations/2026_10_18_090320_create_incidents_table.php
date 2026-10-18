<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Sesuai spesifikasi SDD Tabel 3.5.2 (incidents)
     */
    public function up(): void
    {
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique(); // Contoh: INC-2026-001
            $table->string('title', 200);
            $table->dateTime('discovered_at'); // Waktu insiden pertama kali diketahui
            $table->string('affected_system', 200); // Sistem atau aplikasi yang terdampak
            $table->text('description'); // Kronologi dan detail insiden
            $table->enum('involves_personal_data', ['YES', 'NO', 'UNSURE'])->default('UNSURE');
            $table->unsignedInteger('estimated_affected')->nullable(); // Estimasi awal
            $table->unsignedInteger('confirmed_affected')->nullable(); // Terkonfirmasi oleh DPO
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('confirmed_at')->nullable();
            $table->enum('status', [
                'UNDER_ASSESSMENT',
                'AWAITING_MANUAL_DECISION',
                'NOTIFIABLE',
                'NOT_NOTIFIABLE',
                'COMPLETED',
                'LOGGED_NO_PERSONAL_DATA',
            ])->default('UNDER_ASSESSMENT');
            $table->dateTime('deadline_at')->nullable(); // Tenggat waktu notifikasi (72 jam / 3 hari)
            $table->dateTime('completed_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->dateTime('archived_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('incidents');
    }
};
