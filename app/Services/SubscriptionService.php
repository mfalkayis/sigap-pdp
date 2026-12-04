<?php

namespace App\Services;

use App\Enums\IncidentStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionPlan;
use App\Enums\UserRole;
use App\Mail\PaymentReceiptMail;
use App\Models\Incident;
use App\Models\PaymentNotification;
use App\Models\PaymentTransaction;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;

class SubscriptionService
{
    /**
     * Mengambil (atau menginisialisasi) data langganan organisasi saat ini (UC-22).
     * Otomatis menurunkan ke FREE jika masa aktif PREMIUM sudah terlewat (UC-26).
     */
    public function currentSubscription(?User $preferredOwner = null): Subscription
    {
        $owner = $preferredOwner ?? auth()->user();
        $orgId = $owner?->organization_id;

        $query = Subscription::orderBy('id', 'asc');
        if ($orgId !== null) {
            $query->where('organization_id', $orgId);
        }

        $subscription = $query->first();

        if (! $subscription) {
            $resolvedOwner = $owner
                ?? User::where('role', UserRole::DPO)->orderBy('id')->first()
                ?? User::orderBy('id')->first();

            if (! $resolvedOwner) {
                return new Subscription(['plan' => SubscriptionPlan::FREE]);
            }

            $subscription = Subscription::create([
                'organization_id' => $resolvedOwner->organization_id,
                'user_id' => $resolvedOwner->id,
                'plan' => SubscriptionPlan::FREE,
            ]);
        }

        // Lazy expiry guard sesuai UC-26: jika ends_at sudah lewat, kembalikan ke FREE tanpa hapus data
        if ($subscription->plan === SubscriptionPlan::PREMIUM && $subscription->ends_at && $subscription->ends_at->isPast()) {
            $subscription->update([
                'plan' => SubscriptionPlan::FREE,
            ]);

            AuditLogger::record(
                action: 'subscription_expired',
                entityType: 'Subscription',
                entityId: $subscription->id,
                detail: ['reverted_to' => 'FREE', 'expired_at' => $subscription->ends_at->toISOString()],
                actorId: $subscription->user_id,
                organizationId: $subscription->organization_id
            );
        }

        return $subscription;
    }

    /**
     * Menghitung jumlah insiden aktif per organisasi sesuai aturan SRS Bab 2.6 Poin 1:
     * Hanya status UNDER_ASSESSMENT, AWAITING_MANUAL_DECISION, dan NOTIFIABLE yang dihitung.
     */
    public function countActiveIncidents(?int $organizationId = null): int
    {
        $orgId = $organizationId ?? auth()->user()?->organization_id;

        return Incident::whereNull('archived_at')
            ->when($orgId !== null, fn ($q) => $q->where('organization_id', $orgId))
            ->whereIn('status', [
                IncidentStatus::UNDER_ASSESSMENT,
                IncidentStatus::AWAITING_MANUAL_DECISION,
                IncidentStatus::NOTIFIABLE,
            ])
            ->count();
    }

    /**
     * Menghitung jumlah seluruh akun pengguna aktif (semua role) pada organisasi saat ini.
     */
    public function countActiveUsers(?int $organizationId = null): int
    {
        $orgId = $organizationId ?? auth()->user()?->organization_id;

        return User::where('is_active', true)
            ->when($orgId !== null, fn ($q) => $q->where('organization_id', $orgId))
            ->count();
    }

    /**
     * Ringkasan pemakaian kuota & status paket saat ini untuk UI Navbar & Halaman Billing (UC-22).
     */
    public function usageSummary(?User $user = null): array
    {
        $resolvedUser = $user ?? auth()->user();
        $orgId = $resolvedUser?->organization_id;
        $sub = $this->currentSubscription($resolvedUser);
        $plan = $sub->plan ?? SubscriptionPlan::FREE;
        $activeIncidents = $this->countActiveIncidents($orgId);
        $activeUsers = $this->countActiveUsers($orgId);

        return [
            'subscription_id' => $sub->id,
            'plan' => $plan->value,
            'plan_label' => $plan->label(),
            'is_premium' => $sub->isPremiumActive(),
            'started_at' => $sub->started_at?->toISOString(),
            'ends_at' => $sub->ends_at?->toISOString(),
            'days_remaining' => $sub->ends_at && $sub->ends_at->isFuture()
                ? (int) ceil(now()->diffInHours($sub->ends_at) / 24)
                : null,
            'active_incidents' => $activeIncidents,
            'max_active_incidents' => $plan->maxActiveIncidents(),
            'active_users' => $activeUsers,
            'max_active_users' => $plan->maxActiveUsers(),
            'ai_advanced_unlocked' => $sub->isPremiumActive(),
        ];
    }

