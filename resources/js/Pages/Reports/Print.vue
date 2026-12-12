<script setup>
import { ref, computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import BrandLogo from '@/Components/Common/BrandLogo.vue';

const props = defineProps({
    incident: { type: Object, required: true },
    draft: { type: Object, required: true },
    htmlContent: { type: String, required: true },
    dpo: { type: Object, required: true },
    organization: { type: Object, default: null },
    printedAt: { type: String, required: true },
    appVersion: { type: String, default: '1.1.0' },
});

const paperSize = ref('A4'); // 'A4' | 'Letter' | 'F4'
const showLetterheadModal = ref(false);

const letterheadForm = useForm({
    name: props.organization?.name || 'Organization Name',
    address: props.organization?.address || '',
    phone: props.organization?.phone || '',
    website: props.organization?.website || '',
    dpo_title: props.organization?.dpo_title || 'Data Protection Officer',
    logo: null,
    remove_logo: false,
});

watch(
    () => props.organization,
    (org) => {
        if (!org) return;
        letterheadForm.name = org.name || '';
        letterheadForm.address = org.address || '';
        letterheadForm.phone = org.phone || '';
        letterheadForm.website = org.website || '';
        letterheadForm.dpo_title = org.dpo_title || 'Data Protection Officer';
        letterheadForm.logo = null;
        letterheadForm.remove_logo = false;
    }
);

const onLogoSelected = (e) => {
    const file = e.target.files?.[0] || null;
    letterheadForm.logo = file;
    if (file) letterheadForm.remove_logo = false;
};

const saveLetterhead = () => {
    letterheadForm.post(route('organization.letterhead.update'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            showLetterheadModal.value = false;
        },
    });
};

const triggerPrint = () => {
    window.print();
};

const reportMeta = computed(() => {
    switch (props.draft.type) {
        case 'PDPC':
            return {
                title: 'Statutory Personal Data Breach Notification',
                addressee: 'Personal Data Protection Commission (PDPC) / Supervisory Authority',
                subject: `Formal Notification of Personal Data Breach — Incident ${props.incident.code}`,
                classification: 'STRICTLY CONFIDENTIAL — REGULATORY SUBMISSION',
            };
        case 'INDIVIDUAL':
            return {
                title: 'Data Security Incident Notification to Affected Individuals',
                addressee: 'Affected Data Subjects / Customers',
                subject: `Important Notice of Data Security Incident — Reference ${props.incident.code}`,
                classification: 'CONFIDENTIAL — INDIVIDUAL NOTICE',
            };
        case 'EXECUTIVE':
            return {
                title: 'Executive Compliance & Risk Briefing',
                addressee: 'Board of Directors & Executive Leadership',
                subject: `Executive Breach Impact Briefing — Incident ${props.incident.code}`,
                classification: 'CONFIDENTIAL — INTERNAL GOVERNANCE',
            };
        default:
            return {
                title: 'Official Personal Data Breach Report',
                addressee: 'Authorized Compliance Recipients',
                subject: `Personal Data Breach Report — ${props.incident.code}`,
                classification: 'STRICTLY CONFIDENTIAL',
            };
    }
});

const paperDimensions = computed(() => {
    switch (paperSize.value) {
        case 'Letter':
            return { width: '215.9mm', minHeight: '279.4mm', cssSize: 'letter' };
        case 'F4':
            return { width: '215mm', minHeight: '330mm', cssSize: '215mm 330mm' };
        default:
            return { width: '210mm', minHeight: '297mm', cssSize: 'A4' };
    }
});

const dynamicPageStyle = computed(() => `@page { size: ${paperDimensions.value.cssSize}; margin: 18mm 20mm; }`);

const orgName = computed(() => props.organization?.name || 'Data Controller Organization');
const orgAddress = computed(() => props.organization?.address || 'Office of the Data Protection Officer');
const orgContactLine = computed(() => {
    const parts = [];
    if (props.organization?.phone) parts.push(`Tel: ${props.organization.phone}`);
    if (props.dpo?.email) parts.push(`Email: ${props.dpo.email}`);
    if (props.organization?.website) parts.push(props.organization.website);
    return parts.join('  |  ');
});

