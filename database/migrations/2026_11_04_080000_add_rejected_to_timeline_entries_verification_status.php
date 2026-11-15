<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE timeline_entries MODIFY COLUMN verification_status ENUM('VERIFIED', 'NEEDS_CONFIRMATION', 'REJECTED') NOT NULL DEFAULT 'NEEDS_CONFIRMATION'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE timeline_entries MODIFY COLUMN verification_status ENUM('VERIFIED', 'NEEDS_CONFIRMATION') NOT NULL DEFAULT 'NEEDS_CONFIRMATION'");
        }
    }
};

