<script setup>
import { ref, computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import FaqCatalog from '@/Components/Common/FaqCatalog.vue';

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
    if (!user.value) return route('login');
    return user.value.is_dpo ? route('billing.index') : route('dashboard');
});

// Interactive live role lens on the compliance workbench section
const activeRole = ref('dpo');

const roleViews = {
    dpo: {
        title: 'Data Protection Officer (DPO)',
        summary: 'Confirm affected headcount, review AI-extracted milestones, approve or override statutory notifiability with written rationale, and finalize A4 regulatory reports.',
        logSample: '2026-10-25 02:40:15 [ALERT] Export query on customer_accounts by u***@corp.sg (NIK 3201************)',
        milestone: 'Oct 25, 2026 02:40 — Unauthorized query executed on customer_accounts table',
        decision: 'Notifiable (72h clock active) — 1,240 confirmed subjects, High Harm Score',
    },
    it: {
        title: 'Assigned IT Staff',
        summary: 'Register newly discovered incidents and upload raw server logs or forensic narratives strictly on assigned investigations without accessing legal sign-off controls.',
        logSample: '2026-10-25 01:14:02 [INGRESS] Port sweep & token replay detected on edge-gateway-02',
        milestone: 'Oct 25, 2026 01:14 — Ingress anomaly uploaded & PII-masked automatically',
        decision: 'Scoped access — Assigned to INC-2026-001 only; unassigned records remain sealed',
    },
    mgmt: {
        title: 'Executive Management',
        summary: 'Monitor organization-wide compliance posture, active 72-hour countdowns, and read finalized executive briefings without raw forensic log noise.',
        logSample: 'Executive briefing status: Finalized & locked by DPO (Revision #2)',
        milestone: 'Containment verified — Affected credentials rotated, regulatory filing prepared',
        decision: 'Read-only briefing — Business impact & statutory deadline visibility',
    },
};
</script>

