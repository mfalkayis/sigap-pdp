<script setup>
import { ref, watch, onMounted } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ConfirmModal from '@/Components/Common/ConfirmModal.vue';

const props = defineProps({
    usage: {
        type: Object,
        required: true,
    },
    transactions: {
        type: Array,
        default: () => [],
    },
    gateway: {
        type: Object,
        required: true,
    },
    activeCheckoutOrder: {
        type: Object,
        default: null,
    },
});

const snapOrder = ref(props.activeCheckoutOrder || null);
const selectedMethod = ref('qris');
const syncingTxId = ref(null);
const snapLoadError = ref('');
const checkoutForm = useForm({});
const simForm = useForm({
    outcome: 'settlement',
    payment_type: 'qris',
});

watch(
    () => props.activeCheckoutOrder,
    (order) => {
        if (order) {
            snapOrder.value = order;
            if (props.gateway.mode !== 'simulator') {
                openExternalSnap(order);
            }
        }
    }
);

onMounted(() => {
    if (snapOrder.value && props.gateway.mode !== 'simulator') {
        openExternalSnap(snapOrder.value);
    }
});

const startCheckout = () => {
    checkoutForm.post(route('billing.checkout'), { preserveScroll: true });
};

const openPendingOrder = (tx) => {
    snapOrder.value = tx;
    if (props.gateway.mode !== 'simulator') {
        openExternalSnap(tx);
    }
};

const openExternalSnap = (order) => {
    snapLoadError.value = '';

    const syncAfterSnap = () => {
        snapOrder.value = null;
        refreshTxStatus(order.id);
    };

    const invokeSnap = () => {
        if (window.snap && order.snap_token) {
            window.snap.pay(order.snap_token, {
                onSuccess: syncAfterSnap,
                onPending: syncAfterSnap,
                onError: syncAfterSnap,
                onClose: () => {
                    snapOrder.value = null;
                },
            });
        }
    };

    if (window.snap) {
        invokeSnap();
        return;
    }

    const script = document.createElement('script');
    script.src = props.gateway.snap_js_url;
    script.setAttribute('data-client-key', props.gateway.client_key);
    script.onload = invokeSnap;
    script.onerror = () => {
        snapLoadError.value = 'Could not load Midtrans Snap script. Check your internet connection or Client Key.';
    };
    document.head.appendChild(script);
};

const triggerSimulatorOutcome = (outcome) => {
    if (!snapOrder.value) return;
    simForm.outcome = outcome;
    simForm.payment_type = selectedMethod.value;
    simForm.post(route('billing.transactions.simulate', snapOrder.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            snapOrder.value = null;
        },
    });
};

const refreshTxStatus = (txId) => {
    syncingTxId.value = txId;
    router.post(
        route('billing.transactions.check', txId),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                syncingTxId.value = null;
            },
        }
    );
};

const pendingCancelTx = ref(null);

const cancelTx = (tx) => {
    pendingCancelTx.value = tx;
};

const confirmCancelTx = () => {
    if (!pendingCancelTx.value) return;
    const tx = pendingCancelTx.value;
    pendingCancelTx.value = null;
    syncingTxId.value = tx.id;
    router.post(
        route('billing.transactions.cancel', tx.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                syncingTxId.value = null;
            },
        }
    );
};

const formatCurrency = (idr) => {
    return 'IDR ' + Number(idr || 0).toLocaleString('en-US');
};

const formatDateTime = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleString('en-US', {
        month: 'short',
        day: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    });
};
</script>

