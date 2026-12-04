<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('organization_id')->nullable()->after('id')->constrained('organizations')->nullOnDelete();
            $table->string('google_id', 100)->nullable()->unique()->after('email');
            $table->string('email_verification_code', 255)->nullable()->after('email_verified_at');
            $table->timestamp('email_verification_expires_at')->nullable()->after('email_verification_code');
        });

        Schema::table('incidents', function (Blueprint $table) {
            $table->foreignId('organization_id')->nullable()->after('id')->constrained('organizations')->nullOnDelete();
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->foreignId('organization_id')->nullable()->after('id')->constrained('organizations')->nullOnDelete();
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->foreignId('organization_id')->nullable()->after('id')->constrained('organizations')->nullOnDelete();
        });

        // Backfill existing records into a default organization so legacy data remains intact
        if (DB::table('users')->exists() || DB::table('incidents')->exists()) {
            $now = now();
            $defaultOrgId = DB::table('organizations')->insertGetId([
                'name' => 'SiGAP-PDP Demo Organization',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('users')->whereNull('organization_id')->update([
                'organization_id' => $defaultOrgId,
                'email_verified_at' => DB::raw('COALESCE(email_verified_at, CURRENT_TIMESTAMP)'),
            ]);
            DB::table('incidents')->whereNull('organization_id')->update(['organization_id' => $defaultOrgId]);
            DB::table('subscriptions')->whereNull('organization_id')->update(['organization_id' => $defaultOrgId]);
            DB::table('audit_logs')->whereNull('organization_id')->update(['organization_id' => $defaultOrgId]);
        }
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organization_id');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organization_id');
        });

        Schema::table('incidents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organization_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organization_id');
            $table->dropColumn(['google_id', 'email_verification_code', 'email_verification_expires_at']);
        });

        Schema::dropIfExists('organizations');
    }
};
