<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel 3.5.14 SDD: payment_transactions (Transaksi Pembayaran Midtrans Snap).
     */
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('order_id', 50)->unique();
            $table->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->char('currency', 3)->default('IDR');
            $table->enum('status', ['PENDING', 'PAID', 'FAILED', 'EXPIRED', 'NEEDS_REVIEW'])->default('PENDING');
            $table->string('snap_token', 100)->nullable();
            $table->string('midtrans_transaction_id', 100)->nullable();
            $table->string('payment_type', 50)->nullable();
            $table->string('midtrans_status', 50)->nullable();
            $table->string('fraud_status', 50)->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('processed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
