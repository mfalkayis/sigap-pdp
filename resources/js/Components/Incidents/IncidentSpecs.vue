<script setup>
const props = defineProps({
    incident: {
        type: Object,
        required: true,
    },
});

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
</script>

<template>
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
.meta-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
    margin-bottom: 16px;
}
.meta-item {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.meta-label {
    font-size: 11px;
    font-weight: 600;
    color: #64748B;
    text-transform: uppercase;
    letter-spacing: 0.4px;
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
.dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
}
.dot-red { background: #DC2626; }
.dot-blue { background: #2563EB; }
.dot-green { background: #16A34A; }
</style>
