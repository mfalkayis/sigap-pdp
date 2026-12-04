<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel 3.5.15 SDD: payment_notifications (Log Webhook HTTP Midtrans & Hasil Verifikasi Signature).
     */
    public function up(): void
    {
        Schema::create('payment_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('order_id', 50)->index();
            $table->json('payload');
            $table->boolean('signature_valid');
            $table->dateTime('received_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_notifications');
    }
};
