<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->string('type'); // PDPC, INDIVIDUAL, EXECUTIVE (dari ReportType)
            $table->longText('content'); // Konten draf laporan
            $table->string('status')->default('DRAFT'); // DRAFT, FINAL (dari ReportStatus)
            $table->string('generated_by')->default('TEMPLATE'); // AI, TEMPLATE (dari ReportGeneratorType)
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            // Index untuk mempercepat query berdasarkan insiden dan tipe laporan
            $table->index(['incident_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_drafts');
    }
};