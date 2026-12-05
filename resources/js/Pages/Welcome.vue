<script setup>
import { ref, computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import FaqCatalog from '@/Components/Common/FaqCatalog.vue';
import BrandLogo from '@/Components/Common/BrandLogo.vue';

defineProps({
    plans: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const primaryHref = computed(() => (user.value ? route('dashboard') : route('login')));
const upgradeHref = computed(() => {
    if (!user.value) return route('register');
    return user.value.is_dpo ? route('billing.index') : route('dashboard');
});

const activeRole = ref('dpo');

const roleViews = {
    dpo: {
        title: 'Data Protection Officer',
        summary: 'Confirm affected headcount, review extracted milestones, finalize notifiability decisions, and export regulatory PDFs.',
        logSample: '2026-10-25 02:40:15 [ALERT] Export query on customer_accounts by u***@corp.sg (NIK 3201************)',
        milestone: 'Oct 25, 2026 02:40 — Unauthorized query executed on customer_accounts table',
        decision: 'Notifiable (72-hour clock active) — 1,240 confirmed subjects',
    },
    it: {
        title: 'Assigned IT Staff',
        summary: 'Log newly discovered incidents and upload forensic server logs strictly on assigned investigations.',
        logSample: '2026-10-25 01:14:02 [INGRESS] Port sweep and token replay detected on edge-gateway-02',
        milestone: 'Oct 25, 2026 01:14 — Ingress anomaly uploaded and masked automatically',
        decision: 'Scoped access — Assigned incidents only',
    },
    mgmt: {
        title: 'Executive Management',
        summary: 'Track compliance posture, active 72-hour deadlines, and finalized executive summaries in read-only mode.',
        logSample: 'Executive briefing status: Finalized and locked by DPO (Revision #2)',
        milestone: 'Containment verified — Affected credentials rotated and filing prepared',
        decision: 'Read-only briefing — Business impact and deadline overview',
    },
};
</script>

<template>
    <Head title="SiGAP-PDP — Personal Data Breach Compliance Platform" />

    <div class="landing-shell">
        <!-- Sticky Minimalist Header -->
        <header class="top-bar">
            <div class="frame bar-inner">
                <a href="#top" class="brand-mark">
                    <BrandLogo :size="32" />
                    <span class="wordmark">SiGAP-PDP</span>
                </a>

                <nav class="site-nav" aria-label="Primary sections">
                    <a href="#workflow" class="nav-link">Workflow</a>
                    <a href="#workbench" class="nav-link">Workspace</a>
                    <a href="#pricing" class="nav-link">Pricing</a>
                    <a href="#faq" class="nav-link">FAQ</a>
                </nav>

                <div class="bar-actions">
                    <Link v-if="!user" :href="route('login')" class="nav-link">
                        Sign in
                    </Link>
                    <Link :href="user ? route('dashboard') : route('register')" class="btn-solid">
                        {{ user ? 'Open dashboard' : 'Get started' }}
                    </Link>
                </div>
            </div>
        </header>

        <main id="top">
            <!-- Spacious Typographic Hero (No SVG clutter) -->
            <section class="section-band">
                <div class="frame hero-container">
                    <h1 class="hero-heading">
                        Breach reporting built for 72-hour mandates.
                    </h1>
                    <p class="hero-lead">
                        Mask personal data before AI analysis, verify forensic timelines, and ship statutory reports on time.
                    </p>
                    <div class="hero-cta">
                        <Link :href="user ? route('dashboard') : route('register')" class="btn-solid btn-lg">
                            {{ user ? 'Go to workspace' : 'Create DPO account' }}
                        </Link>
                        <a href="#pricing" class="btn-outline btn-lg">
                            Compare plans
                        </a>
                    </div>
                </div>
            </section>

            <!-- 4-Step Workflow Strip -->
            <section id="workflow" class="section-band">
                <div class="frame">
                    <div class="section-head">
                        <h2 class="section-title">Four gated steps from raw log to filing.</h2>
                        <p class="section-sub">
                            Automated speed paired with human legal sign-off.
                        </p>
                    </div>

                    <div class="workflow-grid">
                        <article class="workflow-cell">
                            <div class="step-tag">Step 1</div>
                            <h3 class="cell-title">Ingest and mask PII</h3>
                            <p class="cell-copy">
                                Upload CSV, TXT, or LOG evidence. Sensitive identifiers are redacted automatically before AI analysis.
                            </p>
                        </article>

                        <article class="workflow-cell">
                            <div class="step-tag">Step 2</div>
                            <h3 class="cell-title">Verify chronology</h3>
                            <p class="cell-copy">
                                AI extracts real timestamps into Pending Review milestones for the DPO to verify or reject.
                            </p>
                        </article>

                        <article class="workflow-cell">
                            <div class="step-tag">Step 3</div>
                            <h3 class="cell-title">Assess notifiability</h3>
                            <p class="cell-copy">
                                Combine 500-subject threshold rules with harm scoring to activate the 72-hour countdown.
                            </p>
                        </article>

                        <article class="workflow-cell">
                            <div class="step-tag">Step 4</div>
                            <h3 class="cell-title">Export official PDF</h3>
                            <p class="cell-copy">
                                Finalize regulator, individual, and executive reports with version history and A4 PDF export.
                            </p>
                        </article>
                    </div>
                </div>
            </section>

            <!-- Interactive Role Workbench -->
            <section id="workbench" class="section-band">
                <div class="frame workbench-split">
                    <div class="workbench-controls">
                        <h2 class="section-title">Role-scoped access by design.</h2>
                        <p class="section-sub">
                            Each role sees only the controls and evidence required for their responsibility.
                        </p>

                        <div class="role-tabs" role="tablist" aria-label="Workspace roles">
                            <button
                                type="button"
                                role="tab"
                                :aria-selected="activeRole === 'dpo'"
                                :class="['role-tab', { active: activeRole === 'dpo' }]"
                                @click="activeRole = 'dpo'"
                            >
                                Data Protection Officer
                            </button>
                            <button
                                type="button"
                                role="tab"
                                :aria-selected="activeRole === 'it'"
                                :class="['role-tab', { active: activeRole === 'it' }]"
                                @click="activeRole = 'it'"
                            >
                                Assigned IT Staff
                            </button>
                            <button
                                type="button"
                                role="tab"
                                :aria-selected="activeRole === 'mgmt'"
                                :class="['role-tab', { active: activeRole === 'mgmt' }]"
                                @click="activeRole = 'mgmt'"
                            >
                                Executive Management
                            </button>
                        </div>

                        <p class="role-desc">
                            {{ roleViews[activeRole].summary }}
                        </p>
                    </div>

                    <div class="workbench-specimen" aria-live="polite">
                        <div class="specimen-bar">
                            <span class="specimen-code">INC-2026-001</span>
                            <span class="specimen-role">{{ roleViews[activeRole].title }}</span>
                        </div>
                        <div class="specimen-body">
                            <div class="specimen-row">
                                <div class="specimen-label">Sanitized evidence stream</div>
                                <pre class="specimen-pre">{{ roleViews[activeRole].logSample }}</pre>
                            </div>
                            <div class="specimen-row">
                                <div class="specimen-label">Investigation chronology</div>
                                <div class="specimen-value">{{ roleViews[activeRole].milestone }}</div>
                            </div>
                            <div class="specimen-row">
                                <div class="specimen-label">Governance state</div>
                                <div class="specimen-value specimen-strong">{{ roleViews[activeRole].decision }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Pricing Comparison -->
            <section id="pricing" class="section-band">
                <div class="frame">
                    <div class="section-head">
                        <h2 class="section-title">Predictable workspace plans.</h2>
                        <p class="section-sub">
                            Start with core statutory reporting for free, or unlock unlimited capacity for 30 days.
                        </p>
                    </div>

                    <div class="pricing-grid">
                        <!-- Free Plan -->
                        <div class="plan-column">
                            <div class="plan-top">
                                <h3 class="plan-name">{{ plans.free.name }}</h3>
                                <div class="plan-price-row">
                                    <span class="plan-price">{{ plans.free.price_display }}</span>
                                    <span class="plan-period">/ {{ plans.free.period }}</span>
                                </div>
                                <p class="plan-summary">{{ plans.free.summary }}</p>
                            </div>

                            <div class="quota-strip">
                                <div class="quota-cell">
                                    <span class="quota-num">{{ plans.free.max_active_incidents }}</span>
                                    <span class="quota-caption">active incidents max</span>
                                </div>
                                <div class="quota-cell">
                                    <span class="quota-num">{{ plans.free.max_active_users }}</span>
                                    <span class="quota-caption">active accounts max</span>
                                </div>
                            </div>

                            <ul class="feature-list">
                                <li v-for="(feat, idx) in plans.free.included" :key="`f-inc-${idx}`" class="feat-item">
                                    <svg class="feat-icon icon-check" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="20 6 9 17 4 12" />
                                    </svg>
                                    <span>{{ feat }}</span>
                                </li>
                                <li v-for="(locked, idx) in plans.free.locked" :key="`f-lock-${idx}`" class="feat-item feat-locked">
                                    <svg class="feat-icon icon-lock" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                                        <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                                    </svg>
                                    <span>{{ locked }}</span>
                                </li>
                            </ul>

                            <div class="plan-cta">
                                <Link :href="primaryHref" class="btn-outline btn-block">
                                    Start on Free
                                </Link>
                            </div>
                        </div>

                        <!-- Premium Plan -->
                        <div class="plan-column plan-featured">
                            <div class="plan-top">
                                <div class="plan-title-line">
                                    <h3 class="plan-name">{{ plans.premium.name }}</h3>
                                    <span class="plan-tag">30-day pass</span>
                                </div>
                                <div class="plan-price-row">
                                    <span class="plan-price">{{ plans.premium.price_display }}</span>
                                    <span class="plan-period">/ {{ plans.premium.period }}</span>
                                </div>
                                <div class="plan-intl">{{ plans.premium.intl_note }}</div>
                                <p class="plan-summary">{{ plans.premium.summary }}</p>
                            </div>

                            <div class="quota-strip">
                                <div class="quota-cell">
                                    <span class="quota-num">Unlimited</span>
                                    <span class="quota-caption">active incidents</span>
                                </div>
                                <div class="quota-cell">
                                    <span class="quota-num">Unlimited</span>
                                    <span class="quota-caption">active accounts</span>
                                </div>
                            </div>

                            <ul class="feature-list">
                                <li v-for="(feat, idx) in plans.premium.included" :key="`p-inc-${idx}`" class="feat-item">
                                    <svg class="feat-icon icon-check" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="20 6 9 17 4 12" />
                                    </svg>
                                    <span>{{ feat }}</span>
                                </li>
                            </ul>

                            <div class="plan-cta">
                                <Link :href="upgradeHref" class="btn-solid btn-block">
                                    {{ user ? 'Manage plan in workspace' : 'Get started with Premium' }}
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- FAQ Section -->
            <section id="faq" class="section-band">
                <div class="frame faq-split">
                    <div class="faq-intro">
                        <h2 class="section-title">Frequently asked questions.</h2>
                        <p class="section-sub">
                            AI boundaries, statutory thresholds, PII masking, and plan rules.
                        </p>
                        <div class="disclaimer-note">
                            <strong>Regulatory notice:</strong> SiGAP-PDP provides advisory automation aligned with PDPA Section 26D and Law No. 27 of 2022 (UU PDP). Outputs do not constitute formal legal advice.
                        </div>
                    </div>

                    <div class="faq-main">
                        <FaqCatalog />
                    </div>
                </div>
            </section>
        </main>

        <!-- Footer -->
        <footer class="site-footer">
            <div class="frame footer-inner">
                <div class="footer-brand">
                    <div class="brand-mark">
                        <BrandLogo :size="28" />
                        <span class="wordmark">SiGAP-PDP</span>
                    </div>
                    <p class="footer-copy">
                        Personal Data Breach Notification &amp; Compliance Platform — v1.0
                    </p>
                </div>

                <div class="footer-links">
                    <a href="#workflow">Workflow</a>
                    <a href="#pricing">Pricing</a>
                    <a href="#faq">FAQ</a>
                    <Link :href="primaryHref">{{ user ? 'Dashboard' : 'Sign in' }}</Link>
                </div>
            </div>
        </footer>
    </div>
</template>

<style scoped>
/* Hallmark · v2.0.0 · shape: Architectural Blueprint · genre: modern-minimal */
/* critique: generous breathing room, typographic hero without SVG clutter, 1px structural frame */

.landing-shell {
    min-height: 100vh;
    background-color: var(--sigap-surface);
    color: var(--sigap-ink);
    font-family: var(--sigap-font-sans);
}

.frame {
    max-width: 1180px;
    margin: 0 auto;
    border-left: 1px solid var(--sigap-hairline);
    border-right: 1px solid var(--sigap-hairline);
}

/* Top Bar */
.top-bar {
    position: sticky;
    top: 0;
    z-index: 40;
    background-color: var(--sigap-surface);
    border-bottom: 1px solid var(--sigap-hairline);
}

.bar-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    padding: 16px 48px;
}

.brand-mark {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    color: var(--sigap-ink);
}

.monogram {
    width: 30px;
    height: 30px;
    border-radius: 6px;
    background-color: var(--sigap-ink);
    color: var(--sigap-surface);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 800;
}

.wordmark {
    font-size: 16px;
    font-weight: 800;
    letter-spacing: -0.02em;
}

.site-nav {
    display: flex;
    align-items: center;
    gap: 32px;
}

.bar-actions {
    display: flex;
    align-items: center;
    gap: 20px;
}

.nav-link {
    text-decoration: none;
    color: var(--sigap-ink-body);
    font-size: 14px;
    font-weight: 600;
    transition: color 0.15s ease;
}

.nav-link:hover {
    color: var(--sigap-ink);
}

/* Buttons */
.btn-solid,
.btn-outline {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border-radius: 6px;
    padding: 9px 18px;
    font-family: var(--sigap-font-sans);
    font-size: 13.5px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}

.btn-solid {
    background-color: var(--sigap-ink);
    border: 1px solid var(--sigap-ink);
    color: var(--sigap-surface);
}

.btn-solid:hover {
    background-color: var(--sigap-blue);
    border-color: var(--sigap-blue);
}

.btn-outline {
    background-color: var(--sigap-surface);
    border: 1px solid var(--sigap-hairline-strong);
    color: var(--sigap-ink);
}

.btn-outline:hover {
    background-color: var(--sigap-surface-subtle);
    border-color: var(--sigap-ink);
}

.btn-lg {
    padding: 13px 24px;
    font-size: 15px;
}

.btn-block {
    width: 100%;
    box-sizing: border-box;
    padding: 12px 18px;
}

a:focus-visible,
button:focus-visible {
    outline: 2px solid var(--sigap-blue);
    outline-offset: 2px;
}

/* Bands */
.section-band {
    border-bottom: 1px solid var(--sigap-hairline);
}

/* Generous Typographic Hero */
.hero-container {
    padding: 104px 48px 96px 48px;
}

.hero-heading {
    margin: 0 0 22px 0;
    max-width: 18ch;
    font-size: clamp(2.5rem, 4.6vw, 4rem);
    font-weight: 800;
    line-height: 1.06;
    letter-spacing: -0.035em;
    color: var(--sigap-ink);
    text-wrap: balance;
    overflow-wrap: break-word;
}

.hero-lead {
    margin: 0 0 36px 0;
    max-width: 54ch;
    font-size: 18px;
    line-height: 1.6;
    color: var(--sigap-ink-body);
}

.hero-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 14px;
}

/* Section Headers */
.section-head {
    padding: 72px 48px 40px 48px;
}

.section-title {
    margin: 0 0 12px 0;
    font-size: clamp(1.6rem, 2.5vw, 2.1rem);
    font-weight: 800;
    letter-spacing: -0.025em;
    color: var(--sigap-ink);
    text-wrap: balance;
}

.section-sub {
    margin: 0;
    max-width: 58ch;
    font-size: 16px;
    line-height: 1.65;
    color: var(--sigap-ink-muted);
}

/* Workflow Strip */
.workflow-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    border-top: 1px solid var(--sigap-hairline);
}

.workflow-cell {
    padding: 36px 36px 44px 36px;
    border-right: 1px solid var(--sigap-hairline);
}

.workflow-cell:last-child {
    border-right: none;
}

.step-tag {
    display: inline-block;
    margin-bottom: 14px;
    padding: 3px 9px;
    border-radius: 4px;
    background-color: var(--sigap-surface-tint);
    color: var(--sigap-ink-body);
    font-size: 12px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}

.cell-title {
    margin: 0 0 10px 0;
    font-size: 16.5px;
    font-weight: 700;
    color: var(--sigap-ink);
}

.cell-copy {
    margin: 0;
    font-size: 14.5px;
    line-height: 1.65;
    color: var(--sigap-ink-body);
}

/* Workbench Split */
.workbench-split {
    display: grid;
    grid-template-columns: minmax(0, 0.95fr) minmax(0, 1.05fr);
    gap: 56px;
    padding: 80px 48px;
    align-items: center;
}

.role-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin: 28px 0 20px 0;
}

