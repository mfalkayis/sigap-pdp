<script setup>
import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

const props = defineProps({
    incidentId: {
        type: Number,
        required: true,
    },
    timelineEntries: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const isDpo = computed(() => user.value?.is_dpo);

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
            <span class="panel-badge">{{ timelineEntries.length }} Entries</span>
        </div>
        <div class="panel-body">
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
                                    ✓ Verified
                                </span>
                                <span v-else-if="entry.verification_status === 'REJECTED'" class="tag-badge tag-manual" style="color: #DC2626;">
                                    ✗ Rejected
                                </span>
                                <span v-else class="tag-badge tag-pending">
                                    Pending Review
                                </span>

                                <!-- Tombol Aksi Verifikasi DPO (Human-in-the-Loop UC-18) -->
                                <div v-if="isDpo && entry.verification_status !== 'VERIFIED'" class="verify-actions">
                                    <button
                                        type="button"
                                        class="btn-action-verify"
                                        @click="verifyEntry(entry.id)"
                                        title="Verify this milestone as factual"
                                    >
                                        ✓ Verify
                                    </button>
                                    <button
                                        v-if="entry.verification_status !== 'REJECTED'"
                                        type="button"
                                        class="btn-action-reject"
                                        @click="rejectEntry(entry.id)"
                                        title="Reject as false positive"
                                    >
                                        ✗ Reject
                                    </button>
                                </div>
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
</style>