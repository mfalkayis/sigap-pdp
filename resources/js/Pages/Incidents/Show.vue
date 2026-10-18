<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    incident: {
        type: Object,
        required: true,
    },
    dataCategories: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const isDpo = computed(() => user.value?.is_dpo);
const canUpload = computed(() => user.value?.is_dpo || user.value?.is_it_staff);

const showConfirmForm = ref(props.incident.confirmed_affected === null);
const showOverrideBox = ref(false);
const evidenceMode = ref('LOG');

const toggleConfirmForm = () => {
    showConfirmForm.value = !showConfirmForm.value;
};

// Form 1: Confirm Affected Individuals
const confirmForm = useForm({
    confirmed_affected: props.incident.confirmed_affected ?? props.incident.estimated_affected ?? 0,
    involves_personal_data: props.incident.involves_personal_data ?? 'YES',
});

const submitConfirmAffected = () => {
    confirmForm.post(route('incidents.confirm-affected', props.incident.id), {
        preserveScroll: true,
        onSuccess: () => {
            showConfirmForm.value = false;
        },
    });
};

// Form 2: Run Assessment
const selectedCategories = ref(
    props.incident.latest_assessment?.data_considered
        ? Object.keys(props.dataCategories).filter((key) =>
              props.incident.latest_assessment.data_considered.includes(props.dataCategories[key].name)
          )
        : []
);

const assessmentForm = useForm({
    data_categories: [],
});

const submitAssessment = () => {
    assessmentForm.data_categories = selectedCategories.value;
    assessmentForm.post(route('incidents.assessments.store', props.incident.id), {
        preserveScroll: true,
    });
};

// Form 3: Approve Decision
const approveForm = useForm({
    decision: 'APPROVED',
});

const submitApprove = (assessmentId) => {
    approveForm.post(route('incidents.assessments.decide', { id: props.incident.id, assessmentId }), {
        preserveScroll: true,
    });
};

// Form 4: Override Decision
const overrideForm = useForm({
    decision: 'OVERRIDDEN',
    final_notifiable_status: props.incident.latest_assessment?.notifiable_status === 'NOTIFIABLE' ? 'NOT_NOTIFIABLE' : 'NOTIFIABLE',
    final_significant_harm: props.incident.latest_assessment?.recommended_significant_harm ?? false,
    override_reason: '',
});

const submitOverride = (assessmentId) => {
    overrideForm.post(route('incidents.assessments.decide', { id: props.incident.id, assessmentId }), {
        preserveScroll: true,
        onSuccess: () => {
            showOverrideBox.value = false;
        },
    });
};

// Form 5: Evidence Upload
const evidenceForm = useForm({
    type: 'LOG',
    evidence_file: null,
    narrative_content: '',
});

const switchEvidenceType = (type) => {
    evidenceMode.value = type;
    evidenceForm.type = type;
};

const handleFileUpload = (e) => {
    evidenceForm.evidence_file = e.target.files[0];
};

const submitEvidence = () => {
    evidenceForm.post(route('incidents.evidence.store', props.incident.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            evidenceForm.reset('evidence_file', 'narrative_content');
            const fileInput = document.getElementById('evidence_file_input');
            if (fileInput) fileInput.value = '';
        },
    });
};

// Formatters
const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    const date = new Date(dateStr);
    return date.toLocaleDateString('en-US', {
        month: 'short',
        day: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    });
};

const formatDateTime = (dateStr) => {
    if (!dateStr) return '-';
    const date = new Date(dateStr);
    return date.toLocaleDateString('en-US', {
        month: 'short',
        day: '2-digit',
        year: 'numeric',
    }) + ' - ' + date.toLocaleTimeString('en-US', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
    });
};

const formatNumber = (num) => {
    if (num === null || num === undefined) return '0';
    return Number(num).toLocaleString('en-US');
};

const latestAssessment = computed(() => props.incident.latest_assessment);

const deadlineHoursRemaining = computed(() => {
    if (!props.incident.deadline_at) return null;
    const diff = new Date(props.incident.deadline_at) - new Date();
    return Math.round(diff / (1000 * 60 * 60));
});

const isDeadlineOverdue = computed(() => {
    return deadlineHoursRemaining.value !== null && deadlineHoursRemaining.value <= 0;
});

const isDeadlineApproaching = computed(() => {
    return deadlineHoursRemaining.value !== null && deadlineHoursRemaining.value > 0 && deadlineHoursRemaining.value < 24;
});

