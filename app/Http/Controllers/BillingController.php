<?php

namespace App\Http\Controllers;

use App\Models\PaymentTransaction;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use RuntimeException;

class BillingController extends Controller
{
    public function __construct(
        protected SubscriptionService $subscriptionService
    ) {}

    /**
     * Menampilkan halaman Billing, pemakaian kuota aktif, perbandingan paket, & riwayat transaksi (UC-22 & UC-25).
     */
    public function index(Request $request): InertiaResponse
    {
        $user = $request->user();
        $usage = $this->subscriptionService->usageSummary($user);
        $subscription = $this->subscriptionService->currentSubscription($user);

        $transactions = PaymentTransaction::where('subscription_id', $subscription->id)
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->map(fn (PaymentTransaction $tx) => [
                'id' => $tx->id,
                'order_id' => $tx->order_id,
                'amount' => $tx->amount,
                'currency' => $tx->currency,
                'status' => $tx->status->value,
                'status_label' => $tx->status->label(),
                'snap_token' => $tx->snap_token,
                'payment_type' => $tx->payment_type,
                'midtrans_transaction_id' => $tx->midtrans_transaction_id,
                'paid_at' => $tx->paid_at?->toISOString(),
                'created_at' => $tx->created_at?->toISOString(),
            ]);

        return Inertia::render('Billing/Index', [
            'usage' => $usage,
            'transactions' => $transactions,
            'gateway' => [
                'mode' => config('midtrans.mode'),
                'client_key' => config('midtrans.client_key'),
                'snap_js_url' => config('midtrans.snap_js_url'),
                'premium_price_idr' => (int) config('midtrans.premium_price_idr', 199000),
                'duration_days' => (int) config('midtrans.premium_duration_days', 30),
            ],
            'activeCheckoutOrder' => $request->session()->get('checkout_order'),
        ]);
    }

    /**
     * Memulai transaksi Upgrade / Perpanjangan Paket Premium 30 Hari via Midtrans Snap (UC-23).
     */
    public function checkout(Request $request): RedirectResponse
    {
        try {
            $tx = $this->subscriptionService->initiateUpgrade($request->user());

            return redirect()->route('billing.index')
                ->with('checkout_order', [
                    'id' => $tx->id,
                    'order_id' => $tx->order_id,
                    'amount' => $tx->amount,
                    'snap_token' => $tx->snap_token,
                ]);
        } catch (RuntimeException $e) {
            return redirect()->route('billing.index')
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Menyegarkan status transaksi Pending ke Midtrans (UC-25 "Check status").
     */
    public function checkStatus(Request $request, int $id): RedirectResponse
    {
        $tx = PaymentTransaction::with('subscription')->findOrFail($id);
        abort_unless($tx->subscription?->organization_id === $request->user()->organization_id, 403);

        try {
            $updated = $this->subscriptionService->refreshTransactionStatus($tx);

            return redirect()->route('billing.index')
                ->with('success', "Transaction {$updated->order_id} status: {$updated->status->label()}.");
        } catch (RuntimeException $e) {
            return redirect()->route('billing.index')
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Membatalkan transaksi yang masih berstatus Pending.
     */
    public function cancel(Request $request, int $id): RedirectResponse
    {
        $tx = PaymentTransaction::with('subscription')->findOrFail($id);
        abort_unless($tx->subscription?->organization_id === $request->user()->organization_id, 403);

        $cancelled = $this->subscriptionService->cancelTransaction($tx, $request->user());

        return redirect()->route('billing.index')
            ->with('success', "Transaction {$cancelled->order_id} has been cancelled.");
    }

    /**
     * Simulator lokal Snap Midtrans untuk mengirim payload bertanda tangan SHA-512 ke pipeline UC-24.
     */
    public function simulateSnapResult(Request $request, int $id): RedirectResponse
    {
        if (config('midtrans.mode') !== 'simulator') {
            abort(404);
        }

        $tx = PaymentTransaction::with('subscription')->findOrFail($id);
        abort_unless($tx->subscription?->organization_id === $request->user()->organization_id, 403);

        $validated = $request->validate([
            'outcome' => ['required', 'in:settlement,pending,deny,expire'],
            'payment_type' => ['nullable', 'string', 'max:40'],
        ]);

        if ($validated['outcome'] === 'pending') {
            return redirect()->route('billing.index')
                ->with('error', 'Payment not completed. You can try again.');
        }

        $statusCode = match ($validated['outcome']) {
            'settlement' => '200',
            'expire' => '407',
            default => '202',
        };

        $grossAmount = (string) $tx->amount . '.00';
        $signature = $this->subscriptionService->computeSignature($tx->order_id, $statusCode, $grossAmount);

        $payload = [
            'transaction_id' => 'MID-SIM-' . strtoupper(substr(md5($tx->order_id . microtime()), 0, 12)),
            'order_id' => $tx->order_id,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'payment_type' => $validated['payment_type'] ?? 'qris',
            'transaction_status' => $validated['outcome'],
            'fraud_status' => 'accept',
            'signature_key' => $signature,
        ];

        $this->subscriptionService->handleNotificationPayload($payload);

        if ($validated['outcome'] === 'settlement') {
            return redirect()->route('billing.index')
                ->with('success', 'Payment verified via Midtrans SHA-512 signature. Premium Plan is now active for 30 days.');
        }

        return redirect()->route('billing.index')
            ->with('error', "Transaction marked as {$validated['outcome']}. You can start a new transaction anytime.");
    }

    /**
     * Endpoint publik penerima HTTP Notification / Webhook dari server Midtrans (UC-24).
     */
    public function webhook(Request $request): JsonResponse
    {
        $result = $this->subscriptionService->handleNotificationPayload($request->all());

        return response()->json([
            'message' => $result['message'],
        ], $result['http_code']);
    }
}
