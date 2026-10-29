<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('draft_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('draft_id')->constrained('report_drafts')->cascadeOnDelete();
            $table->unsignedInteger('version_no'); // Nomor revisi urut: 1, 2, 3...
            $table->longText('content'); // Snapshot isi draf pada revisi ini
            $table->foreignId('edited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('edited_at')->useCurrent();
            $table->timestamps();

            $table->unique(['draft_id', 'version_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('draft_versions');
    }
};