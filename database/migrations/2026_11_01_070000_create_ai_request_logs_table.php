<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_request_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->nullable()->constrained('incidents')->nullOnDelete();
            $table->foreignId('evidence_id')->nullable()->constrained('evidences')->nullOnDelete();
            $table->string('feature'); // TIMELINE_EXTRACTION, RISK_ASSESSMENT, REPORT_DRAFTING
            $table->string('provider')->default('MOCK'); // MOCK, GEMINI, OPENAI
            $table->string('model')->default('gemini-1.5-flash');
            $table->unsignedInteger('prompt_tokens')->nullable();
            $table->unsignedInteger('completion_tokens')->nullable();
            $table->unsignedInteger('total_tokens')->nullable();
            $table->unsignedInteger('latency_ms')->default(0); // Latensi pemanggilan dalam milidetik
            $table->string('status')->default('SUCCESS'); // SUCCESS, FAILED, TIMEOUT
            $table->text('error_message')->nullable();
            $table->timestamp('occurred_at')->useCurrent();
            $table->timestamps();

            // Index untuk optimasi pencarian log berdasarkan insiden & fitur
            $table->index(['incident_id', 'feature']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_request_logs');
    }
};