    /**
     * Memeriksa apakah kuota insiden aktif masih tersedia (RF-34).
     */
    public function canCreateActiveIncident(?User $user = null): bool
    {
        $resolvedUser = $user ?? auth()->user();
        $sub = $this->currentSubscription($resolvedUser);
        $max = $sub->plan->maxActiveIncidents();
        if ($max === null) {
            return true;
        }

        return $this->countActiveIncidents($resolvedUser?->organization_id) < $max;
    }

    /**
     * Memeriksa apakah kuota akun pengguna aktif masih tersedia (RF-34).
     */
    public function canActivateOrCreateUser(?User $user = null): bool
    {
        $resolvedUser = $user ?? auth()->user();
        $sub = $this->currentSubscription($resolvedUser);
        $max = $sub->plan->maxActiveUsers();
        if ($max === null) {
            return true;
        }

        return $this->countActiveUsers($resolvedUser?->organization_id) < $max;
    }

    /**
     * Membuat transaksi Pending baru & meminta token Midtrans Snap di server (UC-23 / RF-31).
     */
    public function initiateUpgrade(User $dpo): PaymentTransaction
    {
        $subscription = $this->currentSubscription($dpo);

        // Gunakan ulang transaksi PENDING terbaru (< 15 menit) agar tidak menumpuk duplikat order
        $recentPending = PaymentTransaction::where('subscription_id', $subscription->id)
            ->where('status', PaymentStatus::PENDING)
            ->whereNotNull('snap_token')
            ->where('created_at', '>=', now()->subMinutes(15))
            ->orderByDesc('id')
            ->first();

        if ($recentPending) {
            return $recentPending;
        }

        $amount = (int) config('midtrans.premium_price_idr', 199000);
        $orderId = 'SIGAP-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(5));

        $snapToken = $this->requestSnapToken($orderId, $amount, $dpo);

        $tx = PaymentTransaction::create([
            'order_id' => $orderId,
            'subscription_id' => $subscription->id,
            'amount' => $amount,
            'currency' => 'IDR',
            'status' => PaymentStatus::PENDING,
            'snap_token' => $snapToken,
            'created_by' => $dpo->id,
        ]);

        AuditLogger::record(
            action: 'payment_transaction_created',
            entityType: 'PaymentTransaction',
            entityId: $tx->id,
            detail: ['order_id' => $orderId, 'amount' => $amount, 'status' => 'PENDING'],
            actorId: $dpo->id,
            organizationId: $subscription->organization_id
        );

        return $tx;
    }

    /**
     * Meminta Snap Token ke Midtrans Sandbox API atau menghasilkan token Simulator lokal.
     */
    protected function requestSnapToken(string $orderId, int $amount, User $dpo): string
    {
        if (config('midtrans.mode') === 'simulator') {
            return 'SIM-SNAP-' . strtoupper(Str::random(16));
        }

        try {
            $response = Http::withBasicAuth((string) config('midtrans.server_key'), '')
                ->acceptJson()
                ->timeout(10)
                ->post((string) config('midtrans.snap_url'), [
                    'transaction_details' => [
                        'order_id' => $orderId,
                        'gross_amount' => $amount,
                    ],
                    'item_details' => [
                        [
                            'id' => 'SIGAP-PREMIUM-30D',
                            'price' => $amount,
                            'quantity' => 1,
                            'name' => 'SiGAP-PDP Premium Plan (30 Days)',
                        ],
                    ],
                    'customer_details' => [
                        'first_name' => $dpo->name,
                        'email' => $dpo->email,
                    ],
                    'expiry' => [
                        'unit' => 'hours',
                        'duration' => 24,
                    ],
                    'callbacks' => [
                        'finish' => route('billing.index'),
                    ],
                ]);

            if (! $response->successful() || ! $response->json('token')) {
                Log::warning('Midtrans Snap token request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                throw new RuntimeException('Midtrans Snap token rejected.');
            }

            return (string) $response->json('token');
        } catch (\Throwable $e) {
            throw new RuntimeException('Payment service is unavailable. Try again later. Your incidents and reports are not affected.');
        }
    }

    /**
     * Menghitung SHA-512 signature key sesuai spesifikasi resmi Midtrans (UC-24 Langkah 1.1).
     */
    public function computeSignature(string $orderId, string $statusCode, string $grossAmount): string
    {
        $serverKey = (string) config('midtrans.server_key');
        return hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
    }

    /**
     * Memproses HTTP Webhook Notification dari Midtrans secara idempoten (UC-24).
     *
     * @return array{http_code: int, message: string}
     */
    public function handleNotificationPayload(array $payload): array
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        $expectedSignature = $this->computeSignature($orderId, $statusCode, $grossAmount);
        $isValidSignature = $orderId !== '' && hash_equals($expectedSignature, $signatureKey);

        // Catat ke tabel payment_notifications (SDD 3.5.15)
        PaymentNotification::create([
            'order_id' => $orderId ?: 'UNKNOWN',
            'payload' => $payload,
            'signature_valid' => $isValidSignature,
            'received_at' => now(),
        ]);

        if (! $isValidSignature) {
            AuditLogger::record(
                action: 'payment_notification_invalid',
                entityType: 'PaymentNotification',
                detail: ['order_id' => $orderId, 'reason' => 'Invalid SHA-512 signature_key']
            );

            return ['http_code' => 403, 'message' => 'Invalid signature key.'];
        }

        $tx = PaymentTransaction::where('order_id', $orderId)->first();

        if (! $tx) {
            AuditLogger::record(
                action: 'payment_notification_unknown_order',
                entityType: 'PaymentNotification',
                detail: ['order_id' => $orderId]
            );

            return ['http_code' => 404, 'message' => 'Transaction order_id not found.'];
        }

        $this->applyGatewayStatusUpdate($tx, $payload);

        return ['http_code' => 200, 'message' => 'Notification processed.'];
    }

