<script setup>
import { ref, computed } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';

const props = defineProps({
    incidentId: {
        type: Number,
        required: true,
    },
    incidentStatus: {
        type: String,
        default: 'UNDER_ASSESSMENT',
    },
    timelineEntries: {
        type: Array,
        default: () => [],
    },
    aiProcessing: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const isDpo = computed(() => user.value?.is_dpo);
const isReadOnly = computed(() => ['COMPLETED', 'NOT_NOTIFIABLE'].includes(props.incidentStatus));
const canManageTimeline = computed(() => !isReadOnly.value && Boolean(user.value?.is_dpo || user.value?.is_it_staff));

const showAddForm = ref(false);
const editingEntryId = ref(null);

const addForm = useForm({
    event_time: new Date().toISOString().slice(0, 16),
    source: 'Manual Investigation Note',
    description: '',
});

const editForm = useForm({
    event_time: '',
    source: '',
    description: '',
});

const submitAdd = () => {
    addForm.post(route('incidents.timeline.store', props.incidentId), {
        preserveScroll: true,
        onSuccess: () => {
            showAddForm.value = false;
            addForm.description = '';
        },
    });
};

const startEdit = (entry) => {
    editingEntryId.value = entry.id;
    editForm.event_time = entry.event_time ? new Date(entry.event_time).toISOString().slice(0, 16) : '';
    editForm.source = entry.source || '';
    editForm.description = entry.description || '';
    editForm.clearErrors();
};

const submitEdit = (entryId) => {
    editForm.put(route('incidents.timeline.update', { id: props.incidentId, timelineId: entryId }), {
        preserveScroll: true,
        onSuccess: () => {
            editingEntryId.value = null;
        },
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

const verifyEntry = (entryId) => {
    router.post(route('incidents.timeline.verify', { id: props.incidentId, timelineId: entryId }), {}, {
        preserveScroll: true,
    });
};

const rejectEntry = (entryId) => {
    router.post(route('incidents.timeline.reject', { id: props.incidentId, timelineId: entryId }), {}, {
        preserveScroll: true,
    });
};
</script>

<template>
    <div class="panel-card">
        <div class="panel-header">
            <h2 class="panel-title">Incident Chronology & Investigation Timeline</h2>
            <div class="header-right-group">
                <span class="panel-badge">{{ timelineEntries.length }} Entries</span>
                <button
                    v-if="canManageTimeline"
                    type="button"
                    class="btn-add-entry"
                    @click="showAddForm = !showAddForm"
                >
                    {{ showAddForm ? 'Cancel' : '+ Add Entry' }}
                </button>
            </div>
        </div>
        <div class="panel-body">
            <!-- Indikator Analisis AI di Background -->
            <div v-if="aiProcessing" class="ai-processing-banner">
                <span class="ai-pulse-dot"></span>
                <span>AI is analyzing newly uploaded evidence and extracting timeline milestones...</span>
            </div>

            <!-- Form Tambah Entri Manual (UC-18) -->
            <form v-if="showAddForm && canManageTimeline" class="manual-entry-form" @submit.prevent="submitAdd">
                <div class="form-row-two">
                    <div>
                        <label class="mini-label">Event Time</label>
                        <input v-model="addForm.event_time" type="datetime-local" required />
                        <div v-if="addForm.errors.event_time" class="mini-err">{{ addForm.errors.event_time }}</div>
                    </div>
                    <div>
                        <label class="mini-label">Source Reference</label>
                        <input v-model="addForm.source" type="text" placeholder="e.g. SIEM Console / SOC Ticket" />
                    </div>
                </div>
                <div>
                    <label class="mini-label">Milestone Description</label>
                    <textarea v-model="addForm.description" rows="2" required placeholder="Describe the chronological event..."></textarea>
                    <div v-if="addForm.errors.description" class="mini-err">{{ addForm.errors.description }}</div>
                </div>
                <div class="form-actions-right">
                    <button type="submit" class="btn-save-mini" :disabled="addForm.processing">Save Entry</button>
                </div>
            </form>
            <div v-if="timelineEntries.length === 0" class="empty-placeholder">
                No timeline entries recorded. Upload evidence or logs to populate chronological milestones.
            </div>
            <div v-else class="timeline-list">
                <div v-for="entry in timelineEntries" :key="entry.id" class="timeline-item">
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

                                <!-- Tombol Edit & Verifikasi DPO (Human-in-the-Loop UC-18) -->
                                <div v-if="canManageTimeline" class="verify-actions">
                                    <button
                                        type="button"
                                        class="btn-action-edit"
                                        @click="startEdit(entry)"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        v-if="isDpo && entry.verification_status !== 'VERIFIED'"
                                        type="button"
                                        class="btn-action-verify"
                                        @click="verifyEntry(entry.id)"
                                        title="Verify this milestone as factual"
                                    >
                                        Verify
                                    </button>
                                    <button
                                        v-if="isDpo && entry.verification_status !== 'VERIFIED' && entry.verification_status !== 'REJECTED'"
                                        type="button"
                                        class="btn-action-reject"
                                        @click="rejectEntry(entry.id)"
                                        title="Reject as false positive"
                                    >
                                        Reject
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Inline Edit Form (UC-18) -->
                        <form v-if="editingEntryId === entry.id" class="inline-edit-entry" @submit.prevent="submitEdit(entry.id)">
                            <div class="form-row-two">
                                <input v-model="editForm.event_time" type="datetime-local" required />
                                <input v-model="editForm.source" type="text" placeholder="Source" />
                            </div>
                            <textarea v-model="editForm.description" rows="2" required></textarea>
                            <div class="form-actions-right">
                                <button type="button" class="btn-action-edit" @click="editingEntryId = null">Cancel</button>
                                <button type="submit" class="btn-save-mini" :disabled="editForm.processing">Update</button>
                            </div>
                        </form>

                        <p v-else class="timeline-desc">{{ entry.description }}</p>

                        <div class="timeline-footer">
                            <span>Source: <strong>{{ entry.source || 'Direct Report' }}</strong></span>
                            <span>Recorded by {{ entry.updater?.name || 'System' }}</span>
                        </div>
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
.panel-badge {
    font-size: 11px;
    font-weight: 600;
    color: #64748B;
    background: #F1F5F9;
    padding: 2px 8px;
    border-radius: 4px;
}
.panel-body {
    padding: 20px;
}
.empty-placeholder {
    font-size: 13px;
    color: #94A3B8;
    text-align: center;
    padding: 24px 0;
}
.ai-processing-banner {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 14px;
    margin-bottom: 16px;
    background: #EFF6FF;
    border: 1px solid #BFDBFE;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 500;
    color: #1D4ED8;
}
.ai-pulse-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #2563EB;
    flex-shrink: 0;
    animation: aiPulse 1.4s ease-in-out infinite;
}
@keyframes aiPulse {
    0%, 100% {
        opacity: 1;
        transform: scale(1);
    }
    50% {
        opacity: 0.35;
        transform: scale(0.8);
    }
}
.timeline-list {
    display: flex;
    flex-direction: column;
    gap: 16px;
    position: relative;
}
.timeline-list::before {
    content: '';
    position: absolute;
    top: 6px;
    bottom: 6px;
    left: 7px;
    width: 2px;
    background: #E2E8F0;
}
.timeline-item {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    position: relative;
}
.timeline-bullet {
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: #3B82F6;
    border: 3px solid #EFF6FF;
    flex-shrink: 0;
    z-index: 1;
}
.timeline-bullet.ai {
    background: #8B5CF6;
    border-color: #F5F3FF;
}
.timeline-content {
    flex: 1;
    background: #F8FAFC;
    border: 1px solid #F1F5F9;
    border-radius: 6px;
    padding: 12px 14px;
}
.timeline-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 6px;
    flex-wrap: wrap;
    gap: 6px;
}
.timeline-time {
    font-size: 12px;
    font-weight: 700;
    color: #1E293B;
    font-family: monospace;
}
.timeline-badges {
    display: flex;
    align-items: center;
    gap: 6px;
}
.tag-badge {
    font-size: 10px;
    font-weight: 700;
    padding: 2px 6px;
    border-radius: 4px;
    text-transform: uppercase;
}
.tag-ai {
    background: #F3E8FF;
    color: #7E22CE;
}
.tag-manual {
    background: #F1F5F9;
    color: #475569;
}
.tag-verified {
    background: #ECFDF5;
    color: #059669;
}
.tag-pending {
    background: #FEF3C7;
    color: #B45309;
}

/* Tombol Aksi Verifikasi */
.verify-actions {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    margin-left: 6px;
}
.btn-action-verify {
    background: #10B981;
    color: #FFFFFF;
    border: none;
    padding: 2px 7px;
    border-radius: 4px;
    font-size: 10px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.15s ease;
}
.btn-action-verify:hover {
    background: #059669;
}
.btn-action-reject {
    background: #EF4444;
    color: #FFFFFF;
    border: none;
    padding: 2px 7px;
    border-radius: 4px;
    font-size: 10px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.15s ease;
}
.btn-action-reject:hover {
    background: #DC2626;
}

.timeline-desc {
    font-size: 13px;
    color: #334155;
    margin: 0 0 8px 0;
    line-height: 1.4;
}
.timeline-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 11px;
    color: #64748B;
    border-top: 1px dashed #E2E8F0;
    padding-top: 6px;
}
.header-right-group {
    display: flex;
    align-items: center;
    gap: 8px;
}
.btn-add-entry {
    background: #0F172A;
    color: #FFFFFF;
    border: none;
    padding: 4px 10px;
    border-radius: 5px;
    font-size: 11.5px;
    font-weight: 700;
    cursor: pointer;
}
.btn-action-edit {
    background: #FFFFFF;
    color: #334155;
    border: 1px solid #CBD5E1;
    padding: 2px 7px;
    border-radius: 4px;
    font-size: 10px;
    font-weight: 700;
    cursor: pointer;
}
.manual-entry-form,
.inline-edit-entry {
    background: #F8FAFC;
    border: 1px solid #CBD5E1;
    border-radius: 6px;
    padding: 12px;
    margin-bottom: 16px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.inline-edit-entry {
    background: #FFFFFF;
    margin-bottom: 8px;
}
.form-row-two {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
}
.mini-label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    color: #475569;
    margin-bottom: 3px;
}
.manual-entry-form input,
.manual-entry-form textarea,
.inline-edit-entry input,
.inline-edit-entry textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 6px 8px;
    border: 1px solid #CBD5E1;
    border-radius: 5px;
    font-size: 12px;
}
.mini-err {
    color: #DC2626;
    font-size: 11px;
}
.form-actions-right {
    display: flex;
    justify-content: flex-end;
    gap: 6px;
}
.btn-save-mini {
    background: #2563EB;
    color: #FFFFFF;
    border: none;
    padding: 5px 12px;
    border-radius: 5px;
    font-size: 11.5px;
    font-weight: 700;
    cursor: pointer;
}
</style>