<template>
    <Head title="SiGAP-PDP — Personal Data Breach Compliance Platform" />

    <div class="landing-shell">
        <!-- Sticky Edge-Aligned Architectural Header -->
        <header class="top-bar">
            <div class="frame bar-inner">
                <a href="#top" class="brand-mark">
                    <span class="monogram">SP</span>
                    <span class="wordmark">SiGAP-PDP</span>
                </a>

                <nav class="site-nav" aria-label="Primary sections">
                    <a href="#workflow" class="nav-link">Workflow</a>
                    <a href="#workbench" class="nav-link">Workspace</a>
                    <a href="#pricing" class="nav-link">Pricing</a>
                    <a href="#faq" class="nav-link">FAQ</a>
                </nav>

                <div class="bar-actions">
                    <Link :href="primaryHref" class="btn-solid">
                        <span>{{ user ? 'Open dashboard' : 'Sign in' }}</span>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="5" y1="12" x2="19" y2="12" />
                            <polyline points="12 5 19 12 12 19" />
                        </svg>
                    </Link>
                </div>
            </div>
        </header>

        <!-- Split Architectural Hero (Fits within 1280 x 800) -->
        <main id="top">
            <section class="section-band hero-band">
                <div class="frame hero-grid">
                    <div class="hero-copy">
                        <h1 class="hero-heading">
                            Breach reporting built for 72-hour mandates.
                        </h1>
                        <p class="hero-lead">
                            Mask personal data, extract forensic timelines, and ship statutory reports on time.
                        </p>
                        <div class="hero-cta">
                            <Link :href="primaryHref" class="btn-solid btn-lg">
                                <span>{{ user ? 'Go to workspace' : 'Sign in to workspace' }}</span>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <line x1="5" y1="12" x2="19" y2="12" />
                                    <polyline points="12 5 19 12 12 19" />
                                </svg>
                            </Link>
                            <a href="#pricing" class="btn-outline btn-lg">
                                Compare plans
                            </a>
                        </div>
                    </div>

                    <!-- Bespoke Isometric Compliance Stack SVG (Inspired by Architectural Stack Reference) -->
                    <div class="hero-diagram" aria-hidden="true">
                        <svg class="iso-svg" viewBox="0 0 560 430" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <!-- Isometric Blueprint Floor Grid -->
                            <g stroke="var(--sigap-hairline)" stroke-width="1">
                                <line x1="60" y1="310" x2="340" y2="150" />
                                <line x1="110" y1="340" x2="390" y2="180" />
                                <line x1="160" y1="370" x2="440" y2="210" />
                                <line x1="210" y1="400" x2="490" y2="240" />
                                <line x1="160" y1="160" x2="450" y2="328" />
                                <line x1="110" y1="190" x2="400" y2="358" />
                                <line x1="60" y1="220" x2="350" y2="388" />
                            </g>

                            <!-- Isometric Circuit Traces to Role Nodes -->
                            <path d="M275 305 L155 374" stroke="var(--sigap-crimson)" stroke-width="2" />
                            <path d="M315 328 L195 397" stroke="var(--sigap-blue)" stroke-width="2" />
                            <path d="M355 351 L235 420" stroke="var(--sigap-ink)" stroke-width="1.5" />

                            <!-- Role Pill Badges on Isometric Floor -->
                            <g transform="translate(72, 360)">
                                <rect x="0" y="0" width="94" height="26" rx="13" fill="var(--sigap-crimson-wash)" stroke="var(--sigap-crimson)" stroke-width="1.25" />
                                <text x="47" y="17" text-anchor="middle" fill="var(--sigap-crimson)" font-family="var(--sigap-font-mono)" font-size="10.5" font-weight="600">72h clock</text>
                            </g>
                            <g transform="translate(124, 388)">
                                <rect x="0" y="0" width="96" height="26" rx="13" fill="var(--sigap-blue-wash)" stroke="var(--sigap-blue)" stroke-width="1.25" />
                                <text x="48" y="17" text-anchor="middle" fill="var(--sigap-blue)" font-family="var(--sigap-font-mono)" font-size="10.5" font-weight="600">DPO sign-off</text>
                            </g>

                            <!-- Isometric Stack Block: Base Pedestal (Append-Only Audit Trail) -->
                            <g>
                                <polygon points="240,262 365,190 465,248 340,320" fill="var(--sigap-ink)" />
                                <polygon points="240,262 340,320 340,350 240,292" fill="var(--sigap-ink)" />
                                <polygon points="340,320 465,248 465,278 340,350" fill="var(--sigap-ink-body)" />
                                <text x="366" y="315" transform="skewY(-30)" fill="var(--sigap-surface)" font-family="var(--sigap-font-mono)" font-size="10.5" font-weight="600">audit_logs (immutable)</text>
                            </g>

                            <!-- Isometric Stack Block: Middle Core (Statutory 72h Engine & PDF Dossier) -->
                            <g>
                                <polygon points="240,182 365,110 465,168 340,240" fill="var(--sigap-blue)" />
                                <polygon points="240,182 340,240 340,308 240,250" fill="var(--sigap-ink)" stroke="var(--sigap-hairline-strong)" stroke-width="0.75" />
                                <polygon points="340,240 465,168 465,236 340,308" fill="var(--sigap-blue)" />
                                <text x="358" y="256" transform="skewY(-30)" fill="var(--sigap-surface)" font-family="var(--sigap-font-sans)" font-size="16" font-weight="800">SiGAP-PDP</text>
                                <text x="358" y="274" transform="skewY(-30)" fill="var(--sigap-blue-wash)" font-family="var(--sigap-font-mono)" font-size="10" font-weight="500">PDPA 26D · UU PDP 46</text>
                            </g>

                            <!-- Isometric Stack Block: Upper Layer (PII Sanitizer + Gemini AI Extraction) -->
                            <g>
                                <polygon points="240,136 365,64 465,122 340,194" fill="var(--sigap-surface)" stroke="var(--sigap-ink)" stroke-width="1.5" />
                                <polygon points="240,136 340,194 340,226 240,168" fill="var(--sigap-surface-tint)" stroke="var(--sigap-ink)" stroke-width="1.5" />
                                <polygon points="340,194 465,122 465,154 340,226" fill="var(--sigap-surface)" stroke="var(--sigap-ink)" stroke-width="1.5" />
                                <text x="356" y="198" transform="skewY(-30)" fill="var(--sigap-ink)" font-family="var(--sigap-font-mono)" font-size="10.5" font-weight="600">PII Mask + AI Timeline</text>
                            </g>

                            <!-- Top 3 Modular Cells (Logs, Assessment, A4 PDF) -->
                            <g stroke="var(--sigap-ink)" stroke-width="1.25">
                                <polygon points="256,126 294,104 326,122 288,144" fill="var(--sigap-blue-wash)" />
                                <polygon points="298,101 336,79 368,97 330,119" fill="var(--sigap-emerald-wash)" />
                                <polygon points="340,76 378,54 410,72 372,94" fill="var(--sigap-crimson-wash)" />
                            </g>
                        </svg>
                    </div>
                </div>
            </section>

            <!-- Continuous 4-Cell Statutory Workflow Strip -->
            <section id="workflow" class="section-band">
                <div class="frame">
                    <div class="section-head">
                        <h2 class="section-title">From raw server log to regulator filing in four gated steps.</h2>
                        <p class="section-sub">
                            Every stage separates automated speed from human legal accountability.
                        </p>
                    </div>

                    <div class="workflow-grid">
                        <article class="workflow-cell">
                            <div class="step-tag">Step 1</div>
                            <h3 class="cell-title">Ingest &amp; redact PII</h3>
                            <p class="cell-copy">
                                IT Staff or DPOs upload CSV, TXT, or LOG evidence up to 10 MB. Emails, phone numbers, and identity numbers are masked before any AI call.
                            </p>
                        </article>

                        <article class="workflow-cell">
                            <div class="step-tag">Step 2</div>
                            <h3 class="cell-title">Extract &amp; verify timeline</h3>
                            <p class="cell-copy">
                                AI extracts real anomaly timestamps into Pending Review milestones. The DPO verifies factual entries or rejects false positives.
                            </p>
                        </article>

                        <article class="workflow-cell">
                            <div class="step-tag">Step 3</div>
                            <h3 class="cell-title">Assess 72-hour mandate</h3>
                            <p class="cell-copy">
                                Deterministic 500-subject rules combine with harm scoring. DPO approval activates the 72-hour statutory countdown and automated alerts.
                            </p>
                        </article>

                        <article class="workflow-cell">
                            <div class="step-tag">Step 4</div>
                            <h3 class="cell-title">Finalize &amp; export PDF</h3>
                            <p class="cell-copy">
                                Generate regulator, data subject, and executive drafts with full revision history, export print-ready A4 PDFs, and record submission closure.
                            </p>
                        </article>
                    </div>
                </div>
            </section>

            <!-- Interactive Role Workbench Preview (Shows Real Product Anatomy) -->
            <section id="workbench" class="section-band">
                <div class="frame workbench-split">
                    <div class="workbench-controls">
                        <h2 class="section-title">Role-scoped access by design.</h2>
                        <p class="section-sub">
                            Switch roles to inspect what each stakeholder sees and controls inside an active breach investigation.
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

            <!-- Architectural Two-Column Pricing Table (SRS Bab 2.6) -->
            <section id="pricing" class="section-band">
                <div class="frame">
                    <div class="section-head">
                        <h2 class="section-title">Predictable workspace plans.</h2>
                        <p class="section-sub">
                            Start with full statutory PDPC reporting at zero cost, and expand capacity for 30 days whenever active incident volume grows.
                        </p>
                    </div>

                    <div class="pricing-grid">
                        <!-- Free Tier -->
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

                        <!-- Premium Tier -->
                        <div class="plan-column plan-featured">
                            <div class="plan-top">
                                <div class="plan-title-line">
                                    <h3 class="plan-name">{{ plans.premium.name }}</h3>
                                    <span class="plan-tag">30-day pass · Non-recurring</span>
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
                                    <span class="quota-num">{{ plans.premium.max_active_incidents }}</span>
                                    <span class="quota-caption">active incidents max</span>
                                </div>
                                <div class="quota-cell">
                                    <span class="quota-num">{{ plans.premium.max_active_users }}</span>
                                    <span class="quota-caption">active accounts max</span>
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
                                    <span>{{ user ? 'Manage plan in workspace' : 'Sign in to upgrade' }}</span>
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <line x1="5" y1="12" x2="19" y2="12" />
                                        <polyline points="12 5 19 12 12 19" />
                                    </svg>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- FAQ & Statutory Disclaimer Section (UC-27 & RF-37) -->
            <section id="faq" class="section-band">
                <div class="frame faq-split">
                    <div class="faq-intro">
                        <h2 class="section-title">Frequently asked questions.</h2>
                        <p class="section-sub">
                            Clear answers on AI boundaries, 72-hour statutory thresholds, PII masking, and plan quotas.
                        </p>
                        <div class="disclaimer-note">
                            <strong>Regulatory notice:</strong> SiGAP-PDP provides advisory automation aligned with PDPA Section 26D and Law No. 27 of 2022 (UU PDP). Outputs do not constitute formal legal advice; final legal determination rests with your appointed DPO.
                        </div>
                    </div>

                    <div class="faq-main">
                        <FaqCatalog />
                    </div>
                </div>
            </section>
        </main>

        <!-- Architectural Mast Footer -->
        <footer class="site-footer">
            <div class="frame footer-inner">
                <div class="footer-brand">
                    <div class="brand-mark">
                        <span class="monogram">SP</span>
                        <span class="wordmark">SiGAP-PDP</span>
                    </div>
                    <p class="footer-copy">
                        Personal Data Breach Notification &amp; Compliance Automation Platform · v1.0 · Muhammad Farel Alkayis (11241053)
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
/* Hallmark · v2.0.0 · shape: Architectural Blueprint · genre: modern-minimal · custom: laravel-grid-reference */
/* critique: 1px hairline blueprint frame, isometric vector stack, tabular numerals, zero nested cards or AI gradients */