    /**
     * Memetakan status Midtrans sesuai SRS Tabel 2.7 (Bab 2.6.7) & mengaktifkan Premium sekali saja (idempoten).
     */
    public function applyGatewayStatusUpdate(PaymentTransaction $tx, array $payload): PaymentTransaction
    {
        return DB::transaction(function () use ($tx, $payload) {
            $lockedTx = PaymentTransaction::where('id', $tx->id)->lockForUpdate()->firstOrFail();

            // Idempotensi UC-24: jika sudah pernah diproses menjadi PAID, abaikan perpanjangan ganda
            if ($lockedTx->processed_at !== null && $lockedTx->status === PaymentStatus::PAID) {
                return $lockedTx;
            }

            $numericGross = (int) round((float) ($payload['gross_amount'] ?? $lockedTx->amount));
            $transactionStatus = (string) ($payload['transaction_status'] ?? '');
            $fraudStatus = (string) ($payload['fraud_status'] ?? 'accept');

            // Exception Condition UC-24: Nominal tidak cocok -> status NEEDS_REVIEW & Premium tidak aktif
            if ($numericGross !== (int) $lockedTx->amount) {
                $lockedTx->update([
                    'status' => PaymentStatus::NEEDS_REVIEW,
                    'midtrans_transaction_id' => $payload['transaction_id'] ?? $lockedTx->midtrans_transaction_id,
                    'payment_type' => $payload['payment_type'] ?? $lockedTx->payment_type,
                    'midtrans_status' => $transactionStatus,
                    'fraud_status' => $fraudStatus,
                ]);

                AuditLogger::record(
                    action: 'payment_amount_mismatch',
                    entityType: 'PaymentTransaction',
                    entityId: $lockedTx->id,
                    detail: ['order_id' => $lockedTx->order_id, 'expected' => $lockedTx->amount, 'received' => $numericGross],
                    actorId: $lockedTx->created_by
                );

                return $lockedTx;
            }

            $mappedStatus = match (true) {
                $transactionStatus === 'settlement' => PaymentStatus::PAID,
                $transactionStatus === 'capture' && $fraudStatus === 'accept' => PaymentStatus::PAID,
                $transactionStatus === 'capture' && $fraudStatus === 'challenge' => PaymentStatus::PENDING,
                $transactionStatus === 'pending' => PaymentStatus::PENDING,
                $transactionStatus === 'expire' => PaymentStatus::EXPIRED,
                in_array($transactionStatus, ['deny', 'cancel', 'failure'], true) => PaymentStatus::FAILED,
                default => PaymentStatus::PENDING,
            };

            $updateData = [
                'status' => $mappedStatus,
                'midtrans_transaction_id' => $payload['transaction_id'] ?? $lockedTx->midtrans_transaction_id,
                'payment_type' => $payload['payment_type'] ?? $lockedTx->payment_type,
                'midtrans_status' => $transactionStatus ?: $lockedTx->midtrans_status,
                'fraud_status' => $fraudStatus ?: $lockedTx->fraud_status,
            ];

            if ($mappedStatus === PaymentStatus::PAID && $lockedTx->processed_at === null) {
                $now = now();
                $updateData['paid_at'] = $now;
                $updateData['processed_at'] = $now;
                $lockedTx->update($updateData);

                $this->activateOrExtendPremium($lockedTx->subscription, $lockedTx);
            } else {
                $lockedTx->update($updateData);
            }

            AuditLogger::record(
                action: 'payment_notification_processed',
                entityType: 'PaymentTransaction',
                entityId: $lockedTx->id,
                detail: [
                    'order_id' => $lockedTx->order_id,
                    'status' => $mappedStatus->value,
                    'payment_type' => $lockedTx->payment_type,
                ],
                actorId: $lockedTx->created_by
            );

            return $lockedTx;
        });
    }