const affectedIndividualsDisplay = computed(() => {
    const count = props.incident.confirmed_affected ?? props.incident.estimated_affected ?? 0;
    return `${Number(count).toLocaleString('en-US')} individual(s)`;
});

const notifiabilityDisplay = computed(() => {
    const status = props.incident.latest_assessment?.notifiable_status || props.incident.status;
    return status === 'NOTIFIABLE' || props.incident.status === 'COMPLETED'
        ? 'Mandatory Statutory Notification (72-Hour Mandate)'
        : 'Internal Containment Record';
});

const harmDisplay = computed(() => {
    const a = props.incident.latest_assessment;
    if (!a) return 'Under Assessment';
    const score = a.harm_score !== null && a.harm_score !== undefined ? Number(a.harm_score).toFixed(2) : '0.00';
    return `${a.harm_category || 'LOW'} RISK (Score: ${score})`;
});

const formattedDiscoveryDate = computed(() => {
    if (!props.incident.discovered_at) return '-';
    return new Date(props.incident.discovered_at).toLocaleString('en-US', {
        year: 'numeric',
        month: 'long',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    });
});

const dateOnly = computed(() => props.printedAt.split(',')[0]);
</script>

<template>
    <Head :title="`${incident.code} — ${reportMeta.title}`" />

    <component :is="'style'">{{ dynamicPageStyle }}</component>

    <div class="print-workspace">
        <!-- Interactive Print & Customization Toolbar (Hidden when printing) -->
        <header class="action-bar no-print">
            <div class="action-left">
                <Link :href="route('incidents.show', incident.id)" class="btn-back">
                    Back to Incident
                </Link>
                <div class="doc-meta-badge">
                    <span class="badge-code">{{ incident.code }}</span>
                    <span :class="['badge-status', draft.status === 'FINAL' ? 'status-final' : 'status-draft']">
                        {{ draft.status === 'FINAL' ? 'FINAL APPROVED' : 'DRAFT REVISION' }}
                    </span>
                    <span class="badge-rev">Rev #{{ draft.versions?.[0]?.version_no || 1 }}</span>
                </div>
            </div>

            <div class="action-right">
                <div class="paper-picker" role="group" aria-label="Paper size">
                    <button
                        v-for="size in ['A4', 'Letter', 'F4']"
                        :key="size"
                        type="button"
                        :class="['paper-btn', { active: paperSize === size }]"
                        @click="paperSize = size"
                    >
                        {{ size }}
                    </button>
                </div>

                <button
                    type="button"
                    class="btn-letterhead"
                    @click="showLetterheadModal = true"
                >
                    Customize Letterhead
                </button>

                <button type="button" class="btn-print" @click="triggerPrint">
                    Print / Save PDF
                </button>
            </div>
        </header>

        <!-- Formal Corporate Document Sheet -->
        <main
            class="page-sheet"
            :style="{ width: paperDimensions.width, minHeight: paperDimensions.minHeight }"
        >
            <!-- 1. Official Corporate Letterhead -->
            <header class="corporate-letterhead">
                <div class="letterhead-left">
                    <img
                        v-if="organization?.logo_url"
                        :src="organization.logo_url"
                        :alt="`${orgName} logo`"
                        class="org-logo-img"
                    />
                    <BrandLogo v-else :size="44" />
                    <div class="org-identity">
                        <div class="org-name">{{ orgName }}</div>
                        <div class="org-address">{{ orgAddress }}</div>
                        <div v-if="orgContactLine" class="org-contact">{{ orgContactLine }}</div>
                    </div>
                </div>
                <div class="letterhead-right">
                    <div class="doc-classification">{{ reportMeta.classification }}</div>
                    <div class="doc-ref-code">REF: {{ incident.code }}/R{{ draft.versions?.[0]?.version_no || 1 }}/{{ new Date().getFullYear() }}</div>
                </div>
            </header>

            <div class="letterhead-rule"></div>

            <!-- 2. Formal Correspondence Header Block -->
            <section class="correspondence-block">
                <div class="corr-row">
                    <span class="corr-label">Date of Issue</span>
                    <span class="corr-value">{{ printedAt }}</span>
                </div>
                <div class="corr-row">
                    <span class="corr-label">To</span>
                    <span class="corr-value"><strong>{{ reportMeta.addressee }}</strong></span>
                </div>
                <div class="corr-row">
                    <span class="corr-label">From</span>
                    <span class="corr-value">{{ dpo.name }}, {{ organization?.dpo_title || 'Data Protection Officer' }} — {{ orgName }}</span>
                </div>
                <div class="corr-row">
                    <span class="corr-label">Subject</span>
                    <span class="corr-value"><strong>{{ reportMeta.subject }}</strong></span>
                </div>
                <div class="corr-row">
                    <span class="corr-label">Document Status</span>
                    <span class="corr-value">
                        <span :class="draft.status === 'FINAL' ? 'status-text-final' : 'status-text-draft'">
                            {{ draft.status === 'FINAL' ? 'FINAL — APPROVED FOR SUBMISSION' : 'PRELIMINARY DRAFT — FOR INTERNAL REVIEW' }}
                        </span>
                    </span>
                </div>
            </section>

            <!-- 3. Structured Statutory Summary Table -->
            <section class="summary-section">
                <h2 class="section-caption">Incident Compliance Summary</h2>
                <table class="summary-table">
                    <tbody>
                        <tr>
                            <th>Incident Reference</th>
                            <td class="mono">{{ incident.code }}</td>
                            <th>Discovery Timestamp</th>
                            <td>{{ formattedDiscoveryDate }}</td>
                        </tr>
                        <tr>
                            <th>Affected System</th>
                            <td>{{ incident.affected_system || '-' }}</td>
                            <th>Affected Individuals</th>
                            <td><strong>{{ affectedIndividualsDisplay }}</strong></td>
                        </tr>
                        <tr>
                            <th>Statutory Threshold</th>
                            <td>{{ notifiabilityDisplay }}</td>
                            <th>Assessed Harm Level</th>
                            <td><strong>{{ harmDisplay }}</strong></td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <!-- 4. Formal Report Body (Parsed Markdown) -->
            <article class="report-body" v-html="htmlContent"></article>

            <!-- 5. Formal DPO Attestation & Sign-Off Block -->
            <footer class="signoff-section">
                <div class="signoff-col">
                    <p class="signoff-closing">Respectfully submitted,</p>
                    <div class="signature-space"></div>
                    <div class="signoff-name">{{ dpo.name }}</div>
                    <div class="signoff-title">{{ organization?.dpo_title || 'Data Protection Officer' }}</div>
                    <div class="signoff-org">{{ orgName }}</div>
                    <div class="signoff-contact">{{ dpo.email }}</div>
                    <div class="signoff-date">Issued on {{ dateOnly }}</div>
                </div>

                <div class="verification-box">
                    <div class="verif-header">DOCUMENT INTEGRITY RECORD</div>
                    <div class="verif-line"><strong>Status:</strong> {{ draft.status === 'FINAL' ? 'FINALIZED & LOCKED' : 'WORKING DRAFT' }}</div>
                    <div class="verif-line"><strong>Revision:</strong> #{{ draft.versions?.[0]?.version_no || 1 }}</div>
                    <div class="verif-line"><strong>Reference:</strong> {{ incident.code }}</div>
                    <div class="verif-line"><strong>Generated By:</strong> SiGAP-PDP v{{ appVersion }}</div>
                </div>
            </footer>

            <div class="legal-footer">
                This document is prepared for statutory personal data breach compliance under applicable data protection legislation (including PDPA Section 26D and equivalent 72-hour notification mandates). Unauthorized reproduction or disclosure is prohibited.
            </div>
        </main>

        <!-- Customize Organization Letterhead Modal -->
        <div
            v-if="showLetterheadModal"
            class="modal-backdrop no-print"
            role="dialog"
            aria-modal="true"
            aria-label="Customize Organization Letterhead"
            @click.self="showLetterheadModal = false"
        >
            <div class="modal-box">
                <h2 class="modal-title">Customize Organization Letterhead</h2>
                <p class="modal-desc">
                    Update your company branding, contact details, and logo. Changes immediately apply to all official reports generated in your workspace.
                </p>

                <form @submit.prevent="saveLetterhead">
                    <div class="form-group">
                        <label>Organization / Company Name</label>
                        <input v-model="letterheadForm.name" type="text" required placeholder="e.g. Acme Financial Pte. Ltd." />
                        <div v-if="letterheadForm.errors.name" class="field-error">{{ letterheadForm.errors.name }}</div>
                    </div>

                    <div class="form-group">
                        <label>Official Corporate Address</label>
                        <textarea v-model="letterheadForm.address" rows="2" placeholder="e.g. 10 Marina Boulevard, #14-01, Singapore 018983"></textarea>
                    </div>

                    <div class="form-row-two">
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input v-model="letterheadForm.phone" type="text" placeholder="e.g. +65 6123 4567" />
                        </div>
                        <div class="form-group">
                            <label>Website</label>
                            <input v-model="letterheadForm.website" type="text" placeholder="e.g. https://acme.com" />
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Signatory Title (DPO)</label>
                        <input v-model="letterheadForm.dpo_title" type="text" placeholder="e.g. Data Protection Officer" />
                    </div>

                    <div class="form-group">
                        <label>Company Logo (.png, .jpg, .svg — Max 2MB)</label>
                        <input
                            type="file"
                            accept=".png,.jpg,.jpeg,.svg,.webp"
                            class="file-input"
                            @change="onLogoSelected"
                        />
                        <label v-if="organization?.logo_url" class="remove-logo-check">
                            <input v-model="letterheadForm.remove_logo" type="checkbox" />
                            <span>Remove current custom logo (revert to default emblem)</span>
                        </label>
                        <div v-if="letterheadForm.errors.logo" class="field-error">{{ letterheadForm.errors.logo }}</div>
                    </div>

                    <div class="modal-actions">
                        <button type="button" class="btn-cancel" @click="showLetterheadModal = false">Cancel</button>
                        <button type="submit" class="btn-save" :disabled="letterheadForm.processing">
                            {{ letterheadForm.processing ? 'Saving...' : 'Save Letterhead' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<style scoped>
.print-workspace {
    min-height: 100vh;
    background: #E2E8F0;
    padding-bottom: 56px;
    font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    color: #0F172A;
}

/* Toolbar */
.action-bar {
    position: sticky;
    top: 0;
    z-index: 40;
    background: #0F172A;
    color: #FFFFFF;
    padding: 12px 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.18);
}

.action-left,
.action-right {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.btn-back {
    color: #CBD5E1;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    padding: 7px 12px;
    border-radius: 6px;
    border: 1px solid #334155;
    transition: all 0.15s ease;
}

.btn-back:hover {
    color: #FFFFFF;
    border-color: #64748B;
    background: #1E293B;
}

.doc-meta-badge {
    display: flex;
    align-items: center;
    gap: 8px;
}

.badge-code {
    font-family: 'JetBrains Mono', monospace;
    font-size: 12px;
    font-weight: 700;
    background: #1E293B;
    color: #F8FAFC;
    padding: 4px 8px;
    border-radius: 4px;
}

.badge-status {
    font-size: 11px;
    font-weight: 700;
    padding: 4px 9px;
    border-radius: 4px;
    letter-spacing: 0.04em;
}

.status-final {
    background: #065F46;
    color: #ECFDF5;
}

.status-draft {
    background: #92400E;
    color: #FEF3C7;
}

.badge-rev {
    font-size: 11.5px;
    color: #94A3B8;
    font-weight: 600;
}

.paper-picker {
    display: inline-flex;
    background: #1E293B;
    border: 1px solid #334155;
    border-radius: 6px;
    padding: 2px;
}

.paper-btn {
    background: transparent;
    border: none;
    color: #94A3B8;
    font-size: 12px;
    font-weight: 700;
    padding: 5px 10px;
    border-radius: 4px;
    cursor: pointer;
}

.paper-btn.active {
    background: #FFFFFF;
    color: #0F172A;
}

.btn-letterhead {
    background: #1E293B;
    color: #F8FAFC;
    border: 1px solid #475569;
    padding: 7px 14px;
    border-radius: 6px;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
}

.btn-letterhead:hover {
    background: #334155;
}

.btn-print {
    background: #2563EB;
    color: #FFFFFF;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}

.btn-print:hover {
    background: #1D4ED8;
}

/* Paper Sheet */
.page-sheet {
    margin: 28px auto 0 auto;
    background: #FFFFFF;
    box-sizing: border-box;
    padding: 20mm 20mm 18mm 20mm;
    box-shadow: 0 12px 32px rgba(15, 23, 42, 0.14);
    border: 1px solid #CBD5E1;
}

/* 1. Corporate Letterhead */
.corporate-letterhead {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
}

.letterhead-left {
    display: flex;
    align-items: flex-start;
    gap: 14px;
}

.org-logo-img {
    max-width: 56px;
    max-height: 56px;
    object-fit: contain;
    flex-shrink: 0;
}

.org-name {
    font-size: 17px;
    font-weight: 800;
    color: #0F172A;
    letter-spacing: -0.02em;
    line-height: 1.25;
}

.org-address {
    font-size: 11px;
    color: #475569;
    margin-top: 3px;
    line-height: 1.45;
    max-width: 340px;
}

.org-contact {
    font-size: 10.5px;
    color: #64748B;
    margin-top: 3px;
}

.letterhead-right {
    text-align: right;
    flex-shrink: 0;
}

.doc-classification {
    font-size: 9.5px;
    font-weight: 800;
    letter-spacing: 0.08em;
    color: #991B1B;
    text-transform: uppercase;
}

.doc-ref-code {
    font-family: 'JetBrains Mono', monospace;
    font-size: 11px;
    font-weight: 600;
    color: #334155;
    margin-top: 4px;
}

.letterhead-rule {
    margin: 16px 0 18px 0;
    border-top: 2px solid #0F172A;
    border-bottom: 1px solid #CBD5E1;
    height: 2px;
}

/* 2. Correspondence Header */
.correspondence-block {
    margin-bottom: 20px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    font-size: 12px;
}

.corr-row {
    display: grid;
    grid-template-columns: 125px 1fr;
    gap: 10px;
    line-height: 1.45;
}

.corr-label {
    color: #64748B;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 10.5px;
    letter-spacing: 0.04em;
    padding-top: 1px;
}

.corr-value {
    color: #0F172A;
}

.status-text-final {
    color: #047857;
    font-weight: 700;
    font-size: 11px;
    letter-spacing: 0.03em;
}

.status-text-draft {
    color: #B45309;
    font-weight: 700;
    font-size: 11px;
    letter-spacing: 0.03em;
}

/* 3. Summary Table */
.summary-section {
    margin-bottom: 22px;
}

.section-caption {
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #334155;
    margin: 0 0 8px 0;
}

.summary-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 11.5px;
    border: 1px solid #CBD5E1;
}

.summary-table th {
    background: #F8FAFC;
    color: #475569;
    font-weight: 700;
    text-align: left;
    padding: 7px 10px;
    border: 1px solid #E2E8F0;
    width: 18%;
}

.summary-table td {
    color: #0F172A;
    padding: 7px 10px;
    border: 1px solid #E2E8F0;
    width: 32%;
}

.mono {
    font-family: 'JetBrains Mono', monospace;
}

/* 4. Report Body Typography */
.report-body {
    font-family: Georgia, 'Times New Roman', serif;
    font-size: 12.5px;
    line-height: 1.7;
    color: #1E293B;
}

.report-body :deep(h1) {
    font-family: 'Plus Jakarta Sans', -apple-system, sans-serif;
    font-size: 16px;
    font-weight: 800;
    color: #0F172A;
    margin: 20px 0 10px 0;
    padding-bottom: 6px;
    border-bottom: 1px solid #E2E8F0;
    page-break-after: avoid;
}

.report-body :deep(h2) {
    font-family: 'Plus Jakarta Sans', -apple-system, sans-serif;
    font-size: 13.5px;
    font-weight: 700;
    color: #0F172A;
    margin: 18px 0 8px 0;
    page-break-after: avoid;
}

.report-body :deep(h3) {
    font-family: 'Plus Jakarta Sans', -apple-system, sans-serif;
    font-size: 12.5px;
    font-weight: 700;
    color: #334155;
    margin: 14px 0 6px 0;
    page-break-after: avoid;
}

.report-body :deep(p) {
    margin: 0 0 10px 0;
    text-align: justify;
}

.report-body :deep(ul),
.report-body :deep(ol) {
    margin: 0 0 12px 0;
    padding-left: 22px;
}

.report-body :deep(li) {
    margin-bottom: 4px;
}

.report-body :deep(table) {
    width: 100%;
    border-collapse: collapse;
    margin: 12px 0 16px 0;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 11px;
}

.report-body :deep(th),
.report-body :deep(td) {
    border: 1px solid #CBD5E1;
    padding: 6px 8px;
    text-align: left;
}

.report-body :deep(th) {
    background: #F8FAFC;
    font-weight: 700;
}

/* 5. Sign-Off Block */
.signoff-section {
    margin-top: 32px;
    padding-top: 20px;
    border-top: 1px solid #CBD5E1;
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 24px;
    page-break-inside: avoid;
}

.signoff-closing {
    margin: 0 0 10px 0;
    font-size: 12px;
    color: #334155;
}

.signature-space {
    height: 48px;
    border-bottom: 1px solid #94A3B8;
    width: 220px;
    margin-bottom: 8px;
}

.signoff-name {
    font-size: 13px;
    font-weight: 800;
    color: #0F172A;
}

.signoff-title {
    font-size: 11.5px;
    font-weight: 600;
    color: #334155;
}

.signoff-org {
    font-size: 11.5px;
    color: #475569;
}

.signoff-contact,
.signoff-date {
    font-size: 10.5px;
    color: #64748B;
    margin-top: 2px;
}

.verification-box {
    border: 1px solid #CBD5E1;
    background: #F8FAFC;
    border-radius: 6px;
    padding: 12px 14px;
    min-width: 220px;
    font-size: 10.5px;
    line-height: 1.6;
    color: #334155;
}

.verif-header {
    font-size: 9.5px;
    font-weight: 800;
    letter-spacing: 0.08em;
    color: #0F172A;
    border-bottom: 1px solid #E2E8F0;
    padding-bottom: 5px;
    margin-bottom: 6px;
}

.legal-footer {
    margin-top: 24px;
    padding-top: 10px;
    border-top: 1px solid #E2E8F0;
    font-size: 9.5px;
    line-height: 1.5;
    color: #64748B;
    text-align: center;
}

/* Letterhead Modal */
.modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.5);
    backdrop-filter: blur(2px);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 200;
    padding: 16px;
}