<template>
    <AppLayout title="Plan, Quotas & Billing">
        <header class="billing-head">
            <div>
                <h1 class="page-title">Subscription Plan &amp; Billing</h1>
            </div>

            <button
                type="button"
                class="btn-upgrade"
                :disabled="checkoutForm.processing"
                @click="startCheckout"
            >
                {{ usage.is_premium ? 'Extend Premium' : 'Upgrade to Premium — IDR 199,000' }}
            </button>
        </header>

        <!-- Current Plan & Live Quota Utilization -->
        <section class="quota-grid">
            <div class="summary-panel">
                <div class="panel-top">
                    <span :class="['plan-badge', usage.is_premium ? 'badge-premium' : 'badge-free']">
                        {{ usage.plan_label }}
                    </span>
                    <span v-if="usage.is_premium && usage.days_remaining !== null" class="expiry-text">
                        {{ usage.days_remaining }} day(s) remaining · Ends {{ formatDateTime(usage.ends_at) }}
                    </span>
                    <span v-else class="expiry-text">No expiration · Core PDPC reporting active</span>
                </div>

                <div class="meters">
                    <div class="meter-item">
                        <div class="meter-row">
                            <span class="meter-label">Active breach investigations</span>
                            <span class="meter-count">
                                {{ usage.active_incidents }} / {{ usage.max_active_incidents === null ? 'Unlimited' : usage.max_active_incidents }}
                            </span>
                        </div>
                        <div class="meter-track">
                            <div
                                :class="['meter-fill', { unlimited: usage.max_active_incidents === null }]"
                                :style="{ width: usage.max_active_incidents === null ? '100%' : `${Math.min(100, (usage.active_incidents / usage.max_active_incidents) * 100)}%` }"
                            ></div>
                        </div>
                    </div>

                    <div class="meter-item">
                        <div class="meter-row">
                            <span class="meter-label">Active user accounts (all roles)</span>
                            <span class="meter-count">
                                {{ usage.active_users }} / {{ usage.max_active_users === null ? 'Unlimited' : usage.max_active_users }}
                            </span>
                        </div>
                        <div class="meter-track">
                            <div
                                :class="['meter-fill', { unlimited: usage.max_active_users === null }]"
                                :style="{ width: usage.max_active_users === null ? '100%' : `${Math.min(100, (usage.active_users / usage.max_active_users) * 100)}%` }"
                            ></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Plan Comparison Box -->
            <div class="compare-panel">
                <h2 class="sub-heading">Premium 30-Day Pass — IDR 199,000</h2>
                <ul class="perk-list">
                    <li>Unlimited simultaneous active breach investigations</li>
                    <li>Unlimited active team accounts across all roles</li>
                    <li>Unlocks AI-drafted Individual Notifications and AI Executive Summaries</li>
                    <li>Non-recurring 30-day pass; renewing while active adds 30 days to your current expiry</li>
                </ul>
            </div>
        </section>

        <!-- Transaction History (UC-25) -->
        <section class="history-panel">
            <div class="history-head">
                <div class="history-head-left">
                    <h2 class="sub-heading">Transaction History</h2>
                    <span class="gateway-pill">
                        {{ gateway.mode === 'simulator' ? 'Local Simulator' : 'Midtrans Sandbox' }}
                    </span>
                </div>
                <span class="tx-count">{{ transactions.length }} record(s)</span>
            </div>

            <div v-if="snapLoadError" class="snap-err-banner">
                {{ snapLoadError }}
            </div>

            <div v-if="transactions.length === 0" class="empty-tx">
                No transactions yet.
            </div>

            <div v-else class="table-wrap">
                <table class="tx-table">
                    <thead>
                        <tr>
                            <th>Created</th>
                            <th>Order ID</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Status</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="tx in transactions" :key="tx.id">
                            <td class="mono">{{ formatDateTime(tx.created_at) }}</td>
                            <td class="mono strong">{{ tx.order_id }}</td>
                            <td class="mono">{{ formatCurrency(tx.amount) }}</td>
                            <td>{{ tx.payment_type || '-' }}</td>
                            <td>
                                <span :class="['tx-status', `st-${tx.status.toLowerCase()}`]">
                                    {{ tx.status_label }}
                                </span>
                            </td>
                            <td class="text-right actions-inline">
                                <button
                                    v-if="tx.status === 'PENDING'"
                                    type="button"
                                    class="btn-sm btn-pay-now"
                                    @click="openPendingOrder(tx)"
                                >
                                    Pay with Midtrans
                                </button>
                                <button
                                    v-if="tx.status === 'PENDING'"
                                    type="button"
                                    class="btn-sm"
                                    :disabled="syncingTxId === tx.id"
                                    @click="refreshTxStatus(tx.id)"
                                >
                                    {{ syncingTxId === tx.id ? 'Checking...' : 'Check status' }}
                                </button>
                                <button
                                    v-if="tx.status === 'PENDING'"
                                    type="button"
                                    class="btn-sm btn-fail"
                                    :disabled="syncingTxId === tx.id"
                                    @click="cancelTx(tx)"
                                >
                                    Cancel
                                </button>
                                <button
                                    v-if="tx.status === 'FAILED' || tx.status === 'EXPIRED'"
                                    type="button"
                                    class="btn-sm"
                                    @click="startCheckout"
                                >
                                    Try again
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Built-in Midtrans Snap Sandbox Simulator Modal (When MIDTRANS_MODE=simulator) -->
        <div v-if="snapOrder && gateway.mode === 'simulator'" class="snap-backdrop" @click.self="triggerSimulatorOutcome('pending')">
            <div class="snap-modal" role="dialog" aria-modal="true" aria-label="Midtrans Snap Sandbox">
                <div class="snap-header">
                    <div>
                        <div class="snap-brand">Midtrans Snap · Sandbox</div>
                        <div class="snap-order mono">{{ snapOrder.order_id }}</div>
                    </div>
                    <div class="snap-total">{{ formatCurrency(snapOrder.amount) }}</div>
                </div>

                <div class="snap-body">
                    <p class="snap-note">
                        Select a payment channel to dispatch a cryptographically signed SHA-512 notification to <code>/webhooks/midtrans</code>:
                    </p>

                    <div class="method-grid">
                        <label :class="['method-option', { selected: selectedMethod === 'qris' }]">
                            <input v-model="selectedMethod" type="radio" value="qris" />
                            <span>QRIS / GoPay</span>
                        </label>
                        <label :class="['method-option', { selected: selectedMethod === 'bca_va' }]">
                            <input v-model="selectedMethod" type="radio" value="bca_va" />
                            <span>BCA Virtual Account</span>
                        </label>
                        <label :class="['method-option', { selected: selectedMethod === 'mandiri_bill' }]">
                            <input v-model="selectedMethod" type="radio" value="mandiri_bill" />
                            <span>Mandiri Bill</span>
                        </label>
                        <label :class="['method-option', { selected: selectedMethod === 'credit_card' }]">
                            <input v-model="selectedMethod" type="radio" value="credit_card" />
                            <span>Credit / Debit Card</span>
                        </label>
                    </div>

                    <div class="snap-actions">
                        <button
                            type="button"
                            class="btn-settle"
                            :disabled="simForm.processing"
                            @click="triggerSimulatorOutcome('settlement')"
                        >
                            Complete Payment (Settlement)
                        </button>
                        <div class="snap-secondary-row">
                            <button
                                type="button"
                                class="btn-sm"
                                :disabled="simForm.processing"
                                @click="triggerSimulatorOutcome('pending')"
                            >
                                Close (Keep Pending)
                            </button>
                            <button
                                type="button"
                                class="btn-sm btn-fail"
                                :disabled="simForm.processing"
                                @click="triggerSimulatorOutcome('deny')"
                            >
                                Simulate Denied
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <ConfirmModal
            :show="Boolean(pendingCancelTx)"
            title="Cancel Pending Order"
            :message="pendingCancelTx ? `Cancel pending payment order ${pendingCancelTx.order_id}? You can start a new checkout anytime.` : ''"
            confirm-label="Cancel Order"
            variant="danger"
            @confirm="confirmCancelTx"
            @cancel="pendingCancelTx = null"
        />
    </AppLayout>