    /**
     * Mengaktifkan atau memperpanjang masa aktif Premium 30 hari (SRS Bab 2.6 Poin 2 & UC-23/UC-24).
     */
    protected function activateOrExtendPremium(Subscription $subscription, PaymentTransaction $tx): void
    {
        $days = (int) config('midtrans.premium_duration_days', 30);
        $wasActive = $subscription->isPremiumActive();

        $baseDate = ($wasActive && $subscription->ends_at)
            ? $subscription->ends_at->copy()
            : now();

        $newEndsAt = $baseDate->addDays($days);

        $subscription->update([
            'plan' => SubscriptionPlan::PREMIUM,
            'started_at' => $wasActive && $subscription->started_at ? $subscription->started_at : now(),
            'ends_at' => $newEndsAt,
        ]);

        AuditLogger::record(
            action: $wasActive ? 'premium_extended' : 'premium_activated',
            entityType: 'Subscription',
            entityId: $subscription->id,
            detail: [
                'order_id' => $tx->order_id,
                'ends_at' => $newEndsAt->toISOString(),
            ],
            actorId: $tx->created_by,
            organizationId: $subscription->organization_id
        );

        $recipient = $tx->creator ?? $subscription->user;
        if ($recipient && $recipient->email) {
            try {
                Mail::to($recipient->email)->send(new PaymentReceiptMail($recipient, $tx, $subscription->fresh()));
            } catch (\Throwable $e) {
                Log::warning("Failed sending payment receipt email to {$recipient->email}: {$e->getMessage()}");
            }
        }
    }

    /**
     * Membatalkan transaksi Pending (di Midtrans API & database lokal).
     */
    public function cancelTransaction(PaymentTransaction $tx, User $actor): PaymentTransaction
    {
        if ($tx->status !== PaymentStatus::PENDING) {
            return $tx;
        }

        if (config('midtrans.mode') !== 'simulator') {
            try {
                $url = rtrim((string) config('midtrans.api_base_url'), '/') . "/{$tx->order_id}/cancel";
                Http::withBasicAuth((string) config('midtrans.server_key'), '')
                    ->acceptJson()
                    ->timeout(10)
                    ->post($url);
            } catch (\Throwable $e) {
                Log::info("Midtrans remote cancel skipped for {$tx->order_id}: {$e->getMessage()}");
            }
        }

        $tx->update([
            'status' => PaymentStatus::FAILED,
            'midtrans_status' => 'cancel',
        ]);

        AuditLogger::record(
            action: 'payment_transaction_cancelled',
            entityType: 'PaymentTransaction',
            entityId: $tx->id,
            detail: ['order_id' => $tx->order_id, 'status' => 'FAILED'],
            actorId: $actor->id,
            organizationId: $actor->organization_id
        );

        return $tx;
    }

    /**
     * Menyegarkan status transaksi Pending ke API Midtrans (UC-25 "Check status").
     */
    public function refreshTransactionStatus(PaymentTransaction $tx): PaymentTransaction
    {
        if ($tx->status !== PaymentStatus::PENDING) {
            return $tx;
        }

        if (config('midtrans.mode') === 'simulator') {
            return $tx;
        }

        try {
            $url = rtrim((string) config('midtrans.api_base_url'), '/') . "/{$tx->order_id}/status";
            $response = Http::withBasicAuth((string) config('midtrans.server_key'), '')
                ->acceptJson()
                ->timeout(10)
                ->get($url);

            if (! $response->successful()) {
                throw new RuntimeException('Midtrans status check unsuccessful.');
            }

            return $this->applyGatewayStatusUpdate($tx, $response->json());
        } catch (\Throwable $e) {
            throw new RuntimeException('Status could not be checked. Try again later.');
        }
    }
}