const statusInfo = computed(() => {
    switch (props.incident.status) {
        case 'NOTIFIABLE':
            return { label: 'Notifiable', wrapperClass: 'status-notifiable', dotClass: 'dot-red' };
        case 'NOT_NOTIFIABLE':
        case 'LOGGED_NO_PERSONAL_DATA':
            return { label: 'Not Notifiable', wrapperClass: 'status-default', dotClass: 'dot-gray' };
        case 'UNDER_ASSESSMENT':
            return { label: 'Under Assessment', wrapperClass: 'status-under_assessment', dotClass: 'dot-blue' };
        case 'AWAITING_MANUAL_DECISION':
            return { label: 'Awaiting Decision', wrapperClass: 'status-under_assessment', dotClass: 'dot-blue' };
        case 'COMPLETED':
            return { label: 'Completed', wrapperClass: 'status-completed', dotClass: 'dot-green' };
        default:
            return { label: props.incident.status, wrapperClass: 'status-default', dotClass: 'dot-gray' };
    }
});

const scoreBadgeClass = computed(() => {
    switch (latestAssessment.value?.harm_category) {
        case 'HIGH':
            return 'badge-high';
        case 'MEDIUM':
            return 'badge-med';
        default:
            return 'badge-low';
    }
});
</script>

<template>
    <AppLayout :title="`${incident.code} - ${incident.title}`">
        <!-- Back Navigation -->
        <Link :href="route('incidents.index')" class="nav-back">
            Back to Incidents Overview
        </Link>

        <!-- Incident Master Header Card -->
        <div class="header-card">
            <div class="header-main">
                <div class="code-row">
                    <span class="code-pill">{{ incident.code }}</span>
                    <div :class="['status-wrapper', statusInfo.wrapperClass]">
                        <span :class="['dot', statusInfo.dotClass]"></span>
                        <span>{{ statusInfo.label }}</span>
                    </div>
                </div>

                <h1 class="header-title">{{ incident.title }}</h1>

                <div class="header-sub">
                    <span><strong>System:</strong> {{ incident.affected_system }}</span>
                    <span>&bull;</span>
                    <span><strong>Discovered:</strong> {{ formatDate(incident.discovered_at) }}</span>
                    <span>&bull;</span>
                    <span><strong>Reported By:</strong> {{ incident.creator?.name || 'System' }}</span>
                </div>
            </div>

            <!-- Regulatory 72h Deadline Card -->
            <div class="deadline-card">
                <div class="deadline-title">Regulatory Deadline (UU PDP)</div>
                <template v-if="incident.deadline_at">
                    <div v-if="isDeadlineOverdue" class="deadline-val text-red">Overdue</div>
                    <div v-else :class="['deadline-val', isDeadlineApproaching ? 'text-red' : 'text-amber']">
                        {{ deadlineHoursRemaining }} Hours Left
                    </div>
                    <div class="deadline-sub">
                        {{ isDeadlineOverdue ? 'Expired on' : 'Must notify regulator by' }} {{ formatDate(incident.deadline_at) }}
                    </div>
                </template>
                <template v-else>
                    <div class="deadline-val" style="color: #64748B;">Not Applicable</div>
                    <div class="deadline-sub">Countdown begins upon confirmed notification duty</div>
                </template>
            </div>
        </div>

        <!-- 2-Column Content Layout -->
        <div class="content-grid">
            <!-- Left Column: Incident Specs, Assessment, and Timeline -->
            <div>
                <!-- Panel 1: Incident Specifications -->
                <div class="panel-card">
                    <div class="panel-header">
                        <h2 class="panel-title">Incident Specifications</h2>
                    </div>
                    <div class="panel-body">
                        <div class="meta-grid">
                            <div class="meta-item">
                                <span class="meta-label">Personal Data Involvement</span>
                                <span class="meta-value">
                                    <span v-if="incident.involves_personal_data === 'YES'" class="status-wrapper status-notifiable" style="font-size: 11px; padding: 2px 8px;">
                                        <span class="dot dot-red"></span> Confirmed PII Breach
                                    </span>
                                    <span v-else-if="incident.involves_personal_data === 'NO'" class="status-wrapper status-completed" style="font-size: 11px; padding: 2px 8px;">
                                        <span class="dot dot-green"></span> No Personal Data
                                    </span>
                                    <span v-else class="status-wrapper status-under_assessment" style="font-size: 11px; padding: 2px 8px;">
                                        <span class="dot dot-blue"></span> Under Investigation
                                    </span>
                                </span>
                            </div>

                            <div class="meta-item">
                                <span class="meta-label">Affected Individuals</span>
                                <span class="meta-value">
                                    {{ formatNumber(incident.confirmed_affected ?? incident.estimated_affected ?? 0) }} individuals
                                </span>
                            </div>

                            <div class="meta-item">
                                <span class="meta-label">Reported At</span>
                                <span class="meta-value">{{ formatDate(incident.created_at) }}</span>
                            </div>

                            <div class="meta-item">
                                <span class="meta-label">Assessed By</span>
                                <span class="meta-value">{{ incident.confirmer?.name || 'Pending Review' }}</span>
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="meta-label" style="margin-bottom: 6px; display: block;">Description</label>
                            <div class="desc-box">{{ incident.description }}</div>
                        </div>
                    </div>
                </div>

                <!-- Panel 2: Compliance Assessment Panel -->
                <div class="panel-card">
                    <div class="panel-header">
                        <h2 class="panel-title">Compliance Assessment</h2>
                    </div>
                    <div class="panel-body">
                        <!-- Step 1: Confirmed Affected Individuals -->
                        <div class="assessment-section">
                            <div style="display: flex; align-items: center; justify-content: space-between; padding: 12px 14px; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px;">
                                <div>
                                    <div style="font-size: 11px; font-weight: 600; color: #64748B; text-transform: uppercase;">Affected Individuals</div>
                                    <div style="font-size: 13px; font-weight: 700; color: #0F172A; margin-top: 2px;">
                                        <span v-if="incident.confirmed_affected === null" style="color: #D97706;">
                                            Pending Confirmation (Est. {{ formatNumber(incident.estimated_affected ?? 0) }})
                                        </span>
                                        <template v-else>
                                            <span>{{ formatNumber(incident.confirmed_affected) }} individuals</span>
                                        </template>
                                    </div>
                                </div>

                                <button
                                    v-if="isDpo"
                                    type="button"
                                    class="btn-override-toggle"
                                    @click="toggleConfirmForm"
                                    style="padding: 6px 12px; font-size: 11px;"
                                >
                                    {{ incident.confirmed_affected === null ? 'Set Count' : (showConfirmForm ? 'Cancel' : 'Edit') }}
                                </button>
                            </div>

                            <!-- Expandable Form for Confirmation -->
                            <form
                                v-if="isDpo && showConfirmForm"
                                @submit.prevent="submitConfirmAffected"
                                style="margin-top: 12px; border-top: 1px solid #E2E8F0; padding-top: 12px;"
                            >
                                <div style="display: grid; grid-template-columns: 1fr 1.3fr auto; gap: 10px; align-items: flex-end;">
                                    <div>
                                        <label class="form-label" for="confirmed_affected" style="margin-bottom: 4px;">Verified Count</label>
                                        <input
                                            id="confirmed_affected"
                                            v-model="confirmForm.confirmed_affected"
                                            type="number"
                                            class="form-control"
                                            min="0"
                                            required
                                        />
                                    </div>
                                    <div>
                                        <label class="form-label" for="involves_personal_data" style="margin-bottom: 4px;">Personal Data Status</label>
                                        <select
                                            id="involves_personal_data"
                                            v-model="confirmForm.involves_personal_data"
                                            class="form-control"
                                        >
                                            <option value="YES">Yes, Confirmed</option>
                                            <option value="NO">No Personal Data</option>
                                            <option value="UNSURE">Under Investigation</option>
                                        </select>
                                    </div>
                                    <div>
                                        <button
                                            type="submit"
                                            class="btn-submit"
                                            style="width: auto; padding: 9px 16px; white-space: nowrap;"
                                            :disabled="confirmForm.processing"
                                        >
                                            Save
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>

                        <!-- Step 2: Compromised Data Categories -->
                        <div class="assessment-section">
                            <div class="section-subhead">
                                <span>Compromised Data Categories</span>
                            </div>

                            <div v-if="incident.confirmed_affected === null" style="font-size: 12px; color: #64748B; background: #FFFBEB; border: 1px solid #FEF3C7; padding: 10px 14px; border-radius: 6px;">
                                Please set the number of affected individuals above to run the assessment.
                            </div>

                            <form v-else-if="isDpo" @submit.prevent="submitAssessment">
                                <div class="category-grid">
                                    <label v-for="(category, key) in dataCategories" :key="key" class="category-label-card">
                                        <input
                                            type="checkbox"
                                            :value="key"
                                            v-model="selectedCategories"
                                            style="margin-top: 2px; flex-shrink: 0;"
                                        />
                                        <div style="flex: 1; display: flex; align-items: flex-start; justify-content: space-between; gap: 10px;">
                                            <span style="font-size: 12px; font-weight: 600; color: #0F172A; line-height: 1.4;">
                                                {{ category.name }}
                                            </span>
                                            <span :class="`category-tier-${category.tier.toLowerCase()}`">
                                                {{ category.tier }}
                                            </span>
                                        </div>
                                    </label>
                                </div>

                                <button
                                    type="submit"
                                    class="btn-submit"
                                    style="background: #2563EB;"
                                    :disabled="assessmentForm.processing"
                                >
                                    {{ incident.latest_assessment ? 'Re-run Assessment' : 'Run Assessment' }}
                                </button>
                            </form>

                            <div v-else style="font-size: 12px; color: #64748B;">
                                Assessment execution is restricted to the Data Protection Officer (DPO).
                            </div>
                        </div>

                        <!-- Step 3: Assessment Results & DPO Decision -->
                        <div v-if="latestAssessment" class="assessment-section" style="border-bottom: none; margin-bottom: 0; padding-bottom: 0;">
                            <div class="section-subhead">
                                <span>Assessment Result</span>
                            </div>

                            <div class="score-result-grid">
                                <div class="score-display">
                                    <div class="score-num">{{ Number(latestAssessment.harm_score).toFixed(2) }}</div>
                                    <span :class="['score-category-badge', scoreBadgeClass]">
                                        {{ latestAssessment.harm_category }} RISK
                                    </span>
                                </div>

                                <div>
                                    <div style="font-size: 11px; font-weight: 600; color: #64748B; text-transform: uppercase; margin-bottom: 4px;">
                                        Recommendation
                                    </div>
                                    <div style="margin-bottom: 8px;">
                                        <span v-if="latestAssessment.notifiable_status === 'NOTIFIABLE'" class="status-wrapper status-notifiable" style="font-size: 12px;">
                                            <span class="dot dot-red"></span> Notifiable
                                        </span>
                                        <span v-else class="status-wrapper status-completed" style="font-size: 12px;">
                                            <span class="dot dot-green"></span> Not Notifiable
                                        </span>
                                    </div>
                                    <div style="font-size: 11px; color: #64748B;">
                                        Significant Harm: <strong>{{ latestAssessment.recommended_significant_harm ? 'Indicated' : 'Not Indicated' }}</strong>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Evaluation Rationale</label>
                                <div class="desc-box" style="font-family: ui-monospace, SFMono-Regular, monospace; font-size: 11px; line-height: 1.5;">
                                    {{ latestAssessment.ai_reasoning }}
                                </div>
                            </div>

                            <!-- Decision Status or Action Form -->
                            <div v-if="latestAssessment.decided_at" style="background: #F0FDF4; border: 1px solid #DCFCE7; border-radius: 6px; padding: 12px 14px; margin-top: 12px;">
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px;">
                                    <span style="font-size: 12px; font-weight: 700; color: #166534;">
                                        Final Decision: {{ statusInfo.label }}
                                    </span>
                                    <span class="tag-badge tag-verified">
                                        {{ latestAssessment.decision === 'OVERRIDDEN' ? 'Overridden' : (latestAssessment.decision === 'APPROVED' ? 'Approved' : latestAssessment.decision) }}
                                    </span>
                                </div>
                                <div style="font-size: 11px; color: #166534;">
                                    Decided by {{ latestAssessment.decided_by?.name || 'DPO' }} on {{ formatDate(latestAssessment.decided_at) }}.
                                </div>
                                <div v-if="latestAssessment.override_reason" style="margin-top: 6px; font-size: 11px; color: #9A3412; background: #FFEDD5; padding: 6px 8px; border-radius: 4px;">
                                    <strong>Override Reason:</strong> {{ latestAssessment.override_reason }}
                                </div>
                            </div>

                            <div v-else-if="isDpo" style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 6px; padding: 14px; margin-top: 12px;">
                                <div class="decision-actions" style="margin-top: 0;">
                                    <button
                                        type="button"
                                        class="btn-approve"
                                        @click="submitApprove(latestAssessment.id)"
                                    >
                                        &check; Approve Recommendation
                                    </button>
                                    <button
                                        type="button"
                                        class="btn-override-toggle"
                                        @click="showOverrideBox = !showOverrideBox"
                                    >
                                        Override Decision...
                                    </button>
                                </div>

                                <div v-if="showOverrideBox" class="override-box">
                                    <h4 style="font-size: 12px; font-weight: 700; color: #9A3412; margin-bottom: 8px;">
                                        Manual DPO Override Justification
                                    </h4>
                                    <form @submit.prevent="submitOverride(latestAssessment.id)">
                                        <div class="form-group">
                                            <label class="form-label" for="final_notifiable_status">Select Final Status</label>
                                            <select
                                                id="final_notifiable_status"
                                                v-model="overrideForm.final_notifiable_status"
                                                class="form-control"
                                                required
                                            >
                                                <option value="NOTIFIABLE">Notifiable (Trigger 72h Notification Deadline)</option>
                                                <option value="NOT_NOTIFIABLE">Not Notifiable (Internal Containment)</option>
                                            </select>
                                        </div>

                                        <div class="form-group">
                                            <label style="display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 600; color: #334155; cursor: pointer;">
                                                <input type="checkbox" v-model="overrideForm.final_significant_harm" />
                                                Affirm Significant Harm to Individuals
                                            </label>
                                        </div>

                                        <div class="form-group">
                                            <label class="form-label" for="override_reason">Justification for Override</label>
                                            <textarea
                                                id="override_reason"
                                                v-model="overrideForm.override_reason"
                                                class="form-control"
                                                placeholder="Provide legal/technical justification for overriding the system recommendation..."
                                                required
                                            ></textarea>
                                        </div>

                                        <button type="submit" class="btn-submit" style="background: #D97706;" :disabled="overrideForm.processing">
                                            Submit Override
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Panel 3: Incident Chronology Timeline -->
                <div class="panel-card">
                    <div class="panel-header">
                        <h2 class="panel-title">Incident Chronology & Investigation Timeline</h2>
                        <span class="panel-badge">{{ incident.timeline_entries?.length || 0 }} Entries</span>
                    </div>
                    <div class="panel-body">
                        <div v-if="!incident.timeline_entries || incident.timeline_entries.length === 0" class="empty-placeholder">
                            No timeline entries recorded. Upload evidence or logs to populate chronological milestones.
                        </div>
                        <div v-else class="timeline-list">
                            <div v-for="entry in incident.timeline_entries" :key="entry.id" class="timeline-item">
                                <div :class="['timeline-bullet', { ai: entry.origin === 'AI' }]"></div>
                                <div class="timeline-content">
                                    <div class="timeline-meta">
                                        <span class="timeline-time">{{ formatDateTime(entry.event_time) }}</span>
                                        <div class="timeline-badges">
                                            <span :class="['tag-badge', entry.origin === 'AI' ? 'tag-ai' : 'tag-manual']">
                                                {{ entry.origin === 'AI' ? 'AI Assisted' : 'Manual' }}
                                            </span>
                                            <span v-if="entry.verification_status === 'VERIFIED'" class="tag-badge tag-verified">
                                                Verified
                                            </span>
                                            <span v-else-if="entry.verification_status === 'REJECTED'" class="tag-badge tag-manual" style="color: #DC2626;">
                                                Rejected
                                            </span>
                                            <span v-else class="tag-badge tag-pending">
                                                Pending Review
                                            </span>
                                        </div>
                                    </div>

                                    <p class="timeline-desc">{{ entry.description }}</p>

                                    <div class="timeline-footer">
                                        <span>Source: <strong>{{ entry.source || 'Direct Report' }}</strong></span>
                                        <span>Recorded by {{ entry.updater?.name || 'System' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Evidence Upload Form & Repository -->
            <div>
                <!-- Panel 4: Attach Evidence Form -->
                <div v-if="canUpload" class="panel-card">
                    <div class="panel-header">
                        <h2 class="panel-title">Attach Evidence</h2>
                    </div>
                    <div class="panel-body">
                        <form @submit.prevent="submitEvidence">
                            <label class="form-label">Evidence Type</label>
                            <div class="type-selector">
                                <button
                                    type="button"
                                    :class="['type-btn', { active: evidenceMode === 'LOG' }]"
                                    @click="switchEvidenceType('LOG')"
                                >
                                    Server Log File
                                </button>
                                <button
                                    type="button"
                                    :class="['type-btn', { active: evidenceMode === 'NARRATIVE' }]"
                                    @click="switchEvidenceType('NARRATIVE')"
                                >
                                    Investigator Notes
                                </button>
                            </div>

                            <div v-if="evidenceMode === 'LOG'" class="form-group">
                                <label class="form-label" for="evidence_file_input">Evidence File</label>
                                <input
                                    id="evidence_file_input"
                                    type="file"
                                    class="form-control"
                                    accept=".log,.txt,.csv,.json,.pdf"
                                    @change="handleFileUpload"
                                    required
                                />
                                <span style="font-size: 11px; color: #64748B; margin-top: 4px; display: block;">
                                    Supported: .log, .txt, .csv, .json, .pdf (Max: 10MB)
                                </span>
                            </div>

                            <div v-else class="form-group">
                                <label class="form-label" for="narrative_content">Investigation Notes</label>
                                <textarea
                                    id="narrative_content"
                                    v-model="evidenceForm.narrative_content"
                                    class="form-control"
                                    placeholder="Enter findings, server anomaly analysis, or observations..."
                                    required
                                ></textarea>
                            </div>

                            <div class="privacy-notice">
                                <strong>Privacy Protection:</strong> Sensitive identifiers (emails, phone numbers, citizen IDs) are masked automatically before saving.
                            </div>

                            <button type="submit" class="btn-submit" :disabled="evidenceForm.processing">
                                <span v-if="evidenceForm.processing">Uploading...</span>
                                <span v-else>Upload & Record Evidence</span>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Panel 5: Attached Evidence Repository -->
                <div class="panel-card">
                    <div class="panel-header">
                        <h2 class="panel-title">Attached Evidence</h2>
                        <span class="panel-badge">{{ incident.evidences?.length || 0 }} Files</span>
                    </div>
                    <div class="panel-body">
                        <div v-if="!incident.evidences || incident.evidences.length === 0" class="empty-placeholder">
                            No evidence files uploaded yet.
                        </div>
                        <div v-else>
                            <div v-for="evidence in incident.evidences" :key="evidence.id" class="evidence-item">
                                <div class="evidence-header">
                                    <span class="evidence-name">{{ evidence.file_name }}</span>
                                    <span class="tag-badge tag-manual">{{ evidence.type === 'LOG' ? 'Log File' : 'Investigator Notes' }}</span>
                                </div>

                                <div class="evidence-sub">
                                    {{ (evidence.size_bytes / 1024).toFixed(1) }} KB &bull; Uploaded by {{ evidence.uploader?.name || 'System' }} on {{ formatDate(evidence.uploaded_at) }}
                                </div>

                                <details v-if="evidence.masked_content">
                                    <summary style="font-size: 11px; font-weight: 600; color: #2563EB; cursor: pointer; margin-bottom: 6px;">
                                        Preview
                                    </summary>
                                    <div class="masked-preview">{{ evidence.masked_content }}</div>
                                </details>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.nav-back {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    font-weight: 600;
    color: #64748B;
    text-decoration: none;
    margin-bottom: 20px;
    transition: color 0.15s ease;
}
.nav-back:hover {
    color: #0F172A;
}
.header-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    padding: 24px 28px;
    margin-bottom: 24px;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 20px;
}
.header-main {
    flex: 1;
}
.code-row {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
}
.code-pill {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-weight: 700;
    font-size: 13px;
    color: #0F172A;
    background: #F1F5F9;
    padding: 3px 8px;
    border-radius: 5px;
    border: 1px solid #CBD5E1;
}
.header-title {
    font-size: 22px;
    font-weight: 800;
    color: #0F172A;
    letter-spacing: -0.4px;
    margin-bottom: 6px;
}
.header-sub {
    font-size: 13px;
    color: #64748B;
    display: flex;
    align-items: center;
    gap: 16px;
}
.header-sub span {
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
.status-wrapper {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 6px;
    border: 1px solid transparent;
}
.status-notifiable {
    background: #FEF2F2;
    color: #DC2626;
    border-color: #FEE2E2;
}
.status-under_assessment {
    background: #EFF6FF;
    color: #2563EB;
    border-color: #DBEAFE;
}
.status-completed {
    background: #ECFDF5;
    color: #059669;
    border-color: #D1FAE5;
}
.status-default {
    background: #F8FAFC;
    color: #475569;
    border-color: #E2E8F0;
}
.dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
}
.dot-red { background-color: #EF4444; }
.dot-blue { background-color: #3B82F6; }
.dot-green { background-color: #10B981; }
.dot-gray { background-color: #94A3B8; }

.deadline-card {
    background: #FAFAFA;
    border: 1px solid #E2E8F0;
    border-radius: 6px;
    padding: 14px 20px;
    min-width: 240px;
    text-align: right;
}
.deadline-title {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #64748B;
    margin-bottom: 4px;
}
.deadline-val {
    font-size: 18px;
    font-weight: 800;
    color: #0F172A;
}
.deadline-val.text-red {
    color: #DC2626;
}
.deadline-val.text-amber {
    color: #D97706;
}
.deadline-sub {
    font-size: 11px;
    color: #64748B;
    margin-top: 3px;
}

.content-grid {
    display: grid;
    grid-template-columns: 1.25fr 0.95fr;
    gap: 24px;
    align-items: start;
}

.panel-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
    margin-bottom: 24px;
    overflow: hidden;
}
.panel-header {
    padding: 16px 22px;
    border-bottom: 1px solid #E2E8F0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #FFFFFF;
}
.panel-title {
    font-size: 14px;
    font-weight: 700;
    color: #0F172A;
    letter-spacing: -0.2px;
}
.panel-badge {
    font-size: 11px;
    font-weight: 600;
    color: #64748B;
    background: #F1F5F9;
    padding: 2px 7px;
    border-radius: 4px;
}
.panel-body {
    padding: 20px 22px;
}

.meta-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px 24px;
    margin-bottom: 20px;
}
.meta-item {
    display: flex;
    flex-direction: column;
    gap: 3px;
}
.meta-label {
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #64748B;
}
.meta-value {
    font-size: 13px;
    font-weight: 600;
    color: #0F172A;
}
.desc-box {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 6px;
    padding: 14px 16px;
    font-size: 13px;
    line-height: 1.6;
    color: #334155;
    white-space: pre-wrap;
}

/* Timeline View */
.timeline-list {
    position: relative;
    padding-left: 20px;
}
.timeline-list::before {
    content: '';
    position: absolute;
    top: 6px;
    bottom: 6px;
    left: 5px;
    width: 2px;
    background: #E2E8F0;
}
.timeline-item {
    position: relative;
    margin-bottom: 22px;
}
.timeline-item:last-child {
    margin-bottom: 0;
}
.timeline-bullet {
    position: absolute;
    left: -20px;
    top: 4px;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #FFFFFF;
    border: 2px solid #2563EB;
}
.timeline-bullet.ai {
    border-color: #7C3AED;
}
.timeline-content {
    background: #FAFAFA;
    border: 1px solid #E2E8F0;
    border-radius: 6px;
    padding: 12px 16px;
}
.timeline-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 6px;
}
.timeline-time {
    font-size: 12px;
    font-weight: 700;
    color: #0F172A;
}
.timeline-badges {
    display: flex;
    align-items: center;
    gap: 6px;
}
.tag-badge {
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    padding: 2px 6px;
    border-radius: 4px;
    letter-spacing: 0.3px;
}
.tag-manual {
    background: #F1F5F9;
    color: #475569;
}
.tag-ai {
    background: #F5F3FF;
    color: #7C3AED;
    border: 1px solid #EDE9FE;
}
.tag-verified {
    background: #ECFDF5;
    color: #059669;
    border: 1px solid #D1FAE5;
}
.tag-pending {
    background: #FFFBEB;
    color: #D97706;
    border: 1px solid #FEF3C7;
}
.timeline-desc {
    font-size: 13px;
    color: #334155;
    line-height: 1.5;
    margin-bottom: 6px;
}
.timeline-footer {
    font-size: 11px;
    color: #64748B;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-top: 1px solid #F1F5F9;
    padding-top: 6px;
    margin-top: 6px;
}

/* Form Styles */
.form-group {
    margin-bottom: 16px;
}
.form-label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: #334155;
    margin-bottom: 6px;
}
.form-control {
    width: 100%;
    padding: 9px 12px;
    border: 1px solid #CBD5E1;
    border-radius: 6px;
    font-size: 13px;
    color: #0F172A;
    background: #FFFFFF;
    outline: none;
    transition: border-color 0.15s ease;
    box-sizing: border-box;
}
.form-control:focus {
    border-color: #2563EB;
}
textarea.form-control {
    resize: vertical;
    min-height: 90px;
    font-family: inherit;
}
.type-selector {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
    margin-bottom: 16px;
}
.type-btn {
    border: 1px solid #E2E8F0;
    background: #FFFFFF;
    padding: 9px 12px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    color: #475569;
    cursor: pointer;
    text-align: center;
    transition: all 0.15s ease;
}
.type-btn.active {
    background: #0F172A;
    color: #FFFFFF;
    border-color: #0F172A;
}
.privacy-notice {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 6px;
    padding: 10px 12px;
    margin-bottom: 16px;
    font-size: 11px;
    color: #475569;
    line-height: 1.5;
}
.btn-submit {
    width: 100%;
    background: #0F172A;
    color: #FFFFFF;
    border: none;
    padding: 10px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s ease;
}
.btn-submit:hover:not(:disabled) {
    background: #1E293B;
}
.btn-submit:disabled {
    opacity: 0.7;
    cursor: not-allowed;
}

/* Evidence Cards */
.evidence-item {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 6px;
    padding: 14px 16px;
    margin-bottom: 12px;
}
.evidence-item:last-child {
    margin-bottom: 0;
}
.evidence-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 6px;
}
.evidence-name {
    font-size: 13px;
    font-weight: 700;
    color: #0F172A;
    word-break: break-all;
}
.evidence-sub {
    font-size: 11px;
    color: #64748B;
    margin-bottom: 8px;
}
.masked-preview {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 4px;
    padding: 8px 10px;
    font-family: ui-monospace, SFMono-Regular, monospace;
    font-size: 11px;
    color: #334155;
    max-height: 100px;
    overflow-y: auto;
    white-space: pre-wrap;
}
.empty-placeholder {
    padding: 24px;
    text-align: center;
    color: #94A3B8;
    font-size: 13px;
}