.landing-shell {
    min-height: 100vh;
    background-color: var(--sigap-surface);
    color: var(--sigap-ink);
    font-family: var(--sigap-font-sans);
}

.frame {
    max-width: 1200px;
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
    padding: 14px 32px;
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
    gap: 28px;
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
    padding: 9px 16px;
    font-family: var(--sigap-font-sans);
    font-size: 13.5px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease, transform 0.15s ease;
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
    padding: 12px 22px;
    font-size: 14.5px;
}

.btn-block {
    width: 100%;
    box-sizing: border-box;
    padding: 11px 18px;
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

/* Hero (1280 x 800 fold-safe) */
.hero-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.95fr);
    align-items: center;
    gap: 32px;
    padding: 56px 40px;
}

.hero-copy {
    min-width: 0;
}

.hero-heading {
    margin: 0 0 18px 0;
    font-size: clamp(2.25rem, 4vw, 3.5rem);
    font-weight: 800;
    line-height: 1.08;
    letter-spacing: -0.035em;
    color: var(--sigap-ink);
    text-wrap: balance;
    overflow-wrap: break-word;
}

.hero-lead {
    margin: 0 0 28px 0;
    max-width: 48ch;
    font-size: 17px;
    line-height: 1.55;
    color: var(--sigap-ink-body);
}

