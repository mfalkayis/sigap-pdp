<script setup>
import { ref, computed, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import ConfirmModal from '@/Components/Common/ConfirmModal.vue';

const props = defineProps({
    incident: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const isDpo = computed(() => user.value?.is_dpo);
const isManagement = computed(() => user.value?.is_management);
const isPremium = computed(() => Boolean(page.props.subscription?.is_premium));

// Tab Pemilihan Laporan: 'PDPC' | 'INDIVIDUAL' | 'EXECUTIVE'
const activeTab = ref('PDPC');
const showVersions = ref(false);
const isEditing = ref(false);

// Draf aktif berdasarkan tab
const currentDraft = computed(() => {
    return (props.incident.report_drafts || []).find((d) => d.type === activeTab.value) || null;
});

// Pengecekan Prasyarat Regulasi
const isNotifiable = computed(() => {
    return props.incident.status === 'NOTIFIABLE' || props.incident.status === 'COMPLETED';
});

const hasSignificantHarm = computed(() => {
    const assessment = props.incident.latest_assessment;
    return assessment?.final_significant_harm === true || assessment?.harm_category === 'HIGH';
});

const hasTimeline = computed(() => {
    return (props.incident.timeline_entries || []).length > 0;
});

// Validasi Kelayakan Pembuatan Draf per Tab
const tabEligibility = computed(() => {
    return {
        PDPC: {
            eligible: isNotifiable.value,
            reason: 'Incident must be formally assessed and approved as Notifiable (72h Deadline) by the DPO.',
        },
        INDIVIDUAL: {
            eligible: isNotifiable.value && hasSignificantHarm.value,
            reason: 'Individual notification is only mandatory when the breach poses Significant Harm to data subjects.',
        },
        EXECUTIVE: {
            eligible: props.incident.status !== 'LOGGED_NO_PERSONAL_DATA' && hasTimeline.value,
            reason: 'Executive summary requires at least one timeline entry and personal data involvement.',
        },
    };
});

// Form 1: Generate / Regenerate Draf
const generateForm = useForm({
    type: 'PDPC',
    generator_type: 'TEMPLATE',
});

// Custom Confirm Modal State
const confirmState = ref({
    show: false,
    title: '',
    message: '',
    confirmLabel: 'Confirm',
    variant: 'primary',
    onConfirm: null,
});

const openConfirm = ({ title, message, confirmLabel = 'Confirm', variant = 'primary', onConfirm }) => {
    confirmState.value = { show: true, title, message, confirmLabel, variant, onConfirm };
};

const handleConfirmAction = () => {
    const fn = confirmState.value.onConfirm;
    confirmState.value.show = false;
    if (fn) fn();
};

const triggerGenerate = (type, generatorType = 'TEMPLATE') => {
    openConfirm({
        title: `Generate ${type} Draft`,
        message: `Generate a formal ${type} draft from the current forensic timeline and compliance assessment?`,
        confirmLabel: 'Generate Draft',
        variant: 'primary',
        onConfirm: () => {
            generateForm.type = type;
            generateForm.generator_type = generatorType;
            generateForm.post(route('incidents.reports.generate', props.incident.id), {
                preserveScroll: true,
                onSuccess: () => {
                    isEditing.value = false;
                },
            });
        },
    });
};

// Form 2: Update Draf Konten
const updateForm = useForm({
    content: '',
});

// Sinkronkan form edit saat draf atau tab berubah
watch(
    currentDraft,
    (draft) => {
        if (draft) {
            updateForm.content = draft.content;
        } else {
            updateForm.content = '';
        }
        isEditing.value = false;
    },
    { immediate: true }
);

const saveDraftUpdate = () => {
    if (!currentDraft.value) return;
    updateForm.put(
        route('incidents.reports.update', {
            id: props.incident.id,
            draftId: currentDraft.value.id,
        }),
        {
            preserveScroll: true,
            onSuccess: () => {
                isEditing.value = false;
            },
        }
    );
};

// Form 3: Finalize Draf
const finalizeForm = useForm({});
const triggerFinalize = () => {
    if (!currentDraft.value) return;
    openConfirm({
        title: 'Finalize & Lock Report',
        message: 'Are you sure you want to finalize and lock this report for official submission and distribution?',
        confirmLabel: 'Finalize & Lock',
        variant: 'primary',
        onConfirm: () => {
            finalizeForm.post(
                route('incidents.reports.finalize', {
                    id: props.incident.id,
                    draftId: currentDraft.value.id,
                }),
                { preserveScroll: true }
            );
        },
    });
};

// Form 4: Record Submission & Close Incident
const showSubmissionModal = ref(false);
const submissionForm = useForm({
    submitted_at: new Date().toISOString().slice(0, 16),
    reference_no: '',
});

const submitCloseIncident = () => {
    submissionForm.post(route('incidents.submissions.store', props.incident.id), {
        preserveScroll: true,
        onSuccess: () => {
            showSubmissionModal.value = false;
        },
    });
};

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};
</script>

<template>
    <div class="report-card">
        <!-- Card Header -->
        <div class="card-header">
            <div class="header-title">
                <div>
                    <h3 class="title-text">Compliance Reports & Notifications</h3>
                    <p class="subtitle-text">Statutory reporting drafts, individual notices, and executive summaries</p>
                </div>
            </div>

            <!-- Status Penutupan / Completed Badge -->
            <div v-if="incident.status === 'COMPLETED'" class="badge-completed">
                Incident Closed & Submitted
            </div>
        </div>

        <!-- 3-Tab Document Navigation -->
        <div class="tabs-nav">
            <button
                type="button"
                :class="['tab-btn', { active: activeTab === 'PDPC' }]"
                @click="activeTab = 'PDPC'"
            >
                Regulator Report (PDPC)
                <span v-if="(incident.report_drafts || []).some(d => d.type === 'PDPC')" class="dot-indicator"></span>
            </button>
            <button
                type="button"
                :class="['tab-btn', { active: activeTab === 'INDIVIDUAL' }]"
                @click="activeTab = 'INDIVIDUAL'"
            >
                Individual Notice
                <span v-if="(incident.report_drafts || []).some(d => d.type === 'INDIVIDUAL')" class="dot-indicator"></span>
            </button>
            <button
                type="button"
                :class="['tab-btn', { active: activeTab === 'EXECUTIVE' }]"
                @click="activeTab = 'EXECUTIVE'"
            >
                Executive Summary
                <span v-if="(incident.report_drafts || []).some(d => d.type === 'EXECUTIVE')" class="dot-indicator"></span>
            </button>
        </div>

        <!-- Tab Body -->
        <div class="tab-body">
            <!-- 1. Kondisi: Draf Belum Dibuat -->
            <div v-if="!currentDraft" class="empty-draft-box">
                <h4 class="empty-title">No {{ activeTab }} Draft Generated Yet</h4>

                <!-- Jika Memenuhi Syarat Regulasi -->
                <div v-if="tabEligibility[activeTab].eligible">
                    <p class="empty-desc">
                        All statutory prerequisites have been satisfied. You can generate a comprehensive draft based on current forensic timeline and assessment findings.
                    </p>
                    <div v-if="isDpo" class="empty-actions">
                        <button
                            type="button"
                            class="btn-primary"
                            :disabled="generateForm.processing"
                            @click="triggerGenerate(activeTab, 'TEMPLATE')"
                        >
                            {{ generateForm.processing ? 'Compiling Report...' : `Generate ${activeTab} Template` }}
                        </button>
                        <button
                            v-if="activeTab === 'PDPC' || isPremium"
                            type="button"
                            class="btn-secondary"
                            :disabled="generateForm.processing"
                            @click="triggerGenerate(activeTab, 'AI')"
                        >
                            Generate with AI
                        </button>
                        <Link
                            v-else
                            :href="route('billing.index')"
                            class="btn-secondary"
                        >
                            Upgrade to Premium (AI Draft)
                        </Link>
                    </div>
                    <p v-else class="role-notice">
                        {{ !isPremium && activeTab !== 'PDPC' ? 'Ask your DPO to upgrade the plan.' : 'Only Data Protection Officers (DPO) can generate compliance drafts.' }}
                    </p>
                </div>

                <!-- Jika Tidak Memenuhi Syarat Regulasi -->
                <div v-else class="ineligible-box">
                    <div class="ineligible-warning">Statutory Prerequisite Required</div>
                    <p class="ineligible-text">{{ tabEligibility[activeTab].reason }}</p>
                </div>
            </div>

            <!-- 2. Kondisi: Draf Sudah Ada -->
            <div v-else class="draft-viewer">
                <!-- Meta Baris Atas -->
                <div class="draft-meta-bar">
                    <div class="meta-left">
                        <span :class="['status-badge', currentDraft.status.toLowerCase()]">
                            {{ currentDraft.status === 'FINAL' ? 'FINAL (LOCKED)' : 'DRAFT (EDITABLE)' }}
                        </span>
                        <span class="version-badge">
                            Revision #{{ currentDraft.versions?.[0]?.version_no || 1 }}
                        </span>
                        <span class="author-info">
                            Created by {{ currentDraft.creator?.name || 'System' }} &bull; {{ formatDate(currentDraft.updated_at) }}
                        </span>
                    </div>

                    <div class="meta-actions">
                        <!-- Tombol Riwayat Versi -->
                        <button
                            type="button"
                            class="btn-secondary"
                            @click="showVersions = !showVersions"
                        >
                            {{ showVersions ? 'Hide Versions' : `Versions (${currentDraft.versions?.length || 1})` }}
                        </button>

                        <!-- Tombol Ekspor Markdown -->
                        <a
                            v-if="isDpo"
                            :href="route('incidents.reports.export', { id: incident.id, draftId: currentDraft.id })"
                            class="btn-secondary"
                            target="_blank"
                            download
                        >
                            Export (.md)
                        </a>

                        <!-- Official Print / Save PDF Button -->
                        <a
                            v-if="isDpo"
                            :href="route('incidents.reports.print', { id: incident.id, draftId: currentDraft.id })"
                            class="btn-secondary btn-print-doc"
                            target="_blank"
                            title="Open official print-ready corporate report / PDF"
                        >
                            Print / Save PDF
                        </a>

                        <!-- Regenerate Button (DPO Only) -->
                        <button
                            v-if="isDpo && currentDraft.status === 'DRAFT'"
                            type="button"
                            class="btn-secondary"
                            :disabled="generateForm.processing"
                            @click="triggerGenerate(activeTab)"
                            title="Regenerate draft from latest timeline"
                        >
                            Regenerate
                        </button>

                        <!-- Edit Mode Toggle -->
                        <button
                            v-if="isDpo && currentDraft.status === 'DRAFT' && !isEditing"
                            type="button"
                            class="btn-secondary"
                            @click="isEditing = true"
                        >
                            Edit Content
                        </button>
                    </div>
                </div>

                <!-- Accordion Riwayat Versi (UC-12) -->
                <div v-if="showVersions" class="version-history-box">
                    <h5 class="history-title">Revision History (Audit Trail)</h5>
                    <div class="version-list">
                        <div
                            v-for="v in currentDraft.versions || []"
                            :key="v.id"
                            class="version-item"
                        >
                            <div class="version-tag">Version #{{ v.version_no }}</div>
                            <div class="version-detail">
                                Edited by <strong>{{ v.editor?.name || 'System Initializer' }}</strong> on {{ formatDate(v.edited_at) }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Area Konten (Editor vs Viewer) -->
                <div v-if="isEditing" class="editor-area">
                    <label class="editor-label">Edit Report Draft Content (Markdown Supported):</label>
                    <textarea
                        v-model="updateForm.content"
                        rows="18"
                        class="content-textarea"
                        placeholder="Draft content..."
                    ></textarea>

                    <div class="editor-buttons">
                        <button
                            type="button"
                            class="btn-primary"
                            :disabled="updateForm.processing"
                            @click="saveDraftUpdate"
                        >
                            {{ updateForm.processing ? 'Saving...' : 'Save Revision' }}
                        </button>
                        <button
                            type="button"
                            class="btn-cancel"
                            @click="isEditing = false; updateForm.content = currentDraft.content"
                        >
                            Cancel
                        </button>
                    </div>
                </div>

                <div v-else class="content-preview-area">
                    <pre class="content-pre">{{ currentDraft.content }}</pre>
                </div>

                <!-- Baris Tindakan Bawah (Finalize DPO) -->
                <div v-if="isDpo && currentDraft.status === 'DRAFT'" class="draft-footer-bar">
                    <div class="footer-hint">
                        Once finalized, the document content is officially locked for submission and executive distribution.
                    </div>
                    <button
                        type="button"
                        class="btn-finalize"
                        :disabled="finalizeForm.processing"
                        @click="triggerFinalize"
                    >
                        Finalize & Lock Report
                    </button>
                </div>
            </div>

            <!-- Modul Khusus: Regulatory Submission & Close Incident -->
            <div
                v-if="activeTab === 'PDPC' && currentDraft && currentDraft.status === 'FINAL' && incident.status !== 'COMPLETED'"
                class="submission-box"
            >
                <div class="submission-header">
                    <div>
                        <h4 class="submission-title">Ready for Official Regulatory Submission</h4>
                        <p class="submission-subtitle">
                            PDPC report has been finalized. After submitting the report to the regulator portal, record the reference details below to close this incident.
                        </p>
                    </div>
                    <button
                        v-if="isDpo"
                        type="button"
                        class="btn-submit-action"
                        @click="showSubmissionModal = !showSubmissionModal"
                    >
                        {{ showSubmissionModal ? 'Hide Form' : 'Record Submission & Close' }}
                    </button>
                </div>

                <!-- Formulir Pencatatan Submission -->
                <div v-if="showSubmissionModal && isDpo" class="submission-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Submission Date & Time *</label>
                            <input
                                v-model="submissionForm.submitted_at"
                                type="datetime-local"
                                class="form-input"
                                required
                            />
                        </div>
                        <div class="form-group">
                            <label class="form-label">External Reference / Receipt Number</label>
                            <input
                                v-model="submissionForm.reference_no"
                                type="text"
                                placeholder="e.g. PDPC-NOTIF-2026-8812"
                                class="form-input"
                            />
                        </div>
                    </div>

                    <button
                        type="button"
                        class="btn-complete-submit"
                        :disabled="submissionForm.processing"
                        @click="submitCloseIncident"
                    >
                        {{ submissionForm.processing ? 'Closing Incident...' : 'Confirm Submission & Close Incident' }}
                    </button>
                </div>
            </div>

            <!-- Catatan Pengiriman Eksternal yang Sudah Tersimpan -->
            <div v-if="(incident.report_submissions || []).length > 0" class="recorded-submissions">
                <h5 class="sub-header-title">Recorded Regulatory Submissions</h5>
                <div
                    v-for="sub in incident.report_submissions"
                    :key="sub.id"
                    class="submission-item"
                >
                    <div>
                        <strong>Submitted on {{ formatDate(sub.submitted_at) }}</strong>
                        <span v-if="sub.reference_no" class="ref-tag">Ref: {{ sub.reference_no }}</span>
                        <div class="recorder-text">Recorded by {{ sub.recorder?.name || 'DPO' }}</div>
                    </div>
                </div>
            </div>
        </div>
        <ConfirmModal
            :show="confirmState.show"
            :title="confirmState.title"
            :message="confirmState.message"
            :confirm-label="confirmState.confirmLabel"
            :variant="confirmState.variant"
            @confirm="handleConfirmAction"
            @cancel="confirmState.show = false"
        />
    </div>
</template>

<style scoped>
.report-card {
    background: #FFFFFF;
    border-radius: 12px;
    border: 1px solid #E2E8F0;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    margin-bottom: 24px;
    overflow: hidden;
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 18px 22px;
    border-bottom: 1px solid #F1F5F9;
    background: #F8FAFC;
}

.header-title {
    display: flex;
    align-items: center;
    gap: 12px;
}

.header-icon {
    font-size: 24px;
}

.title-text {
    font-size: 16px;
    font-weight: 700;
    color: #0F172A;
    margin: 0;
}

.subtitle-text {
    font-size: 12px;
    color: #64748B;
    margin: 2px 0 0 0;
}

.badge-completed {
    background: #ECFDF5;
    color: #059669;
    border: 1px solid #A7F3D0;
    padding: 6px 12px;
    border-radius: 9999px;
    font-size: 12px;
    font-weight: 700;
}

/* Tabs */
.tabs-nav {
    display: flex;
    flex-wrap: wrap;
    background: #F8FAFC;
    border-bottom: 1px solid #E2E8F0;
    padding: 12px 22px;
    gap: 10px;
}

.tab-btn {
    position: relative;
    padding: 9px 16px;
    font-size: 13px;
    font-weight: 600;
    color: #334155;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-radius: 6px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.15s ease;
}

.tab-btn:hover {
    color: #0F172A;
    border-color: #94A3B8;
    background: #F1F5F9;
}

.tab-btn.active {
    color: #FFFFFF;
    border-color: #0F172A;
    background: #0F172A;
}

.dot-indicator {
    width: 6px;
    height: 6px;
    background: #10B981;
    border-radius: 50%;
}

.tab-body {
    padding: 22px;
}

/* Empty State */
.empty-draft-box {
    text-align: center;
    padding: 36px 20px;
    background: #F8FAFC;
    border: 1px dashed #CBD5E1;
    border-radius: 8px;
}

.empty-icon {
    font-size: 32px;
    margin-bottom: 10px;
}

.empty-title {
    font-size: 16px;
    font-weight: 700;
    color: #1E293B;
    margin: 0 0 8px 0;
}

.empty-desc {
    font-size: 13px;
    color: #64748B;
    max-width: 520px;
    margin: 0 auto 18px auto;
    line-height: 1.5;
}

.ineligible-box {
    background: #FEF3C7;
    border: 1px solid #FCD34D;
    padding: 12px 16px;
    border-radius: 6px;
    display: inline-block;
    max-width: 500px;
}

.ineligible-warning {
    font-size: 12px;
    font-weight: 700;
    color: #B45309;
    margin-bottom: 4px;
}

.ineligible-text {
    font-size: 12px;
    color: #92400E;
    margin: 0;
}

.role-notice {
    font-size: 12px;
    color: #94A3B8;
    font-style: italic;
}

/* Draft Viewer */
.draft-viewer {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.draft-meta-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    padding-bottom: 14px;
    border-bottom: 1px solid #E2E8F0;
}

.meta-left {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.status-badge {
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
}

.status-badge.draft {
    background: #FEF3C7;
    color: #B45309;
    border: 1px solid #FDE68A;
}

.status-badge.final {
    background: #ECFDF5;
    color: #059669;
    border: 1px solid #A7F3D0;
}

.version-badge {
    background: #EFF6FF;
    color: #1D4ED8;
    padding: 4px 8px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
}

.author-info {
    font-size: 12px;
    color: #64748B;
}

.meta-actions {
    display: flex;
    align-items: center;
    gap: 8px;
}

/* Accordion Version History */
.version-history-box {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    padding: 14px;
}

.history-title {
    font-size: 12px;
    font-weight: 700;
    color: #334155;
    margin: 0 0 10px 0;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.version-list {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.version-item {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 12px;
}

.version-tag {
    background: #E2E8F0;
    padding: 2px 6px;
    border-radius: 4px;
    font-weight: 700;
    font-size: 10px;
}

.version-detail {
    color: #475569;
}

/* Content Area */
.editor-area {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.editor-label {
    font-size: 12px;
    font-weight: 600;
    color: #334155;
}

.content-textarea {
    width: 100%;
    padding: 12px;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 13px;
    line-height: 1.5;
    border: 1px solid #CBD5E1;
    border-radius: 6px;
    background: #FFFFFF;
    color: #0F172A;
    box-sizing: border-box;
}

.editor-buttons {
    display: flex;
    gap: 10px;
    margin-top: 4px;
}

.content-preview-area {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    padding: 16px;
    max-height: 500px;
    overflow-y: auto;
}

.content-pre {
    margin: 0;
    white-space: pre-wrap;
    word-break: break-word;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 12.5px;
    line-height: 1.6;
    color: #1E293B;
}

/* Footer / Actions */
.draft-footer-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #FFFBEB;
    border: 1px solid #FDE68A;
    padding: 12px 16px;
    border-radius: 8px;
    margin-top: 8px;
}

.footer-hint {
    font-size: 12px;
    color: #92400E;
}

/* Submission Section */
.submission-box {
    margin-top: 24px;
    background: #F0FDF4;
    border: 1px solid #BBF7D0;
    border-radius: 8px;
    padding: 18px;
}

.submission-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.submission-title {
    font-size: 15px;
    font-weight: 700;
    color: #166534;
    margin: 0 0 4px 0;
}

.submission-subtitle {
    font-size: 12px;
    color: #15803D;
    margin: 0;
}

.btn-submit-action {
    background: #16A34A;
    color: #FFFFFF;
    border: none;
    padding: 8px 14px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.submission-form {
    margin-top: 14px;
    padding-top: 14px;
    border-top: 1px dashed #86EFAC;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin-bottom: 12px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.form-label {
    font-size: 12px;
    font-weight: 600;
    color: #166534;
}

.form-input {
    padding: 8px 10px;
    border: 1px solid #86EFAC;
    border-radius: 6px;
    font-size: 13px;
    background: #FFFFFF;
}

.btn-complete-submit {
    background: #15803D;
    color: #FFFFFF;
    border: none;
    padding: 9px 18px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}

.recorded-submissions {
    margin-top: 18px;
    border-top: 1px solid #F1F5F9;
    padding-top: 14px;
}

.sub-header-title {
    font-size: 12px;
    font-weight: 700;
    color: #64748B;
    margin: 0 0 10px 0;
    text-transform: uppercase;
}

.submission-item {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 12px;
    color: #1E293B;
}

.check-icon {
    color: #10B981;
    font-weight: 900;
}

.ref-tag {
    background: #E2E8F0;
    padding: 1px 6px;
    border-radius: 4px;
    margin-left: 6px;
    font-family: monospace;
}

.recorder-text {
    font-size: 11px;
    color: #64748B;
}

/* Generic Buttons */
.btn-primary {
    background: #2563EB;
    color: #FFFFFF;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s ease;
}

.btn-primary:hover {
    background: #1D4ED8;
}

.btn-secondary {
    background: #F1F5F9;
    color: #334155;
    border: 1px solid #CBD5E1;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    transition: background 0.15s ease;
}

.btn-secondary:hover {
    background: #E2E8F0;
}

.btn-print-doc {
    background: #EFF6FF;
    color: #1D4ED8;
    border-color: #BFDBFE;
}

.btn-print-doc:hover {
    background: #DBEAFE;
}

.btn-cancel {
    background: #FFFFFF;
    color: #64748B;
    border: 1px solid #CBD5E1;
    padding: 8px 14px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.btn-finalize {
    background: #059669;
    color: #FFFFFF;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.15s ease;
}

.btn-finalize:hover {
    background: #047857;
}

button:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}
</style>