/* Assessment & Scoring Styles */
.assessment-section {
    border-bottom: 1px solid #F1F5F9;
    padding-bottom: 20px;
    margin-bottom: 20px;
}
.assessment-section:last-child {
    border-bottom: none;
    padding-bottom: 0;
    margin-bottom: 0;
}
.section-subhead {
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #475569;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.category-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
    margin-bottom: 16px;
}
.category-label-card {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 6px;
    padding: 10px 12px;
    display: flex;
    align-items: flex-start;
    gap: 8px;
    cursor: pointer;
    transition: all 0.15s ease;
}
.category-label-card:hover {
    border-color: #CBD5E1;
    background: #F1F5F9;
}
.category-tier-high {
    font-size: 9px;
    font-weight: 700;
    color: #DC2626;
    background: #FEE2E2;
    border: 1px solid #FECACA;
    padding: 2px 6px;
    border-radius: 4px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    display: inline-block;
    white-space: nowrap;
    flex-shrink: 0;
    line-height: 1.2;
}
.category-tier-medium,
.category-tier-med {
    font-size: 9px;
    font-weight: 700;
    color: #D97706;
    background: #FEF3C7;
    border: 1px solid #FDE68A;
    padding: 2px 6px;
    border-radius: 4px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    display: inline-block;
    white-space: nowrap;
    flex-shrink: 0;
    line-height: 1.2;
}
.category-tier-low {
    font-size: 9px;
    font-weight: 700;
    color: #475569;
    background: #F1F5F9;
    border: 1px solid #E2E8F0;
    padding: 2px 6px;
    border-radius: 4px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    display: inline-block;
    white-space: nowrap;
    flex-shrink: 0;
    line-height: 1.2;
}
.score-result-grid {
    display: grid;
    grid-template-columns: 1fr 1.6fr;
    gap: 16px;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 6px;
    padding: 16px;
    margin-bottom: 16px;
}
.score-display {
    text-align: center;
    border-right: 1px solid #E2E8F0;
    padding-right: 16px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
}
.score-num {
    font-size: 32px;
    font-weight: 800;
    color: #0F172A;
    line-height: 1;
    margin-bottom: 6px;
}
.score-category-badge {
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    padding: 3px 8px;
    border-radius: 4px;
    letter-spacing: 0.4px;
}
.badge-high {
    background: #FEE2E2;
    color: #DC2626;
    border: 1px solid #FECACA;
}
.badge-med {
    background: #FEF3C7;
    color: #D97706;
    border: 1px solid #FDE68A;
}
.badge-low {
    background: #F1F5F9;
    color: #475569;
    border: 1px solid #E2E8F0;
}
.decision-actions {
    display: flex;
    gap: 12px;
    margin-top: 14px;
}
.btn-approve {
    background: #059669;
    color: #FFFFFF;
    border: none;
    padding: 9px 16px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.15s ease;
}
.btn-approve:hover {
    background: #047857;
}
.btn-override-toggle {
    background: #FFFFFF;
    color: #475569;
    border: 1px solid #CBD5E1;
    padding: 9px 16px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.15s ease;
}
.btn-override-toggle:hover {
    background: #F8FAFC;
    color: #0F172A;
}
.override-box {
    background: #FFFBEB;
    border: 1px solid #FEF3C7;
    border-radius: 6px;
    padding: 16px;
    margin-top: 14px;
}
</style>
