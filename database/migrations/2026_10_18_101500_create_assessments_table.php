<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->integer('individuals_affected');
            $table->string('method')->default('RULE'); // RULE, AI (AssessmentMethod)
            $table->decimal('harm_score', 3, 2)->nullable(); // 0.00 - 1.00
            $table->string('harm_category')->nullable(); // LOW, MEDIUM, HIGH (HarmCategory)
            $table->text('ai_reasoning')->nullable();
            $table->json('data_considered')->nullable();
            $table->string('notifiable_status'); // NOTIFIABLE, NOT_NOTIFIABLE, PENDING_MANUAL
            $table->boolean('recommended_significant_harm')->nullable();
            $table->boolean('final_significant_harm')->nullable();
            $table->string('decision')->nullable(); // APPROVED, OVERRIDDEN (AssessmentDecision)
            $table->text('override_reason')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessments');
    }
};