.modal-box {
    background: #FFFFFF;
    border-radius: 10px;
    padding: 24px;
    width: 100%;
    max-width: 480px;
    box-shadow: 0 20px 40px rgba(15, 23, 42, 0.22);
}

.modal-title {
    margin: 0 0 6px 0;
    font-size: 17px;
    font-weight: 800;
    color: #0F172A;
}

.modal-desc {
    margin: 0 0 18px 0;
    font-size: 12.5px;
    color: #64748B;
    line-height: 1.5;
}

.form-group {
    margin-bottom: 13px;
}

.form-group label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    color: #334155;
    margin-bottom: 5px;
}

.form-group input[type='text'],
.form-group textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 8px 11px;
    border: 1px solid #CBD5E1;
    border-radius: 6px;
    font-size: 13px;
    font-family: inherit;
}

.form-row-two {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
}

.file-input {
    width: 100%;
    font-size: 12px;
}

.file-input::file-selector-button {
    background: #0F172A;
    color: #FFFFFF;
    border: none;
    border-radius: 5px;
    padding: 6px 12px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    margin-right: 10px;
}

.remove-logo-check {
    display: flex !important;
    align-items: center;
    gap: 8px;
    margin-top: 8px;
    font-weight: 500 !important;
    color: #DC2626 !important;
    cursor: pointer;
}

.field-error {
    color: #DC2626;
    font-size: 11px;
    margin-top: 4px;
}

.modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 18px;
}

.btn-cancel {
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    color: #334155;
    padding: 8px 14px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.btn-save {
    background: #0F172A;
    border: none;
    color: #FFFFFF;
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}

/* Print Media Rules */
@media print {
    .no-print {
        display: none !important;
    }

    .print-workspace {
        background: #FFFFFF;
        padding: 0;
    }

    .page-sheet {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        min-height: auto !important;
        box-shadow: none !important;
        border: none !important;
    }

    * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}
</style>