.hero-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

.hero-diagram {
    min-width: 0;
    display: flex;
    justify-content: center;
}

.iso-svg {
    width: 100%;
    max-width: 520px;
    height: auto;
}

/* Section Headers */
.section-head {
    padding: 48px 40px 32px 40px;
}

.section-title {
    margin: 0 0 10px 0;
    font-size: clamp(1.5rem, 2.4vw, 2rem);
    font-weight: 800;
    letter-spacing: -0.025em;
    color: var(--sigap-ink);
    text-wrap: balance;
}

.section-sub {
    margin: 0;
    max-width: 62ch;
    font-size: 15.5px;
    line-height: 1.6;
    color: var(--sigap-ink-muted);
}

/* Workflow Strip */
.workflow-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    border-top: 1px solid var(--sigap-hairline);
}

.workflow-cell {
    padding: 28px 32px 36px 32px;
    border-right: 1px solid var(--sigap-hairline);
}

.workflow-cell:last-child {
    border-right: none;
}

.step-tag {
    display: inline-block;
    margin-bottom: 12px;
    padding: 3px 9px;
    border-radius: 4px;
    background-color: var(--sigap-surface-tint);
    color: var(--sigap-ink-body);
    font-size: 12px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}

.cell-title {
    margin: 0 0 8px 0;
    font-size: 16px;
    font-weight: 700;
    color: var(--sigap-ink);
}

