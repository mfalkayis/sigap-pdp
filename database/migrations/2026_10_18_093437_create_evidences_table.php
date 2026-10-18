<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Sesuai spesifikasi SDD Tabel 3.5.4 (evidences)
     */
    public function up(): void
    {
        Schema::create('evidences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->enum('type', ['LOG', 'NARRATIVE'])->default('LOG');
            $table->string('file_name')->nullable();
            $table->string('file_path')->nullable();
            $table->longText('content')->nullable(); // Narasi atau isi log mentah
            $table->longText('masked_content')->nullable(); // Data tersamar sebelum dikirim ke AI (NFR-18)
            $table->unsignedInteger('size_bytes')->default(0);
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->dateTime('uploaded_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evidences');
    }
};
