<script setup>
import { ref, computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';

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

const showConfirmForm = ref(props.incident.confirmed_affected === null);
const showOverrideBox = ref(false);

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

const formatNumber = (num) => {
    if (num === null || num === undefined) return '0';
    return Number(num).toLocaleString('en-US');
};

const latestAssessment = computed(() => props.incident.latest_assessment);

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
                        class="btn-inline-edit"
                        @click="toggleConfirmForm"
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
                            Approve Recommendation
                        </button>
                        <button
                            type="button"
                            class="btn-override-toggle"
                            @click="showOverrideBox = !showOverrideBox"
                        >
                            Override Decision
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
</template>

<style scoped>
.panel-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    margin-bottom: 24px;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
    overflow: hidden;
}
.panel-header {
    padding: 16px 20px;
    border-bottom: 1px solid #E2E8F0;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.panel-title {
    font-size: 14px;
    font-weight: 700;
    color: #0F172A;
}
.panel-body {
    padding: 20px;
}
.assessment-section {
    padding-bottom: 20px;
    margin-bottom: 20px;
    border-bottom: 1px solid #F1F5F9;
}
.section-subhead {
    font-size: 13px;
    font-weight: 700;
    color: #0F172A;
    margin-bottom: 12px;
}
.category-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 8px;
    margin-bottom: 16px;
}
.category-label-card {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    padding: 10px 12px;
    border: 1px solid #E2E8F0;
    border-radius: 6px;
    cursor: pointer;
    background: #F8FAFC;
    transition: all 0.15s ease;
}
.category-label-card:hover {
    border-color: #CBD5E1;
    background: #F1F5F9;
}
.category-tier-high {
    font-size: 10px;
    font-weight: 800;
    color: #DC2626;
    background: #FEE2E2;
    padding: 2px 6px;
    border-radius: 4px;
    letter-spacing: 0.3px;
}
.category-tier-medium {
    font-size: 10px;
    font-weight: 800;
    color: #D97706;
    background: #FEF3C7;
    padding: 2px 6px;
    border-radius: 4px;
    letter-spacing: 0.3px;
}
.category-tier-low {
    font-size: 10px;
    font-weight: 800;
    color: #475569;
    background: #F1F5F9;
    padding: 2px 6px;
    border-radius: 4px;
    letter-spacing: 0.3px;
}
.score-result-grid {
    display: grid;
    grid-template-columns: auto 1fr;
    gap: 20px;
    align-items: center;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 6px;
    padding: 16px;
    margin-bottom: 16px;
}
.score-display {
    text-align: center;
    padding-right: 20px;
    border-right: 1px solid #E2E8F0;
}
.score-num {
    font-size: 32px;
    font-weight: 800;
    color: #0F172A;
    line-height: 1;
    margin-bottom: 4px;
}
.score-category-badge {
    font-size: 10px;
    font-weight: 800;
    padding: 3px 8px;
    border-radius: 4px;
    letter-spacing: 0.4px;
}
.badge-high {
    background: #FEE2E2;
    color: #DC2626;
}
.badge-med {
    background: #FEF3C7;
    color: #D97706;
}
.badge-low {
    background: #DCFCE7;
    color: #166534;
}
.form-group {
    margin-bottom: 14px;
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
    box-sizing: border-box;
    padding: 8px 12px;
    border: 1px solid #CBD5E1;
    border-radius: 6px;
    font-size: 13px;
    background: #FFFFFF;
    color: #0F172A;
}
.form-control:focus {
    outline: none;
    border-color: #2563EB;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.1);
}
textarea.form-control {
    min-height: 80px;
    resize: vertical;
}
.btn-submit {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #0F172A;
    color: #FFFFFF;
    padding: 9px 18px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    border: none;
    cursor: pointer;
    width: 100%;
    transition: background 0.15s ease;
}
.btn-submit:hover:not(:disabled) {
    background: #1E293B;
}
.btn-submit:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}
.decision-actions {
    display: flex;
    align-items: center;
    gap: 12px;
}
.btn-approve {
    background: #16A34A;
    color: #FFFFFF;
    border: none;
    padding: 9px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.15s ease;
}
.btn-approve:hover {
    background: #15803D;
}
.btn-inline-edit {
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    color: #334155;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s ease;
}
.btn-inline-edit:hover {
    background: #F1F5F9;
    color: #0F172A;
}
.btn-override-toggle {
    background: #FFF7ED;
    border: 1px solid #F59E0B;
    color: #C2410C;
    padding: 9px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.15s ease;
}
.btn-override-toggle:hover {
    background: #FFEDD5;
    border-color: #D97706;
    color: #9A3412;
}
.override-box {
    margin-top: 14px;
    padding: 14px;
    background: #FFFBEB;
    border: 1px solid #FDE68A;
    border-radius: 6px;
}
.desc-box {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 6px;
    padding: 12px 14px;
    font-size: 13px;
    color: #334155;
    line-height: 1.6;
    white-space: pre-wrap;
}
.status-wrapper {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 20px;
}
.status-notifiable {
    background: #FEF2F2;
    color: #DC2626;
    border: 1px solid #FEE2E2;
}
.status-under_assessment {
    background: #EFF6FF;
    color: #2563EB;
    border: 1px solid #DBEAFE;
}
.status-completed {
    background: #F0FDF4;
    color: #16A34A;
    border: 1px solid #DCFCE7;
}
.status-default {
    background: #F8FAFC;
    color: #475569;
    border: 1px solid #E2E8F0;
}
.dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
}
.dot-red { background: #DC2626; }
.dot-green { background: #16A34A; }
.dot-gray { background: #94A3B8; }
.tag-badge {
    font-size: 11px;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 4px;
    letter-spacing: 0.3px;
}
.tag-verified {
    background: #DCFCE7;
    color: #166534;
}
</style>