</template>

<style scoped>
/* Hallmark · v2.0.0 · surface: Billing/Index (Operate mode) */
.billing-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 24px;
    flex-wrap: wrap;
}
.page-title {
    margin: 0 0 4px 0;
    font-size: 22px;
    font-weight: 800;
    color: var(--sigap-ink);
}
.page-lead {
    margin: 0;
    font-size: 13.5px;
    color: var(--sigap-ink-muted);
}
.btn-upgrade {
    background-color: var(--sigap-blue);
    color: var(--sigap-surface);
    border: 1px solid var(--sigap-blue);
    border-radius: 6px;
    padding: 10px 18px;
    font-family: var(--sigap-font-sans);
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
    font-variant-numeric: tabular-nums;
    transition: background-color 0.15s ease;
}
.btn-upgrade:hover:not(:disabled) {
    background-color: var(--sigap-blue-hover);
}
.quota-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr);
    gap: 20px;
    margin-bottom: 24px;
}
.summary-panel,
.compare-panel,
.history-panel {
    background-color: var(--sigap-surface);
    border: 1px solid var(--sigap-hairline);
    border-radius: 8px;
    padding: 22px 24px;
}
.panel-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}
.plan-badge {
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 800;
}
.badge-free {
    background-color: var(--sigap-surface-tint);
    color: var(--sigap-ink-body);
}
.badge-premium {
    background-color: var(--sigap-blue-wash);
    color: var(--sigap-blue);
}
.expiry-text {
    font-size: 12.5px;
    color: var(--sigap-ink-muted);
    font-variant-numeric: tabular-nums;
}
.meters {
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.meter-row {
    display: flex;
    justify-content: space-between;
    font-size: 13px;
    margin-bottom: 6px;
}
.meter-label {
    font-weight: 600;
    color: var(--sigap-ink-body);
}
.meter-count {
    font-family: var(--sigap-font-mono);
    font-weight: 700;
    color: var(--sigap-ink);
    font-variant-numeric: tabular-nums;
}
.meter-track {
    height: 8px;
    border-radius: 999px;
    background-color: var(--sigap-surface-tint);
    overflow: hidden;
}
.meter-fill {
    height: 100%;
    background-color: var(--sigap-blue);
    border-radius: 999px;
}
.meter-fill.unlimited {
    background-color: var(--sigap-emerald);
}
.sub-heading {
    margin: 0;
    font-size: 15px;
    font-weight: 800;
    color: var(--sigap-ink);
}
.perk-list {
    margin: 12px 0 0 0;
    padding-left: 18px;
    font-size: 13.5px;
    line-height: 1.6;
    color: var(--sigap-ink-body);
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.history-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 16px;
}
.history-head-left {
    display: flex;
    align-items: center;
    gap: 10px;
}
.gateway-pill {
    font-size: 11px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 999px;
    background-color: var(--sigap-surface-tint);
    color: var(--sigap-ink-muted);
}
.snap-err-banner {
    background-color: var(--sigap-crimson-wash);
    border: 1px solid #FECACA;
    color: var(--sigap-crimson);
    padding: 10px 14px;
    border-radius: 6px;
    font-size: 12.5px;
    margin-bottom: 14px;
}
.tx-count {
    font-size: 12px;
    color: var(--sigap-ink-muted);
    font-variant-numeric: tabular-nums;
}
.empty-tx {
    padding: 32px 16px;
    text-align: center;
    color: var(--sigap-ink-muted);
    font-size: 13.5px;
    border-top: 1px solid var(--sigap-hairline);
}
.table-wrap {
    overflow-x: auto;
}
.tx-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.tx-table th {
    text-align: left;
    padding: 10px 12px;
    background-color: var(--sigap-surface-subtle);
    border-top: 1px solid var(--sigap-hairline);
    border-bottom: 1px solid var(--sigap-hairline);
    color: var(--sigap-ink-muted);
    font-size: 12px;
    font-weight: 700;
}
.tx-table td {
    padding: 12px;
    border-bottom: 1px solid var(--sigap-surface-tint);
    vertical-align: middle;
}
.mono {
    font-family: var(--sigap-font-mono);
    font-size: 12px;
    font-variant-numeric: tabular-nums;
}
.strong {
    font-weight: 700;
    color: var(--sigap-ink);
}
.text-right {
    text-align: right;
}
.actions-inline {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
}
.tx-status {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 11.5px;
    font-weight: 700;
}
.st-paid {
    background-color: var(--sigap-emerald-wash);
    color: var(--sigap-emerald);
}
.st-pending {
    background-color: var(--sigap-blue-wash);
    color: var(--sigap-blue);
}
.st-failed,
.st-expired,
.st-needs_review {
    background-color: var(--sigap-crimson-wash);
    color: var(--sigap-crimson);
}
.btn-sm {
    background-color: var(--sigap-surface);
    border: 1px solid var(--sigap-hairline-strong);
    color: var(--sigap-ink-body);
    padding: 5px 10px;
    border-radius: 5px;
    font-family: var(--sigap-font-sans);
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}
.btn-pay-now {
    background-color: var(--sigap-ink);
    border-color: var(--sigap-ink);
    color: var(--sigap-surface);
}
.btn-fail {
    color: var(--sigap-crimson);
    border-color: var(--sigap-crimson);
}

/* Snap Modal */
.snap-backdrop {
    position: fixed;
    inset: 0;
    background-color: rgba(15, 23, 42, 0.55);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 120;
    padding: 16px;
}
.snap-modal {
    width: 100%;
    max-width: 440px;
    background-color: var(--sigap-surface);
    border-radius: 10px;
    overflow: hidden;
    border: 1px solid var(--sigap-hairline);
    box-shadow: 0 20px 40px rgba(15, 23, 42, 0.25);
}
.snap-header {
    background-color: var(--sigap-ink);
    color: var(--sigap-surface);
    padding: 18px 22px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.snap-brand {
    font-size: 13px;
    font-weight: 700;
}
.snap-order {
    font-size: 11px;
    opacity: 0.8;
    margin-top: 2px;
}
.snap-total {
    font-size: 18px;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
}
.snap-body {
    padding: 20px 22px;
}
.snap-note {
    margin: 0 0 14px 0;
    font-size: 13px;
    line-height: 1.5;
    color: var(--sigap-ink-body);
}
.method-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
    margin-bottom: 18px;
}
.method-option {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 12px;
    border: 1px solid var(--sigap-hairline-strong);
    border-radius: 6px;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
}
.method-option.selected {
    border-color: var(--sigap-blue);
    background-color: var(--sigap-blue-wash);
    color: var(--sigap-blue);
}
.snap-actions {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.btn-settle {
    width: 100%;
    background-color: var(--sigap-blue);
    color: var(--sigap-surface);
    border: none;
    border-radius: 6px;
    padding: 11px 16px;
    font-family: var(--sigap-font-sans);
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
}
.snap-secondary-row {
    display: flex;
    justify-content: space-between;
    gap: 8px;
}

@media (max-width: 900px) {
    .quota-grid {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
