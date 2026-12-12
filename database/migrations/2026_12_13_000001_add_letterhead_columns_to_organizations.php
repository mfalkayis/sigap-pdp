<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->string('logo_path', 255)->nullable()->after('name');
            $table->text('address')->nullable()->after('logo_path');
            $table->string('phone', 60)->nullable()->after('address');
            $table->string('website', 150)->nullable()->after('phone');
            $table->string('dpo_title', 150)->nullable()->after('website');
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropColumn(['logo_path', 'address', 'phone', 'website', 'dpo_title']);
        });
    }
};
