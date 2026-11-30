<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel 3.5.12 SDD: notifications (Peringatan Tenggat 72 Jam & Masa Aktif Paket).
     */
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('incident_id')->nullable()->constrained('incidents')->cascadeOnDelete();
            $table->enum('type', [
                'DEADLINE_48H',
                'DEADLINE_24H',
                'DEADLINE_6H',
                'DEADLINE_OVERDUE',
                'PREMIUM_7D',
                'PREMIUM_3D',
                'PREMIUM_1D',
            ]);
            $table->dateTime('sent_at');
            $table->dateTime('read_at')->nullable();

            $table->unique(['user_id', 'incident_id', 'type'], 'notifications_user_incident_type_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
