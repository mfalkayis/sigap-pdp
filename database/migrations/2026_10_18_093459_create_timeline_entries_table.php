<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Sesuai spesifikasi SDD Tabel 3.5.5 (timeline_entries)
     */
    public function up(): void
    {
        Schema::create('timeline_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->foreignId('evidence_id')->nullable()->constrained('evidences')->nullOnDelete();
            $table->dateTime('event_time'); // Waktu terjadinya peristiwa
            $table->text('description'); // Penjelasan peristiwa
            $table->string('source', 200); // Sumber (berkas log / narasi)
            $table->enum('origin', ['AI', 'MANUAL'])->default('MANUAL');
            $table->enum('verification_status', ['VERIFIED', 'NEEDS_CONFIRMATION'])->default('NEEDS_CONFIRMATION');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('timeline_entries');
    }
};
