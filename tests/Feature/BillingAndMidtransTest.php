<?php

namespace Tests\Feature;

use App\Enums\IncidentStatus;
use App\Enums\NotificationType;
use App\Enums\PaymentStatus;
use App\Enums\PersonalDataInvolvement;
use App\Enums\ReportType;
use App\Enums\SubscriptionPlan;
use App\Enums\UserRole;
use App\Mail\PaymentReceiptMail;
use App\Models\Incident;
use App\Models\PaymentTransaction;
use App\Models\Subscription;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BillingAndMidtransTest extends TestCase
{
    use RefreshDatabase;

    protected User $dpo;
    protected User $itStaff;
    protected SubscriptionService $subscriptionService;

    protected function setUp(): void
    {
        parent::setUp();

        config(['midtrans.mode' => 'simulator']);

        $this->dpo = User::factory()->create(['role' => UserRole::DPO, 'is_active' => true]);
        $this->itStaff = User::factory()->create(['role' => UserRole::IT_STAFF, 'is_active' => true]);
        $this->subscriptionService = app(SubscriptionService::class);
    }

    /**
     * UC-22: DPO dapat membuka halaman Billing dan melihat kuota paket Free, sementara non-DPO ditolak 403.
     */
    public function test_dpo_can_view_billing_overview_and_non_dpo_is_forbidden(): void
    {
        $this->actingAs($this->dpo)
            ->get('/billing')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Billing/Index')
                ->where('usage.plan', 'FREE')
                ->where('usage.max_active_incidents', 3)
                ->where('usage.max_active_users', 3)
            );

        $this->actingAs($this->itStaff)
            ->get('/billing')
            ->assertForbidden();
    }

    /**
     * UC-23 & UC-24: Checkout membuat transaksi Pending dan Webhook SHA-512 valid mengaktifkan Premium 30 hari secara idempoten.
     */
    public function test_checkout_and_valid_midtrans_webhook_activates_premium_idempotently(): void
    {
        // 1. DPO memulai checkout
        $this->actingAs($this->dpo)
            ->post('/billing/checkout')
            ->assertRedirect('/billing');

        $tx = PaymentTransaction::first();
        $this->assertNotNull($tx);
        $this->assertEquals(199000, $tx->amount);
        $this->assertEquals(PaymentStatus::PENDING, $tx->status);

        // 2. Server Midtrans mengirim Webhook Settlement bertanda tangan SHA-512 asli
        $gross = '199000.00';
        $sig = $this->subscriptionService->computeSignature($tx->order_id, '200', $gross);

        $webhookRes = $this->postJson('/webhooks/midtrans', [
            'transaction_id' => 'MID-TX-001',
            'order_id' => $tx->order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'payment_type' => 'qris',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'signature_key' => $sig,
        ]);

        $webhookRes->assertOk();

        $tx->refresh();
        $sub = Subscription::first();
        $this->assertEquals(PaymentStatus::PAID, $tx->status);
        $this->assertNotNull($tx->processed_at);
        $this->assertEquals(SubscriptionPlan::PREMIUM, $sub->plan);
        $this->assertTrue($sub->isPremiumActive());

        $firstEndsAt = $sub->ends_at->toISOString();

        // 3. Notifikasi ganda dari Midtrans (Idempotensi UC-24): membalas 200 tanpa menambah 30 hari lagi
        $this->postJson('/webhooks/midtrans', [
            'transaction_id' => 'MID-TX-001',
            'order_id' => $tx->order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'payment_type' => 'qris',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'signature_key' => $sig,
        ])->assertOk();

        $this->assertEquals($firstEndsAt, $sub->fresh()->ends_at->toISOString());
    }

    /**
     * UC-24 Exception Conditions: Signature palsu ditolak 403 & nominal berbeda berstatus NEEDS_REVIEW.
     */
    public function test_invalid_signature_is_rejected_and_amount_mismatch_sets_needs_review(): void
    {
        $tx = $this->subscriptionService->initiateUpgrade($this->dpo);

        // Signature palsu -> 403 & tercatat signature_valid = false di payment_notifications
        $this->postJson('/webhooks/midtrans', [
            'order_id' => $tx->order_id,
            'status_code' => '200',
            'gross_amount' => '199000.00',
            'transaction_status' => 'settlement',
            'signature_key' => 'forged_invalid_signature',
        ])->assertStatus(403);

        $this->assertDatabaseHas('payment_notifications', [
            'order_id' => $tx->order_id,
            'signature_valid' => false,
        ]);

        // Signature asli namun nominal tidak sesuai (50.000 vs 199.000) -> NEEDS_REVIEW & tetap FREE
        $tamperedGross = '50000.00';
        $validSigForTamperedGross = $this->subscriptionService->computeSignature($tx->order_id, '200', $tamperedGross);

        $this->postJson('/webhooks/midtrans', [
            'order_id' => $tx->order_id,
            'status_code' => '200',
            'gross_amount' => $tamperedGross,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'signature_key' => $validSigForTamperedGross,
        ])->assertOk();

        $this->assertEquals(PaymentStatus::NEEDS_REVIEW, $tx->fresh()->status);
        $this->assertEquals(SubscriptionPlan::FREE, Subscription::first()->plan);
    }

    /**
     * RF-34: Paket Free membatasi maks 3 insiden aktif, maks 3 user aktif, dan mengunci draf AI Executive Summary.
     */
    public function test_free_plan_enforces_incident_user_and_ai_drafting_quotas(): void
    {
        // Tambah 1 user lagi sehingga total aktif = 3 (batas Free)
        User::factory()->create(['role' => UserRole::MANAGEMENT, 'is_active' => true]);

        // User ke-4 pada paket Free wajib ditolak & tercatat quota_blocked
        $this->actingAs($this->dpo)->post('/users', [
            'name' => 'Fourth User Blocked',
            'email' => 'fourth@sigap.test',
            'role' => UserRole::IT_STAFF->value,
            'password' => 'SecretPass123',
        ])->assertRedirect('/users')->assertSessionHas('error');

        $this->assertDatabaseMissing('users', ['email' => 'fourth@sigap.test']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'quota_blocked']);

        // Buat 3 insiden aktif (batas Free)
        for ($i = 1; $i <= 3; $i++) {
            Incident::create([
                'code' => "INC-2026-95{$i}",
                'title' => "Active Incident {$i}",
                'discovered_at' => now(),
                'affected_system' => 'App DB',
                'involves_personal_data' => PersonalDataInvolvement::YES,
                'description' => 'Active investigation.',
                'status' => IncidentStatus::UNDER_ASSESSMENT,
                'created_by' => $this->dpo->id,
            ]);
        }

        // Insiden aktif ke-4 wajib diblokir pada paket Free
        $this->actingAs($this->dpo)->post('/incidents', [
            'title' => 'Fourth Active Breach Blocked',
            'discovered_at' => now()->format('Y-m-d H:i:s'),
            'affected_system' => 'Auth Server',
            'involves_personal_data' => 'YES',
            'description' => 'Should be blocked by Free quota.',
        ])->assertRedirect('/incidents')->assertSessionHas('error');

        // Draf AI Executive Summary terkunci di Free
        $firstIncident = Incident::first();
        $this->actingAs($this->dpo)->post("/incidents/{$firstIncident->id}/reports", [
            'type' => ReportType::EXECUTIVE->value,
            'generator_type' => 'AI',
        ])->assertRedirect("/incidents/{$firstIncident->id}")->assertSessionHas('error');
    }

    /**
     * UC-26: Penjadwal mengirim pengingat sebelum berakhir & mengembalikan ke Free saat kedaluwarsa tanpa hapus data.
     */
    public function test_subscription_scheduler_sends_expiry_reminders_and_downgrades_gracefully(): void
    {
        Mail::fake();

        $sub = $this->subscriptionService->currentSubscription($this->dpo);
        $sub->update([
            'plan' => SubscriptionPlan::PREMIUM,
            'started_at' => now()->subDays(27),
            'ends_at' => now()->addDays(2), // Masuk ambang <= 3 hari (PREMIUM_3D)
        ]);

        $this->artisan('sigap:check-subscriptions')->assertExitCode(0);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->dpo->id,
            'type' => NotificationType::PREMIUM_3D->value,
        ]);

        // Simulasikan masa aktif telah berakhir -> kembali ke FREE tanpa menghapus data
        $sub->update(['ends_at' => now()->subMinute()]);
        $this->artisan('sigap:check-subscriptions')->assertExitCode(0);

        $this->assertEquals(SubscriptionPlan::FREE, $sub->fresh()->plan);
        $this->assertDatabaseHas('audit_logs', ['action' => 'subscription_expired']);
    }

    /**
     * Paket Premium tidak membatasi jumlah insiden aktif maupun akun pengguna aktif (Unlimited).
     */
    public function test_premium_plan_provides_unlimited_incident_and_user_quotas(): void
    {
        $sub = $this->subscriptionService->currentSubscription($this->dpo);
        $sub->update([
            'plan' => SubscriptionPlan::PREMIUM,
            'started_at' => now(),
            'ends_at' => now()->addDays(30),
        ]);

        $usage = $this->subscriptionService->usageSummary($this->dpo);
        $this->assertTrue($usage['is_premium']);
        $this->assertNull($usage['max_active_incidents']);
        $this->assertNull($usage['max_active_users']);
        $this->assertTrue($this->subscriptionService->canCreateActiveIncident($this->dpo));
        $this->assertTrue($this->subscriptionService->canActivateOrCreateUser($this->dpo));
    }

    /**
     * Checkout berulang menggunakan ulang transaksi Pending terbaru & tombol Cancel membatalkannya.
     */
    public function test_checkout_reuses_recent_pending_order_and_cancel_marks_failed(): void
    {
        $this->actingAs($this->dpo)->post('/billing/checkout')->assertRedirect('/billing');
        $this->actingAs($this->dpo)->post('/billing/checkout')->assertRedirect('/billing');

        // Hanya 1 transaksi Pending yang tercipta (reuse)
        $this->assertEquals(1, PaymentTransaction::count());

        $tx = PaymentTransaction::firstOrFail();

        $this->actingAs($this->dpo)
            ->post("/billing/transactions/{$tx->id}/cancel")
            ->assertRedirect('/billing');

        $this->assertEquals(PaymentStatus::FAILED, $tx->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment_transaction_cancelled']);
    }

    /**
     * Mode Midtrans Sandbox asli: check-status mengambil settlement dari API Midtrans, mengaktifkan Premium, dan mengirim PaymentReceiptMail sekali saja.
     */
    public function test_sandbox_check_status_activates_premium_and_sends_receipt_email_once(): void
    {
        Mail::fake();

        config([
            'midtrans.mode' => 'sandbox',
            'midtrans.server_key' => 'SB-Mid-server-test-key',
            'midtrans.client_key' => 'SB-Mid-client-test-key',
            'midtrans.snap_url' => 'https://app.sandbox.midtrans.com/snap/v1/transactions',
            'midtrans.api_base_url' => 'https://api.sandbox.midtrans.com/v2',
        ]);

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'real-sandbox-snap-token-123',
            ], 201),
            'https://api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'transaction_id' => 'MID-SANDBOX-999',
                'status_code' => '200',
                'gross_amount' => '199000.00',
                'payment_type' => 'qris',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
            ], 200),
        ]);

        $this->actingAs($this->dpo)->post('/billing/checkout')->assertRedirect('/billing');
        $tx = PaymentTransaction::firstOrFail();
        $this->assertEquals('real-sandbox-snap-token-123', $tx->snap_token);

        $this->actingAs($this->dpo)
            ->post("/billing/transactions/{$tx->id}/check-status")
            ->assertRedirect('/billing');

        $this->assertEquals(PaymentStatus::PAID, $tx->fresh()->status);
        $this->assertTrue(Subscription::firstOrFail()->isPremiumActive());

        Mail::assertSent(PaymentReceiptMail::class, 1);
        Mail::assertSent(PaymentReceiptMail::class, fn (PaymentReceiptMail $mail) => $mail->hasTo($this->dpo->email));
    }
}