.role-tab {
    background-color: var(--sigap-surface);
    border: 1px solid var(--sigap-hairline-strong);
    color: var(--sigap-ink-body);
    border-radius: 6px;
    padding: 9px 15px;
    font-family: var(--sigap-font-sans);
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}

.role-tab.active {
    background-color: var(--sigap-blue);
    border-color: var(--sigap-blue);
    color: var(--sigap-surface);
}

.role-desc {
    margin: 0;
    max-width: 52ch;
    font-size: 15px;
    line-height: 1.65;
    color: var(--sigap-ink-body);
}

.workbench-specimen {
    border: 1px solid var(--sigap-hairline-strong);
    border-radius: 8px;
    background-color: var(--sigap-surface-subtle);
    overflow: hidden;
}

.specimen-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 20px;
    background-color: var(--sigap-ink);
    color: var(--sigap-surface);
    font-size: 13px;
}

.specimen-code {
    font-family: var(--sigap-font-mono);
    font-weight: 600;
}

.specimen-role {
    font-weight: 600;
    color: var(--sigap-blue-wash);
}

.specimen-body {
    padding: 22px;
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.specimen-label {
    font-size: 12px;
    font-weight: 600;
    color: var(--sigap-ink-muted);
    margin-bottom: 6px;
}

.specimen-pre {
    margin: 0;
    padding: 12px 14px;
    border-radius: 6px;
    background-color: var(--sigap-surface);
    border: 1px solid var(--sigap-hairline);
    font-family: var(--sigap-font-mono);
    font-size: 12px;
    line-height: 1.55;
    color: var(--sigap-ink);
    overflow-x: auto;
}

.specimen-value {
    font-size: 14px;
    line-height: 1.55;
    color: var(--sigap-ink-body);
}

.specimen-strong {
    font-weight: 700;
    color: var(--sigap-ink);
}

/* Pricing Grid */
.pricing-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    border-top: 1px solid var(--sigap-hairline);
}