.cell-copy {
    margin: 0;
    font-size: 14px;
    line-height: 1.6;
    color: var(--sigap-ink-body);
}

/* Workbench Split */
.workbench-split {
    display: grid;
    grid-template-columns: minmax(0, 0.95fr) minmax(0, 1.05fr);
    gap: 40px;
    padding: 52px 40px;
    align-items: center;
}

.role-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin: 24px 0 16px 0;
}

.role-tab {
    background-color: var(--sigap-surface);
    border: 1px solid var(--sigap-hairline-strong);
    color: var(--sigap-ink-body);
    border-radius: 6px;
    padding: 8px 14px;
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
    max-width: 56ch;
    font-size: 14.5px;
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
    padding: 12px 18px;
    background-color: var(--sigap-ink);
    color: var(--sigap-surface);
    font-size: 12.5px;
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
    padding: 18px;
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.specimen-label {
    font-size: 12px;
    font-weight: 600;
    color: var(--sigap-ink-muted);
    margin-bottom: 4px;
}

.specimen-pre {
    margin: 0;
    padding: 10px 12px;
    border-radius: 6px;
    background-color: var(--sigap-surface);
    border: 1px solid var(--sigap-hairline);
    font-family: var(--sigap-font-mono);
    font-size: 12px;
    line-height: 1.5;
    color: var(--sigap-ink);
    overflow-x: auto;
}

.specimen-value {
    font-size: 13.5px;
    line-height: 1.5;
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
    padding: 36px 40px 40px 40px;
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
    font-size: 20px;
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
    margin-top: 14px;
    display: flex;
    align-items: baseline;
    gap: 8px;
}

.plan-price {
    font-size: 34px;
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
    margin-top: 4px;
    font-size: 12.5px;
    font-weight: 600;
    color: var(--sigap-blue);
    font-variant-numeric: tabular-nums;
}

.plan-summary {
    margin: 12px 0 20px 0;
    font-size: 14px;
    line-height: 1.6;
    color: var(--sigap-ink-body);
}

.quota-strip {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    border-top: 1px solid var(--sigap-hairline);
    border-bottom: 1px solid var(--sigap-hairline);
    padding: 14px 0;
    margin-bottom: 20px;
    gap: 16px;
}

.quota-cell {
    display: flex;
    flex-direction: column;
}

.quota-num {
    font-family: var(--sigap-font-mono);
    font-size: 22px;
    font-weight: 700;
    color: var(--sigap-ink);
    font-variant-numeric: tabular-nums;
}

.quota-caption {
    font-size: 12.5px;
    color: var(--sigap-ink-muted);
}

.feature-list {
    list-style: none;
    margin: 0 0 28px 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 11px;
    flex: 1;
}

.feat-item {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    font-size: 14px;
    line-height: 1.5;
    color: var(--sigap-ink-body);
}

.feat-locked {
    color: var(--sigap-ink-muted);
}

.feat-icon {
    flex-shrink: 0;
    margin-top: 2px;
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
    grid-template-columns: minmax(0, 0.8fr) minmax(0, 1.2fr);
    gap: 48px;
    padding: 52px 40px;
    align-items: start;
}

.disclaimer-note {
    margin-top: 20px;
    padding: 14px 16px;
    border-radius: 6px;
    border: 1px solid var(--sigap-hairline);
    background-color: var(--sigap-surface-subtle);
    font-size: 13px;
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
    padding: 28px 40px;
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
    gap: 24px;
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
    .hero-grid,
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
    .hero-grid,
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
