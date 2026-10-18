<script setup>
defineProps({
    timelineEntries: {
        type: Array,
        default: () => [],
    },
});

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
    padding: 30px;
    text-align: center;
    color: #94A3B8;
    font-size: 13px;
    background: #F8FAFC;
    border: 1px dashed #E2E8F0;
    border-radius: 6px;
}
.timeline-list {
    position: relative;
    padding-left: 20px;
}
.timeline-list::before {
    content: '';
    position: absolute;
    top: 6px;
    bottom: 6px;
    left: 6px;
    width: 2px;
    background: #E2E8F0;
}
.timeline-item {
    position: relative;
    margin-bottom: 20px;
}
.timeline-item:last-child {
    margin-bottom: 0;
}
.timeline-bullet {
    position: absolute;
    left: -20px;
    top: 4px;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #FFFFFF;
    border: 2px solid #2563EB;
}
.timeline-bullet.ai {
    border-color: #7C3AED;
}
.timeline-content {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 6px;
    padding: 12px 14px;
}
.timeline-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 6px;
}
.timeline-time {
    font-size: 11px;
    font-weight: 600;
    color: #64748B;
    font-family: ui-monospace, SFMono-Regular, monospace;
}
.timeline-badges {
    display: flex;
    align-items: center;
    gap: 6px;
}
.timeline-desc {
    font-size: 13px;
    color: #0F172A;
    line-height: 1.5;
    margin: 0 0 8px 0;
}
.timeline-footer {
    font-size: 11px;
    color: #64748B;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-top: 1px solid #E2E8F0;
    padding-top: 6px;
    margin-top: 6px;
}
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
.tag-ai {
    background: #EDE9FE;
    color: #6D28D9;
}
.tag-manual {
    background: #F1F5F9;
    color: #475569;
}
.tag-pending {
    background: #FEF3C7;
    color: #B45309;
}
</style>