.plan-column {
    padding: 48px;
    display: flex;
    flex-direction: column;
    border-right: 1px solid var(--sigap-hairline);
}

.plan-column:last-child {
    border-right: none;
}

.plan-featured {
    background-color: var(--sigap-surface-subtle);
}

.plan-title-line {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.plan-name {
    margin: 0;
    font-size: 21px;
    font-weight: 800;
    color: var(--sigap-ink);
}

.plan-tag {
    padding: 4px 10px;
    border-radius: 6px;
    background-color: var(--sigap-blue-wash);
    color: var(--sigap-blue);
    font-size: 12px;
    font-weight: 700;
}

.plan-price-row {
    margin-top: 16px;
    display: flex;
    align-items: baseline;
    gap: 8px;
}

.plan-price {
    font-size: 36px;
    font-weight: 800;
    letter-spacing: -0.03em;
    color: var(--sigap-ink);
    font-variant-numeric: tabular-nums;
}

.plan-period {
    font-size: 14px;
    font-weight: 600;
    color: var(--sigap-ink-muted);
}

.plan-intl {
    margin-top: 6px;
    font-size: 13px;
    font-weight: 600;
    color: var(--sigap-blue);
    font-variant-numeric: tabular-nums;
}

.plan-summary {
    margin: 14px 0 24px 0;
    font-size: 14.5px;
    line-height: 1.65;
    color: var(--sigap-ink-body);
}

.quota-strip {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    border-top: 1px solid var(--sigap-hairline);
    border-bottom: 1px solid var(--sigap-hairline);
    padding: 18px 0;
    margin-bottom: 24px;
    gap: 16px;
}

.quota-cell {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.quota-num {
    font-family: var(--sigap-font-mono);
    font-size: 20px;
    font-weight: 700;
    color: var(--sigap-ink);
    font-variant-numeric: tabular-nums;
}

.quota-caption {
    font-size: 13px;
    color: var(--sigap-ink-muted);
}

.feature-list {
    list-style: none;
    margin: 0 0 32px 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 13px;
    flex: 1;
}

.feat-item {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    font-size: 14.5px;
    line-height: 1.55;
    color: var(--sigap-ink-body);
}

.feat-locked {
    color: var(--sigap-ink-muted);
}

.feat-icon {
    flex-shrink: 0;
    margin-top: 3px;
}

.icon-check {
    color: var(--sigap-emerald);
}

.icon-lock {
    color: var(--sigap-ink-muted);
}

.plan-cta {
    margin-top: auto;
}

/* FAQ Split */
.faq-split {
    display: grid;
    grid-template-columns: minmax(0, 0.78fr) minmax(0, 1.22fr);
    gap: 56px;
    padding: 80px 48px;
    align-items: start;
}

.disclaimer-note {
    margin-top: 24px;
    padding: 16px 18px;
    border-radius: 6px;
    border: 1px solid var(--sigap-hairline);
    background-color: var(--sigap-surface-subtle);
    font-size: 13.5px;
    line-height: 1.6;
    color: var(--sigap-ink-body);
}

/* Footer */
.site-footer {
    background-color: var(--sigap-surface);
}

.footer-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    padding: 36px 48px;
    flex-wrap: wrap;
}

.footer-copy {
    margin: 8px 0 0 0;
    font-size: 13px;
    color: var(--sigap-ink-muted);
}

.footer-links {
    display: flex;
    align-items: center;
    gap: 28px;
}

.footer-links a {
    text-decoration: none;
    font-size: 13.5px;
    font-weight: 600;
    color: var(--sigap-ink-body);
}

.footer-links a:hover {
    color: var(--sigap-ink);
}

@media (max-width: 1024px) {
    .workbench-split,
    .faq-split {
        grid-template-columns: minmax(0, 1fr);
    }

    .workflow-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .workflow-cell:nth-child(2) {
        border-right: none;
    }

    .workflow-cell:nth-child(1),
    .workflow-cell:nth-child(2) {
        border-bottom: 1px solid var(--sigap-hairline);
    }

    .pricing-grid {
        grid-template-columns: minmax(0, 1fr);
    }

    .plan-column {
        border-right: none;
        border-bottom: 1px solid var(--sigap-hairline);
    }
}

@media (max-width: 640px) {
    .site-nav {
        display: none;
    }

    .bar-inner,
    .hero-container,
    .section-head,
    .workbench-split,
    .plan-column,
    .faq-split,
    .footer-inner {
        padding-left: 20px;
        padding-right: 20px;
    }

    .workflow-grid {
        grid-template-columns: minmax(0, 1fr);
    }

    .workflow-cell {
        border-right: none;
        border-bottom: 1px solid var(--sigap-hairline);
    }
}

@media (prefers-reduced-motion: reduce) {
    .nav-link,
    .btn-solid,
    .btn-outline,
    .role-tab {
        transition: none;
    }
}
</style>
