<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FaqCatalog from '@/Components/Common/FaqCatalog.vue';

defineProps({
    plans: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <AppLayout title="Compliance Guide & FAQ">
        <header class="page-head">
            <h1 class="page-title">Compliance Guide, AI Boundaries &amp; FAQ</h1>
            <p class="page-lead">
                Operational reference on statutory 72-hour breach reporting, advisory AI boundaries, PII masking, and workspace quotas (UC-27 / RF-37).
            </p>
        </header>

        <section class="faq-surface">
            <FaqCatalog />
        </section>

        <section class="legal-panel" aria-label="Regulatory disclaimer and system metadata">
            <div class="legal-col">
                <h2 class="panel-heading">Statutory &amp; Legal Disclaimer</h2>
                <p class="panel-copy">
                    SiGAP-PDP assists organizations in structuring breach assessments and notification drafts aligned with PDPA Section 26D (Personal Data Breach Notification Regulations 2021) and Law No. 27 of 2022 (UU PDP). AI-extracted milestones and generated drafts are decision-support aids and do not constitute formal legal advice.
                </p>
            </div>
            <div class="meta-col">
                <h2 class="panel-heading">System Information</h2>
                <dl class="meta-list">
                    <div class="meta-row">
                        <dt>Platform version</dt>
                        <dd>SiGAP-PDP v1.0</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Plan tiers</dt>
                        <dd>{{ plans.free.price_display }} / {{ plans.premium.price_display }} (30d)</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Author</dt>
                        <dd>Muhammad Farel Alkayis (11241053)</dd>
                    </div>
                </dl>
            </div>
        </section>
    </AppLayout>
</template>

<style scoped>
/* Hallmark · v2.0.0 · surface: Faq/Index (Read mode) */
/* critique: structured reference sheet without nested card borders */
.page-head {
    margin-bottom: 28px;
}

.page-title {
    margin: 0 0 8px 0;
    font-size: 24px;
    font-weight: 800;
    letter-spacing: -0.02em;
    color: var(--sigap-ink);
}

.page-lead {
    margin: 0;
    max-width: 72ch;
    font-size: 14.5px;
    line-height: 1.6;
    color: var(--sigap-ink-muted);
}

.faq-surface {
    background-color: var(--sigap-surface);
    border: 1px solid var(--sigap-hairline);
    border-radius: 8px;
    padding: 28px 32px;
    margin-bottom: 24px;
}

.legal-panel {
    display: grid;
    grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr);
    gap: 32px;
    background-color: var(--sigap-surface);
    border: 1px solid var(--sigap-hairline);
    border-radius: 8px;
    padding: 24px 32px;
}

.panel-heading {
    margin: 0 0 10px 0;
    font-size: 15px;
    font-weight: 700;
    color: var(--sigap-ink);
}

.panel-copy {
    margin: 0;
    max-width: 68ch;
    font-size: 13.5px;
    line-height: 1.65;
    color: var(--sigap-ink-body);
}

.meta-list {
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.meta-row {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding-bottom: 8px;
    border-bottom: 1px solid var(--sigap-surface-tint);
    font-size: 13px;
}

.meta-row dt {
    color: var(--sigap-ink-muted);
    font-weight: 500;
}

.meta-row dd {
    margin: 0;
    font-family: var(--sigap-font-mono);
    font-size: 12px;
    font-weight: 600;
    color: var(--sigap-ink);
    font-variant-numeric: tabular-nums;
}

@media (max-width: 768px) {
    .faq-surface,
    .legal-panel {
        padding: 20px;
    }

    .legal-panel {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
